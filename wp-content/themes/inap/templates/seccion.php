<?php
/**
 * Página de sección (Figma «Sitio institucional • Desktop/Mobile • Light • Formación | Fortalecimiento
 * institucional | Recursos | Institución», fila «PÁGINAS DE SECCIÓN»). Computadora: encabezado con botones |
 * tarjeta destacada; Quiénes somos (Institución); revista (Recursos: edición actual y 5 anteriores); grupos de Section Cards (2 por fila con 1, 2 o 4 tarjetas, si no 3)
 * o de chips. Celular: una columna, botones a todo el ancho, sin cuadros de ícono.
 */
defined('ABSPATH') || exit;

$clave = get_query_var('inap_seccion');
$t = fn (string $campo) => inap_seccion_txt($clave, $campo);
$def = inap_seccion_def($clave);
$grupos = inap_seccion_grupos($clave);
$valores = inap_seccion_lista($t('valores'));
$botones = inap_seccion_botones($clave);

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
      <?php if ($botones) : ?>
        <div class="flex flex-col gap-3 lg:flex-row">
          <?php foreach ($botones as $i => [$texto, $url]) : ?>
            <a href="<?php echo esc_url(inap_url($url)); ?>"<?php echo inap_externo($url); ?> class="btn <?php echo $i === 0 ? 'btn-primary' : 'btn-outline btn-primary'; ?>"><?php echo esc_html($texto) . inap_nueva_pestana($url); ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </header>

    <?php if ($t('destacado_mostrar') === '1' && $t('destacado_titulo') !== '') {
        $url = $t('destacado_url');
        inap_tarjeta_lateral('destacado-titulo', $t('destacado_icono') ?: 'file-text', $t('destacado_titulo'), esc_html($t('destacado_texto')), $url !== '' ? $t('destacado_boton') : '', $url !== '' ? inap_url($url) : '', 'lg:col-start-2 lg:row-start-1 lg:self-start');
    } ?>

    <div class="flex flex-col gap-12 lg:col-span-2 lg:gap-16">
      <?php if (!empty($def['quienes']) && $t('quienes_mostrar') === '1') : ?>
        <section id="quienes-somos" aria-labelledby="quienes-somos-titulo" class="flex scroll-mt-6 flex-col gap-6">
          <h2 id="quienes-somos-titulo" class="text-2xl font-semibold text-base-content"><?php echo esc_html($t('quienes_titulo')); ?></h2>
          <div class="grid gap-4 lg:grid-cols-2 lg:gap-6">
            <?php foreach (['mision' => 'Misión', 'vision' => 'Visión'] as $campo => $nombre) : ?>
              <?php if ($t($campo) !== '') : ?>
                <div class="flex flex-col gap-3 rounded-box bg-surface-subtle p-5 lg:p-6">
                  <h3 class="text-xl font-semibold text-base-content"><?php echo esc_html($nombre); ?></h3>
                  <p class="text-base leading-7 text-neutral-text"><?php echo esc_html($t($campo)); ?></p>
                </div>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
          <?php if ($valores) : ?>
            <h3 class="text-xl font-semibold text-base-content"><?php echo esc_html($t('valores_titulo')); ?></h3>
            <dl class="grid gap-4 lg:grid-cols-5 lg:gap-6">
              <?php foreach ($valores as [$nombre, $desc]) : ?>
                <div class="flex flex-col gap-1.5">
                  <dt class="text-base leading-5 font-semibold text-neutral-text"><?php echo esc_html($nombre); ?></dt>
                  <?php if ($desc !== '') : ?><dd class="text-sm text-neutral-text"><?php echo esc_html($desc); ?></dd><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </dl>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <?php if (!empty($def['revista']) && $t('revista_mostrar') === '1' && ($ediciones = inap_revista_ediciones(6))) :
          $actual = array_shift($ediciones);
          ?>
        <section id="revista" aria-labelledby="revista-titulo" class="flex scroll-mt-6 flex-col gap-6">
          <h2 id="revista-titulo" class="text-2xl font-semibold text-base-content"><?php echo esc_html($t('revista_titulo')); ?></h2>
          <?php inap_revista_actual($actual); ?>
          <?php if ($ediciones) : ?>
            <ul class="grid grid-cols-2 gap-x-4 gap-y-8 lg:grid-cols-5 lg:gap-6">
              <?php foreach ($ediciones as $e) {
                  inap_revista_tarjeta($e);
              } ?>
            </ul>
          <?php endif; ?>
          <?php if ($t('revista_enlace') !== '') : ?>
            <p class="pt-2"><a href="<?php echo esc_url(inap_revista_url()); ?>" class="link text-sm font-semibold text-primary-text <?php echo INAP_FOCUS; ?>"><?php echo esc_html($t('revista_enlace')); ?></a></p>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <?php foreach ($grupos as $g) : ?>
        <section id="<?php echo esc_attr($g['id']); ?>" aria-labelledby="<?php echo esc_attr($g['id']); ?>-titulo" class="flex scroll-mt-6 flex-col gap-6">
          <div class="flex flex-col gap-2">
            <h2 id="<?php echo esc_attr($g['id']); ?>-titulo" class="text-2xl font-semibold text-base-content"><?php echo esc_html($g['titulo']); ?></h2>
            <?php if ($g['intro'] !== '') : ?><p class="text-base leading-7 text-neutral-text"><?php echo esc_html($g['intro']); ?></p><?php endif; ?>
          </div>
          <?php if ($g['chips']) : ?>
            <ul class="flex flex-wrap gap-2">
              <?php foreach ($g['chips'] as [$nombre, $url]) : ?>
                <li><a href="<?php echo esc_url(inap_url($url)); ?>"<?php echo inap_externo($url); ?> class="inline-flex min-h-9 items-center rounded-full border border-base-border px-4 py-2 text-sm font-medium text-base-content hover:bg-surface-subtle <?php echo INAP_FOCUS; ?>"><?php echo esc_html($nombre) . inap_nueva_pestana($url); ?></a></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <?php if ($g['tarjetas']) : ?>
          <ul class="grid gap-4 lg:gap-6 <?php echo inap_seccion_columnas(count($g['tarjetas'])) === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-2'; ?>">
            <?php foreach ($g['tarjetas'] as $c) :
                $enlace = $c['url'] !== '';
                $tag = $enlace ? 'a' : 'div';
                ?>
              <li>
                <<?php echo $tag; ?><?php echo $enlace ? ' href="' . esc_url(inap_url($c['url'])) . '"' . inap_externo($c['url']) : ''; ?> class="group flex h-full flex-col gap-4 rounded-box border border-base-border bg-base-100 p-5 lg:p-6<?php echo $enlace ? ' hover:bg-surface-subtle ' . INAP_FOCUS : ''; ?>">
                  <span class="hidden size-12 items-center justify-center rounded-sm bg-surface-subtle text-primary-text group-hover:bg-base-100 lg:flex"><?php echo inap_icon($c['icono'] ?: 'file-text', 24); ?></span>
                  <span class="flex flex-1 flex-col gap-2">
                    <span class="text-xl font-semibold text-base-content"><?php echo esc_html($c['titulo']) . inap_nueva_pestana($c['url']); ?></span>
                    <?php if ($c['texto'] !== '') : ?><span class="text-sm text-neutral-text"><?php echo esc_html($c['texto']); ?></span><?php endif; ?>
                  </span>
                  <?php if ($c['meta'] !== '' || $enlace) : ?>
                    <span class="flex items-center gap-2 text-sm text-neutral-text"><span class="flex-1"><?php echo esc_html($c['meta']); ?></span><?php echo $enlace ? inap_icon('arrow-right', 20, 'shrink-0 text-primary-text') : ''; ?></span>
                  <?php endif; ?>
                </<?php echo $tag; ?>>
              </li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>
    </div>
  </div>
</main>
<?php get_footer();
