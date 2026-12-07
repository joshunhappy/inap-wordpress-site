<?php
/**
 * Páginas de sección (Figma fila «PÁGINAS DE SECCIÓN»): Institución, y después Formación, Fortalecimiento
 * y Recursos. Cada una es una ruta propia (/institucion/…) con encabezado, tarjeta destacada y grupos de
 * tarjetas de sección (Section Card). Todo se edita en Secciones › <nombre>.
 *
 * Para agregar una página: una entrada en inap_secciones() y sus campos en inap_seccion_campos().
 */

defined('ABSPATH') || exit;

/** Tarjetas por grupo (las que sobran vienen vacías, para agregar una sin tocar el tema). */
const INAP_SECCION_TARJETAS = 4;

/** Páginas de sección: clave => [dirección, nombre en el menú del administrador]. */
function inap_secciones(): array
{
    return [
        'institucion' => ['/institucion/', 'Institución'],
    ];
}

function inap_seccion_url(string $clave): string
{
    return home_url(inap_secciones()[$clave][0]);
}

function inap_seccion_txt(string $clave, string $campo): string
{
    return inap_ajuste("inap_seccion_{$clave}", $campo);
}

/* ── Rutas ────────────────────────────────────────────────────────────────── */

add_action('init', function () {
    foreach (inap_secciones() as $clave => [$ruta]) {
        add_rewrite_rule('^' . trim($ruta, '/') . '/?$', 'index.php?inap_seccion=' . $clave, 'top');
    }
});
add_filter('query_vars', fn ($v) => array_merge($v, ['inap_seccion']));
add_filter('template_include', fn ($t) => isset(inap_secciones()[get_query_var('inap_seccion')]) ? get_theme_file_path('templates/seccion.php') : $t);
add_filter('document_title_parts', function ($partes) {
    $clave = get_query_var('inap_seccion');
    if (isset(inap_secciones()[$clave])) {
        $partes['title'] = inap_seccion_txt($clave, 'titulo');
    }
    return $partes;
});

/**
 * Grupos con sus tarjetas visibles: [['id', 'titulo', 'intro', 'tarjetas' => [[icono, titulo, texto, meta, url], …]], …].
 * Una tarjeta sale si está marcada «Mostrar» y tiene título; un grupo sin tarjetas no sale.
 */
function inap_seccion_grupos(string $clave): array
{
    $t = fn (string $campo) => inap_seccion_txt($clave, $campo);
    $grupos = [];
    foreach (inap_seccion_def($clave)['grupos'] as $g => $def) {
        $tarjetas = [];
        for ($n = 1; $n <= INAP_SECCION_TARJETAS; $n++) {
            $p = "g{$g}_t{$n}_";
            if ($t("{$p}mostrar") === '1' && $t("{$p}titulo") !== '') {
                $tarjetas[] = ['icono' => $t("{$p}icono"), 'titulo' => $t("{$p}titulo"), 'texto' => $t("{$p}texto"), 'meta' => $t("{$p}meta"), 'url' => $t("{$p}url")];
            }
        }
        if ($tarjetas && $t("g{$g}_titulo") !== '') {
            $grupos[] = ['id' => sanitize_title($t("g{$g}_titulo")), 'titulo' => $t("g{$g}_titulo"), 'intro' => $t("g{$g}_intro"), 'tarjetas' => $tarjetas];
        }
    }
    return $grupos;
}

/** «Nombre | descripción» por renglón → [[nombre, descripción], …]. */
function inap_seccion_lista(string $texto): array
{
    $lista = [];
    foreach (preg_split('/\R/', $texto) as $linea) {
        [$nombre, $desc] = array_map('trim', explode('|', $linea, 2)) + [1 => ''];
        if ($nombre !== '') {
            $lista[] = [$nombre, $desc];
        }
    }
    return $lista;
}

/* ── Contenido de cada página (textos de los diseños) ─────────────────────── */

/**
 * Definición de una página: destacado y grupos de tarjetas, cada tarjeta = [icono, título, texto, meta, dirección].
 * 'quienes' = bloque Misión, Visión y Valores (solo Institución).
 */
function inap_seccion_def(string $clave): array
{
    return match ($clave) {
        'institucion' => [
            'titulo' => 'Institución',
            'intro' => 'El INAP es el órgano técnico de la Administración Pública responsable del desarrollo administrativo de las instituciones del Estado, para que sean eficientes y eficaces (Decreto 25-80 del Congreso de la República).',
            'destacado' => ['scale', 'Marco legal y organigrama', 'Ley Orgánica, Reglamento Orgánico Interno, Plan Estratégico Institucional y organigrama 2024.', 'Ver documentos', ''],
            'quienes' => true,
            'grupos' => [
                1 => ['Conócenos', '', [
                    ['users', 'Autoridades', 'Junta Directiva y Despacho Superior.', 'Gerencia y subgerencias', ''],
                    ['scale', 'Marco legal y organigrama', 'Ley Orgánica, reglamentos, pacto colectivo y organigrama.', '6 documentos', ''],
                    ['shield-check', 'Salud y seguridad ocupacional', 'Nuestro compromiso con el bienestar del personal.', '', ''],
                ]],
                2 => ['Direcciones sustantivas', 'Las cuatro direcciones que llevan a cabo el trabajo de fortalecimiento.', [
                    ['building-2', 'DIFOGI', 'Dirección para el Fortalecimiento de la Gestión Institucional.', '3 departamentos', ''],
                    ['file-search', 'DIADI', 'Dirección de Investigación y Análisis para el Desarrollo Institucional.', '3 departamentos', ''],
                    ['map-pin', 'DIDE', 'Dirección de Delegaciones.', '3 delegaciones regionales', '/institucion/delegaciones/'],
                    ['chart-no-axes-column', 'DEGI', 'Dirección de Evaluación y Gestión Institucional.', '2 departamentos', ''],
                ]],
                3 => ['Contacto y empleo', '', [
                    ['map-pin', 'Nuestras delegaciones', 'Oficinas en Petén, Cobán y Noroccidente.', '3 delegaciones', '/institucion/delegaciones/'],
                    ['phone', 'Directorio', 'Teléfonos y correos de las unidades del INAP.', 'Directorio', ''],
                    ['user', 'Trabaja con nosotros', 'Buzón de empleo y plazas disponibles.', 'Buzón de empleo', ''],
                    ['eye', 'Transparencia', 'Información pública de oficio (LAIP).', '29 numerales', '/transparencia/'],
                ]],
            ],
        ],
    };
}

/* ── Textos editables (Secciones › <página>) ──────────────────────────────── */

add_filter('inap_ajustes_grupos', function (array $grupos) {
    foreach (inap_secciones() as $clave => [$ruta, $nombre]) {
        $def = inap_seccion_def($clave);
        [$d_icono, $d_titulo, $d_texto, $d_boton, $d_url] = $def['destacado'];
        $secciones = [
            'Encabezado' => [
                'campos' => [
                    ['titulo', 'Título', 'text', $def['titulo'], 'También es el nombre en el breadcrumb.'],
                    ['intro', 'Descripción', 'textarea', $def['intro'], ''],
                ],
            ],
            'Tarjeta destacada' => [
                'intro' => 'La tarjeta gris a la derecha del título (debajo, en celular). Sin dirección, no sale el botón.',
                'campos' => [
                    ['destacado_mostrar', 'Mostrar', 'checkbox', '1', ''],
                    ['destacado_icono', 'Ícono', 'icono', $d_icono, 'Solo en computadora.'],
                    ['destacado_titulo', 'Título', 'text', $d_titulo, ''],
                    ['destacado_texto', 'Texto', 'textarea', $d_texto, ''],
                    ['destacado_boton', 'Texto del botón', 'text', $d_boton, ''],
                    ['destacado_url', 'Dirección del botón', 'url', $d_url, 'Ej.: /transparencia/ o https://…'],
                ],
            ],
        ];
        if (!empty($def['quienes'])) {
            $secciones['Quiénes somos'] = [
                'intro' => 'Misión, visión y valores, antes de las tarjetas.',
                'campos' => [
                    ['quienes_mostrar', 'Mostrar', 'checkbox', '1', ''],
                    ['quienes_titulo', 'Título', 'text', 'Quiénes somos', ''],
                    ['mision', 'Misión', 'textarea', 'Diseñar e implementar procesos de fortalecimiento de las capacidades de gestión de las instituciones públicas a través de la investigación, asistencia técnica, asesoría administrativa, formación y capacitación por competencias, para garantizar el logro de resultados institucionales que generen valor público.', ''],
                    ['vision', 'Visión', 'textarea', 'Al año 2035, ser la institución referente en el fortalecimiento de la gestión pública, para propiciar que las instituciones del sector público produzcan de forma efectiva bienes y servicios públicos destinados a la sociedad en general.', ''],
                    ['valores_titulo', 'Título de los valores', 'text', 'Valores', ''],
                    ['valores', 'Valores', 'textarea', "Eficiencia | Usamos los recursos de forma efectiva para dar un servicio de calidad.\nInnovación | Introducimos cambios que responden a las necesidades de nuestros usuarios.\nMejora continua | Proponemos mejoras para elevar la calidad de los servicios públicos.\nTransparencia | Ponemos a disposición el manejo y la ejecución de los recursos.\nEficacia | Cumplimos nuestras metas para fortalecer la gestión de las instituciones.", 'Uno por renglón: «Nombre | descripción».'],
                ],
            ];
        }
        foreach ($def['grupos'] as $g => [$g_titulo, $g_intro, $tarjetas]) {
            $campos = [
                ["g{$g}_titulo", 'Título del grupo', 'text', $g_titulo, 'Un grupo sin tarjetas no sale.'],
                ["g{$g}_intro", 'Texto bajo el título', 'textarea', $g_intro, ''],
            ];
            for ($n = 1; $n <= INAP_SECCION_TARJETAS; $n++) {
                [$icono, $titulo, $texto, $meta, $url] = $tarjetas[$n - 1] ?? ['file-text', '', '', '', ''];
                $p = "g{$g}_t{$n}_";
                $campos[] = ["{$p}mostrar", "Tarjeta {$n}: mostrar", 'checkbox', $titulo !== '' ? '1' : '0', $titulo === '' ? 'Libre: escribe el título y marca «Mostrar».' : ''];
                $campos[] = ["{$p}icono", "Tarjeta {$n}: ícono", 'icono', $icono, ''];
                $campos[] = ["{$p}titulo", "Tarjeta {$n}: título", 'text', $titulo, ''];
                $campos[] = ["{$p}texto", "Tarjeta {$n}: texto", 'textarea', $texto, ''];
                $campos[] = ["{$p}meta", "Tarjeta {$n}: línea de abajo", 'text', $meta, 'Por ejemplo «6 documentos».'];
                $campos[] = ["{$p}url", "Tarjeta {$n}: dirección", 'url', $url, 'Sin dirección, la tarjeta sale sin enlace (sin flecha).'];
            }
            $secciones["Grupo {$g}: {$g_titulo}"] = ['campos' => $campos];
        }
        $grupos["inap_seccion_{$clave}"] = [
            'pagina' => $nombre,
            'intro' => "Textos y tarjetas de la página {$nombre}. Las tarjetas salen en este orden: 3 por fila si el grupo tiene 3, si no, 2 por fila.",
            'ver' => $ruta,
            'secciones' => $secciones,
        ];
    }
    return $grupos;
});

add_action('admin_menu', function () {
    $primera = array_key_first(inap_secciones());
    add_menu_page('Secciones', 'Secciones', INAP_CAP, "inap_seccion_{$primera}", fn () => inap_ajustes_pagina("inap_seccion_{$primera}"), 'dashicons-screenoptions', 24);
    foreach (inap_secciones() as $clave => [, $nombre]) {
        add_submenu_page("inap_seccion_{$primera}", "Secciones: {$nombre}", $nombre, INAP_CAP, "inap_seccion_{$clave}", $clave === $primera ? '' : fn () => inap_ajustes_pagina("inap_seccion_{$clave}"));
    }
});

/* ── Menús que apuntaban a «#» ────────────────────────────────────────────── */

function inap_semilla_secciones(): void
{
    if (get_option('inap_semilla_secciones')) {
        return;
    }
    update_option('inap_semilla_secciones', INAP_VERSION, false);
    $destinos = [
        'Institución' => inap_seccion_url('institucion'),
        'Conócenos' => inap_seccion_url('institucion'),
        'Quiénes somos' => inap_seccion_url('institucion') . '#quienes-somos',
        'Misión y visión' => inap_seccion_url('institucion') . '#quienes-somos',
    ];
    foreach (wp_get_nav_menus() as $menu) {
        foreach ((array) wp_get_nav_menu_items($menu) as $item) {
            if (isset($destinos[$item->title]) && in_array($item->url, ['#', ''], true)) {
                update_post_meta($item->ID, '_menu_item_url', $destinos[$item->title]);
            }
        }
    }
}
