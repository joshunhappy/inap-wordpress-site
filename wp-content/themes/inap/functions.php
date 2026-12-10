<?php
/**
 * Tema INAP: recursos, íconos, ajustes editables, menús, página de inicio y el módulo de Transparencia.
 */

defined('ABSPATH') || exit;

const INAP_VERSION = '0.14.1';

require_once __DIR__ . '/inc/ajustes.php';
require_once __DIR__ . '/inc/menus.php';
require_once __DIR__ . '/inc/eventos.php';
require_once __DIR__ . '/inc/inicio.php';
require_once __DIR__ . '/inc/noticias.php';
require_once __DIR__ . '/inc/buscador.php';
require_once __DIR__ . '/inc/busqueda.php';
require_once __DIR__ . '/inc/contacto.php';
require_once __DIR__ . '/inc/preguntas.php';
require_once __DIR__ . '/inc/delegaciones.php';
require_once __DIR__ . '/inc/secciones.php';
require_once __DIR__ . '/inc/revista.php';
require_once __DIR__ . '/inc/transparencia-admin.php';
require_once __DIR__ . '/inc/transparencia.php';

/** Contenido inicial (menús, numerales, inicio, noticias y eventos de los diseños). No pisa lo editado: solo crea lo que falta. */
function inap_semilla(): void
{
    inap_semilla_menus();
    inap_semilla_numerales();
    inap_semilla_inicio();
    inap_semilla_eventos();
    inap_semilla_noticias();
    inap_semilla_contacto();
    inap_semilla_preguntas();
    inap_semilla_ayuda();
    inap_semilla_secciones();
    inap_semilla_revista();
    inap_semilla_menus_externos();
    inap_ajustes_actualizar_defectos();
}

/*
  Al activar el tema (también al subirlo como .zip en un hosting): enlaces permanentes con nombre,
  que las rutas de Transparencia necesitan, y el contenido inicial.
*/
add_action('after_switch_theme', function () {
    if (!get_option('permalink_structure')) {
        update_option('permalink_structure', '/%postname%/');
    }
    inap_semilla();
    flush_rewrite_rules();
});

/*
  Al reemplazar el tema con un .zip nuevo WordPress no lo vuelve a activar: con otra versión,
  se crea lo que falte y se rehacen las rutas.
*/
add_action('init', function () {
    if (get_option('inap_tema_version') !== INAP_VERSION) {
        update_option('inap_tema_version', INAP_VERSION);
        inap_semilla();
        flush_rewrite_rules();
    }
}, 99);

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('html5', ['search-form', 'script', 'style']);
});

/* ── Recursos ─────────────────────────────────────────────────────────────── */

add_action('wp_enqueue_scripts', function () {
    $ver = fn (string $rel) => (string) (@filemtime(get_theme_file_path($rel)) ?: INAP_VERSION);
    wp_enqueue_style('inap', get_theme_file_uri('assets/css/inap.css'), [], $ver('assets/css/inap.css'));
    wp_enqueue_style('inap-tema', get_theme_file_uri('assets/css/tema.css'), ['inap'], $ver('assets/css/tema.css'));
    wp_enqueue_script('inap', get_theme_file_uri('assets/js/sitio.js'), [], $ver('assets/js/sitio.js'), ['strategy' => 'defer', 'in_footer' => true]);
    // WordPress agrega estilos de bloques que este tema no usa.
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('global-styles');
    wp_dequeue_style('classic-theme-styles');
}, 20);

/** Tema claro u oscuro antes de pintar: mismo criterio que el sitio de referencia (clave «inap-tema»). */
add_action('wp_head', function () {
    echo "<script>(function(){try{var t=localStorage.getItem('inap-tema');}catch(e){}if(t!=='inap'&&t!=='dark'){t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'inap';}document.documentElement.setAttribute('data-theme',t);})();</script>\n";
}, 1);

add_filter('language_attributes', fn ($out) => 'lang="es-GT" data-theme="inap"');

/* ── Íconos y piezas de página ────────────────────────────────────────────── */

/** Ícono Lucide del sprite del tema; decorativo (aria-hidden). */
function inap_icon(string $name, int $size = 20, string $class = ''): string
{
    $href = esc_url(get_theme_file_uri('assets/lucide/sprite.svg')) . '#' . esc_attr($name);
    $cls = $class !== '' ? ' class="' . esc_attr($class) . '"' : '';
    return sprintf(
        '<svg viewBox="0 0 24 24" width="%1$d" height="%1$d" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"%2$s><use href="%3$s" /></svg>',
        $size, $cls, $href
    );
}

/**
 * Campo de formulario (componente Field): etiqueta arriba, control, ayuda y error enlazados con
 * aria-describedby. $o: type (text, email, tel, textarea, select), required, autocomplete, placeholder,
 * ayuda, options (para select). $valor = lo escrito antes; $error = mensaje si el campo falló.
 */
function inap_campo(string $id, string $label, array $o = [], string $valor = '', string $error = ''): string
{
    $tipo = $o['type'] ?? 'text';
    $ayuda = $o['ayuda'] ?? '';
    $desc = trim(($ayuda ? "{$id}-ayuda " : '') . ($error ? "{$id}-error" : ''));
    $attrs = sprintf(
        'id="%1$s" name="%1$s"%2$s%3$s%4$s%5$s',
        esc_attr($id),
        !empty($o['required']) ? ' required' : '',
        !empty($o['autocomplete']) ? ' autocomplete="' . esc_attr($o['autocomplete']) . '"' : '',
        !empty($o['placeholder']) ? ' placeholder="' . esc_attr($o['placeholder']) . '"' : '',
        ($desc ? ' aria-describedby="' . esc_attr($desc) . '"' : '') . ($error ? ' aria-invalid="true"' : '')
    );
    $valor_attr = $valor !== '' ? ' value="' . esc_attr($valor) . '"' : '';
    $control = match ($tipo) {
        'textarea' => "<textarea {$attrs} rows=\"4\" class=\"textarea w-full" . ($error ? ' textarea-error' : '') . '">' . esc_textarea($valor) . '</textarea>',
        'select' => "<select {$attrs} class=\"select w-full" . ($error ? ' select-error' : '') . "\"><option value=\"\">Selecciona una opción</option>" . implode('', array_map(fn ($v) => '<option' . selected($v, $valor, false) . '>' . esc_html($v) . '</option>', $o['options'])) . '</select>',
        default => "<input type=\"{$tipo}\" {$attrs} class=\"input w-full" . ($error ? ' input-error' : '') . "\"{$valor_attr} />",
    };
    return '<fieldset class="fieldset min-w-0 flex-1 p-0"><label class="fieldset-legend" for="' . esc_attr($id) . '">' . esc_html($label) . '</label>' . $control
        . ($ayuda ? '<p id="' . esc_attr($id) . '-ayuda" class="label whitespace-normal text-base-content/60">' . esc_html($ayuda) . '</p>' : '')
        // Error como en Figma (Field, State=Error): ícono circle-alert de 16 px + texto Medium en error-text.
        . ($error ? '<p id="' . esc_attr($id) . '-error" class="flex items-start gap-1.5 text-sm font-medium text-error-text">' . inap_icon('circle-alert', 16, 'mt-0.5 shrink-0') . '<span>' . esc_html($error) . '</span></p>' : '')
        . '</fieldset>';
}

/** Breadcrumb de escritorio (barra de ancho completo). $items = [[texto, url|null], …]; el último es la página actual. */
function inap_breadcrumb(array $items): void
{
    echo '<div class="relative z-10 hidden bg-surface-muted lg:block"><nav aria-label="Breadcrumb" class="breadcrumbs mx-auto max-w-360 px-30 py-3 text-sm"><ul>';
    $last = count($items) - 1;
    foreach ($items as $i => [$label, $url]) {
        echo match (true) {
            $i === $last => '<li><span aria-current="page">' . esc_html($label) . '</span></li>',
            !$url => '<li><span>' . esc_html($label) . '</span></li>', // sección sin página todavía
            default => '<li><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>',
        };
    }
    echo '</ul></nav></div>';
}

/**
 * Enlaces a otros sitios (Issuu, CECODINAP…): se abren en una pestaña nueva para que el sitio del INAP siga
 * abierto. inap_externo() = atributos para <a>; inap_nueva_pestana() = aviso para lectores de pantalla,
 * dentro del enlace.
 */
function inap_es_externo(string $url): bool
{
    $host = wp_parse_url($url, PHP_URL_HOST);
    return $host && preg_match('#^https?://#i', $url) && strcasecmp($host, (string) wp_parse_url(home_url(), PHP_URL_HOST)) !== 0;
}

function inap_externo(string $url): string
{
    return inap_es_externo($url) ? ' target="_blank" rel="noopener"' : '';
}

function inap_nueva_pestana(string $url): string
{
    return inap_es_externo($url) ? '<span class="sr-only"> (se abre en una pestaña nueva)</span>' : '';
}

/** Lo mismo sobre HTML ya armado (plantillas de parts/): agrega los atributos y el aviso al enlace a $url. */
function inap_externo_html(string $html, string $url): string
{
    if (!inap_es_externo($url)) {
        return $html;
    }
    $href = 'href="' . esc_url($url) . '"';
    $html = str_replace($href, $href . ' target="_blank" rel="noopener"', $html);
    $fin = strrpos($html, '</a>');
    return $fin === false ? $html : substr_replace($html, inap_nueva_pestana($url) . '</a>', $fin, 4);
}

/**
 * Tarjeta gris junto al título de la página (Contacto, Preguntas frecuentes, Delegaciones): ícono (solo
 * en computadora), título, texto y botón. $clase = posición en la cuadrícula de la página.
 */
function inap_tarjeta_lateral(string $id, string $icono, string $titulo, string $texto_html, string $boton, string $url, string $clase = ''): void
{
    ?>
    <section aria-labelledby="<?php echo esc_attr($id); ?>" class="flex flex-col items-start gap-3 rounded-box bg-surface-subtle p-5 lg:p-6 <?php echo esc_attr($clase); ?>">
      <span class="hidden size-12 items-center justify-center rounded-field bg-base-100 text-primary-text lg:flex"><?php echo inap_icon($icono, 24); ?></span>
      <h2 id="<?php echo esc_attr($id); ?>" class="text-xl font-semibold text-base-content"><?php echo esc_html($titulo); ?></h2>
      <?php if ($texto_html !== '') : ?>
        <p class="text-sm text-neutral-text"><?php echo $texto_html; ?></p>
      <?php endif; ?>
      <?php if ($boton !== '') : ?>
        <a href="<?php echo esc_url($url); ?>"<?php echo inap_externo($url); ?> class="btn btn-outline btn-primary w-full lg:w-auto"><?php echo esc_html($boton) . inap_nueva_pestana($url); ?></a>
      <?php endif; ?>
    </section>
    <?php
}

/** Ondas de marca detrás del encabezado de una página interior. */
function inap_ondas(): void
{
    printf(
        '<div class="pointer-events-none absolute inset-0 overflow-hidden"><img src="%s" alt="" width="1440" height="411" class="absolute top-0 left-1/2 h-[411px] w-[1440px] max-w-none -translate-x-1/2 lg:h-auto lg:w-full" /></div>',
        esc_url(get_theme_file_uri('assets/brand/waves-lines.svg'))
    );
}

/** Enlace «Regresar» de celular, en lugar del breadcrumb. */
function inap_back_link(string $label, string $url): void
{
    printf(
        '<div class="relative z-10 flex h-11 items-center bg-surface-muted px-4 lg:hidden"><a href="%s" class="flex items-center gap-1 rounded-sm py-3 text-sm font-medium text-primary-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-text">%s%s</a></div>',
        esc_url($url), inap_icon('chevron-left', 16), esc_html($label)
    );
}
