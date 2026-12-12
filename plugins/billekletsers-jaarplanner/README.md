# Billekletsers Jaarplanner 1.8.6

Bugfix: het veld "Agenda-item" bij inventarisaties (voor de koppeling met de openbare website, zie 1.8.5) stond alleen op het losse, niet-gebruikte bewerkscherm van WordPress zelf en was daardoor nergens te zien. De kolom "Agenda-item" staat nu ook in het echte inventarisatiescherm: zowel bij Jaarplanner → Inventarisaties in het beheerdermenu als in het frontend-bewerkscherm voor leden met bewerkrechten.

# Billekletsers Jaarplanner 1.8.5

Twee nieuwe mogelijkheden bij inventarisaties:

- **Leeg gooien**: op de resultatenpagina van een inventarisatie (Resultaten bekijken) staat nu de knop "Inventarisatie leeg gooien (dit seizoen)". Daarmee verwijder je in één keer alle naam/aantal-reacties van het huidige seizoen, zodat iedereen opnieuw kan inschrijven. Er wordt om bevestiging gevraagd, eerdere seizoenen blijven bewaard, en eventuele "wijzigen"-links uit eerder verstuurde bevestigingsmails werken daarna niet meer (de reacties waar ze naar verwezen bestaan niet meer).
- **Koppelen aan een agenda-item**: bij een inventarisatie kun je nu, net als bij een project, een agenda-item uit de jaarplanning kiezen om aan te koppelen. Staat dat agenda-item ook op de openbare website (het bestaande vinkje "Openbare website" bij het agenda-item) én staat de inventarisatie open voor reacties, dan geeft het bestaande openbare REST-endpoint (`billekletsers/v1/activiteiten`) er automatisch een `signup_url` bij mee. De openbare website (cvdebillekletsers.nl) kan die gebruiken om bij die activiteit een inschrijflink te tonen, zodat ook niet-leden zich daar kunnen inschrijven. Zonder koppeling, zonder openbare activiteit of wanneer de inventarisatie gesloten is, blijft dat veld gewoon leeg.

# Billekletsers Jaarplanner 1.8.4

Bugfix: de "wijzigen"-link in de bevestigingsmail miste de verwijzing naar dat ene item, waardoor je bij het klikken alsnog alle inventarisaties te zien kreeg in plaats van alleen die ene om te wijzigen. De link bevat nu ook het item, net als de "Link naar dit item"-knop en de redirect na het opslaan.

# Billekletsers Jaarplanner 1.8.3

Bugfix: na het opslaan van een antwoord op de "1 item"-weergave (via "Link naar dit item") viel je terug op de pagina met alle inventarisaties, in plaats van op dezelfde ene inventarisatie te blijven staan met de bevestigingsmelding. De gekozen inventarisatie wordt nu meegestuurd bij het opslaan, zodat je na het insturen gewoon de melding "Je antwoord is opgeslagen. Je ontvangt een bevestiging per e-mail..." op datzelfde item ziet.

# Billekletsers Jaarplanner 1.8.2

Verbeteringen aan de losse inventarisatiepagina (de publieke inschrijflink), naar aanleiding van de weergave bij één opengeklikte inventarisatie ("Link naar dit item"):

- de kaart van de geopende inventarisatie vult nu de volledige breedte van de linkerkolom; eerder bleef er een grote lege ruimte staan tussen die kaart en "Komende activiteiten" rechts, doordat de kaart nog in een rooster met twee kolommen stond terwijl er maar één item te zien was;
- in die weergave staat nu ook een blokje "Open inventarisaties" boven "Komende activiteiten", met links naar de andere nog open inventarisaties.

# Billekletsers Jaarplanner 1.8.1

Bugfix: de losse inventarisatiepagina (de publieke inschrijflink) laadde `assets/css/frontend.css` zonder versienummer in de URL, buiten het normale WordPress-enqueue-systeem om. Daardoor kon een browser (of serverside caching) na een update de oude opmaak blijven tonen voor die ene pagina — bijvoorbeeld "Komende activiteiten" dat onder de inventarisatie bleef staan in plaats van ernaast, ook na bijwerken. De stylesheet-link krijgt nu `?ver=` met het plugin-versienummer mee, zoals de rest van de app al deed.

# Billekletsers Jaarplanner 1.8.0

Deze versie maakt het beginscherm van de jaarplanner-app eenvoudiger voor leden zonder beheerrechten en verbergt de module **Projecten**, die niet meer werd gebruikt.

- de navigatietab "Projecten" en het volledige projectenoverzicht ("Centrale kapstok") zijn verwijderd uit het ledenmenu;
- de hero-tegel en overzichtskaart voor "projecten" zijn verwijderd; de kaart "Projectstatus" in het overzicht is vervangen door "Bestuur & contact";
- projectnaam-badges/kolommen zijn verwijderd bij: Vooruitblik, Jaarplanning (agenda), Projectplanning, To-do, Acties & besluiten, Documenten en Inventarisaties;
- het projectfilter bij "Mijn verantwoordelijkheden" en de groepering per project zijn verwijderd; verantwoordelijkheden worden nu per termijn getoond zonder sub-groepering;
- dit is uitsluitend een wijziging aan het frontend-ledenscherm: de onderliggende projectgegevens, het beheerscherm voor projecten en de koppeling met andere onderdelen blijven volledig intact en kunnen zo nodig teruggezet worden;
- daarnaast toont het bewerkscherm van een geopende inventarisatie nu automatisch een kant-en-klaar e-mailconcept (onderwerp + bericht met inschrijflink) om te kopiëren en zelf te versturen, bijvoorbeeld via MailerLite.

# Billekletsers Jaarplanner 1.5.4

Deze versie breidt **Nieuw seizoen klaarzetten** uit met een veilige status-reset voor alle onderdelen die als afgerond zijn gemarkeerd. De reset gebeurt uitsluitend tijdens een bevestigde seizoenswissel en staat in het controlescherm standaard aangevinkt.

- terugkerende projecten: `Afgerond` → `Voorbereiding`;
- projectplanning: `Afgerond` → `Nog in te plannen`;
- inventarisaties: `Afgerond` → `Voorbereiding` (en blijven bij de seizoenswissel gesloten totdat ze weer worden geopend);
- to-do: `Afgerond` → `Open`;
- acties & besluiten: `Afgerond` → `Open`;
- legacy-termen zoals `Af`, `Gereed`, `Klaar`, `Done` en `Voltooid` worden eveneens als afgerond herkend;
- `Geannuleerd` en `Gearchiveerd` worden bewust niet opnieuw geopend;
- activiteiten worden niet aangepast, omdat `Vastgesteld` geen afgerond-status is.

De automatische seizoensback-up bewaart vanaf deze versie ook `_bkp_task_status` en `_bkp_done`, zodat herstel de oude statussen exact terugzet. Installatie/activatie van de plugin wijzigt geen bestaande planningdata.

# Billekletsers Jaarplanner 1.5.1

Deze versie herstelt de mobiele styling naar de weergave van 1.4.3. Geen datawijzigingen.

# Billekletsers Jaarplanner 1.4.3

Centrale WordPress-plugin voor de interne jaarplanning van C.V. De Billekletsers.

Getest op PHP-syntaxis voor de opgegeven omgeving WordPress 7.0.2 en PHP 8.3. De plugin vereist minimaal WordPress 6.4 en PHP 7.4.

## Belangrijk: geen automatische dataverwerking

Deze update:

- importeert geen Excelbestand;
- maakt geen projecten of projectkoppelingen automatisch aan;
- wijzigt geen bestaande planningregels, datums, namen of verantwoordelijken bij installatie;
- verwijdert het oude veld `Hoofdonderwerp` niet;
- past gegevens alleen aan nadat een bevoegde gebruiker zelf opslaat of een gecontroleerde seizoenswissel bevestigt.

## Projecten als centrale kapstok

Nieuw posttype `bkp_project` met per project:

- projectnaam;
- seizoen;
- status;
- start- en einddatum;
- projectleider/verantwoordelijke;
- meerdere gekoppelde WordPress-gebruikers;
- terugkerend project ja/nee;
- omschrijving.

Aan de volgende onderdelen kan een project worden gekoppeld:

- activiteiten in de jaarplanning;
- projectplanningstaken;
- inventarisaties;
- to-do's;
- acties en besluiten;
- documenten.

De koppeling wordt opgeslagen in `_bkp_project_id`. Bestaande gegevens zonder koppeling blijven volledig bruikbaar en worden als **Niet gekoppeld** getoond.

## Frontend

Nieuw hoofdonderdeel **Projecten** met per project:

- voortgangspercentage;
- aantal open en verlopen werkonderdelen;
- status, looptijd, projectleider en projectleden;
- gekoppelde activiteiten, projectplanning, to-do's, inventarisaties, acties en documenten.

Op het overzicht staan projectaantallen en een compact projectstatusoverzicht. In tabellen en kaarten wordt de projectnaam zichtbaar. **Mijn verantwoordelijkheden** groepeert de persoonlijke taken per project.

## Backend en frontend bewerken

Onder **Jaarplanner → Projecten** kunnen projecten via dezelfde snelle gridwerkwijze worden beheerd. Alle relevante grids en frontend-editors hebben een projectkeuze gekregen.

Een project waaraan nog onderdelen of documenten gekoppeld zijn, wordt niet stilzwijgend verwijderd. Koppel die onderdelen eerst om.

Bewerkrechten voor Projecten zijn afzonderlijk toe te kennen onder **Jaarplanner → Gebruikers & rechten**.

## Gecontroleerde koppelassistent

Onder Projecten staat een koppelassistent voor bestaande to-do's met het oude veld **Hoofdonderwerp**.

- Er gebeurt niets zonder selectie en bevestiging.
- Per oud hoofdonderwerp kan een bestaand project worden gekozen of een nieuw project worden aangemaakt.
- Alleen nog ongekoppelde to-do's worden gekoppeld.
- Het oude hoofdonderwerp blijft als naslag bewaard.

Activiteiten, projectplanning, inventarisaties, acties en documenten worden bewust niet automatisch gekoppeld; die koppeling wordt door jullie zelf gecontroleerd ingevuld.

## Nieuw seizoen

Bij **Nieuw seizoen klaarzetten** kunnen terugkerende projecten worden meegenomen:

- projectkoppelingen, projectleider en projectleden blijven behouden;
- alleen projecten met **Terugkerend** aangevinkt krijgen het nieuwe seizoen;
- start- en einddatum staan als controleerbare regels in het voorstel;
- afgeronde projectstatussen kunnen optioneel worden teruggezet naar **Voorbereiding**;
- seizoensback-ups bevatten ook projectgegevens en de verzendhistorie van e-mail- en pushherinneringen.

## Download

De volledige jaarplanningdownload bevat nu ook:

- de projectenlijst;
- een projectkolom bij alle gekoppelde onderdelen;
- projectkoppelingen van documenten.

## Technische opslag

De bestaande opslag blijft ongewijzigd voor:

- `bkp_event`, `bkp_task`, `bkp_inventory` en `bkp_action`;
- bestaande `bkp_*` opties en metadata;
- documenten in de beveiligde uploadmap;
- inventarisatiereacties en gebruikersrechten.

Nieuw is uitsluitend het posttype `bkp_project` en de optionele metadata `_bkp_project_id` bij gekoppelde onderdelen.

## Versie 1.4.2 – detail vanuit Mijn verantwoordelijkheden

Een gekoppelde gebruiker kan een item in **Mijn verantwoordelijkheden** openen. De detailpagina toont project, onderdeel, verantwoordelijken en algemene notities. De gekoppelde gebruiker kan voor dit ene item de operationele datum/deadline en status bijwerken en voortgangsnotities of notulen toevoegen. Iedere logboekregel krijgt automatisch de naam, datum en tijd van de gebruiker. Dit geeft geen brede bewerkrechten voor de rest van het onderdeel.

Projectplanning heeft nu ook een eigen deadlineveld in de backend- en frontendgrid. Deze deadline wordt meegenomen in de volledige planningdownload en in het voorstel voor een nieuw seizoen. Er wordt geen bestaande data geïmporteerd of automatisch aangepast.


## Statuskeuzes 1.4.2

Statusvelden zijn niet langer vrije tekstvelden. In de WordPress-backend, frontend-editor en het detailscherm van **Mijn verantwoordelijkheden** worden vaste keuzelijsten gebruikt voor Projecten, Projectplanning, Inventarisaties, To-do en Acties & besluiten. Bestaande afwijkende statusteksten blijven als legacy-keuze zichtbaar totdat iemand bewust een standaardstatus kiest. De update wijzigt bij installatie geen bestaande gegevens.


## Mobiele submenu's 1.4.3

Op telefoons openen **Werk & taken**, **Vereniging**, **Account** en **Opties** voortaan als een duidelijke bodemlade boven de volledige pagina. De inhoud wordt tijdelijk buiten de sticky navigatie geplaatst, zodat iPhone Safari, Android Chrome en de geïnstalleerde webapp het menu niet meer kunnen afknippen of onder andere onderdelen tonen. De lade heeft een donkere achtergrondlaag, een eigen sluitknop, ondersteuning voor de terug/escape-interactie en veilige ruimte onderaan voor iPhones.

Deze update wijzigt uitsluitend frontend-CSS en JavaScript. Er wordt geen planningdata geïmporteerd, aangepast, verwijderd of opnieuw opgeslagen.


## 1.5.0 - koppeling openbare website
- Activiteiten hebben een vinkje `Website` / `Op openbare website tonen`.
- Een apart veld `Website tekst` voorkomt dat interne notities openbaar worden.
- Alleen expliciet aangevinkte activiteiten zijn beschikbaar via de read-only REST-koppeling.
- Endpoint: `/wp-json/billekletsers/v1/activiteiten`.
- Er wordt geen bestaande planningdata automatisch gepubliceerd of aangepast.


## 1.5.1
- Herstelt de openbare REST-koppeling voor `/wp-json/billekletsers/v1/activiteiten` en `/status`.
- Alle overige REST-routes van de afgeschermde Jaarplanner blijven zonder toegang een HTTP 401 geven.
- Geen planningdata wordt geimporteerd of gewijzigd.


## Versie 1.5.3 – filters bij Mijn verantwoordelijkheden

**Mijn verantwoordelijkheden** heeft nu filters voor zoeken, project, onderdeel en termijn. De bestaande groepering per project blijft behouden. Project- en groepsaantallen worden tijdens het filteren live bijgewerkt en er is een knop om alle filters te wissen. Deze update wijzigt uitsluitend de weergave en frontend-filtering; bestaande planningdata wordt niet geïmporteerd, aangepast of verwijderd.


## Versie 1.5.4 – vereenvoudigd menu voor algemeen kijkwachtwoord

- Bezoekers die alleen via het algemene kijkwachtwoord binnenkomen zien in de hoofdnavigatie alleen **Overzicht**, **Jaarplanning** en **Vereniging**.
- Onder **Vereniging** blijven Commissies, Documenten en Bestuur & contact beschikbaar.
- Persoonlijk ingelogde WordPress-gebruikers houden Projecten, Mijn verantwoordelijkheden en Werk & taken in het menu.
- Deze wijziging verandert geen planningdata of rechten; het is uitsluitend een vereenvoudiging van de navigatie voor meekijkers.


## Versie 1.5.5 – uitbreidingspunten voor persoonlijke modules

De frontend bevat nu veilige WordPress-hooks voor persoonlijke navigatie-items, extra blokken op het overzicht en extra panelen. Hierdoor kan de losse Billeplein-plugin integreren zonder planningdata te wijzigen of de sociale functionaliteit in de Jaarplanner zelf op te nemen. Zonder uitbreidingsplugin verandert de zichtbare Jaarplanner niet.


## Versie 1.7.1 – e-mailconcept bij een open inventarisatie

- Op de bewerkpagina van een inventarisatie staat, zodra "Open voor reacties" is aangevinkt, nu automatisch een kant-en-klaar **e-mailconcept** (onderwerp + bericht) met de inschrijflink naar die ene inventarisatie. Kopieer het met één knop en verstuur het zelf, bijvoorbeeld via MailerLite. Er wordt niets automatisch verstuurd.

## Versie 1.7.0 – zelf controleren op updates vanaf GitHub

- De plugin kijkt voortaan zelf naar de publieke releases op GitHub (`bobberkhout/billekletsers-jaarplanner`). Staat er een nieuwere versie, dan verschijnt dat gewoon als "Update beschikbaar" bij **Plugins** en **Updates** in wp-admin, precies zoals bij elke andere plugin.
- Er wordt **nooit automatisch** iets geïnstalleerd: de update gebeurt pas zodra er bewust op "Nu bijwerken" wordt geklikt.
- Bij **Jaarplanner → Instellingen** staat een nieuw blokje "Updates" met de huidige versie en een knop "Nu controleren op updates" om direct te verversen, in plaats van te wachten op de automatische controle van WordPress zelf.
- Omdat de GitHub-repository de hele wp-content-map bevat, kijkt deze controle specifiek naar het bijgevoegde releasebestand waarvan de naam "billekletsers-jaarplanner" bevat; andere inhoud van de repository wordt genegeerd.

## Versie 1.6.5 – komende activiteiten als zijbalk

- "Komende activiteiten" staat op een pc/breed scherm nu rechts naast de inventarisaties, als een zijbalk. Op mobiel staat dit blok, net als eerder, gewoon onder de inventarisaties.

## Versie 1.6.4 – meer pagina-gevoel op de openbare inschrijfpagina

- Het inschrijfformulier (vooral bij "Link naar dit item") is **breder** geworden, zodat het minder als een los formuliertje aanvoelt.
- Onderaan de openbare pagina staat nu een blok **"Komende activiteiten"** met de eerstvolgende activiteiten die een beheerder al heeft gemarkeerd als "Openbare website" bij de activiteit — dezelfde markering die ook voor de verenigingswebsite wordt gebruikt. Interne notities, verantwoordelijken en niet-gemarkeerde activiteiten komen hier nooit in te staan.
- Daaronder staat een uitnodiging om **in te loggen** ("Heb je al een persoonlijk account?") met een knop naar de inlogpagina van de jaarplanner, en — als aanmelden open staat — een knop om je te registreren als lid.
- Geen plaatje/afbeelding toegevoegd: in overleg bepaald dat de pagina met bovenstaande al genoeg aankleding heeft.

## Versie 1.6.3 – "Link naar dit item" toont nu echt alleen die inventarisatie

- Fix: de knop **"Link naar dit item"** sprong voorheen alleen naar de juiste inventarisatie, maar liet daarbij nog steeds alle andere inventarisaties op dezelfde pagina zien. Zo'n link toont nu echt alléén die ene inventarisatie.
- Op die pagina staat bovenaan een link **"← Bekijk alle inventarisaties"** om vanaf daar alsnog naar het volledige overzicht te gaan.

## Versie 1.6.2 – verkorte link, link per inventarisatie en vooringevulde e-mail

- De openbare inschrijflink is voortaan een **stuk korter** (bijv. `.../?i=ab12cd34ef` in plaats van een lange, cryptische code). Oude, al gedeelde links met de lange vorm blijven ook gewoon werken.
- Beheerders en gebruikers met frontend-rechten op Inventarisaties zien nu bij **elke losse inventarisatie** een knop "Link naar dit item": een eigen deelbare link die direct naar die specifieke inventarisatie springt, maar vanaf dezelfde pagina blijven ook alle andere inventarisaties gewoon zichtbaar en bereikbaar.
- Wie al **ingelogd** is en het inschrijfformulier via de openbare link opent, ziet voortaan ook automatisch zijn/haar eigen e-mailadres al ingevuld (nog steeds aan te passen).

## Versie 1.6.1 – e-mailbevestiging en wijzigen bij de openbare inschrijflink

- Wie zich inschrijft via de **openbare inschrijflink** van een inventarisatie vult voortaan verplicht een **e-mailadres** in.
- Na het inschrijven ontvangt die persoon automatisch een **bevestigingsmail** met de ingevulde naam en het aantal.
- Die bevestigingsmail bevat een persoonlijke **wijzig-link**: hiermee kan iemand zonder account later terugkomen, zijn eigen inschrijving voorgevuld terugzien en de gegevens aanpassen door het formulier opnieuw te versturen.
- Het e-mailadres is zichtbaar bij **Inventarisatieresultaten** in wp-admin en wordt meegenomen in de Excel-/CSV-export.
- Dit geldt alleen voor inschrijvingen via de openbare link; inschrijven via een persoonlijk account of het algemeen kijkwachtwoord verandert niet.

## Versie 1.6.0 – openbare inschrijflink en export via de frontend voor inventarisaties

- **Exporteren naar Excel** staat nu ook direct bij elke inventarisatie op de frontend, zichtbaar voor wie daar rechten voor heeft (beheerders en gebruikers met frontend-rechten op Inventarisaties). Voorheen kon dit alleen vanuit wp-admin.
- Nieuwe **openbare, wachtwoordloze inschrijflink** voor inventarisaties: via **Jaarplanner → Instellingen** kan een unieke, kopieerbare link worden aangemaakt die een losse pagina opent met uitsluitend de inventarisaties — open inventarisaties bovenaan, daarna op sluitdatum. Deze link werkt voor iedereen die hem heeft, zonder algemeen kijkwachtwoord en zonder persoonlijk account, en geeft verder geen toegang tot de rest van de jaarplanning. De link kan op elk moment opnieuw worden gegenereerd (oude link stopt dan direct) of volledig worden uitgezet.
- Beheerders en gebruikers met frontend-rechten op Inventarisaties zien in het Inventarisaties-tabblad zelf ook een "Kopiëren"-knop met dezelfde link.
- De lijst met inventarisaties toont voortaan overal open inventarisaties bovenaan, zowel in het gewone dashboard als op de openbare link.
- Bestaande inzendingen, koppelingen en rechten blijven ongewijzigd; dit voegt alleen een nieuwe, apart beveiligde toegangsweg toe.
