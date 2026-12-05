<?php
/**
 * Nuestras delegaciones: página /institucion/delegaciones/ (ruta propia) con la tarjeta «Sede central»
 * (dirección y teléfono de Ajustes › INAP) y hasta 4 delegaciones regionales.
 * Todo se edita en Contacto › Página de delegaciones.
 */

defined('ABSPATH') || exit;

const INAP_DELEGACIONES_MAX = 4;

/* ── Ruta ─────────────────────────────────────────────────────────────────── */

add_action('init', function () {
    add_rewrite_rule('^institucion/delegaciones/?$', 'index.php?inap_delegaciones=1', 'top');
    // La dirección del primer diseño; los enlaces viejos llevan a la nueva.
    add_rewrite_rule('^delegaciones/?$', 'index.php?inap_delegaciones=2', 'top');
});
add_filter('query_vars', fn ($v) => array_merge($v, ['inap_delegaciones']));
add_action('template_redirect', function () {
    if (get_query_var('inap_delegaciones') === '2') {
        wp_safe_redirect(inap_delegaciones_url(), 301);
        exit;
    }
});
add_filter('template_include', fn ($t) => get_query_var('inap_delegaciones') ? get_theme_file_path('templates/delegaciones.php') : $t);
add_filter('document_title_parts', function ($partes) {
    if (get_query_var('inap_delegaciones')) {
        $partes['title'] = inap_delegaciones_txt('titulo');
    }
    return $partes;
});

function inap_delegaciones_url(): string
{
    return home_url('/institucion/delegaciones/');
}

function inap_delegaciones_txt(string $clave): string
{
    return inap_ajuste('inap_delegaciones', $clave);
}

/** Delegaciones marcadas «Mostrar» y con nombre: [['nombre', 'direccion', 'correo', 'telefono'], …]. */
function inap_delegaciones(): array
{
    $lista = [];
    for ($i = 1; $i <= INAP_DELEGACIONES_MAX; $i++) {
        $d = fn ($k) => inap_delegaciones_txt("d{$i}_{$k}");
        if ($d('mostrar') === '1' && $d('nombre') !== '') {
            $lista[] = ['nombre' => $d('nombre'), 'direccion' => $d('direccion'), 'correo' => $d('correo'), 'telefono' => $d('telefono')];
        }
    }
    return $lista;
}

/* ── Textos editables (Contacto › Página de delegaciones) ─────────────────── */

add_filter('inap_ajustes_grupos', function (array $grupos) {
    $ejemplo = [
        1 => ['Petén', "Gobernación Departamental de Petén, Parque Central, Ciudad de Flores, Petén", 'peten@inap.gob.gt', '(+502) 7867-5598'],
        2 => ['Norte', 'Palacio Departamental, 2.ª calle 2-11, oficina 07, primer nivel, Cobán, Alta Verapaz', 'delegacionregionalnorte@inap.gob.gt', '(+502) 7952-9706'],
        3 => ['Noroccidente', '', 'noroccidente@inap.gob.gt', '(+502) 3573-4646'],
        4 => ['', '', '', ''],
    ];
    $secciones = [
        'Encabezado' => [
            'campos' => [
                ['titulo', 'Título', 'text', 'Nuestras delegaciones', 'También es el nombre en el breadcrumb.'],
                ['intro', 'Descripción', 'textarea', 'El INAP cuenta con tres delegaciones regionales para acercar sus servicios a las instituciones y a los servidores públicos de los departamentos.', ''],
            ],
        ],
        'Tarjeta «Sede central»' => [
            'intro' => 'A la derecha del título (al final en celular). La dirección y el teléfono salen de Ajustes › INAP. El botón lleva a Contacto.',
            'campos' => [
                ['sede_mostrar', 'Mostrar', 'checkbox', '1', ''],
                ['sede_titulo', 'Título', 'text', 'Sede central', ''],
                ['sede_boton', 'Texto del botón', 'text', 'Ir a Contacto', ''],
            ],
        ],
        'Delegaciones regionales' => [
            'campos' => [
                ['regionales_titulo', 'Título', 'text', 'Delegaciones regionales', ''],
                ['etiqueta', 'Etiqueta de cada tarjeta', 'text', 'Delegación regional', 'La etiqueta azul sobre el nombre. Vacía = no sale.'],
            ],
        ],
    ];
    foreach ($ejemplo as $i => [$nombre, $direccion, $correo, $telefono]) {
        $secciones["Delegación {$i}"] = [
            'intro' => $i === 4 ? 'Libre para una delegación nueva: escribe el nombre y marca «Mostrar».' : '',
            'campos' => [
                ["d{$i}_mostrar", 'Mostrar', 'checkbox', $nombre !== '' ? '1' : '0', ''],
                ["d{$i}_nombre", 'Nombre', 'text', $nombre, 'Sin nombre, la tarjeta no sale.'],
                ["d{$i}_direccion", 'Dirección', 'textarea', $direccion, 'Vacía = no sale la línea.'],
                ["d{$i}_correo", 'Correo', 'email', $correo, ''],
                ["d{$i}_telefono", 'Teléfono', 'text', $telefono, 'Como se lee, por ejemplo (+502) 7867-5598.'],
            ],
        ];
    }
    $grupos['inap_delegaciones'] = [
        'pagina' => 'Página de delegaciones',
        'intro' => 'Textos y datos de la página Nuestras delegaciones. Las tarjetas salen en este orden.',
        'ver' => '/institucion/delegaciones/',
        'secciones' => $secciones,
    ];
    return $grupos;
});

add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=' . INAP_MENSAJE, 'Página de delegaciones', 'Página de delegaciones', INAP_CAP, 'inap_delegaciones', fn () => inap_ajustes_pagina('inap_delegaciones'));
});

/* ── Enlaces que apuntaban a «#» ──────────────────────────────────────────── */

/**
 * Una vez: los menús («Preguntas frecuentes», «Nuestras delegaciones») y las tarjetas de Contacto
 * que aún llevan a «#» pasan a las páginas nuevas.
 */
function inap_semilla_ayuda(): void
{
    if (get_option('inap_semilla_ayuda')) {
        return;
    }
    update_option('inap_semilla_ayuda', INAP_VERSION, false);
    $destinos = ['Preguntas frecuentes' => inap_preguntas_url(), 'Nuestras delegaciones' => inap_delegaciones_url(), 'Delegaciones' => inap_delegaciones_url()];
    foreach (wp_get_nav_menus() as $menu) {
        foreach ((array) wp_get_nav_menu_items($menu) as $item) {
            if (isset($destinos[$item->title]) && in_array($item->url, ['#', ''], true)) {
                update_post_meta($item->ID, '_menu_item_url', $destinos[$item->title]);
            }
        }
    }
}
