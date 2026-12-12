<?php
if (!defined('ABSPATH')) { exit; }

const BKP_INVENTORY_RESPONSE_SCHEMA = '1.1.0';

function bkp_inventory_response_table() {
    global $wpdb;
    return $wpdb->prefix . 'bkp_inventory_responses';
}

function bkp_inventory_install_table() {
    global $wpdb;
    $table = bkp_inventory_response_table();
    $charset_collate = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $sql = "CREATE TABLE {$table} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        inventory_id bigint(20) unsigned NOT NULL,
        season varchar(32) NOT NULL DEFAULT '',
        name varchar(190) NOT NULL,
        name_key varchar(64) NOT NULL,
        quantity int(10) unsigned NOT NULL DEFAULT 0,
        email varchar(190) NOT NULL DEFAULT '',
        edit_token varchar(64) NOT NULL DEFAULT '',
        user_id bigint(20) unsigned NOT NULL DEFAULT 0,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY inventory_season_name (inventory_id, season, name_key),
        KEY inventory_season (inventory_id, season),
        KEY user_id (user_id),
        KEY edit_token (edit_token)
    ) {$charset_collate};";
    dbDelta($sql);
    update_option('bkp_inventory_response_schema', BKP_INVENTORY_RESPONSE_SCHEMA, false);
}

function bkp_inventory_maybe_install_table() {
    $version = (string) get_option('bkp_inventory_response_schema', '0');
    if (version_compare($version, BKP_INVENTORY_RESPONSE_SCHEMA, '>=')) return;
    bkp_inventory_install_table();
}
add_action('init', 'bkp_inventory_maybe_install_table', 2);

function bkp_inventory_current_season() {
    $season = sanitize_text_field((string) get_option('bkp_season', '')); 
    return $season !== '' ? $season : 'onbekend';
}

function bkp_inventory_name_key($name) {
    $name = trim(preg_replace('/\s+/u', ' ', remove_accents((string) $name)));
    $name = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
    return hash('sha256', $name);
}

function bkp_inventory_is_open($inventory) {
    $post = $inventory instanceof WP_Post ? $inventory : get_post(absint($inventory));
    if (!$post || $post->post_type !== 'bkp_inventory' || $post->post_status !== 'publish') return false;
    if ((string) get_post_meta($post->ID, '_bkp_inventory_open', true) !== '1') return false;
    $due = (string) get_post_meta($post->ID, '_bkp_due_date', true);
    return $due === '' || $due >= wp_date('Y-m-d');
}

function bkp_inventory_status_label($inventory) {
    $post = $inventory instanceof WP_Post ? $inventory : get_post(absint($inventory));
    if (!$post) return 'Gesloten';
    if (bkp_inventory_is_open($post)) return 'Open';
    $due = (string) get_post_meta($post->ID, '_bkp_due_date', true);
    if ($due !== '' && $due < wp_date('Y-m-d')) return 'Sluitdatum verstreken';
    return 'Gesloten';
}

/**
 * Openbare, wachtwoordloze inschrijflink voor inventarisaties. Los van het
 * algemene kijkwachtwoord en van persoonlijke accounts: wie de link heeft kan
 * alleen inventarisaties bekijken en zich inschrijven, verder niets.
 */
function bkp_inventory_public_token() {
    return (string) get_option('bkp_inventory_public_token', '');
}

function bkp_inventory_public_token_valid($submitted) {
    $submitted = (string) $submitted;
    $stored = bkp_inventory_public_token();
    return $stored !== '' && $submitted !== '' && hash_equals($stored, $submitted);
}

/** Korte, leesbare code als vriendelijk alias voor de lange token in de URL. */
function bkp_inventory_public_short() {
    return (string) get_option('bkp_inventory_public_short', '');
}

function bkp_inventory_generate_short_code() {
    $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789'; // zonder verwarrende tekens (0/o, 1/l/i)
    $code = '';
    for ($i = 0; $i < 10; $i++) {
        $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $code;
}

function bkp_inventory_public_url() {
    $token = bkp_inventory_public_token();
    if ($token === '') return '';
    $short = bkp_inventory_public_short();
    if ($short === '') {
        // Bestond deze link al vóór de verkorte vorm? Dan krijgt hij er nu alsnog één.
        $short = bkp_inventory_generate_short_code();
        update_option('bkp_inventory_public_short', $short, false);
    }
    return add_query_arg('i', $short, home_url('/'));
}

function bkp_inventory_generate_public_token() {
    $token = bin2hex(random_bytes(20));
    update_option('bkp_inventory_public_token', $token, false);
    update_option('bkp_inventory_public_short', bkp_inventory_generate_short_code(), false);
    return $token;
}

function bkp_inventory_disable_public_token() {
    delete_option('bkp_inventory_public_token');
    delete_option('bkp_inventory_public_short');
}

/** Lost de korte code uit de URL op naar de echte, lange token. */
function bkp_inventory_resolve_short_code($submitted) {
    $submitted = trim((string) $submitted);
    $stored = bkp_inventory_public_short();
    if ($stored === '' || $submitted === '' || !hash_equals($stored, $submitted)) return '';
    return bkp_inventory_public_token();
}

/**
 * Koppeling met een agenda-item (bkp_event). Hiermee kan de openbare website
 * automatisch een inschrijflink voor deze inventarisatie tonen bij de
 * bijbehorende activiteit, via het bestaande openbare REST-endpoint. Er wordt
 * nooit iets gepubliceerd zonder dat de activiteit zelf ook al expliciet als
 * openbaar is gemarkeerd.
 */
function bkp_inventory_linked_event_id($inventory_id) {
    $event_id = absint(get_post_meta(absint($inventory_id), '_bkp_linked_event_id', true));
    return ($event_id && get_post_type($event_id) === 'bkp_event' && get_post_status($event_id) !== false) ? $event_id : 0;
}

function bkp_inventory_event_options() {
    $options = array(0 => 'Niet gekoppeld');
    if (function_exists('bkp_events')) {
        foreach (bkp_events() as $event) $options[(int) $event->ID] = $event->post_title;
    }
    return $options;
}

function bkp_render_inventory_event_select($name, $selected = 0, $class = '') {
    $selected = absint($selected);
    echo '<select name="'.esc_attr($name).'" class="'.esc_attr(trim('bkp-project-select '.$class)).'">';
    foreach (bkp_inventory_event_options() as $id=>$label) {
        echo '<option value="'.esc_attr($id).'" '.selected($selected, (int) $id, false).'>'.esc_html($label).'</option>';
    }
    echo '</select>';
}

/** Vindt de inventarisatie die aan dit agenda-item is gekoppeld, indien aanwezig. */
function bkp_inventory_for_event($event_id) {
    $event_id = absint($event_id);
    if (!$event_id) return null;
    $posts = get_posts(array(
        'post_type' => 'bkp_inventory',
        'post_status' => 'publish',
        'posts_per_page' => 1,
        'meta_key' => '_bkp_linked_event_id',
        'meta_value' => $event_id,
    ));
    return $posts ? $posts[0] : null;
}

/**
 * Openbare inschrijflink voor de inventarisatie die aan dit agenda-item is
 * gekoppeld. Alleen gevuld wanneer die inventarisatie open staat voor
 * reacties en er een openbare inschrijflink actief is; anders een lege
 * string, zodat de openbare website niets te zien krijgt.
 */
function bkp_inventory_public_signup_url_for_event($event_id) {
    $inventory = bkp_inventory_for_event($event_id);
    if (!$inventory || !bkp_inventory_is_open($inventory)) return '';
    $base_url = bkp_inventory_public_url();
    if ($base_url === '') return '';
    return add_query_arg('bkp_inventory_focus', $inventory->ID, $base_url);
}

/** Open inventarisaties eerst, daarna op sluitdatum, dan alfabetisch. */
function bkp_inventory_sorted_for_display($inventories) {
    $list = array_values((array) $inventories);
    usort($list, function($a, $b) {
        $a_open = bkp_inventory_is_open($a);
        $b_open = bkp_inventory_is_open($b);
        if ($a_open !== $b_open) return $a_open ? -1 : 1;
        $a_due = (string) get_post_meta($a->ID, '_bkp_due_date', true);
        $b_due = (string) get_post_meta($b->ID, '_bkp_due_date', true);
        if ($a_due === '' && $b_due !== '') return 1;
        if ($a_due !== '' && $b_due === '') return -1;
        if ($a_due !== $b_due) return strcmp($a_due, $b_due);
        return strcasecmp($a->post_title, $b->post_title);
    });
    return $list;
}

function bkp_inventory_response_rows($inventory_id, $season = '') {
    global $wpdb;
    $inventory_id = absint($inventory_id);
    $season = $season !== '' ? sanitize_text_field($season) : bkp_inventory_current_season();
    if (!$inventory_id) return array();
    $table = bkp_inventory_response_table();
    return (array) $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$table} WHERE inventory_id = %d AND season = %s ORDER BY name ASC, id ASC",
        $inventory_id,
        $season
    ));
}

function bkp_inventory_response_stats($inventory_id, $season = '') {
    global $wpdb;
    $inventory_id = absint($inventory_id);
    $season = $season !== '' ? sanitize_text_field($season) : bkp_inventory_current_season();
    if (!$inventory_id) return array('count'=>0, 'total'=>0);
    $table = bkp_inventory_response_table();
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT COUNT(*) AS response_count, COALESCE(SUM(quantity), 0) AS quantity_total FROM {$table} WHERE inventory_id = %d AND season = %s",
        $inventory_id,
        $season
    ));
    return array(
        'count' => (int) ($row->response_count ?? 0),
        'total' => (int) ($row->quantity_total ?? 0),
    );
}

function bkp_inventory_response_count_for_season($season = '') {
    global $wpdb;
    $season = $season !== '' ? sanitize_text_field($season) : bkp_inventory_current_season();
    $table = bkp_inventory_response_table();
    return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE season = %s", $season));
}

function bkp_inventory_upsert_response($inventory_id, $name, $quantity, $user_id = 0, $season = '', $email = '') {
    global $wpdb;
    $inventory_id = absint($inventory_id);
    $post = get_post($inventory_id);
    if (!$post || $post->post_type !== 'bkp_inventory') return new WP_Error('invalid_inventory', 'De inventarisatie bestaat niet.');

    $name = sanitize_text_field($name);
    $name = trim(preg_replace('/\s+/u', ' ', $name));
    $length = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
    if ($length < 2 || $length > 120) return new WP_Error('invalid_name', 'Vul een geldige naam in.');

    $quantity = intval($quantity);
    if ($quantity < 0 || $quantity > 100000) return new WP_Error('invalid_quantity', 'Vul een aantal tussen 0 en 100.000 in.');

    $email = $email !== '' ? sanitize_email($email) : '';

    $season = $season !== '' ? sanitize_text_field($season) : bkp_inventory_current_season();
    $table = bkp_inventory_response_table();
    $now = current_time('mysql');
    // edit_token wordt alleen gebruikt als dit een nieuwe rij is: bij een
    // bestaande rij (ON DUPLICATE KEY) blijft het oorspronkelijke token staan,
    // zodat een eerder verstuurde wijzig-link blijft werken.
    $edit_token = bin2hex(random_bytes(20));
    $sql = $wpdb->prepare(
        "INSERT INTO {$table} (inventory_id, season, name, name_key, quantity, email, edit_token, user_id, created_at, updated_at)
         VALUES (%d, %s, %s, %s, %d, %s, %s, %d, %s, %s)
         ON DUPLICATE KEY UPDATE name = VALUES(name), quantity = VALUES(quantity), email = VALUES(email), user_id = VALUES(user_id), updated_at = VALUES(updated_at)",
        $inventory_id,
        $season,
        $name,
        bkp_inventory_name_key($name),
        $quantity,
        $email,
        $edit_token,
        absint($user_id),
        $now,
        $now
    );
    $result = $wpdb->query($sql);
    if ($result === false) return new WP_Error('database_error', 'Het antwoord kon niet worden opgeslagen.');
    return true;
}

function bkp_inventory_existing_response_for_name($inventory_id, $name, $season = '') {
    global $wpdb;
    $inventory_id = absint($inventory_id);
    $name = trim((string) $name);
    if (!$inventory_id || $name === '') return null;
    $season = $season !== '' ? sanitize_text_field($season) : bkp_inventory_current_season();
    $table = bkp_inventory_response_table();
    return $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$table} WHERE inventory_id = %d AND season = %s AND name_key = %s LIMIT 1",
        $inventory_id,
        $season,
        bkp_inventory_name_key($name)
    ));
}

/** Zoekt een eerdere inschrijving op basis van het persoonlijke wijzig-token uit de bevestigingsmail. */
function bkp_inventory_response_by_edit_token($inventory_id, $edit_token) {
    global $wpdb;
    $inventory_id = absint($inventory_id);
    $edit_token = trim((string) $edit_token);
    if (!$inventory_id || $edit_token === '') return null;
    $season = bkp_inventory_current_season();
    $table = bkp_inventory_response_table();
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$table} WHERE inventory_id = %d AND season = %s AND edit_token = %s LIMIT 1",
        $inventory_id,
        $season,
        $edit_token
    ));
    if (!$row || !hash_equals((string) $row->edit_token, $edit_token)) return null;
    return $row;
}

/** Stuurt een bevestiging met wijzig-link na een inschrijving via de openbare link. */
function bkp_inventory_send_public_confirmation($post, $name, $quantity, $email, $edit_token, $public_token) {
    if (!is_email($email) || $edit_token === '') return;
    $base_url = bkp_inventory_public_url();
    if ($base_url === '') return;
    $edit_url = add_query_arg(
        array(
            'bkp_inventory_edit' => absint($post->ID),
            'bkp_inventory_edit_token' => $edit_token,
            'bkp_inventory_focus' => absint($post->ID),
        ),
        $base_url
    ) . '#inventory-' . absint($post->ID);

    $subject = 'Bevestiging inschrijving: ' . $post->post_title;
    $message = "Bedankt voor je inschrijving bij C.V. De Billekletsers.\n\n";
    $message .= 'Inventarisatie: ' . $post->post_title . "\n";
    $message .= 'Naam: ' . $name . "\n";
    $message .= 'Aantal: ' . $quantity . "\n\n";
    $message .= "Wil je dit nog wijzigen? Open onderstaande link, pas je gegevens aan en verstuur het formulier opnieuw.\n";
    $message .= $edit_url . "\n";
    wp_mail($email, $subject, $message);
}

function bkp_inventory_redirect_url($inventory_id, $notice = '', $public_token = '', $focus_id = 0) {
    $args = array('inventory_id' => absint($inventory_id));
    if ($notice !== '') $args['bkp_inventory_notice'] = $notice;
    if ($public_token !== '') $args['bkp_inventory_token'] = $public_token;
    if ($focus_id) $args['bkp_inventory_focus'] = absint($focus_id);
    return add_query_arg($args, home_url('/')) . '#inventory-' . absint($inventory_id);
}

function bkp_inventory_submit_handler() {
    $inventory_id = absint($_POST['inventory_id'] ?? 0);
    $public_token = isset($_POST['bkp_inventory_token']) ? sanitize_text_field(wp_unslash($_POST['bkp_inventory_token'])) : '';
    $via_public_link = $public_token !== '' && bkp_inventory_public_token_valid($public_token);
    $redirect_token = $via_public_link ? $public_token : '';
    // Zodat je na het opslaan op dezelfde "1 item"-weergave blijft staan, in
    // plaats van terug te vallen op de pagina met alle inventarisaties.
    $focus_id = isset($_POST['bkp_inventory_focus']) ? absint($_POST['bkp_inventory_focus']) : 0;

    if (!bkp_has_access() && !$via_public_link) {
        wp_safe_redirect(home_url('/'));
        exit;
    }
    if (!$inventory_id || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bkp_inventory_nonce'] ?? '')), 'bkp_inventory_submit_' . $inventory_id)) {
        wp_safe_redirect(bkp_inventory_redirect_url($inventory_id, 'error', $redirect_token, $focus_id));
        exit;
    }
    if (!empty($_POST['website'])) {
        wp_safe_redirect(bkp_inventory_redirect_url($inventory_id, 'saved', $redirect_token, $focus_id));
        exit;
    }
    $post = get_post($inventory_id);
    if (!$post || !bkp_inventory_is_open($post)) {
        wp_safe_redirect(bkp_inventory_redirect_url($inventory_id, 'closed', $redirect_token, $focus_id));
        exit;
    }

    $rate_key = 'bkp_inventory_rate_' . substr(hash('sha256', bkp_client_key() . '|' . $inventory_id), 0, 32);
    $attempts = (int) get_transient($rate_key);
    if ($attempts >= 12) {
        wp_safe_redirect(bkp_inventory_redirect_url($inventory_id, 'rate', $redirect_token, $focus_id));
        exit;
    }
    set_transient($rate_key, $attempts + 1, 5 * MINUTE_IN_SECONDS);

    $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
    $quantity = isset($_POST['quantity']) ? intval(wp_unslash($_POST['quantity'])) : -1;

    $email = '';
    if ($via_public_link) {
        $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
        if (!is_email($email)) {
            wp_safe_redirect(bkp_inventory_redirect_url($inventory_id, 'email', $redirect_token, $focus_id));
            exit;
        }
    }

    $result = bkp_inventory_upsert_response($inventory_id, $name, $quantity, get_current_user_id(), '', $email);
    if (!is_wp_error($result) && $via_public_link) {
        $saved_row = bkp_inventory_existing_response_for_name($inventory_id, $name);
        if ($saved_row) {
            bkp_inventory_send_public_confirmation($post, $name, $quantity, $email, $saved_row->edit_token, $public_token);
        }
    }
    wp_safe_redirect(bkp_inventory_redirect_url($inventory_id, is_wp_error($result) ? 'error' : 'saved', $redirect_token, $focus_id));
    exit;
}
add_action('admin_post_bkp_inventory_submit', 'bkp_inventory_submit_handler');
add_action('admin_post_nopriv_bkp_inventory_submit', 'bkp_inventory_submit_handler');

/**
 * Beperkte, openbare lijst met komende activiteiten voor op de openbare
 * inschrijfpagina. Alleen activiteiten die een beheerder al als openbaar
 * heeft gemarkeerd (zelfde markering als voor de verenigingswebsite) worden
 * getoond; interne notities en verantwoordelijken blijven hier altijd buiten.
 */
function bkp_inventory_public_upcoming_events($limit = 5) {
    $today = wp_date('Y-m-d');
    $posts = get_posts(array(
        'post_type' => 'bkp_event',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'meta_query' => array(
            array('key' => '_bkp_public_web', 'value' => '1', 'compare' => '='),
        ),
    ));
    $items = array();
    foreach ($posts as $post) {
        $date = trim((string) get_post_meta($post->ID, '_bkp_date', true));
        if ($date === '' || $date < $today) continue;
        $items[] = array(
            'post' => $post,
            'date' => $date,
            'time' => trim((string) get_post_meta($post->ID, '_bkp_time', true)),
            'location' => trim((string) get_post_meta($post->ID, '_bkp_location', true)),
        );
    }
    usort($items, function($a, $b) { return strcmp($a['date'], $b['date']); });
    return array_slice($items, 0, max(0, (int) $limit));
}

/**
 * Losse, openbare pagina met alleen de inventarisaties (open bovenaan), die
 * werkt voor iedereen met de link uit Instellingen — zonder algemeen
 * wachtwoord en zonder persoonlijk account. Draait vóór het slotscherm van de
 * afgeschermde voorkant, en toont verder niets anders uit de jaarplanning.
 */
function bkp_inventory_public_request() {
    if (is_admin() || wp_doing_ajax()) return;
    $token = isset($_GET['bkp_inventory_token']) ? sanitize_text_field(wp_unslash($_GET['bkp_inventory_token'])) : '';
    if ($token === '' && isset($_GET['i'])) {
        $token = bkp_inventory_resolve_short_code(sanitize_text_field(wp_unslash($_GET['i'])));
    }
    if ($token === '' || !bkp_inventory_public_token_valid($token)) return;

    nocache_headers();
    $inventories = bkp_inventories();
    ?><!doctype html><html <?php language_attributes(); ?>><head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Inventarisaties · C.V. De Billekletsers</title>
<link rel="stylesheet" href="<?php echo esc_url(get_stylesheet_uri()); ?>">
<link rel="stylesheet" href="<?php echo esc_url(add_query_arg('ver', defined('BKP_CORE_VERSION') ? BKP_CORE_VERSION : '', BKP_CORE_URI . 'assets/css/frontend.css')); ?>">
</head><body class="bkp-public-inventory-body"><main class="bkp-public-inventory">
<header class="bkp-public-inventory-head">
<img src="<?php echo esc_url(BKP_CORE_URI . 'assets/images/logo-cropped.jpg'); ?>" alt="C.V. De Billekletsers">
<div><h1>Inventarisaties</h1><p>Schrijf je hieronder in met je naam en een aantal — een account of wachtwoord is niet nodig. De open inventarisaties staan bovenaan.</p></div>
</header>
<div class="bkp-public-layout">
<div class="bkp-public-main">
<?php bkp_render_inventory_frontend($inventories, $token); ?>
</div>
<div class="bkp-public-side">
<?php
$bkp_public_url = function_exists('bkp_inventory_public_url') ? bkp_inventory_public_url() : '';
$bkp_public_focus_id = isset($_GET['bkp_inventory_focus']) ? absint($_GET['bkp_inventory_focus']) : 0;
$bkp_public_open_others = array();
foreach ($inventories as $bkp_public_inv_item) {
    if ($bkp_public_inv_item->ID === $bkp_public_focus_id) continue;
    if (!bkp_inventory_is_open($bkp_public_inv_item)) continue;
    $bkp_public_open_others[] = $bkp_public_inv_item;
}
?>
<?php if ($bkp_public_focus_id && $bkp_public_open_others && $bkp_public_url !== ''): ?>
<aside class="bkp-card bkp-public-upcoming">
<div class="bkp-section-heading-row"><div><span class="bkp-eyebrow bkp-eyebrow--red">Inschrijven</span><h3>Open inventarisaties</h3></div></div>
<div class="bkp-upcoming-list">
<?php foreach (array_slice($bkp_public_open_others, 0, 6) as $bkp_public_open_item):
    $bkp_public_open_due = trim((string) get_post_meta($bkp_public_open_item->ID, '_bkp_due_date', true));
?>
<a class="bkp-upcoming-row bkp-upcoming-row--simple" href="<?php echo esc_url(add_query_arg('bkp_inventory_focus', $bkp_public_open_item->ID, $bkp_public_url)); ?>"><strong><?php echo esc_html($bkp_public_open_item->post_title); ?></strong><?php if ($bkp_public_open_due !== ''): ?><span><?php echo esc_html('Tot '.bkp_format_date($bkp_public_open_due)); ?></span><?php endif; ?></a>
<?php endforeach; ?>
</div>
</aside>
<?php endif; ?>
<?php $bkp_public_upcoming = bkp_inventory_public_upcoming_events(5); if ($bkp_public_upcoming): ?>
<aside class="bkp-card bkp-public-upcoming">
<div class="bkp-section-heading-row"><div><span class="bkp-eyebrow bkp-eyebrow--red">Vooruitblik</span><h3>Komende activiteiten</h3></div></div>
<div class="bkp-upcoming-list">
<?php foreach ($bkp_public_upcoming as $bkp_public_item):
    $bkp_public_event = $bkp_public_item['post'];
    $bkp_public_details = array_filter(array($bkp_public_item['time'], $bkp_public_item['location']));
?>
<div class="bkp-upcoming-row"><time datetime="<?php echo esc_attr($bkp_public_item['date']); ?>"><?php echo esc_html(bkp_format_date($bkp_public_item['date'])); ?></time><strong><?php echo esc_html($bkp_public_event->post_title); ?></strong><?php if ($bkp_public_details): ?><span><?php echo esc_html(implode(' · ', $bkp_public_details)); ?></span><?php endif; ?></div>
<?php endforeach; ?>
</div>
</aside>
<?php endif; ?>
</div>
</div>
<section class="bkp-cta bkp-public-login-cta">
<div><h3>Heb je al een persoonlijk account?</h3><p>Log in voor de volledige jaarplanning: taken, documenten, commissies en meer.</p></div>
<div class="bkp-cta-actions">
<a class="bkp-btn bkp-btn--light" href="<?php echo esc_url(wp_login_url(home_url('/'))); ?>">Inloggen</a>
<?php if (function_exists('bkp_registration_is_open') && bkp_registration_is_open()): ?>
<a class="bkp-btn" href="<?php echo esc_url(bkp_registration_url()); ?>">Registreren als lid</a>
<?php endif; ?>
</div>
</section>
</main></body></html><?php
    exit;
}
add_action('template_redirect', 'bkp_inventory_public_request', -5);

function bkp_inventory_admin_menu() {
    add_submenu_page(null, 'Inventarisatieresultaten', 'Inventarisatieresultaten', 'edit_posts', 'bkp-inventory-results', 'bkp_inventory_admin_results_page');
}
add_action('admin_menu', 'bkp_inventory_admin_menu', 20);

function bkp_inventory_results_url($inventory_id) {
    return add_query_arg(array('page'=>'bkp-inventory-results', 'inventory_id'=>absint($inventory_id)), admin_url('admin.php'));
}

/**
 * Verwijdert in één keer alle reacties van het huidige seizoen voor een
 * inventarisatie, zodat iedereen opnieuw kan inschrijven. Eerdere seizoenen
 * blijven onaangeroerd. Bestaande "wijzigen"-links in eerder verstuurde
 * bevestigingsmails werken hierna niet meer, omdat de bijbehorende reacties
 * (en dus hun edit-tokens) niet meer bestaan.
 */
function bkp_inventory_clear_handler() {
    $inventory_id = absint($_POST['inventory_id'] ?? 0);
    if (!current_user_can('edit_posts')) wp_die('Geen toegang.');
    check_admin_referer('bkp_inventory_clear_' . $inventory_id);
    $inventory = get_post($inventory_id);
    if (!$inventory || $inventory->post_type !== 'bkp_inventory') wp_die('Inventarisatie niet gevonden.');

    global $wpdb;
    $season = bkp_inventory_current_season();
    $wpdb->delete(bkp_inventory_response_table(), array('inventory_id'=>$inventory_id, 'season'=>$season), array('%d','%s'));

    bkp_admin_set_notice('success', 'Alle reacties van dit seizoen zijn verwijderd. De inventarisatie staat weer leeg.');
    wp_safe_redirect(bkp_inventory_results_url($inventory_id));
    exit;
}
add_action('admin_post_bkp_inventory_clear', 'bkp_inventory_clear_handler');

function bkp_inventory_export_url($inventory_id) {
    return wp_nonce_url(
        add_query_arg(array('action'=>'bkp_inventory_export', 'inventory_id'=>absint($inventory_id)), admin_url('admin-post.php')),
        'bkp_inventory_export_' . absint($inventory_id)
    );
}

function bkp_inventory_render_admin_summary_cell($inventory_id) {
    $inventory_id = absint($inventory_id);
    if (!$inventory_id) {
        echo '<span class="description">Na opslaan beschikbaar</span>';
        return;
    }
    $stats = bkp_inventory_response_stats($inventory_id);
    echo '<div class="bkp-inventory-admin-summary"><strong>'.esc_html(number_format_i18n($stats['total'])).' totaal</strong><span>'.esc_html(number_format_i18n($stats['count'])).' naam/namen</span><a href="'.esc_url(bkp_inventory_results_url($inventory_id)).'">Bekijken</a><a href="'.esc_url(bkp_inventory_export_url($inventory_id)).'">Excel</a></div>';
}

function bkp_inventory_admin_handle_results() {
    if (!is_admin() || empty($_POST['bkp_inventory_admin_action'])) return;
    if (!current_user_can('edit_posts')) wp_die('Geen toegang.');
    $action = sanitize_key(wp_unslash($_POST['bkp_inventory_admin_action']));
    if ($action !== 'save_results') return;

    $inventory_id = absint($_POST['inventory_id'] ?? 0);
    $post = get_post($inventory_id);
    if (!$post || $post->post_type !== 'bkp_inventory') wp_die('Inventarisatie niet gevonden.');
    check_admin_referer('bkp_inventory_results_' . $inventory_id);

    global $wpdb;
    $table = bkp_inventory_response_table();
    $season = bkp_inventory_current_season();
    $rows = isset($_POST['rows']) ? (array) wp_unslash($_POST['rows']) : array();
    foreach ($rows as $row_id=>$row) {
        $row_id = absint($row_id);
        if (!$row_id || !is_array($row)) continue;
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d AND inventory_id = %d AND season = %s",
            $row_id,
            $inventory_id,
            $season
        ));
        if (!$existing) continue;
        if (!empty($row['delete'])) {
            $wpdb->delete($table, array('id'=>$row_id), array('%d'));
            continue;
        }
        $name = sanitize_text_field($row['name'] ?? '');
        $quantity = intval($row['quantity'] ?? 0);
        if ($name === '' || $quantity < 0 || $quantity > 100000) continue;
        $wpdb->update(
            $table,
            array('name'=>$name, 'name_key'=>bkp_inventory_name_key($name), 'quantity'=>$quantity, 'updated_at'=>current_time('mysql')),
            array('id'=>$row_id),
            array('%s','%s','%d','%s'),
            array('%d')
        );
    }

    $new_name = sanitize_text_field(wp_unslash($_POST['new_name'] ?? ''));
    $new_quantity = isset($_POST['new_quantity']) ? intval(wp_unslash($_POST['new_quantity'])) : 0;
    if ($new_name !== '') bkp_inventory_upsert_response($inventory_id, $new_name, $new_quantity, get_current_user_id(), $season);

    bkp_admin_set_notice('success', 'De inventarisatieresultaten zijn opgeslagen.');
    wp_safe_redirect(bkp_inventory_results_url($inventory_id));
    exit;
}
add_action('admin_init', 'bkp_inventory_admin_handle_results', 14);

function bkp_inventory_admin_results_page() {
    if (!current_user_can('edit_posts')) return;
    $inventory_id = absint($_GET['inventory_id'] ?? 0);
    $inventory = get_post($inventory_id);
    if (!$inventory || $inventory->post_type !== 'bkp_inventory') {
        echo '<div class="wrap"><h1>Inventarisatie niet gevonden</h1><p><a class="button" href="'.esc_url(admin_url('admin.php?page=bkp-inventories')).'">Terug naar inventarisaties</a></p></div>';
        return;
    }
    $season = bkp_inventory_current_season();
    $rows = bkp_inventory_response_rows($inventory_id, $season);
    $stats = bkp_inventory_response_stats($inventory_id, $season);
    echo '<div class="wrap bkp-admin-wrap"><h1>Resultaten: '.esc_html($inventory->post_title).'</h1>';
    bkp_admin_show_notice();
    echo '<p class="bkp-admin-lead">Reacties voor seizoen <strong>'.esc_html($season).'</strong>. Dezelfde naam opnieuw insturen werkt het bestaande aantal bij.</p>';
    echo '<p><a class="button" href="'.esc_url(admin_url('admin.php?page=bkp-inventories')).'">Terug naar inventarisaties</a> <a class="button button-primary" href="'.esc_url(bkp_inventory_export_url($inventory_id)).'">Exporteren naar Excel</a></p>';
    if ($rows) {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="display:inline-block" onsubmit="return confirm(\'Weet je zeker dat je alle '.count($rows).' reacties van seizoen '.esc_js($season).' wilt verwijderen? Dit kan niet ongedaan worden gemaakt.\');">';
        wp_nonce_field('bkp_inventory_clear_' . $inventory_id);
        echo '<input type="hidden" name="action" value="bkp_inventory_clear"><input type="hidden" name="inventory_id" value="'.esc_attr($inventory_id).'">';
        submit_button('Inventarisatie leeg gooien (dit seizoen)', 'delete', 'submit', false);
        echo '</form><p class="description">Hiermee verdwijnen alle namen en aantallen van seizoen '.esc_html($season).'. Eerdere seizoenen blijven bewaard.</p>';
    }
    echo '<div class="bkp-admin-cards bkp-inventory-result-cards"><div class="bkp-admin-card"><strong>'.esc_html(number_format_i18n($stats['total'])).'</strong><span>Totaal aantal</span></div><div class="bkp-admin-card"><strong>'.esc_html(number_format_i18n($stats['count'])).'</strong><span>Aantal namen</span></div><div class="bkp-admin-card"><strong>'.esc_html(bkp_inventory_status_label($inventory)).'</strong><span>Reactiestatus</span></div></div>';

    echo '<form method="post" class="bkp-grid-form">';
    wp_nonce_field('bkp_inventory_results_' . $inventory_id);
    echo '<input type="hidden" name="bkp_inventory_admin_action" value="save_results"><input type="hidden" name="inventory_id" value="'.esc_attr($inventory_id).'">';
    echo '<section class="bkp-admin-panel"><h2>Reactie toevoegen</h2><div class="bkp-inventory-quick-add"><label>Naam<input type="text" name="new_name" placeholder="Voor- en achternaam"></label><label>Aantal<input type="number" min="0" max="100000" step="1" name="new_quantity" value="1"></label></div></section>';
    echo '<div class="bkp-grid-scroll"><table class="widefat striped bkp-edit-grid"><thead><tr><th>Naam</th><th>Aantal</th><th>E-mail</th><th>Ingediend</th><th>Bijgewerkt</th><th>Account</th><th>Verwijderen</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $user = $row->user_id ? get_userdata((int) $row->user_id) : null;
        echo '<tr><td><input type="text" name="rows['.esc_attr($row->id).'][name]" value="'.esc_attr($row->name).'" required></td><td><input type="number" min="0" max="100000" step="1" name="rows['.esc_attr($row->id).'][quantity]" value="'.esc_attr($row->quantity).'" required></td><td>'.esc_html($row->email !== '' ? $row->email : '—').'</td><td>'.esc_html(mysql2date('d-m-Y H:i', $row->created_at)).'</td><td>'.esc_html(mysql2date('d-m-Y H:i', $row->updated_at)).'</td><td>'.esc_html($user ? $user->display_name : 'Geen persoonlijk account').'</td><td><label><input type="checkbox" name="rows['.esc_attr($row->id).'][delete]" value="1"> verwijderen</label></td></tr>';
    }
    if (!$rows) echo '<tr><td colspan="7">Er zijn voor dit seizoen nog geen reacties.</td></tr>';
    echo '</tbody></table></div><div class="bkp-save-bar"><span>Wijzigingen worden pas toegepast na opslaan.</span><button type="submit" class="button button-primary">Resultaten opslaan</button></div></form></div>';
}

function bkp_inventory_xlsx_col($number) {
    $letters = '';
    while ($number > 0) {
        $number--;
        $letters = chr(65 + ($number % 26)) . $letters;
        $number = intdiv($number, 26);
    }
    return $letters;
}

function bkp_inventory_xlsx_escape($value) {
    return htmlspecialchars((string) $value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
}

function bkp_inventory_xlsx_sheet($rows) {
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
    foreach (array_values($rows) as $r_index=>$row) {
        $row_number = $r_index + 1;
        $xml .= '<row r="'.$row_number.'">';
        foreach (array_values($row) as $c_index=>$value) {
            $ref = bkp_inventory_xlsx_col($c_index + 1) . $row_number;
            if (is_int($value) || is_float($value)) {
                $xml .= '<c r="'.$ref.'" t="n"><v>'.bkp_inventory_xlsx_escape($value).'</v></c>';
            } else {
                $xml .= '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.bkp_inventory_xlsx_escape($value).'</t></is></c>';
            }
        }
        $xml .= '</row>';
    }
    return $xml . '</sheetData></worksheet>';
}

function bkp_inventory_export_handler() {
    $inventory_id = absint($_GET['inventory_id'] ?? 0);
    if (!current_user_can('edit_posts') && !bkp_user_can_frontend_edit('inventories')) wp_die('Geen toegang.');
    check_admin_referer('bkp_inventory_export_' . $inventory_id);
    $inventory = get_post($inventory_id);
    if (!$inventory || $inventory->post_type !== 'bkp_inventory') wp_die('Inventarisatie niet gevonden.');

    $season = bkp_inventory_current_season();
    $responses = bkp_inventory_response_rows($inventory_id, $season);
    $stats = bkp_inventory_response_stats($inventory_id, $season);
    $rows = array(
        array('Inventarisatie', $inventory->post_title),
        array('Seizoen', $season),
        array('Totaal aantal', $stats['total']),
        array('Aantal namen', $stats['count']),
        array(),
        array('Naam', 'Aantal', 'E-mail', 'Ingediend', 'Bijgewerkt', 'Account'),
    );
    foreach ($responses as $response) {
        $user = $response->user_id ? get_userdata((int) $response->user_id) : null;
        $rows[] = array(
            $response->name,
            (int) $response->quantity,
            (string) $response->email,
            mysql2date('d-m-Y H:i', $response->created_at),
            mysql2date('d-m-Y H:i', $response->updated_at),
            $user ? $user->display_name : 'Geen persoonlijk account',
        );
    }

    $base = sanitize_file_name($inventory->post_title . '-' . $season);
    if (class_exists('ZipArchive')) {
        $tmp = wp_tempnam($base . '.xlsx');
        $zip = new ZipArchive();
        if ($tmp && $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
            $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Inventarisatie" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
            $zip->addFromString('xl/worksheets/sheet1.xml', bkp_inventory_xlsx_sheet($rows));
            $zip->close();
            nocache_headers();
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="inventarisatie-' . $base . '.xlsx"');
            header('Content-Length: ' . filesize($tmp));
            while (ob_get_level()) ob_end_clean();
            readfile($tmp);
            @unlink($tmp);
            exit;
        }
    }

    nocache_headers();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="inventarisatie-' . $base . '.csv"');
    while (ob_get_level()) ob_end_clean();
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    foreach ($rows as $row) bkp_csv_row($out, $row);
    fclose($out);
    exit;
}
add_action('admin_post_bkp_inventory_export', 'bkp_inventory_export_handler');

function bkp_inventory_frontend_response_list($inventory_id) {
    if (!is_user_logged_in()) return;
    $responses = bkp_inventory_response_rows($inventory_id);
    $stats = bkp_inventory_response_stats($inventory_id);
    echo '<section class="bkp-inventory-participants" aria-label="Ingeschreven namen">';
    echo '<div class="bkp-inventory-participants-head"><div><strong>Wie gaan mee?</strong><span>'.esc_html(number_format_i18n($stats['count'])).' inschrijving(en)</span></div><b>'.esc_html(number_format_i18n($stats['total'])).' totaal</b></div>';
    if (!$responses) {
        echo '<p class="bkp-inventory-no-participants">Er zijn nog geen namen aangemeld.</p>';
    } else {
        echo '<ul class="bkp-inventory-participant-list">';
        foreach ($responses as $response) {
            echo '<li><span>'.esc_html($response->name).'</span><strong>'.esc_html(number_format_i18n((int) $response->quantity)).'</strong></li>';
        }
        echo '</ul>';
    }
    echo '<p class="bkp-inventory-privacy-note">Deze lijst is alleen zichtbaar voor leden die met een persoonlijk account zijn ingelogd.</p>';
    echo '</section>';
}

function bkp_inventory_front_notice($inventory_id) {
    if (absint($_GET['inventory_id'] ?? 0) !== absint($inventory_id)) return;
    $notice = sanitize_key(wp_unslash($_GET['bkp_inventory_notice'] ?? ''));
    $notice_token = isset($_GET['bkp_inventory_token']) ? sanitize_text_field(wp_unslash($_GET['bkp_inventory_token'])) : '';
    $via_public_link = $notice_token !== '' && bkp_inventory_public_token_valid($notice_token);
    $messages = array(
        'saved' => array('success', $via_public_link
            ? 'Bedankt. Je antwoord is opgeslagen. Je ontvangt een bevestiging per e-mail met een link om het later te wijzigen.'
            : 'Bedankt. Je antwoord is opgeslagen. Dezelfde naam opnieuw insturen past het aantal aan.'),
        'closed' => array('error', 'Deze inventarisatie is gesloten.'),
        'rate' => array('error', 'Er zijn te veel antwoorden kort na elkaar verstuurd. Probeer het over enkele minuten opnieuw.'),
        'email' => array('error', 'Vul een geldig e-mailadres in.'),
        'error' => array('error', 'Het antwoord kon niet worden opgeslagen. Controleer de naam en het aantal.'),
    );
    if (empty($messages[$notice])) return;
    echo '<div class="bkp-inventory-notice is-'.esc_attr($messages[$notice][0]).'">'.esc_html($messages[$notice][1]).'</div>';
}

function bkp_render_inventory_frontend($inventories, $public_token = '') {
    $show_manage = $public_token === '' && (current_user_can('edit_posts') || bkp_user_can_frontend_edit('inventories'));
    if ($show_manage) {
        $public_url = bkp_inventory_public_url();
        echo '<div class="bkp-inventory-share">';
        if ($public_url !== '') {
            echo '<div class="bkp-inventory-share-row" data-bkp-copy-wrap><label for="bkp-inventory-share-url">Deelbare inschrijflink (zonder account of wachtwoord)</label><div class="bkp-inventory-share-controls"><input id="bkp-inventory-share-url" class="bkp-field bkp-copy-input" type="text" readonly value="'.esc_attr($public_url).'" data-bkp-copy-source onclick="this.select()"><button type="button" class="bkp-btn bkp-btn--light" data-bkp-copy-link>Kopiëren</button></div></div>';
        } elseif (current_user_can('manage_options')) {
            echo '<p class="bkp-inventory-share-hint">Nog geen openbare inschrijflink ingesteld. Maak er een aan via <a href="'.esc_url(admin_url('admin.php?page=bkp-settings')).'">Instellingen</a>.</p>';
        }
        echo '</div>';
    }
    $inventories = bkp_inventory_sorted_for_display($inventories);
    if (!$inventories) {
        echo '<div class="bkp-empty">Er zijn nog geen inventarisaties aangemaakt.</div>';
        return;
    }

    // Een link "naar dit item" toont alleen die ene inventarisatie, met een
    // link terug naar het overzicht van alle inventarisaties.
    $focused_only = false;
    if ($public_token !== '') {
        $focus_id = absint($_GET['bkp_inventory_focus'] ?? 0);
        if ($focus_id) {
            $focused = array_values(array_filter($inventories, function($inv) use ($focus_id) {
                return (int) $inv->ID === $focus_id;
            }));
            if ($focused) {
                $inventories = $focused;
                $focused_only = true;
                $all_url = bkp_inventory_public_url();
                if ($all_url !== '') {
                    echo '<p class="bkp-inventory-focus-hint"><a href="'.esc_url($all_url).'">&larr; Bekijk alle inventarisaties</a></p>';
                }
            }
        }
    }

    echo '<div class="bkp-inventory-grid'.($focused_only ? ' bkp-inventory-grid--focused' : '').'">';
    foreach ($inventories as $inventory) {
        $due = (string) get_post_meta($inventory->ID, '_bkp_due_date', true);
        $period = trim((string) get_post_meta($inventory->ID, '_bkp_period', true));
        $responsible = trim((string) get_post_meta($inventory->ID, '_bkp_responsible', true));
        $notes = trim((string) get_post_meta($inventory->ID, '_bkp_notes', true));
        $open = bkp_inventory_is_open($inventory);
        $user = wp_get_current_user();
        $default_name = is_user_logged_in() ? $user->display_name : '';
        $existing = $default_name !== '' ? bkp_inventory_existing_response_for_name($inventory->ID, $default_name) : null;
        $default_email = (is_user_logged_in() && $user->user_email) ? $user->user_email : '';
        $editing_response = false;
        if ($public_token !== '') {
            $edit_inventory_id = absint($_GET['bkp_inventory_edit'] ?? 0);
            $edit_token_param = isset($_GET['bkp_inventory_edit_token']) ? sanitize_text_field(wp_unslash($_GET['bkp_inventory_edit_token'])) : '';
            if ($edit_inventory_id === (int) $inventory->ID && $edit_token_param !== '') {
                $edit_row = bkp_inventory_response_by_edit_token($inventory->ID, $edit_token_param);
                if ($edit_row) {
                    $existing = $edit_row;
                    $default_name = $edit_row->name;
                    $default_email = $edit_row->email;
                    $editing_response = true;
                }
            }
        }
        echo '<article class="bkp-card bkp-inventory-card" id="inventory-'.esc_attr($inventory->ID).'">';
        echo '<div class="bkp-inventory-card-head"><div><h3>'.esc_html($inventory->post_title).'</h3></div><span class="bkp-badge '.($open?'bkp-badge--yes':'bkp-badge--open').'">'.esc_html(bkp_inventory_status_label($inventory)).'</span></div>';
        if ($show_manage) {
            echo '<div class="bkp-inventory-manage">';
            if ($public_url !== '') {
                $item_share_url = add_query_arg('bkp_inventory_focus', $inventory->ID, $public_url);
                echo '<span class="bkp-inventory-item-share" data-bkp-copy-wrap><input class="bkp-copy-input bkp-inventory-item-share-input" type="text" readonly tabindex="-1" aria-label="Deelbare link voor '.esc_attr($inventory->post_title).'" value="'.esc_attr($item_share_url).'" data-bkp-copy-source><button type="button" class="bkp-btn bkp-btn--light" data-bkp-copy-link>Link naar dit item</button></span>';
            }
            echo '<a class="bkp-btn bkp-btn--light bkp-inventory-export" href="'.esc_url(bkp_inventory_export_url($inventory->ID)).'">Exporteren naar Excel</a>';
            echo '</div>';
        }
        echo '<dl class="bkp-inventory-meta">';
        if ($period !== '') echo '<div><dt>Periode</dt><dd>'.esc_html($period).'</dd></div>';
        echo '<div><dt>Sluitdatum</dt><dd>'.esc_html($due !== '' ? bkp_format_date($due) : 'Niet ingevuld').'</dd></div>';
        if ($responsible !== '') echo '<div><dt>Verantwoordelijke</dt><dd>'.esc_html($responsible).'</dd></div>';
        echo '</dl>';
        if ($notes !== '') echo '<p>'.nl2br(esc_html($notes)).'</p>';
        bkp_inventory_front_notice($inventory->ID);
        if ($open) {
            echo '<form class="bkp-inventory-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
            echo '<input type="hidden" name="action" value="bkp_inventory_submit"><input type="hidden" name="inventory_id" value="'.esc_attr($inventory->ID).'">';
            wp_nonce_field('bkp_inventory_submit_' . $inventory->ID, 'bkp_inventory_nonce');
            if ($public_token !== '') echo '<input type="hidden" name="bkp_inventory_token" value="'.esc_attr($public_token).'">';
            if ($focused_only) echo '<input type="hidden" name="bkp_inventory_focus" value="'.esc_attr($inventory->ID).'">';
            if ($editing_response) echo '<p class="bkp-inventory-edit-hint">Je past hiermee je eerdere inschrijving aan.</p>';
            echo '<div class="bkp-inventory-fields"><label><span>Naam</span><input class="bkp-field" type="text" name="name" maxlength="120" value="'.esc_attr($default_name).'" required autocomplete="name"></label><label><span>Aantal</span><input class="bkp-field" type="number" name="quantity" min="0" max="100000" step="1" value="'.esc_attr($existing ? $existing->quantity : 1).'" required inputmode="numeric"></label></div>';
            if ($public_token !== '') {
                echo '<label class="bkp-inventory-email-field"><span>E-mailadres</span><input class="bkp-field" type="email" name="email" maxlength="190" value="'.esc_attr($default_email).'" required autocomplete="email"></label>';
                echo '<small class="bkp-inventory-email-hint">Je ontvangt een bevestiging per e-mail met een link om je inschrijving later nog te wijzigen.</small>';
            }
            echo '<label class="bkp-honeypot" aria-hidden="true">Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>';
            echo '<div class="bkp-inventory-submit"><button class="bkp-btn" type="submit">Antwoord opslaan</button><small>Gebruik dezelfde naam opnieuw om het aantal aan te passen.</small></div></form>';
        } else {
            echo '<div class="bkp-inventory-closed">Deze inventarisatie neemt momenteel geen reacties aan.</div>';
        }
        bkp_inventory_frontend_response_list($inventory->ID);
        echo '</article>';
    }
    echo '</div>';
}

function bkp_inventory_delete_responses_with_inventory($post_id) {
    if (get_post_type($post_id) !== 'bkp_inventory') return;
    global $wpdb;
    $wpdb->delete(bkp_inventory_response_table(), array('inventory_id'=>absint($post_id)), array('%d'));
}
add_action('before_delete_post', 'bkp_inventory_delete_responses_with_inventory');
