<?php
/**
 * Revista Con Enfoque Público: página /recursos/revista/ (ruta propia) con la edición actual y las anteriores,
 * y el bloque de la revista en la página de sección Recursos (inc/secciones.php).
 *
 * Cada edición es una entrada del tipo «inap_revista» (Revista en el menú): título = tema de la edición,
 * imagen destacada = portada, «Edición» (7ma. edición), «Fecha» (Mayo 2026) y «Enlace» (Issuu o PDF).
 * La más reciente por fecha de publicación es la edición actual. Textos en Revista › Página de la revista.
 */

defined('ABSPATH') || exit;

const INAP_REVISTA = 'inap_revista';

/* ── Ruta ─────────────────────────────────────────────────────────────────── */

add_action('init', fn () => add_rewrite_rule('^recursos/revista/?$', 'index.php?inap_revista=1', 'top'));
add_filter('query_vars', fn ($v) => array_merge($v, ['inap_revista']));
add_filter('template_include', fn ($t) => get_query_var('inap_revista') ? get_theme_file_path('templates/revista.php') : $t);
add_filter('document_title_parts', function ($partes) {
    if (get_query_var('inap_revista')) {
        $partes['title'] = inap_revista_txt('titulo');
    }
    return $partes;
});

function inap_revista_url(): string
{
    return home_url('/recursos/revista/');
}

function inap_revista_txt(string $clave): string
{
    return inap_ajuste('inap_revista', $clave);
}

/**
 * Ediciones publicadas, de la más reciente a la más antigua:
 * [['titulo', 'meta' => «7ma. edición · Mayo 2026», 'url', 'portada' => ID de Medios o 0], …].
 */
function inap_revista_ediciones(int $cuantas = -1): array
{
    $posts = get_posts(['post_type' => INAP_REVISTA, 'post_status' => 'publish', 'numberposts' => $cuantas, 'orderby' => 'date', 'order' => 'DESC']);
    return array_map(fn (WP_Post $p) => [
        'titulo' => get_the_title($p),
        'meta' => implode(' · ', array_filter([(string) get_post_meta($p->ID, '_inap_edicion', true), (string) get_post_meta($p->ID, '_inap_fecha', true)])),
        'url' => (string) get_post_meta($p->ID, '_inap_enlace', true),
        'portada' => (int) get_post_thumbnail_id($p),
    ], $posts);
}

/* ── Piezas compartidas (página de la revista y página Recursos) ──────────── */

/** Portada (decorativa: el nombre del enlace es el título) o un recuadro vacío si la edición no tiene. */
function inap_revista_portada(int $id, string $clase, string $tamano = 'large'): string
{
    if ($id && ($img = wp_get_attachment_image($id, $tamano, false, ['alt' => '', 'class' => $clase, 'loading' => 'lazy']))) {
        return $img;
    }
    return '<span class="' . esc_attr($clase) . ' bg-surface-subtle" aria-hidden="true"></span>';
}

/**
 * Edición actual: bloque azul (secondary) con la portada, también como fondo al 20 %, y las ondas.
 * Todo el bloque es un enlace si la edición tiene enlace.
 */
function inap_revista_actual(array $e, string $titulo_tag = 'h3'): void
{
    $enlace = $e['url'] !== '';
    $tag = $enlace ? 'a' : 'div';
    ?>
    <<?php echo $tag; ?><?php echo $enlace ? ' href="' . esc_url(inap_url($e['url'])) . '"' . inap_externo($e['url']) : ''; ?> class="group relative isolate flex flex-col items-start gap-6 overflow-hidden rounded-xl bg-secondary p-5 text-secondary-content lg:flex-row lg:items-end lg:p-6<?php echo $enlace ? ' ' . INAP_FOCUS : ''; ?>">
      <span class="pointer-events-none absolute top-32 left-0 -z-10 hidden w-[486px] origin-top-left -rotate-15 opacity-20 lg:block" aria-hidden="true"><?php echo inap_revista_portada($e['portada'], 'aspect-[486/630] w-full rounded-2xl object-cover'); ?></span>
      <img src="<?php echo esc_url(get_theme_file_uri('assets/brand/waves-lines.svg')); ?>" alt="" width="1440" height="411" class="pointer-events-none absolute top-1/2 right-0 -z-10 h-[411px] w-[1440px] max-w-none -translate-y-1/2 opacity-15" />
      <?php echo inap_revista_portada($e['portada'], 'aspect-[278/360] w-36 shrink-0 rounded-lg object-cover lg:w-[278px]'); ?>
      <span class="flex min-w-0 flex-1 flex-col gap-4 self-stretch lg:justify-end lg:gap-6">
        <<?php echo $titulo_tag; ?> class="text-2xl font-bold group-hover:underline lg:text-4xl lg:leading-10"><?php echo esc_html($e['titulo']) . inap_nueva_pestana($e['url']); ?></<?php echo $titulo_tag; ?>>
        <span class="flex items-center gap-2 text-sm"><span class="flex-1"><?php echo esc_html($e['meta']); ?></span><?php echo $enlace ? inap_icon('arrow-right', 20, 'shrink-0') : ''; ?></span>
      </span>
    </<?php echo $tag; ?>>
    <?php
}

/** Tarjeta de una edición anterior: portada, título completo y «edición · fecha». Toda la tarjeta es un enlace. */
function inap_revista_tarjeta(array $e): void
{
    $enlace = $e['url'] !== '';
    $tag = $enlace ? 'a' : 'div';
    ?>
    <li>
      <<?php echo $tag; ?><?php echo $enlace ? ' href="' . esc_url(inap_url($e['url'])) . '"' . inap_externo($e['url']) : ''; ?> class="group flex h-full flex-col gap-4 rounded-box lg:gap-6<?php echo $enlace ? ' ' . INAP_FOCUS : ''; ?>">
        <?php echo inap_revista_portada($e['portada'], 'aspect-[312/408] w-full rounded-lg object-cover', 'medium_large'); ?>
        <span class="flex flex-1 flex-col justify-end gap-4">
          <span class="flex-1 text-sm text-base-content<?php echo $enlace ? ' group-hover:underline' : ''; ?>"><?php echo esc_html($e['titulo']) . inap_nueva_pestana($e['url']); ?></span>
          <span class="flex items-center gap-2 text-sm text-neutral-text"><span class="flex-1"><?php echo esc_html($e['meta']); ?></span><?php echo $enlace ? inap_icon('arrow-right', 20, 'shrink-0 text-primary-text') : ''; ?></span>
        </span>
      </<?php echo $tag; ?>>
    </li>
    <?php
}

/* ── Ediciones (tipo de contenido) ────────────────────────────────────────── */

const INAP_REVISTA_CAMPOS = [
    'edicion' => ['Edición', 'text', 'Como se lee, por ejemplo «7ma. edición».'],
    'fecha' => ['Mes y año', 'text', 'Como se lee, por ejemplo «Mayo 2026» o «Jul.–dic. 2023».'],
    'enlace' => ['Enlace', 'url', 'Dirección donde se lee la edición: Issuu o un PDF en Medios. Sin enlace, la edición sale sin enlace.'],
];

add_action('init', function () {
    register_post_type(INAP_REVISTA, [
        'labels' => [
            'name' => 'Ediciones de la revista', 'singular_name' => 'Edición', 'menu_name' => 'Revista',
            'all_items' => 'Todas las ediciones', 'add_new' => 'Agregar edición', 'add_new_item' => 'Agregar edición',
            'edit_item' => 'Editar edición', 'new_item' => 'Nueva edición', 'search_items' => 'Buscar ediciones',
            'not_found' => 'Aún no hay ediciones.', 'not_found_in_trash' => 'No hay ediciones en la papelera.',
            'featured_image' => 'Portada', 'set_featured_image' => 'Elegir portada',
            'remove_featured_image' => 'Quitar portada', 'use_featured_image' => 'Usar como portada',
        ],
        'public' => false,
        'show_ui' => true,
        'menu_position' => 26,
        'menu_icon' => 'dashicons-book-alt',
        'supports' => ['title', 'thumbnail'],
        'capability_type' => 'post',
        'map_meta_cap' => true,
    ]);
});

add_filter('enter_title_here', fn ($t, $post) => $post->post_type === INAP_REVISTA ? 'Tema de la edición, como sale en la portada' : $t, 10, 2);

add_action('add_meta_boxes_' . INAP_REVISTA, function () {
    add_meta_box('inap_revista_datos', 'Datos de la edición', function (WP_Post $post) {
        wp_nonce_field('inap_revista', '_inap_revista');
        echo '<table class="form-table" role="presentation">';
        foreach (INAP_REVISTA_CAMPOS as $clave => [$etiqueta, $tipo, $ayuda]) {
            printf(
                '<tr><th scope="row"><label for="inap-%1$s">%2$s</label></th><td><input id="inap-%1$s" name="inap_%1$s" type="%3$s" class="regular-text" value="%4$s" aria-describedby="inap-%1$s-ayuda" /><p id="inap-%1$s-ayuda" class="description">%5$s</p></td></tr>',
                esc_attr($clave), esc_html($etiqueta), esc_attr($tipo), esc_attr((string) get_post_meta($post->ID, "_inap_{$clave}", true)), esc_html($ayuda)
            );
        }
        echo '</table>';
        echo '<p class="description">La portada se elige en «Portada», a la derecha (imagen vertical, de preferencia 720 × 932 px o más). La edición más reciente según su fecha de publicación es la «Edición actual».</p>';
    }, INAP_REVISTA, 'normal', 'high');
});

add_action('save_post_' . INAP_REVISTA, function ($id) {
    if (!wp_verify_nonce($_POST['_inap_revista'] ?? '', 'inap_revista') || !current_user_can('edit_post', $id)) {
        return;
    }
    foreach (INAP_REVISTA_CAMPOS as $clave => [, $tipo]) {
        $valor = wp_unslash($_POST["inap_{$clave}"] ?? '');
        update_post_meta($id, "_inap_{$clave}", $tipo === 'url' ? esc_url_raw(trim($valor)) : sanitize_text_field($valor));
    }
});

add_filter('manage_' . INAP_REVISTA . '_posts_columns', fn ($c) => ['cb' => $c['cb'], 'inap_portada' => 'Portada', 'title' => 'Tema', 'inap_edicion' => 'Edición', 'inap_fecha' => 'Mes y año', 'inap_enlace' => 'Enlace', 'date' => $c['date']]);
add_action('manage_' . INAP_REVISTA . '_posts_custom_column', function ($col, $id) {
    match ($col) {
        'inap_portada' => print(get_the_post_thumbnail($id, [48, 64], ['alt' => '', 'style' => 'width:48px;height:auto']) ?: '—'),
        'inap_edicion', 'inap_fecha' => print(esc_html((string) get_post_meta($id, '_' . $col, true) ?: '—')),
        'inap_enlace' => print(($u = (string) get_post_meta($id, '_inap_enlace', true)) ? '<a href="' . esc_url($u) . '">' . esc_html(wp_parse_url($u, PHP_URL_HOST) ?: $u) . '</a>' : '—'),
        default => null,
    };
}, 10, 2);
add_action('admin_head', fn () => print('<style>.column-inap_portada{width:64px}</style>'));

/* ── Textos editables (Revista › Página de la revista) ────────────────────── */

add_filter('inap_ajustes_grupos', function (array $grupos) {
    $grupos['inap_revista'] = [
        'pagina' => 'Página de la revista',
        'intro' => 'Textos de la página de la revista. Las ediciones se agregan en Revista › Agregar edición; el bloque de la revista en la página Recursos se edita en Secciones › Recursos.',
        'ver' => '/recursos/revista/',
        'secciones' => [
            'Encabezado' => [
                'campos' => [
                    ['titulo', 'Título', 'text', 'Revista Con Enfoque Público', 'También es el nombre en el breadcrumb.'],
                    ['intro', 'Descripción', 'textarea', 'Publicación del INAP con análisis, experiencias y propuestas para mejorar la gestión pública. Todas las ediciones son de libre acceso.', ''],
                    ['boton', 'Texto del botón', 'text', 'Leer la edición actual', 'Lleva al enlace de la edición actual. Vacío o sin enlace en la edición, no sale.'],
                ],
            ],
            'Tarjeta destacada' => [
                'intro' => 'La tarjeta gris a la derecha del título (debajo, en celular). Sin dirección, no sale el botón.',
                'campos' => [
                    ['destacado_mostrar', 'Mostrar', 'checkbox', '1', ''],
                    ['destacado_icono', 'Ícono', 'icono', 'mail', 'Solo en computadora.'],
                    ['destacado_titulo', 'Título', 'text', 'Envía tu aporte', ''],
                    ['destacado_texto', 'Texto', 'textarea', '¿Investigas o trabajas en gestión pública? Comparte tu artículo o experiencia para una próxima edición.', ''],
                    ['destacado_boton', 'Texto del botón', 'text', 'Ir al formulario', ''],
                    ['destacado_url', 'Dirección del botón', 'url', '/contacto/', 'Ej.: /contacto/ o https://…'],
                ],
            ],
            'Ediciones' => [
                'campos' => [
                    ['actual_titulo', 'Título de la edición actual', 'text', 'Edición actual', 'La edición más reciente, en grande.'],
                    ['anteriores_titulo', 'Título de las anteriores', 'text', 'Ediciones anteriores', 'Todas las demás, de la más reciente a la más antigua.'],
                ],
            ],
        ],
    ];
    return $grupos;
});

add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=' . INAP_REVISTA, 'Página de la revista', 'Página de la revista', INAP_CAP, 'inap_revista', fn () => inap_ajustes_pagina('inap_revista'));
});

/* ── Contenido inicial ────────────────────────────────────────────────────── */

/** Las 6 ediciones de los diseños (portadas de Figma), una sola vez. Marcadas como contenido de ejemplo. */
function inap_semilla_revista(): void
{
    if (get_option('inap_semilla_revista')) {
        return;
    }
    update_option('inap_semilla_revista', INAP_VERSION, false);
    $issuu = 'https://issuu.com/inapgobgt/docs/';
    $ediciones = [
        [2, 'Innovación creativa y descentralización en la administración pública', '2da. edición', 'Sep.–dic. 2022', '2022-12-01', ''],
        [3, 'El desarrollo institucional como propósito del INAP', '3ra. edición', 'Ene.–jun. 2023', '2023-06-01', ''],
        [4, 'Retos y desafíos en la innovación de la gestión pública', '4ta. edición', 'Jul.–dic. 2023', '2023-12-01', ''],
        [5, '45 años. Un legado que mira al futuro', '5ta. edición', 'Ago. 2025', '2025-08-01', $issuu . 'revista_5ta_edici_n'],
        [6, 'En 2025 expandimos la excelencia formativa en el país', '6ta. edición', 'Dic. 2025', '2025-12-01', $issuu . 'revista_6_edicion'],
        [7, 'La revolución digital en los servicios institucionales', '7ma. edición', 'Mayo 2026', '2026-05-01', $issuu . 'revista_7_edicio_n'],
    ];
    foreach ($ediciones as [$n, $titulo, $edicion, $fecha, $publicada, $enlace]) {
        $id = wp_insert_post([
            'post_type' => INAP_REVISTA, 'post_status' => 'publish', 'post_title' => $titulo,
            'post_date' => "{$publicada} 09:00:00",
        ]);
        if (!$id || is_wp_error($id)) {
            continue;
        }
        update_post_meta($id, '_inap_edicion', $edicion);
        update_post_meta($id, '_inap_fecha', $fecha);
        update_post_meta($id, '_inap_enlace', $enlace);
        update_post_meta($id, '_inap_ejemplo', '1');
        if ($foto = inap_semilla_foto("revista-{$n}.jpg")) {
            update_post_meta($foto, '_wp_attachment_image_alt', '');
            wp_update_post(['ID' => $foto, 'post_title' => "Portada de la revista, {$edicion}"]);
            set_post_thumbnail($id, $foto);
        }
    }
}
