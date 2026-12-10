<?php
/**
 * Revista Con Enfoque Público (Figma «Sitio institucional • Desktop/Mobile • Light • Revista», fila «PÁGINAS DE
 * SECCIÓN»). Computadora: encabezado con «Leer la edición actual» | tarjeta «Envía tu aporte»; edición actual
 * en grande; ediciones anteriores, 3 por fila (la última fila a la izquierda). Celular: una columna, portadas
 * de 2 en 2.
 */
defined('ABSPATH') || exit;

$t = 'inap_revista_txt';
$ediciones = inap_revista_ediciones();
$actual = array_shift($ediciones);

get_header();
inap_breadcrumb([['Inicio', home_url('/')], [inap_seccion_txt('recursos', 'titulo'), inap_seccion_url('recursos')], [$t('titulo'), null]]);
inap_back_link(inap_seccion_txt('recursos', 'titulo'), inap_seccion_url('recursos'));
?>
<main id="contenido" tabindex="-1" class="relative">
  <?php inap_ondas(); ?>
  <div class="relative mx-auto grid max-w-360 gap-10 px-4 pt-6 pb-16 lg:grid-cols-2 lg:gap-x-6 lg:gap-y-14 lg:px-30 lg:pt-10 lg:pb-24">

    <header class="flex flex-col gap-4 lg:col-start-1 lg:row-start-1 lg:gap-5">
      <h1 class="text-4xl font-bold text-base-content lg:text-5xl lg:leading-[1]"><?php echo esc_html($t('titulo')); ?></h1>
      <?php if ($t('intro') !== '') : ?>
        <p class="text-base text-neutral-text lg:text-lg lg:leading-7"><?php echo esc_html($t('intro')); ?></p>
      <?php endif; ?>
      <?php if ($actual && $actual['url'] !== '' && $t('boton') !== '') : ?>
        <div class="flex flex-col lg:flex-row">
          <a href="<?php echo esc_url(inap_url($actual['url'])); ?>"<?php echo inap_externo($actual['url']); ?> class="btn btn-primary"><?php echo esc_html($t('boton')) . inap_nueva_pestana($actual['url']); ?></a>
        </div>
      <?php endif; ?>
    </header>

    <?php if ($t('destacado_mostrar') === '1' && $t('destacado_titulo') !== '') {
        $url = $t('destacado_url');
        inap_tarjeta_lateral('destacado-titulo', $t('destacado_icono') ?: 'mail', $t('destacado_titulo'), esc_html($t('destacado_texto')), $url !== '' ? $t('destacado_boton') : '', $url !== '' ? inap_url($url) : '', 'lg:col-start-2 lg:row-start-1 lg:self-start');
    } ?>

    <div class="flex flex-col gap-12 lg:col-span-2 lg:gap-16">
      <?php if ($actual) : ?>
        <section id="edicion-actual" aria-labelledby="edicion-actual-titulo" class="flex scroll-mt-6 flex-col gap-6">
          <h2 id="edicion-actual-titulo" class="text-2xl font-semibold text-base-content"><?php echo esc_html($t('actual_titulo')); ?></h2>
          <?php inap_revista_actual($actual); ?>
        </section>
      <?php else : ?>
        <p class="text-base text-neutral-text">Pronto publicaremos las ediciones de la revista.</p>
      <?php endif; ?>

      <?php if ($ediciones) : ?>
        <section id="ediciones-anteriores" aria-labelledby="ediciones-anteriores-titulo" class="flex scroll-mt-6 flex-col gap-6">
          <h2 id="ediciones-anteriores-titulo" class="text-2xl font-semibold text-base-content"><?php echo esc_html($t('anteriores_titulo')); ?></h2>
          <ul class="grid grid-cols-2 gap-x-4 gap-y-8 lg:grid-cols-3 lg:gap-6">
            <?php foreach ($ediciones as $e) {
                inap_revista_tarjeta($e);
            } ?>
          </ul>
        </section>
      <?php endif; ?>
    </div>
  </div>
</main>
<?php get_footer();
