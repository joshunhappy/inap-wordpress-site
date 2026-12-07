<?php
/**
 * Nuestras delegaciones (Figma «Sitio institucional • Desktop/Mobile • Light • Nuestras delegaciones»).
 * Computadora: encabezado | tarjeta «Sede central»; «Delegaciones regionales» en tarjetas de 3 columnas.
 * Celular: encabezado, tarjetas, «Sede central» al final.
 */
defined('ABSPATH') || exit;

$t = 'inap_delegaciones_txt';
$delegaciones = inap_delegaciones();
$c = inap_contacto_vars(false);
$enlace = 'rounded-sm text-primary-text underline hover:no-underline ' . INAP_FOCUS;
$fila = fn (string $icono, string $html) => sprintf('<li class="flex items-start gap-2 text-sm text-base-content">%s<span class="min-w-0 break-words">%s</span></li>', inap_icon($icono, 20, 'shrink-0'), $html);
$tel = function (string $telefono): string {
    $digitos = preg_replace('/\D+/', '', $telefono);
    return '+' . (str_starts_with($digitos, '502') ? '' : '502') . $digitos;
};

get_header();
$institucion = inap_seccion_txt('institucion', 'titulo');
inap_breadcrumb([['Inicio', home_url('/')], [$institucion, inap_seccion_url('institucion')], [$t('titulo'), null]]);
inap_back_link($institucion, inap_seccion_url('institucion'));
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

    <?php if ($delegaciones) : ?>
      <section aria-labelledby="regionales-titulo" class="flex flex-col gap-6 lg:col-span-2 lg:row-start-2">
        <h2 id="regionales-titulo" class="text-2xl font-semibold text-base-content"><?php echo esc_html($t('regionales_titulo')); ?></h2>
        <ul class="grid gap-4 lg:grid-cols-3 lg:gap-6">
          <?php foreach ($delegaciones as $d) : ?>
            <li class="flex flex-col items-start gap-4 rounded-box border border-base-border bg-base-100 p-5 lg:p-6">
              <?php if ($t('etiqueta') !== '') : ?>
                <span class="badge badge-soft badge-primary font-semibold text-primary-text"><?php echo esc_html($t('etiqueta')); ?></span>
              <?php endif; ?>
              <h3 class="text-2xl font-semibold text-base-content"><?php echo esc_html($d['nombre']); ?></h3>
              <address class="w-full not-italic">
                <ul class="flex flex-col gap-4">
                  <?php
                  if ($d['direccion'] !== '') {
                      echo $fila('map-pin', nl2br(esc_html($d['direccion'])));
                  }
                  if ($d['correo'] !== '') {
                      echo $fila('mail', '<a href="mailto:' . esc_attr($d['correo']) . '" class="' . $enlace . '">' . esc_html($d['correo']) . '</a>');
                  }
                  if ($d['telefono'] !== '') {
                      echo $fila('phone', '<a href="tel:' . esc_attr($tel($d['telefono'])) . '" class="' . $enlace . '">' . esc_html($d['telefono']) . '</a>');
                  }
                  ?>
                </ul>
              </address>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

    <?php if ($t('sede_mostrar') === '1') {
        $texto = trim($c['direccion'] . ($c['telefono'] !== '' ? '. Teléfono <a href="tel:' . $c['tel'] . '" class="' . esc_attr($enlace) . '">' . $c['telefono'] . '</a>.' : ''));
        inap_tarjeta_lateral('sede-titulo', 'map-pin', $t('sede_titulo'), $texto, $t('sede_boton'), inap_contacto_url(), 'lg:col-start-2 lg:row-start-1 lg:self-start');
    } ?>
  </div>
</main>
<?php get_footer();
