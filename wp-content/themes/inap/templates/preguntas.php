<?php
/**
 * Preguntas frecuentes (Figma «Sitio institucional • Desktop/Mobile • Light • Preguntas frecuentes»).
 * Computadora: encabezado | tarjeta «¿No encuentras tu respuesta?»; índice «En esta página» | grupos de preguntas.
 * Celular: encabezado, grupos (sin índice), tarjeta al final.
 * Cada pregunta es un <details>: abre y cierra sin JavaScript, con teclado y lector de pantalla.
 */
defined('ABSPATH') || exit;

$t = 'inap_preguntas_txt';
$grupos = inap_preguntas_por_grupo();
$primera = true;

get_header();
inap_breadcrumb([['Inicio', home_url('/')], [$t('titulo'), null]]);
inap_back_link('Inicio', home_url('/'));
?>
<main id="contenido" tabindex="-1" class="relative">
  <?php inap_ondas(); ?>
  <div class="relative mx-auto grid max-w-360 gap-10 px-4 pt-6 pb-16 lg:grid-cols-2 lg:gap-x-6 lg:gap-y-14 lg:px-30 lg:pt-10 lg:pb-24">

    <header class="flex flex-col gap-4 lg:col-start-1 lg:row-start-1 lg:gap-5">
      <h1 class="text-4xl font-bold text-base-content lg:text-5xl lg:leading-[1]"><?php echo esc_html($t('titulo')); ?></h1>
      <?php if ($t('intro') !== '') : ?>
        <p class="text-base text-neutral-text lg:text-lg lg:leading-7"><?php echo esc_html($t('intro')); ?></p>
      <?php endif; ?>
    </header>

    <div class="flex flex-col gap-12 lg:col-span-2 lg:row-start-2 lg:flex-row lg:items-start">
      <?php if (count($grupos) > 1) : ?>
        <nav aria-labelledby="indice-titulo" class="hidden w-70 shrink-0 flex-col gap-1 lg:sticky lg:top-6 lg:flex">
          <h2 id="indice-titulo" class="text-base leading-7 font-semibold text-base-content"><?php echo esc_html($t('indice_titulo')); ?></h2>
          <ul>
            <?php foreach ($grupos as $g) : ?>
              <li><a href="#<?php echo esc_attr($g['id']); ?>" class="inline-block rounded-sm py-3 text-base leading-5 text-primary-text underline hover:no-underline <?php echo INAP_FOCUS; ?>"><?php echo esc_html($g['titulo']); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </nav>
      <?php endif; ?>

      <div class="flex min-w-0 flex-1 flex-col gap-12">
        <?php if (!$grupos) : ?>
          <p class="text-base text-neutral-text">Pronto publicaremos las preguntas frecuentes.</p>
        <?php endif; ?>
        <?php foreach ($grupos as $g) : ?>
          <section id="<?php echo esc_attr($g['id']); ?>" aria-labelledby="<?php echo esc_attr($g['id']); ?>-titulo" class="flex scroll-mt-6 flex-col gap-2">
            <h2 id="<?php echo esc_attr($g['id']); ?>-titulo" class="text-2xl font-semibold text-base-content"><?php echo esc_html($g['titulo']); ?></h2>
            <div>
              <?php foreach ($g['preguntas'] as $p) : ?>
                <details class="group border-b border-base-content/10"<?php echo $primera ? ' open' : ''; ?>>
                  <summary class="flex cursor-pointer list-none items-center gap-4 rounded-sm py-5 text-base leading-6 font-semibold text-base-content [&::-webkit-details-marker]:hidden <?php echo INAP_FOCUS; ?>">
                    <span class="flex-1"><?php echo esc_html(get_the_title($p)); ?></span>
                    <?php echo inap_icon('plus', 20, 'shrink-0 text-primary-text group-open:hidden') . inap_icon('minus', 20, 'hidden shrink-0 text-primary-text group-open:block'); ?>
                  </summary>
                  <div class="flex flex-col gap-3 pb-5 text-base text-neutral-text [&_a]:rounded-sm [&_a]:text-primary-text [&_a]:underline [&_a:hover]:no-underline">
                    <?php echo wpautop(wp_kses_post($p->post_content)); ?>
                  </div>
                </details>
                <?php $primera = false; ?>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if ($t('tarjeta_mostrar') === '1') {
        inap_tarjeta_lateral('ayuda-titulo', 'mail', $t('tarjeta_titulo'), esc_html($t('tarjeta_texto')), $t('tarjeta_boton'), inap_contacto_url(), 'lg:col-start-2 lg:row-start-1 lg:self-start');
    } ?>
  </div>
</main>
<?php get_footer();
