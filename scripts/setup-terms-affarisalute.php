<?php
/**
 * One-shot: Affari e Salute taxonomy + menus. Run by provision-affarisalute.sh
 * via `wp eval-file` AFTER the mu-plugins are deployed (as_area_clinica and
 * as_paese are registered by mu-plugins/affarisalute-site.php). Idempotent:
 * existing terms keep their names; empty descriptions are filled; menus are
 * created only if missing (FORCE=1 rebuilds the menus).
 *
 * CATEGORY NAMES AND SLUGS ARE THE NEWSAI CONTRACT. Two parents (areas), the
 * rubriche under them, plus Editoriali (real signatures only, never AI-routed).
 * Texts: "Rubriche e formati editoriali", project v5.1 (4 Dec 2026).
 */

defined('ABSPATH') || exit;
$force = getenv('FORCE') === '1';

$term = function (string $tax, string $name, string $slug, string $desc = '', int $parent = 0): int {
    $t = get_term_by('slug', $slug, $tax);
    if ($t instanceof WP_Term) {
        $upd = [];
        if (trim($t->description) === '' && $desc !== '') {
            $upd['description'] = $desc;
        }
        if ($parent && (int) $t->parent !== $parent) {
            $upd['parent'] = $parent;
        }
        if ($upd) {
            wp_update_term($t->term_id, $tax, $upd);
        }
        echo "exists  {$tax}: {$slug}\n";
        return (int) $t->term_id;
    }
    $r = wp_insert_term($name, $tax, ['slug' => $slug, 'description' => $desc, 'parent' => $parent]);
    if (is_wp_error($r)) {
        echo "ERROR   {$tax}: {$slug} — " . $r->get_error_message() . "\n";
        return 0;
    }
    echo "created {$tax}: {$slug}\n";
    return (int) $r['term_id'];
};

/* ---- Areas and rubriche (categories) ---- */
$med = $term('category', 'Medicina', 'medicina', 'Medicina e ricerca: gli studi scientifici spiegati, verificati nel tempo e valutati per quello che valgono davvero.');
$aff = $term('category', 'Affari', 'affari', 'Protezione, previdenza ed economia della longevità: polizze, pensioni, welfare, assistenza e investimenti, spiegati con le regole e i numeri.');

$rub = [
    [$med, 'Studio in 3 minuti', 'studio-in-3-minuti', 'Uno studio scientifico spiegato attraverso quattro domande: che cosa è stato studiato, che cosa è emerso, a chi si applica e che cosa resta incerto. Due articoli a settimana.'],
    [$med, 'La pubblicazione del mese', 'la-pubblicazione-del-mese', 'La copertina digitale dedicata a uno studio o a una linea guida rilevante, con grafico, commento specialistico e breve video della direttrice. Una ogni quattro settimane.'],
    [$med, 'La prova del tempo', 'la-prova-del-tempo', 'Torniamo sugli studi già raccontati, a 6 o 12 mesi, per verificare conferme, smentite, nuove evidenze e conseguenze sulla pratica.'],
    [$med, 'Quanto vale la novità?', 'quanto-vale-la-novita', 'Tecnologie, test e terapie emergenti valutati per benefici dimostrati, qualità delle prove, accessibilità e costi, con un giudizio da A a D. È la rubrica che collega medicina ed economia.'],
    [$aff, 'Assicurazioni vita e salute', 'assicurazioni-vita-e-salute', 'Polizze vita, coperture sanitarie e per la non autosufficienza: prestazioni, esclusioni, massimali e condizioni da comprendere.'],
    [$aff, 'Pensioni e previdenza', 'pensioni-e-previdenza', 'Requisiti pensionistici, contributi, riforme, previdenza complementare e rendite.'],
    [$aff, "Pensione all'estero", 'pensione-all-estero', 'Trasferirsi dopo il lavoro: pensione, sanità, fiscalità, residenza e vita quotidiana nei diversi paesi, attraverso le Schede paese.'],
    [$aff, 'Non autosufficienza e famiglia', 'non-autosufficienza-e-famiglia', 'Assistenza domiciliare, strutture residenziali, servizi, sostegni, organizzazione familiare e costi della cura.'],
    [$aff, 'Welfare e sanità integrativa', 'welfare-e-sanita-integrativa', 'Fondi sanitari, casse professionali, welfare aziendale, rimborsi e continuità delle coperture.'],
    [$aff, 'Investimenti nella longevità', 'investimenti-nella-longevita', 'Imprese, ricerca, biotech, tecnologie e servizi legati all’invecchiamento e all’autonomia, con attenzione ai modelli economici.'],
];
$order = [];
foreach ($rub as [$parent, $name, $slug, $desc]) {
    $term('category', $name, $slug, $desc, $parent);
    $order[] = $slug;
}
$term('category', 'Editoriali', 'editoriali', 'Gli editoriali della direttrice scientifica ed editoriale, Angela Maurizi, e del direttore responsabile, Marco Bernardini. Firmati da persone reali.');
update_option('newsai_category_order', wp_json_encode($order));

/* ---- Format and topic tags ---- */
$term('post_tag', 'Regola in 3 minuti', 'regola-in-3-minuti', 'Una norma spiegata in quattro punti: che cosa prevede, a chi si applica, da quando e che cosa resta da chiarire.');
$term('post_tag', 'Scheda paese', 'scheda-paese', 'Ogni destinazione sulle stesse sei voci: sanità, fisco sulla pensione, rapporti previdenziali con l’Italia, costo della vita, residenza e collegamenti con l’Italia.');
$term('post_tag', 'Longevità', 'longevita');
$term('post_tag', 'Prevenzione', 'prevenzione');

/* ---- Clinical areas ---- */
if (taxonomy_exists('as_area_clinica')) {
    $term('as_area_clinica', 'Cuore e metabolismo', 'cuore-e-metabolismo', 'Salute cardiovascolare, diabete, peso, alimentazione e prevenzione.');
    $term('as_area_clinica', 'Muscolo e osso', 'muscolo-e-osso', 'Forza, mobilità, autonomia, osteoporosi e cadute.');
    $term('as_area_clinica', 'Sonno e salute cognitiva', 'sonno-e-salute-cognitiva', 'Riposo, memoria, attenzione e invecchiamento cerebrale.');
    $term('as_area_clinica', 'Salute ormonale e urosessuale', 'salute-ormonale-e-urosessuale', 'Menopausa, cambiamenti ormonali, continenza, salute urologica e sessuale.');
} else {
    echo "WARNING: as_area_clinica not registered — deploy mu-plugins/affarisalute-site.php first\n";
}

/* ---- Menus ---- */
$menu = function (string $name, string $loc, array $items) use ($force) {
    $m = wp_get_nav_menu_object($name);
    if ($m && !$force) {
        echo "exists  menu: {$name}\n";
        return;
    }
    if ($m) {
        wp_delete_nav_menu($m->term_id);
    }
    $id = wp_create_nav_menu($name);
    $add = function (array $it, int $parent = 0) use ($id, &$add) {
        [$kind, $ref, $label] = $it;
        $a = ['menu-item-title' => $label, 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent, 'menu-item-classes' => $it[4] ?? ''];
        if ($kind === 'cat' || $kind === 'tag' || $kind === 'tax') {
            $tax = ['cat' => 'category', 'tag' => 'post_tag', 'tax' => 'as_area_clinica'][$kind];
            $t = get_term_by('slug', $ref, $tax);
            if (!$t) {
                return;
            }
            $a += ['menu-item-type' => 'taxonomy', 'menu-item-object' => $tax, 'menu-item-object-id' => $t->term_id];
        } elseif ($kind === 'page') {
            $p = get_page_by_path($ref);
            if (!$p) {
                return;
            }
            $a += ['menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $p->ID];
        } else {
            $a += ['menu-item-type' => 'custom', 'menu-item-url' => home_url($ref)];
        }
        $mid = (int) wp_update_nav_menu_item($id, 0, $a);
        foreach ($it[3] ?? [] as $child) {
            $add($child, $mid);
        }
    };
    foreach ($items as $it) {
        $add($it);
    }
    $locs = get_theme_mod('nav_menu_locations', []);
    $locs[$loc] = $id;
    set_theme_mod('nav_menu_locations', $locs);
    echo "created menu: {$name}\n";
};

// The six items of the editorial project, p. 7.
$menu('Menu principale', 'primary', [
    ['cat', 'medicina', 'Medicina', [
        ['cat', 'studio-in-3-minuti', 'Studio in 3 minuti'], ['cat', 'la-pubblicazione-del-mese', 'La pubblicazione del mese'],
        ['cat', 'la-prova-del-tempo', 'La prova del tempo'], ['cat', 'quanto-vale-la-novita', 'Quanto vale la novità?'],
        ['tax', 'cuore-e-metabolismo', 'Cuore e metabolismo', [], 'menu-area'], ['tax', 'muscolo-e-osso', 'Muscolo e osso', [], 'menu-area'],
        ['tax', 'sonno-e-salute-cognitiva', 'Sonno e salute cognitiva', [], 'menu-area'], ['tax', 'salute-ormonale-e-urosessuale', 'Salute ormonale e urosessuale', [], 'menu-area'],
    ]],
    ['cat', 'affari', 'Affari', [
        ['cat', 'assicurazioni-vita-e-salute', 'Assicurazioni vita e salute'], ['cat', 'pensioni-e-previdenza', 'Pensioni e previdenza'],
        ['cat', 'pensione-all-estero', "Pensione all'estero"], ['cat', 'non-autosufficienza-e-famiglia', 'Non autosufficienza e famiglia'],
        ['cat', 'welfare-e-sanita-integrativa', 'Welfare e sanità integrativa'], ['cat', 'investimenti-nella-longevita', 'Investimenti nella longevità'],
    ]],
    ['page', 'rubriche', 'Rubriche', [
        ['cat', 'editoriali', 'Editoriali'], ['tag', 'regola-in-3-minuti', 'Regola in 3 minuti'], ['tag', 'scheda-paese', 'Schede paese'],
    ]],
    ['page', 'healthspan-lab', 'Healthspan Lab', [
        ['page', 'healthspan-lab/profilo-healthspan', 'Profilo Healthspan'], ['page', 'healthspan-lab/eta-fenotipica', 'Età fenotipica (demo)'],
        ['page', 'healthspan-lab/confronta-i-paesi', 'Confronta i paesi'],
    ], 'menu-lab'],
    ['page', 'newsletter', 'Newsletter', [['url', '/newsletter/archivio/', 'Archivio dei numeri']]],
    ['page', 'chi-siamo', 'Chi siamo', [
        ['page', 'comitato-scientifico', 'Comitato scientifico'], ['page', 'metodo-e-fonti', 'Metodo e fonti'], ['page', 'correzioni', 'Correzioni'],
    ]],
]);
$menu('Temi', 'topics', [['tag', 'longevita', 'Longevità'], ['tag', 'prevenzione', 'Prevenzione'], ['cat', 'pensioni-e-previdenza', 'Previdenza']]);

echo "terms + menus ok\n";
