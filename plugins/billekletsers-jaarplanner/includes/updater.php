<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Lichte, zelfgebouwde updatecontrole op de publieke GitHub-releases van
 * bobberkhout/billekletsers-jaarplanner. Er wordt nooit iets automatisch op
 * de achtergrond geïnstalleerd: dit zorgt alleen dat de gewone WordPress-
 * schermen (Plugins, Updates) een "Update beschikbaar" tonen zodra er een
 * nieuwere release staat. De daadwerkelijke update gebeurt pas zodra er
 * bewust op "Nu bijwerken" wordt geklikt, precies zoals bij elke andere
 * plugin. De repository bevat de hele wp-content-map van de site; deze code
 * kijkt daarom expliciet naar een bijgevoegd releasebestand waarvan de
 * bestandsnaam "billekletsers-jaarplanner" bevat, en negeert al het andere.
 */

if (!defined('BKP_UPDATER_REPO')) define('BKP_UPDATER_REPO', 'bobberkhout/billekletsers-jaarplanner');
if (!defined('BKP_UPDATER_CACHE_KEY')) define('BKP_UPDATER_CACHE_KEY', 'bkp_github_release_cache');
if (!defined('BKP_UPDATER_CACHE_TTL')) define('BKP_UPDATER_CACHE_TTL', 12 * HOUR_IN_SECONDS);

function bkp_updater_plugin_basename() {
    return plugin_basename(BKP_CORE_FILE);
}

/** Haalt de nieuwste release op (met caching), of een lege array als dat niet lukt. */
function bkp_updater_fetch_latest_release() {
    $cached = get_transient(BKP_UPDATER_CACHE_KEY);
    if (is_array($cached)) return $cached;

    $response = wp_remote_get('https://api.github.com/repos/' . BKP_UPDATER_REPO . '/releases/latest', array(
        'timeout' => 10,
        'headers' => array(
            'Accept' => 'application/vnd.github+json',
            'User-Agent' => 'Billekletsers-Jaarplanner-Updater',
        ),
    ));
    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
        set_transient(BKP_UPDATER_CACHE_KEY, array(), HOUR_IN_SECONDS);
        return array();
    }

    $data = json_decode((string) wp_remote_retrieve_body($response), true);
    if (!is_array($data) || empty($data['tag_name'])) {
        set_transient(BKP_UPDATER_CACHE_KEY, array(), HOUR_IN_SECONDS);
        return array();
    }

    $download_url = '';
    foreach ((array) ($data['assets'] ?? array()) as $asset) {
        $name = (string) ($asset['name'] ?? '');
        if (stripos($name, 'billekletsers-jaarplanner') !== false && strtolower(substr($name, -4)) === '.zip') {
            $download_url = (string) ($asset['browser_download_url'] ?? '');
            break;
        }
    }

    // Versie bij voorkeur uit de bestandsnaam van het releasebestand zelf
    // halen (bijv. billekletsers-jaarplanner-1.7.0.zip); dat blijft kloppen
    // ook als een release in deze repo ooit over iets anders dan deze plugin
    // gaat. Alleen als dat niet lukt, valt het terug op de releasetag.
    $version = '';
    if ($download_url !== '' && preg_match('/(\d+\.\d+\.\d+)/', basename($download_url), $m)) {
        $version = $m[1];
    } else {
        $version = ltrim((string) $data['tag_name'], 'vV');
    }

    $result = array(
        'version' => $version,
        'download_url' => $download_url,
        'notes' => (string) ($data['body'] ?? ''),
        'url' => (string) ($data['html_url'] ?? ('https://github.com/' . BKP_UPDATER_REPO . '/releases')),
    );
    set_transient(BKP_UPDATER_CACHE_KEY, $result, BKP_UPDATER_CACHE_TTL);
    return $result;
}

function bkp_updater_check($transient) {
    if (!is_object($transient)) $transient = new stdClass();
    if (empty($transient->checked)) return $transient;

    $plugin_file = bkp_updater_plugin_basename();
    $release = bkp_updater_fetch_latest_release();
    if (empty($release['version']) || empty($release['download_url'])) return $transient;

    $installed = isset($transient->checked[$plugin_file]) ? (string) $transient->checked[$plugin_file] : BKP_CORE_VERSION;

    if (version_compare($release['version'], $installed, '>')) {
        $item = new stdClass();
        $item->id = BKP_UPDATER_REPO;
        $item->slug = dirname($plugin_file);
        $item->plugin = $plugin_file;
        $item->new_version = $release['version'];
        $item->url = $release['url'];
        $item->package = $release['download_url'];
        $item->tested = get_bloginfo('version');
        if (!isset($transient->response) || !is_array($transient->response)) $transient->response = array();
        $transient->response[$plugin_file] = $item;
        if (isset($transient->no_update[$plugin_file])) unset($transient->no_update[$plugin_file]);
    } else {
        if (isset($transient->response[$plugin_file])) unset($transient->response[$plugin_file]);
    }
    return $transient;
}
add_filter('pre_set_site_transient_update_plugins', 'bkp_updater_check');

/** Vult de "Bekijk details"-popup in het Updates-scherm met de releasetekst van GitHub. */
function bkp_updater_plugin_info($result, $action, $args) {
    if ($action !== 'plugin_information') return $result;
    $expected_slug = dirname(bkp_updater_plugin_basename());
    if (empty($args->slug) || $args->slug !== $expected_slug) return $result;

    $release = bkp_updater_fetch_latest_release();
    if (empty($release['version'])) return $result;

    $info = new stdClass();
    $info->name = 'Billekletsers Jaarplanner';
    $info->slug = $expected_slug;
    $info->version = $release['version'];
    $info->author = 'C.V. De Billekletsers';
    $info->homepage = $release['url'];
    $info->sections = array(
        'description' => 'Centrale functionaliteit voor de interne jaarplanning, taken, commissies, documenten, frontend bewerken en seizoenswissels.',
        'changelog' => $release['notes'] !== '' ? wpautop(esc_html($release['notes'])) : '<p>Geen releaseopmerkingen beschikbaar.</p>',
    );
    $info->download_link = $release['download_url'];
    return $info;
}
add_filter('plugins_api', 'bkp_updater_plugin_info', 10, 3);

/**
 * De releasezip van GitHub bevat bovenaan één map. Zolang die map niet
 * precies "billekletsers-jaarplanner" heet (bijv. als er ooit een
 * versienummer in de mapnaam zit), wordt hij hier recht gezet zodat
 * WordPress de update op de juiste plek terugzet.
 */
function bkp_updater_fix_folder_name($source, $remote_source, $upgrader, $args) {
    global $wp_filesystem;
    if (empty($args['plugin']) || $args['plugin'] !== bkp_updater_plugin_basename()) return $source;
    if (!$wp_filesystem) return $source;

    $expected_slug = dirname(bkp_updater_plugin_basename());
    $desired = trailingslashit($remote_source) . $expected_slug . '/';
    if (trailingslashit($source) === $desired) return $source;
    if (!$wp_filesystem->exists($source)) return $source;
    if ($wp_filesystem->move($source, $desired, true)) return $desired;
    return $source;
}
add_filter('upgrader_source_selection', 'bkp_updater_fix_folder_name', 10, 4);

/** Wist de cache zodat de eerstvolgende paginalaad direct een verse check bij GitHub doet. */
function bkp_updater_force_check() {
    if (!isset($_GET['bkp_force_update_check'])) return;
    if (!current_user_can('update_plugins')) return;
    check_admin_referer('bkp_force_update_check');
    delete_transient(BKP_UPDATER_CACHE_KEY);
    delete_site_transient('update_plugins');
    bkp_admin_set_notice('success', 'Er wordt nu direct opnieuw bij GitHub gecontroleerd. Ververs zo nodig de Updates-pagina.');
    wp_safe_redirect(remove_query_arg(array('bkp_force_update_check', '_wpnonce'), wp_get_referer() ?: admin_url('plugins.php')));
    exit;
}
add_action('admin_init', 'bkp_updater_force_check');

function bkp_updater_force_check_url() {
    return wp_nonce_url(add_query_arg('bkp_force_update_check', '1', admin_url('plugins.php')), 'bkp_force_update_check');
}
