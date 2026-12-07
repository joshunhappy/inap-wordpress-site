<?php
/**
 * Preguntas frecuentes: página /preguntas-frecuentes/ (ruta propia) con las preguntas agrupadas,
 * el índice «En esta página» y la tarjeta «¿No encuentras tu respuesta?» → Contacto.
 *
 * Cada pregunta es una entrada del tipo «inap_pregunta» (Preguntas frecuentes en el menú):
 * título = pregunta, contenido = respuesta, «Grupo» = uno de los grupos de la página, «Orden» = posición.
 * Textos y grupos en Preguntas frecuentes › Página de preguntas.
 */

defined('ABSPATH') || exit;

const INAP_PREGUNTA = 'inap_pregunta';

/* ── Ruta ─────────────────────────────────────────────────────────────────── */

add_action('init', fn () => add_rewrite_rule('^preguntas-frecuentes/?$', 'index.php?inap_preguntas=1', 'top'));
add_filter('query_vars', fn ($v) => array_merge($v, ['inap_preguntas']));
add_filter('template_include', fn ($t) => get_query_var('inap_preguntas') ? get_theme_file_path('templates/preguntas.php') : $t);
add_filter('document_title_parts', function ($partes) {
    if (get_query_var('inap_preguntas')) {
        $partes['title'] = inap_preguntas_txt('titulo');
    }
    return $partes;
});

function inap_preguntas_url(): string
{
    return home_url('/preguntas-frecuentes/');
}

function inap_preguntas_txt(string $clave): string
{
    return inap_ajuste('inap_preguntas', $clave);
}

/** Grupos en el orden de la página, uno por renglón. */
function inap_preguntas_grupos(): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', inap_preguntas_txt('grupos')))));
}

/**
 * Preguntas publicadas por grupo, en el orden de los grupos: [['titulo' => …, 'id' => ancla, 'preguntas' => [WP_Post…]], …].
 * Una pregunta con un grupo que ya no existe va al final, en «Otras preguntas».
 */
function inap_preguntas_por_grupo(): array
{
    $grupos = array_fill_keys(inap_preguntas_grupos(), []);
    $otras = [];
    $preguntas = get_posts(['post_type' => INAP_PREGUNTA, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC']]);
    foreach ($preguntas as $p) {
        $g = (string) get_post_meta($p->ID, '_inap_grupo', true);
        array_key_exists($g, $grupos) ? $grupos[$g][] = $p : $otras[] = $p;
    }
    if ($otras) {
        $grupos['Otras preguntas'] = array_merge($grupos['Otras preguntas'] ?? [], $otras);
    }
    $salida = [];
    foreach ($grupos as $titulo => $lista) {
        if ($lista) {
            $salida[] = ['titulo' => $titulo, 'id' => sanitize_title($titulo), 'preguntas' => $lista];
        }
    }
    return $salida;
}

/* ── Preguntas (tipo de contenido) ────────────────────────────────────────── */

add_action('init', function () {
    register_post_type(INAP_PREGUNTA, [
        'labels' => [
            'name' => 'Preguntas frecuentes', 'singular_name' => 'Pregunta', 'menu_name' => 'Preguntas frecuentes',
            'all_items' => 'Todas las preguntas', 'add_new' => 'Agregar pregunta', 'add_new_item' => 'Agregar pregunta',
            'edit_item' => 'Editar pregunta', 'new_item' => 'Nueva pregunta', 'search_items' => 'Buscar preguntas',
            'not_found' => 'Aún no hay preguntas.', 'not_found_in_trash' => 'No hay preguntas en la papelera.',
        ],
        'public' => false,
        'show_ui' => true,
        'menu_position' => 25,
        'menu_icon' => 'dashicons-editor-help',
        'supports' => ['title', 'editor', 'page-attributes'],
        'capability_type' => 'page',
        'map_meta_cap' => true,
    ]);
});

// Editor clásico: la respuesta es un texto corto, con enlaces a lo sumo.
add_filter('use_block_editor_for_post_type', fn ($usar, $tipo) => $tipo === INAP_PREGUNTA ? false : $usar, 10, 2);
add_filter('enter_title_here', fn ($t, $post) => $post->post_type === INAP_PREGUNTA ? 'Escribe la pregunta' : $t, 10, 2);

add_action('add_meta_boxes_' . INAP_PREGUNTA, function () {
    add_meta_box('inap_pregunta_grupo', 'Grupo', function (WP_Post $post) {
        wp_nonce_field('inap_pregunta', '_inap_pregunta');
        $actual = (string) get_post_meta($post->ID, '_inap_grupo', true);
        $grupos = inap_preguntas_grupos();
        echo '<p><label for="inap-grupo" class="screen-reader-text">Grupo</label><select id="inap-grupo" name="inap_grupo" class="widefat">';
        foreach ($grupos as $g) {
            printf('<option value="%s"%s>%s</option>', esc_attr($g), selected($g, $actual, false), esc_html($g));
        }
        if ($actual !== '' && !in_array($actual, $grupos, true)) {
            printf('<option value="%s" selected>%s (ya no está en la lista)</option>', esc_attr($actual), esc_html($actual));
        }
        echo '</select></p>';
        printf('<p class="description">La pregunta sale bajo este título. Los grupos se cambian en <a href="%s">Página de preguntas</a>.</p>', esc_url(admin_url('edit.php?post_type=' . INAP_PREGUNTA . '&page=inap_preguntas')));
    }, INAP_PREGUNTA, 'side', 'high');
    // «Atributos de página» se llama «Orden» y solo deja el número.
    remove_meta_box('pageparentdiv', INAP_PREGUNTA, 'side');
    add_meta_box('inap_pregunta_orden', 'Orden', function (WP_Post $post) {
        printf('<p><label for="menu_order">Posición dentro del grupo</label> <input id="menu_order" name="menu_order" type="number" class="small-text" value="%d" /></p><p class="description">La de número más bajo va primero.</p>', (int) $post->menu_order);
    }, INAP_PREGUNTA, 'side');
});

add_action('save_post_' . INAP_PREGUNTA, function ($id) {
    if (!wp_verify_nonce($_POST['_inap_pregunta'] ?? '', 'inap_pregunta') || !current_user_can('edit_post', $id)) {
        return;
    }
    update_post_meta($id, '_inap_grupo', sanitize_text_field(wp_unslash($_POST['inap_grupo'] ?? '')));
});

add_filter('manage_' . INAP_PREGUNTA . '_posts_columns', fn ($c) => ['cb' => $c['cb'], 'title' => 'Pregunta', 'inap_grupo' => 'Grupo', 'inap_orden' => 'Orden', 'date' => $c['date']]);
add_action('manage_' . INAP_PREGUNTA . '_posts_custom_column', function ($col, $id) {
    if ($col === 'inap_grupo') {
        echo esc_html((string) get_post_meta($id, '_inap_grupo', true) ?: '—');
    } elseif ($col === 'inap_orden') {
        echo (int) get_post_field('menu_order', $id);
    }
}, 10, 2);
// La lista del administrador, en el orden de la página.
add_action('pre_get_posts', function (WP_Query $q) {
    if (is_admin() && $q->is_main_query() && $q->get('post_type') === INAP_PREGUNTA && !$q->get('orderby')) {
        $q->set('orderby', ['menu_order' => 'ASC', 'title' => 'ASC']);
    }
});

/* ── Textos editables (Preguntas frecuentes › Página de preguntas) ────────── */

add_filter('inap_ajustes_grupos', function (array $grupos) {
    $grupos['inap_preguntas'] = [
        'pagina' => 'Página de preguntas',
        'intro' => 'Textos y grupos de la página Preguntas frecuentes. Las preguntas se escriben en Preguntas frecuentes › Agregar pregunta.',
        'ver' => '/preguntas-frecuentes/',
        'secciones' => [
            'Encabezado' => [
                'campos' => [
                    ['titulo', 'Título', 'text', 'Preguntas frecuentes', 'También es el nombre en el breadcrumb.'],
                    ['intro', 'Descripción', 'textarea', 'Respuestas a las dudas más comunes sobre inscripción, constancias, servicios para instituciones y nuestras sedes.', ''],
                ],
            ],
            'Grupos' => [
                'campos' => [
                    ['grupos', 'Grupos', 'textarea', "Cursos e inscripción\nConstancias y certificaciones\nPara instituciones\nSedes e información pública", 'Uno por renglón, en el orden de la página. Cada uno sale como título, con sus preguntas debajo, y en el índice «En esta página». Si cambias el nombre de un grupo, vuelve a elegirlo en sus preguntas.'],
                    ['indice_titulo', 'Título del índice', 'text', 'En esta página', 'El índice sale solo en computadora.'],
                ],
            ],
            'Tarjeta «¿No encuentras tu respuesta?»' => [
                'intro' => 'A la derecha del título (al final en celular). Lleva a Contacto.',
                'campos' => [
                    ['tarjeta_mostrar', 'Mostrar', 'checkbox', '1', ''],
                    ['tarjeta_titulo', 'Título', 'text', '¿No encuentras tu respuesta?', ''],
                    ['tarjeta_texto', 'Texto', 'textarea', 'Escríbenos desde el formulario de contacto y te responderemos al correo que indiques.', ''],
                    ['tarjeta_boton', 'Texto del botón', 'text', 'Ir a Contacto', ''],
                ],
            ],
        ],
    ];
    return $grupos;
});

add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=' . INAP_PREGUNTA, 'Página de preguntas', 'Página de preguntas', INAP_CAP, 'inap_preguntas', fn () => inap_ajustes_pagina('inap_preguntas'));
});

/* ── Contenido inicial ────────────────────────────────────────────────────── */

/** Las 10 preguntas de los diseños, una sola vez. Marcadas como contenido de ejemplo. */
function inap_semilla_preguntas(): void
{
    if (get_option('inap_semilla_preguntas')) {
        return;
    }
    update_option('inap_semilla_preguntas', INAP_VERSION, false);
    $preguntas = [
        ['Cursos e inscripción', '¿Cómo me inscribo en un curso?', 'Crea tu cuenta, elige el curso y completa el formulario de inscripción. Recibirás un correo con los pasos para acceder al Aula Virtual.'],
        ['Cursos e inscripción', '¿Los cursos tienen costo?', 'Depende del programa. Cada curso indica si es gratuito o el monto de inscripción y las formas de pago.'],
        ['Cursos e inscripción', '¿Por qué debo completar mi perfil?', 'Tu puesto y tu institución aparecen en tu constancia y en los reportes del INAP. Te los pedimos una sola vez, al inscribirte en tu primer curso.'],
        ['Cursos e inscripción', '¿Dónde recibo las clases?', 'En el Aula Virtual. Al confirmar tu inscripción recibes por correo el enlace y tus datos de acceso.'],
        ['Constancias y certificaciones', '¿Qué diferencia hay entre constancia y certificación?', 'La constancia acredita tu participación; la certificación valida tus competencias mediante una evaluación.'],
        ['Constancias y certificaciones', '¿Dónde descargo mi constancia?', 'En Mi cuenta, en la lista de tus cursos, cuando el curso aparece como aprobado.'],
        ['Para instituciones', '¿Mi institución puede inscribir a un grupo?', 'Sí. Desde «Para instituciones» puedes solicitar inscripción grupal o un programa a la medida.'],
        ['Para instituciones', '¿Qué servicios ofrece el INAP a las instituciones?', 'Cursos, diplomados, maestrías y doctorados, y asistencia técnica. Consulta la agenda de servicios de fortalecimiento institucional.'],
        ['Sedes e información pública', '¿El INAP atiende fuera de la Ciudad de Guatemala?', 'Sí. Tiene delegaciones regionales en Petén, Cobán (Norte) y Noroccidente. Sus direcciones y teléfonos están en <a href="' . esc_url(inap_delegaciones_url()) . '">Nuestras delegaciones</a>.'],
        ['Sedes e información pública', '¿Cómo solicito información pública?', 'Desde <a href="' . esc_url(home_url('/transparencia/')) . '">Transparencia</a>, con el formulario de solicitud de información pública. Por ley, la respuesta llega en un plazo de 10 días hábiles.'],
    ];
    foreach ($preguntas as $i => [$grupo, $titulo, $respuesta]) {
        $id = wp_insert_post([
            'post_type' => INAP_PREGUNTA, 'post_status' => 'publish', 'post_title' => $titulo,
            'post_content' => $respuesta, 'menu_order' => $i + 1,
        ]);
        if ($id && !is_wp_error($id)) {
            update_post_meta($id, '_inap_grupo', $grupo);
            update_post_meta($id, '_inap_ejemplo', '1');
        }
    }
}
