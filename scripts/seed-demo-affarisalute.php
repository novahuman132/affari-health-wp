<?php
// Local-preview demo content: authors, one post per format, two newsletter issues. Run via `wp eval-file`.
defined('ABSPATH') || exit;
require_once ABSPATH . 'wp-admin/includes/image.php';

$user = function (string $login, string $name, array $meta, string $role = 'author'): int {
    $u = get_user_by('login', $login);
    $id = $u ? $u->ID : wp_insert_user(['user_login' => $login, 'user_pass' => wp_generate_password(), 'display_name' => $name,
        'first_name' => explode(' ', $name)[0], 'last_name' => substr($name, strpos($name, ' ') + 1), 'role' => $role,
        'user_email' => $login . '@example.test']);
    foreach ($meta as $k => $v) update_user_meta($id, $k, $v);
    return (int) $id;
};
$maurizi = $user('angela-maurizi', 'Angela Maurizi', ['newsai_verified_person' => 1, 'newsai_job_title' => 'Direttrice scientifica ed editoriale',
    'description' => 'Medico, specialista in medicina interna. Dirige Affari e Salute — Healthspan e rivede gli articoli di Medicina.'], 'editor');
$bernardini = $user('marco-bernardini', 'Marco Bernardini', ['newsai_verified_person' => 1, 'newsai_job_title' => 'Direttore responsabile',
    'description' => 'Giornalista, direttore responsabile della testata.'], 'editor');
$med = $user('giulia-ferri', 'Giulia Ferri', ['newsai_verified_person' => 0, 'newsai_job_title' => 'Redazione Medicina',
    'description' => 'Persona editoriale della redazione Medicina.']);
$aff = $user('luca-moretti', 'Luca Moretti', ['newsai_verified_person' => 0, 'newsai_job_title' => 'Redazione Affari',
    'description' => 'Persona editoriale della redazione Affari.']);

$palette = [[22, 78, 99], [180, 83, 9], [21, 128, 61], [88, 28, 135], [190, 18, 60], [30, 64, 175], [113, 63, 18], [15, 118, 110]];
$img = function (int $i, string $title) use ($palette): int {
    [$r, $g, $b] = $palette[$i % count($palette)];
    $im = imagecreatetruecolor(1600, 900);
    for ($y = 0; $y < 900; $y++) {
        $k = $y / 900;
        imageline($im, 0, $y, 1600, $y, imagecolorallocate($im, (int) ($r + (255 - $r) * $k * .45), (int) ($g + (255 - $g) * $k * .45), (int) ($b + (255 - $b) * $k * .45)));
    }
    for ($c = 0; $c < 6; $c++) {
        imagefilledellipse($im, rand(0, 1600), rand(0, 900), $s = rand(200, 600), $s, imagecolorallocatealpha($im, 255, 255, 255, 105));
    }
    $up = wp_upload_dir();
    $file = $up['path'] . '/demo-' . $i . '.jpg';
    imagejpeg($im, $file, 82);
    $att = wp_insert_attachment(['post_mime_type' => 'image/jpeg', 'post_title' => $title, 'post_status' => 'inherit'], $file);
    wp_update_attachment_metadata($att, wp_generate_attachment_metadata($att, $file));
    update_post_meta($att, '_wp_attachment_image_alt', $title);
    return (int) $att;
};

$cat = fn(string $slug) => (int) get_category_by_slug($slug)->term_id;
$tag = fn(string $slug) => (int) get_term_by('slug', $slug, 'post_tag')->term_id;
$area = fn(string $slug) => (int) get_term_by('slug', $slug, 'as_area_clinica')->term_id;
$body = fn(string ...$p) => implode("\n\n", array_map(fn($x) => "<!-- wp:paragraph -->\n<p>$x</p>\n<!-- /wp:paragraph -->", $p));
$lorem = 'I ricercatori hanno seguito i partecipanti per diversi anni, confrontando gruppi omogenei per età, sesso e condizioni di partenza. '
    . 'Il risultato va letto in termini assoluti: la differenza osservata è reale ma contenuta, e non tutti i sottogruppi ne hanno beneficiato allo stesso modo.';
$lorem2 = 'Per chi legge, la domanda pratica è sempre la stessa: che cosa cambia oggi? In questo caso poco nell\'immediato, '
    . 'ma il dato rafforza indicazioni già note e aiuta a capire dove concentrare l\'attenzione nei prossimi anni.';

$posts = [
    ['Camminare 7.000 passi al giorno riduce il rischio cardiovascolare: lo studio in 3 minuti', 'studio-in-3-minuti', $med, 'cuore-e-metabolismo', [
        'as_in_una_frase' => 'Chi cammina almeno 7.000 passi al giorno ha un rischio di eventi cardiovascolari più basso, ma il beneficio oltre i 10.000 passi è minimo.',
        'as_q_studiato' => 'Un\'analisi di 15 coorti con oltre 47.000 adulti, seguiti in media per 7 anni, con contapassi indossati per almeno una settimana.',
        'as_q_emerso' => 'Il rischio assoluto di infarto o ictus è sceso dal 4,1% al 3,2% nel gruppo più attivo rispetto a quello meno attivo.',
        'as_q_a_chi' => 'Adulti sopra i 60 anni senza malattia cardiaca nota. Per chi è già cardiopatico i dati sono meno solidi.',
        'as_q_incerto' => 'È uno studio osservazionale: chi cammina di più può essere più sano per altri motivi.',
        'as_commento_direttrice' => 'Un messaggio semplice e utile: non serve inseguire numeri tondi, conta la regolarità.',
        'as_verifica_prevista' => '2027-06', 'as_studio_rivista' => 'The Lancet Public Health, 2026', 'as_studio_tipo' => 'Meta-analisi di coorti',
        'as_studio_partecipanti' => '47.471 adulti, età media 63 anni', 'as_studio_durata' => '7 anni (mediana)', 'as_studio_finanziamento' => 'Pubblico',
        'as_studio_url' => 'https://doi.org/10.0000/demo', 'as_revisore' => $maurizi, 'as_ultima_verifica' => '2026-12-10'], ['longevita', 'prevenzione']],
    ['Sonno e memoria: dormire meno di sei ore accelera il declino cognitivo?', 'studio-in-3-minuti', $med, 'sonno-e-salute-cognitiva', [
        'as_in_una_frase' => 'Dormire stabilmente meno di sei ore a 50 e 60 anni si associa a un rischio di demenza più alto del 30%.',
        'as_q_studiato' => 'Quasi 8.000 adulti britannici seguiti per 25 anni.', 'as_q_emerso' => 'Rischio assoluto di demenza 7,6% contro 5,9%.',
        'as_q_a_chi' => 'Adulti di mezza età.', 'as_q_incerto' => 'Il sonno era autoriferito.', 'as_studio_rivista' => 'Nature Communications, 2026',
        'as_studio_tipo' => 'Studio di coorte', 'as_revisore_nome' => 'Dott.ssa Angela Maurizi', 'as_ultima_verifica' => '2026-12-08'], ['prevenzione']],
    ['La pubblicazione del mese: la forza muscolare come "segno vitale" dopo i 65 anni', 'la-pubblicazione-del-mese', $maurizi, 'muscolo-e-osso', [
        'as_specialista' => 'Prof. Paolo Rinaldi, geriatra', 'as_commento_specialista' => 'La forza della presa della mano è un indicatore semplice e sottovalutato.',
        'as_commento_direttrice' => 'Misurarla costa pochi secondi: dovrebbe entrare nelle visite di routine.',
        'as_studio_rivista' => 'JAMA, 2026', 'as_studio_tipo' => 'Revisione sistematica', 'as_studio_partecipanti' => '2,1 milioni di persone', 'as_ultima_verifica' => '2026-12-01'], ['longevita']],
    ['La prova del tempo: la dieta mediterranea e il cuore, un anno dopo', 'la-prova-del-tempo', $med, 'cuore-e-metabolismo', [
        'as_esito' => 'parziale', 'as_prova_dopo' => '12 mesi', 'as_revisore' => $maurizi, 'as_ultima_verifica' => '2026-11-28',
        'as_studio_rivista' => 'NEJM, 2025', 'as_studio_tipo' => 'Sperimentazione randomizzata'], []],
    ['Quanto vale la novità? I farmaci GLP-1 per la longevità', 'quanto-vale-la-novita', $med, 'cuore-e-metabolismo', [
        'as_giudizio' => 'B', 'as_novita_benefici' => 'Calo di peso e riduzione degli eventi cardiovascolari nei pazienti obesi.',
        'as_novita_prove' => 'Buone per obesità e diabete; scarse come "farmaco della longevità".', 'as_novita_accesso' => 'Su prescrizione, con piano terapeutico.',
        'as_novita_costi' => 'Da 200 a 300 euro al mese se non rimborsato.', 'as_revisore' => $maurizi, 'as_ultima_verifica' => '2026-12-05'], ['longevita']],
    ['Quanto vale la novità? Il test dell\'età biologica venduto online', 'quanto-vale-la-novita', $med, 'salute-ormonale-e-urosessuale', [
        'as_giudizio' => 'D', 'as_novita_benefici' => 'Nessun beneficio clinico dimostrato.', 'as_novita_prove' => 'Promessa senza prove.',
        'as_novita_accesso' => 'Libero, online.', 'as_novita_costi' => '250–400 euro.'], []],
    ['Pensioni 2027: cosa cambia per chi lascia il lavoro il prossimo anno', 'pensioni-e-previdenza', $aff, '', [
        'as_ultima_verifica' => '2026-12-11', 'as_nota_aggiornamento' => 'Aggiornato l\'11 dicembre con il testo definitivo della legge di bilancio.'], []],
    ['Regola in 3 minuti: la rivalutazione delle pensioni all\'inflazione', 'pensioni-e-previdenza', $aff, '', [
        'as_regola_cosa' => 'Le pensioni vengono adeguate ogni anno al costo della vita, per fasce di importo.', 'as_regola_chi' => 'Tutti i pensionati, con percentuali decrescenti per gli assegni più alti.',
        'as_regola_quando' => 'Dal 1° gennaio 2027.', 'as_regola_dubbi' => 'Il conguaglio definitivo arriva solo a fine anno.',
        'as_regola_riferimento' => 'Legge di bilancio 2027 | https://www.gazzettaufficiale.it/'], ['regola-in-3-minuti']],
    ['Scheda paese: andare in pensione in Portogallo', 'pensione-all-estero', $aff, '', [
        'as_paese_sanita' => 'Servizio sanitario pubblico accessibile con la residenza; modulo S1 per i pensionati.', 'as_paese_fisco' => 'Regime agevolato rivisto nel 2024.',
        'as_paese_previdenza' => 'Convenzione UE: contributi totalizzabili.', 'as_paese_costo_vita' => 'Circa il 15% inferiore all\'Italia, più alto a Lisbona.',
        'as_paese_residenza' => 'Registrazione come cittadino UE dopo tre mesi.', 'as_paese_collegamenti' => 'Voli diretti da Milano, Roma, Bologna, Venezia.'], ['scheda-paese'], 'Portogallo'],
    ['Polizze long term care: come leggere le clausole prima di firmare', 'assicurazioni-vita-e-salute', $aff, '', ['as_ultima_verifica' => '2026-12-02'], []],
    ['Non autosufficienza: i costi di una RSA regione per regione', 'non-autosufficienza-e-famiglia', $aff, '', [], []],
    ['Fondi sanitari integrativi: chi li ha e quanto rimborsano davvero', 'welfare-e-sanita-integrativa', $aff, '', [], []],
    ['Investire nella longevità: i fondi tematici sull\'invecchiamento', 'investimenti-nella-longevita', $aff, '', [], ['longevita']],
    ['Vivere più a lungo non basta: perché nasce Affari e Salute', 'editoriali', $maurizi, '', [], []],
    ['Ipertensione dopo i 60: i nuovi valori soglia delle linee guida', 'studio-in-3-minuti', $med, 'cuore-e-metabolismo', [
        'as_in_una_frase' => 'Le nuove linee guida abbassano la soglia di attenzione a 130/80 per molti over 60.'], ['prevenzione']],
    ['Osteoporosi: la vitamina D da sola non previene le fratture', 'la-pubblicazione-del-mese', $med, 'muscolo-e-osso', [], []],
];

$ids = [];
foreach ($posts as $i => $p) {
    [$title, $catSlug, $author, $areaSlug, $meta, $tags] = $p;
    if (get_page_by_title($title, OBJECT, 'post')) continue;
    $id = wp_insert_post([
        'post_title' => $title, 'post_status' => 'publish', 'post_author' => $author, 'post_category' => [$cat($catSlug)],
        'post_excerpt' => 'Un riassunto di due righe che spiega perché la notizia conta per chi vuole vivere a lungo, in salute e con i conti in ordine.',
        'post_content' => $body($lorem, $lorem2, $lorem, $lorem2),
        'post_date' => date('Y-m-d H:i:s', strtotime('-' . ($i * 9 + 1) . ' hours')),
        'tags_input' => array_map($tag, $tags),
    ]);
    foreach ($meta + ['newsai_sources' => "Studio originale | https://doi.org/10.0000/demo\nComunicato dell'ente | https://example.org/"] as $k => $v) update_post_meta($id, $k, $v);
    if ($areaSlug) wp_set_object_terms($id, [$area($areaSlug)], 'as_area_clinica');
    if (!empty($p[6])) wp_set_object_terms($id, [$p[6]], 'as_paese');
    set_post_thumbnail($id, $img($i, $title));
    $ids[] = $id;
}
if (isset($ids[0], $ids[3])) update_post_meta($ids[3], 'as_studio_originale', (string) $ids[0]);

foreach ([['La lettera della direttrice — n. 1', 1], ['La lettera della direttrice — n. 2', 2]] as [$t, $n]) {
    if (get_page_by_title($t, OBJECT, 'as_lettera')) continue;
    $l = wp_insert_post(['post_type' => 'as_lettera', 'post_title' => $t, 'post_status' => 'publish', 'post_author' => $maurizi,
        'post_content' => $body('Care lettrici, cari lettori,', $lorem2, $lorem)]);
    update_post_meta($l, 'as_numero', $n);
}
echo 'seeded ' . count($ids) . " posts\n";
