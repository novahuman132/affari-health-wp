<?php
/**
 * /healthspan-lab/ — the Lab's landing page: the three tools as placeholders
 * (Profilo Healthspan, Età fenotipica demo, Confronta i paesi) with the
 * commitments of the first version: no account, no data kept, nothing passed
 * to advertising tools.
 */
defined('ABSPATH') || exit;
get_header();
the_post();
?>
<div class="wrap">
    <header class="arch-head lab-head">
        <span class="kick">Strumenti</span>
        <h1><?php the_title(); ?></h1>
        <p class="dek"><?php echo esc_html(has_excerpt() ? get_the_excerpt() : 'Gli strumenti di Affari e Salute per capire come stai invecchiando e dove vivere la pensione.'); ?></p>
    </header>
    <div class="labgrid">
        <?php foreach (ast_lab_tools() as [$path, $name, $text]) : ?>
        <a class="tool" href="<?php echo esc_url(ast_page_url($path)); ?>">
            <span class="soonchip">In arrivo</span>
            <h2><?php echo esc_html($name); ?></h2>
            <p><?php echo esc_html($text); ?></p>
            <span class="more">Scopri di più ›</span>
        </a>
        <?php endforeach; ?>
    </div>
    <div class="labrules">
        <h2>Le nostre regole per il Lab</h2>
        <ul>
            <li><b>Nessun account.</b> Gli strumenti si usano senza registrarsi.</li>
            <li><b>Nessun dato conservato.</b> Le risposte restano nel tuo browser e spariscono quando chiudi la pagina.</li>
            <li><b>Nessuna pubblicità.</b> Nessun dato viene passato a strumenti pubblicitari o di profilazione.</li>
            <li><b>Informazione, non diagnosi.</b> I risultati aiutano a capire e a parlarne con il proprio medico; non lo sostituiscono.</li>
        </ul>
    </div>
    <?php if (trim(get_the_content()) !== '') : ?><div class="body page"><?php the_content(); ?></div><?php endif; ?>
</div>
<?php
get_footer();
