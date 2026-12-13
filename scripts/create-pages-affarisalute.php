<?php
/**
 * One-shot: Affari e Salute pages. Run by provision-affarisalute.sh via
 * `wp eval-file`. Existing pages with content are left alone unless FORCE=1.
 *
 * Templates by slug: /rubriche/ (page-rubriche.php), /newsletter/
 * (page-newsletter.php), /healthspan-lab/ (page-healthspan-lab.php); the three
 * Lab tools are its children (page.php shows the "In arrivo" box).
 * Legal pages and Contatti are DRAFTS: they need the publisher's legal data
 * (Global Affairs Network LLC) and real mailboxes — publish them once filled in.
 */

defined('ABSPATH') || exit;

$force = (getenv('FORCE') === '1');
add_post_type_support('page', 'excerpt');

$page = function (string $title, string $slug, string $html, string $excerpt = '', string $status = 'publish', int $parent = 0) use ($force): int {
    $path = $parent ? get_post_field('post_name', $parent) . '/' . $slug : $slug;
    $existing = get_page_by_path($path, OBJECT, 'page');
    if ($existing instanceof WP_Post) {
        if (!$force && (trim($existing->post_content) !== '' || $html === '')) {
            echo "skip /{$path}/ (exists)\n";
            return (int) $existing->ID;
        }
        wp_update_post(['ID' => $existing->ID, 'post_title' => $title, 'post_content' => wp_slash($html), 'post_excerpt' => $excerpt]);
        echo "updated /{$path}/\n";
        return (int) $existing->ID;
    }
    $id = (int) wp_insert_post([
        'post_type' => 'page', 'post_status' => $status, 'post_title' => $title, 'post_name' => $slug, 'post_parent' => $parent,
        'post_content' => wp_slash($html), 'post_excerpt' => $excerpt, 'post_author' => 1,
    ]);
    echo "created /{$path}/ ({$status})\n";
    return $id;
};

$page('Chi siamo', 'chi-siamo', <<<'HTML'
<p class="big">Affari e Salute — Healthspan racconta come vivere a lungo, in salute e con i conti in ordine.</p>
<p>È la testata del network Affari Global dedicata alla salute, alla longevità, alla previdenza e al risparmio. Mette insieme due mondi che di solito si leggono separati: la ricerca medica su come si invecchia bene e le decisioni economiche che accompagnano la vita lunga, dalle pensioni alle polizze, dall’assistenza alla scelta di dove vivere.</p>
<h2>Le due aree</h2>
<p><strong>Medicina</strong>: gli studi scientifici spiegati in parole semplici, verificati a distanza di mesi e valutati per quello che valgono davvero, organizzati in quattro aree cliniche (cuore e metabolismo; muscolo e osso; sonno e salute cognitiva; salute ormonale e urosessuale).</p>
<p><strong>Affari</strong>: protezione, previdenza ed economia della longevità. Assicurazioni vita e salute, pensioni, pensione all’estero, non autosufficienza, welfare e sanità integrativa, investimenti nella longevità.</p>
<h2>La direzione</h2>
<ul>
<li><strong>Dott.ssa Angela Maurizi</strong> — Direttrice scientifica ed editoriale</li>
<li><strong>Marco Bernardini</strong> — Direttore responsabile</li>
<li><strong>Global Affairs Network LLC</strong> — Editore</li>
</ul>
<p>Registrazione in Tribunale: in corso.</p>
HTML, 'La testata del network Affari Global su salute, longevità, previdenza e risparmio.');

$page('Comitato scientifico', 'comitato-scientifico', <<<'HTML'
<p>Il comitato scientifico affianca la direttrice nella scelta degli studi, nella revisione dei contenuti medici e nella valutazione delle novità.</p>
<p><em>Composizione: da inserire.</em></p>
HTML, 'Chi rivede i contenuti medici di Affari e Salute.');

$page('Metodo e fonti', 'metodo-e-fonti', <<<'HTML'
<h2>Che cosa trovi in ogni articolo</h2>
<ul>
<li>l’autore, con la sua pagina;</li>
<li>il revisore, quando l’articolo è stato rivisto, e la data dell’ultima verifica;</li>
<li>la data di pubblicazione;</li>
<li>le fonti, con il link all’originale;</li>
<li>la nota di aggiornamento, quando l’articolo è stato corretto o aggiornato.</li>
</ul>
<h2>Come scegliamo gli studi</h2>
<p>Partiamo dalle riviste scientifiche e dalle fonti istituzionali. Per ogni studio diciamo chi ha partecipato, quanto è durato, chi lo ha finanziato e che cosa resta incerto. I risultati sono espressi in rischio assoluto, non solo relativo.</p>
<h2>La prova del tempo</h2>
<p>A sei o dodici mesi torniamo sugli studi già raccontati per verificare se il risultato ha retto, e lo diciamo anche quando non ha retto.</p>
<h2>Quanto vale la novità?</h2>
<p>Valutiamo tecnologie, test e terapie emergenti su quattro criteri — benefici dimostrati, qualità delle prove, accessibilità, costi — con un giudizio da A (prove solide e beneficio chiaro) a D (promessa senza prove).</p>
<h2>Redattori AI</h2>
<p>Una parte delle notizie è selezionata, tradotta e sintetizzata in italiano con MediaForce, la piattaforma editoriale della testata, a partire dalle fonti indicate. Questi articoli sono firmati da redattori AI, dichiarati come tali accanto al nome. I redattori AI non conducono interviste e non riferiscono esperienze dirette. Ogni articolo indica se è stato rivisto e da chi.</p>
<p>Gli articoli di Affari e Salute hanno scopo informativo e non sostituiscono il parere del proprio medico.</p>
HTML, 'Come scegliamo gli studi, come li verifichiamo e che cosa trovi in ogni articolo.');

$page('Correzioni', 'correzioni', <<<'HTML'
<p>Quando sbagliamo, correggiamo l’articolo e lo dichiariamo in fondo al pezzo, nella nota di aggiornamento, con la data della correzione. Non cancelliamo gli errori in silenzio.</p>
<p>Le richieste di rettifica vengono esaminate dal direttore responsabile.</p>
<p><em>Indirizzo per le segnalazioni: da definire.</em></p>
HTML, 'Come segnalare un errore e come lo correggiamo.');

$page('Rubriche', 'rubriche', '<p></p>', 'Medicina e ricerca, protezione e previdenza, i formati che li collegano.');
$page('Newsletter', 'newsletter', '', 'Firmata da Angela Maurizi: uno studio da leggere, una domanda clinica aperta e una lettura per approfondire. In chiusura, Il punto Affari, curato dal redattore economico.');

$lab = $page('Healthspan Lab', 'healthspan-lab', '', 'Gli strumenti di Affari e Salute per capire come stai invecchiando e dove vivere la pensione.');
$page('Profilo Healthspan', 'profilo-healthspan', '<p>Un questionario su movimento, sonno, abitudini e autonomia percepita. Alla fine, una restituzione per aree e gli articoli consigliati per approfondire.</p>', 'Come stai invecchiando, area per area.', 'publish', $lab);
$page('Età fenotipica — demo', 'eta-fenotipica', '<p>L’età fenotipica stima l’età biologica a partire da alcuni esami del sangue. In questa versione divulgativa il modello si esplora con casi di esempio, per capirne il significato e i limiti. Non si inseriscono dati personali.</p>', 'Che cosa misura l’età biologica, spiegato con casi di esempio.', 'publish', $lab);
$page('Confronta i paesi', 'confronta-i-paesi', '<p>Le destinazioni per la pensione messe a confronto sulle sei voci delle Schede paese — sanità, fisco sulla pensione, rapporti previdenziali con l’Italia, costo della vita, residenza, collegamenti con l’Italia — con fonti e date di aggiornamento.</p>', 'Dove vivere la pensione, voce per voce.', 'publish', $lab);

$page('Contatti', 'contatti', '<p><em>Indirizzi email della redazione e della direzione: da definire.</em></p>', '', 'draft');
$page('Privacy policy', 'privacy-policy', '<p><em>Da redigere con i dati del titolare del trattamento. Includere: iscrizione alla newsletter (email, data e testo del consenso), contatore anonimo degli articoli più letti (nessun cookie, nessun dato personale), strumenti del Healthspan Lab (nessun dato conservato).</em></p>', '', 'draft');
$page('Cookie policy', 'cookie-policy', '<p><em>Da redigere dopo la configurazione del banner cookie. Il tema non usa cookie propri né servizi di terze parti (caratteri ospitati sul sito).</em></p>', '', 'draft');

echo "pages ok\n";
