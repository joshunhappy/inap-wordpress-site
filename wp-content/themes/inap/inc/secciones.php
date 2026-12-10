<?php
/**
 * Páginas de sección (Figma fila «PÁGINAS DE SECCIÓN»): Formación, Fortalecimiento, Recursos e Institución.
 * Cada una es una ruta propia (/formacion/…) con encabezado (y botones), tarjeta destacada y grupos de
 * tarjetas de sección (Section Card) o de chips; Recursos lleva además el bloque de la revista
 * (inc/revista.php). Todo se edita en Secciones › <nombre>.
 *
 * Para agregar una página: una entrada en inap_secciones() y su contenido en inap_seccion_def().
 */

defined('ABSPATH') || exit;

/** Centro de Consulta Digital del INAP y documentos del INAP en Issuu (la revista). */
const INAP_CECODINAP = 'https://cecodinap.inap.gob.gt/';
const INAP_ISSUU = 'https://issuu.com/inapgobgt/docs/';

/** Tarjetas por grupo (las que sobran vienen vacías, para agregar una sin tocar el tema). */
const INAP_SECCION_TARJETAS = 6;

/** Páginas de sección: clave => [dirección, nombre en el menú del administrador]. */
function inap_secciones(): array
{
    return [
        'formacion' => ['/formacion/', 'Formación'],
        'fortalecimiento' => ['/fortalecimiento/', 'Fortalecimiento'],
        'recursos' => ['/recursos/', 'Recursos'],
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
 * Grupos visibles: [['id', 'titulo', 'intro', 'tarjetas' => [[icono, titulo, texto, meta, url], …], 'chips' => [[nombre, url], …]], …].
 * Una tarjeta sale si está marcada «Mostrar» y tiene título; un grupo sin tarjetas ni chips no sale.
 */
function inap_seccion_grupos(string $clave): array
{
    $t = fn (string $campo) => inap_seccion_txt($clave, $campo);
    $grupos = [];
    foreach (inap_seccion_def($clave)['grupos'] as $g => $def) {
        if (is_string($def[2])) {
            // Grupo de chips: «Nombre» o «Nombre | dirección»; sin dirección, a la agenda académica.
            $chips = array_map(fn ($c) => [$c[0], $c[1] !== '' ? $c[1] : inap_seccion_plataforma()], inap_seccion_lista($t("g{$g}_chips")));
            if ($chips && $t("g{$g}_titulo") !== '') {
                $grupos[] = ['id' => sanitize_title($t("g{$g}_titulo")), 'titulo' => $t("g{$g}_titulo"), 'intro' => $t("g{$g}_intro"), 'tarjetas' => [], 'chips' => $chips];
            }
            continue;
        }
        $tarjetas = [];
        for ($n = 1; $n <= INAP_SECCION_TARJETAS; $n++) {
            $p = "g{$g}_t{$n}_";
            if ($t("{$p}mostrar") === '1' && $t("{$p}titulo") !== '') {
                $tarjetas[] = ['icono' => $t("{$p}icono"), 'titulo' => $t("{$p}titulo"), 'texto' => $t("{$p}texto"), 'meta' => $t("{$p}meta"), 'url' => $t("{$p}url")];
            }
        }
        if ($tarjetas && $t("g{$g}_titulo") !== '') {
            $grupos[] = ['id' => sanitize_title($t("g{$g}_titulo")), 'titulo' => $t("g{$g}_titulo"), 'intro' => $t("g{$g}_intro"), 'tarjetas' => $tarjetas, 'chips' => []];
        }
    }
    return $grupos;
}

/** Botones visibles del encabezado: [[texto, url], …]. Sale si está marcado y tiene texto y dirección. */
function inap_seccion_botones(string $clave): array
{
    $botones = [];
    for ($n = 1; $n <= count(inap_seccion_def($clave)['botones'] ?? []); $n++) {
        $texto = inap_seccion_txt($clave, "boton{$n}_texto");
        $url = inap_seccion_txt($clave, "boton{$n}_url");
        if (inap_seccion_txt($clave, "boton{$n}_mostrar") === '1' && $texto !== '' && $url !== '') {
            $botones[] = [$texto, $url];
        }
    }
    return $botones;
}

/**
 * Columnas de un grupo en computadora: 2 si tiene 1, 2 o 4 tarjetas; si no, 3 (la última fila queda a la izquierda).
 */
function inap_seccion_columnas(int $tarjetas): int
{
    return in_array($tarjetas, [1, 2, 4], true) ? 2 : 3;
}

/**
 * Direcciones de Ajustes › INAP para los valores iniciales. Se leen de la opción directamente: inap_ajuste()
 * llamaría a inap_ajustes_grupos() desde su propio filtro.
 */
function inap_seccion_plataforma(): string
{
    return untrailingslashit(((array) get_option('inap_ajustes', []))['plataforma_url'] ?? '' ?: INAP_PLATAFORMA);
}

function inap_seccion_aula(): string
{
    return ((array) get_option('inap_ajustes', []))['aula_url'] ?? '';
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
 * Definición de una página: botones [[texto, dirección], …], destacado y grupos. Grupo = [título, texto,
 * tarjetas] con tarjeta = [icono, título, texto, meta, dirección], o [título, texto, 'chips por renglón'].
 * 'quienes' = bloque Misión, Visión y Valores (solo Institución). 'revista' = bloque de la revista (solo
 * Recursos). 'menu' = elementos de menú que la página
 * recibe si aún apuntan a «#» (inap_semilla_secciones()).
 */
function inap_seccion_def(string $clave): array
{
    $agenda = inap_seccion_plataforma();
    $cecodinap = INAP_CECODINAP;
    return match ($clave) {
        'formacion' => [
            'titulo' => 'Formación',
            'intro' => 'Cursos, diplomados, posgrados y programas para fortalecer las competencias de quienes sirven al Estado. Elige tu curso en la agenda académica o empieza por una guía.',
            'botones' => [['Ver agenda académica', $agenda], ['Ir al Aula virtual', inap_seccion_aula()]],
            'destacado' => ['file-text', 'Oferta Académica 2026', 'Todos los cursos, diplomados y posgrados del año en un solo documento.', 'Descargar PDF', ''],
            'menu' => ['Formación' => '', 'Cursos con opción a certificación' => $agenda, 'Cursos y diplomados' => $agenda, 'Estudios de posgrado' => $agenda, 'Investigación y asesoría técnica' => $agenda]
                + array_fill_keys(['Modernización del Estado', 'Gestión administrativa', 'Ética y transparencia', 'Liderazgo y comunicación', 'Planificación y gestión pública', 'Derechos humanos e inclusión', 'Desarrollo territorial', 'Finanzas públicas', 'Investigación y conocimiento'], $agenda)
                + ['Cómo inscribirse' => '/preguntas-frecuentes/'],
            'grupos' => [
                1 => ['Agenda académica', 'La agenda académica está en la plataforma de cursos, donde también te inscribes.', [
                    ['award', 'Cursos con opción a certificación', 'Valida tus competencias con un certificado oficial.', 'En la agenda académica', $agenda],
                    ['book-open', 'Cursos y diplomados', 'Formación continua a tu ritmo, en línea y presencial.', 'En la agenda académica', $agenda],
                    ['graduation-cap', 'Estudios de posgrado', 'Maestrías y doctorados en gestión pública.', 'En la agenda académica', $agenda],
                    ['lightbulb', 'Investigación y asesoría técnica', 'Acompañamiento a instituciones con investigación aplicada.', 'En la agenda académica', $agenda],
                ]],
                2 => ['Áreas de formación', 'Cada área agrupa cursos de la agenda académica.', "Modernización del Estado\nGestión administrativa\nÉtica y transparencia\nLiderazgo y comunicación\nPlanificación y gestión pública\nDerechos humanos e inclusión\nDesarrollo territorial\nFinanzas públicas\nInvestigación y conocimiento"],
                3 => ['Programas', '', [
                    ['graduation-cap', 'Maestría en Gestión Pública Local INAP-USAC', 'Posgrado en convenio con la Universidad de San Carlos de Guatemala.', 'Programa', ''],
                    ['building-2', 'Diplomado en Gerencia Pública', 'Herramientas de gestión para mandos medios y directivos.', 'Programa', ''],
                    ['monitor', 'Transformación digital e IA en el gobierno', 'Gestión pública en la era digital e inteligencia artificial.', 'Programa', ''],
                    ['users', 'Yo sé de género', 'Curso en alianza con ONU Mujeres.', 'Programa', ''],
                    ['chart-no-axes-column', 'Taller de facilitadores INAP–SESAN', 'Índice de gobernanza en seguridad alimentaria y nutricional.', 'Programa', ''],
                ]],
                4 => ['Empieza aquí', '', [
                    ['user', 'Para servidores públicos', 'Rutas de formación según tu puesto.', 'Guía', ''],
                    ['landmark', 'Para gobiernos locales', 'Formación para municipalidades y consejos de desarrollo.', 'Guía', ''],
                    ['clipboard-check', 'Cómo inscribirse', 'Guía paso a paso para inscribirte en un curso.', 'Guía', '/preguntas-frecuentes/'],
                ]],
            ],
        ],
        'fortalecimiento' => [
            'titulo' => 'Fortalecimiento institucional',
            'intro' => 'Asesoría, programas a la medida e instrumentos de medición para que las instituciones del Estado mejoren su gestión y generen valor público.',
            'botones' => [['Solicitar asesoría', '/contacto/'], ['Ver casos de fortalecimiento', '#casos-de-fortalecimiento']],
            'destacado' => ['download', 'Agenda de servicios', 'Cursos, diplomados, posgrados y asistencia técnica que el INAP ofrece a las instituciones.', 'Descargar PDF', ''],
            'menu' => ['Fortalecimiento' => ''],
            'grupos' => [
                1 => ['Servicios', '', [
                    ['calendar', 'Agenda de servicios', 'Programas a la medida de tu institución.', 'PDF', ''],
                    ['handshake', 'Asesoría y asistencia técnica', 'Diagnóstico y acompañamiento para mejorar la gestión.', 'Servicio', ''],
                    ['chart-pie', 'Modelo de gestión por procesos', 'Guía para la gestión institucional del sector público por procesos.', '1 documento', ''],
                    ['file-text', 'Formatos y lineamientos', 'Plantillas y lineamientos descargables.', '6 documentos', ''],
                ]],
                2 => ['Instrumentos de medición', 'Encuestas, entrevistas e instrumentos de verificación para el diagnóstico institucional.', [
                    ['trending-up', 'Direccionamiento estratégico', 'Encuesta, entrevista e instrumento de verificación.', '4 documentos', ''],
                    ['monitor', 'Tecnologías y sistemas de información', 'Encuesta, entrevista e instrumento de verificación.', '4 documentos', ''],
                    ['chart-no-axes-column', 'Gestión por procesos', 'Mapa de macroproceso y procesos.', '2 documentos', ''],
                    ['scale', 'Marco normativo', 'Guía para la gestión del marco normativo.', '1 documento', ''],
                    ['users', 'Habilidades gerenciales', 'Test de autoevaluación de habilidades gerenciales básicas.', '1 documento', ''],
                ]],
                3 => ['Casos de fortalecimiento', 'Diagnósticos, planes de mejora y modelos de gestión elaborados con cada institución.', [
                    ['shield-check', 'COPADEH', 'Informe de diagnóstico institucional.', '1 documento', ''],
                    ['clipboard-check', 'Hospital Nacional de Salud Mental Federico Mora', 'Gestión por procesos: diagnóstico, plan de mejora e informe final.', '5 documentos', ''],
                    ['chart-pie', 'Instituto Nacional de Estadística (INE)', 'Informe de diagnóstico institucional.', '1 documento', ''],
                    ['building-2', 'Viceministerio de MIPYME', 'Propuesta de modelo de gestión por procesos.', '1 documento', ''],
                    ['globe', 'Viceministerio del Agua', 'Propuesta de modelo de gestión por procesos.', '1 documento', ''],
                ]],
            ],
        ],
        'recursos' => [
            'titulo' => 'Recursos',
            'intro' => 'Revista, legislación y centro de consulta digital para estudiar y aplicar la gestión pública. Todo el material es de libre acceso.',
            'botones' => [['Ir a CECODINAP', $cecodinap]],
            'destacado' => ['mail', 'CECODINAP', 'Centro de Consulta Digital del INAP: documentos, boletines y bibliografías.', 'Sitio externo', $cecodinap],
            'revista' => true,
            'menu' => ['Recursos' => '', 'Recursos formativos' => '', 'CECODINAP' => $cecodinap, 'Revista INAP' => '/recursos/revista/', 'Envía tu aporte' => '/contacto/',
                '7ma. edición' => INAP_ISSUU . 'revista_7_edicio_n', '6ta. edición' => INAP_ISSUU . 'revista_6_edicion',
                'Decreto 12-2002' => '#legislacion', 'Decreto 15-98' => '#legislacion', 'Decreto 6-91' => '#legislacion'],
            'grupos' => [
                1 => ['Biblioteca', '', [
                    ['globe', 'CECODINAP', 'Centro de Consulta Digital del INAP: documentos, boletines y bibliografías.', 'Sitio externo', $cecodinap],
                    ['pencil', 'Envía tu aporte', 'Comparte tu investigación o experiencia con el INAP.', 'Formulario', '/contacto/'],
                ]],
                2 => ['Legislación', 'Leyes de consulta frecuente en la gestión pública municipal y tributaria.', [
                    ['scale', 'Decreto 12-2002', 'Código Municipal.', 'PDF', ''],
                    ['scale', 'Decreto 15-98', 'Ley del Impuesto Único sobre Inmuebles (IUSI).', 'PDF', ''],
                    ['scale', 'Decreto 6-91', 'Código Tributario.', 'PDF', ''],
                ]],
            ],
        ],
        'institucion' => [
            'titulo' => 'Institución',
            'intro' => 'El INAP es el órgano técnico de la Administración Pública responsable del desarrollo administrativo de las instituciones del Estado, para que sean eficientes y eficaces (Decreto 25-80 del Congreso de la República).',
            'destacado' => ['scale', 'Marco legal y organigrama', 'Ley Orgánica, Reglamento Orgánico Interno, Plan Estratégico Institucional y organigrama 2024.', 'Ver documentos', ''],
            'quienes' => true,
            'menu' => ['Institución' => '', 'Conócenos' => '', 'Quiénes somos' => '#quienes-somos', 'Misión y visión' => '#quienes-somos'],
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
        foreach ($def['botones'] ?? [] as $i => [$b_texto, $b_url]) {
            $n = $i + 1;
            array_push(
                $secciones['Encabezado']['campos'],
                ["boton{$n}_mostrar", "Botón {$n}: mostrar", 'checkbox', '1', $n === 1 ? 'Los botones van bajo la descripción; el 1 es azul y el 2 con borde.' : ''],
                ["boton{$n}_texto", "Botón {$n}: texto", 'text', $b_texto, ''],
                ["boton{$n}_url", "Botón {$n}: dirección", 'url', $b_url, 'Ej.: /contacto/, #casos-de-fortalecimiento o https://…. Sin dirección, no sale.'],
            );
        }
        if (!empty($def['revista'])) {
            $secciones['Revista'] = [
                'intro' => 'La edición actual en grande y las 5 anteriores, antes de las tarjetas. Las ediciones se agregan en Revista › Agregar edición.',
                'campos' => [
                    ['revista_mostrar', 'Mostrar', 'checkbox', '1', ''],
                    ['revista_titulo', 'Título', 'text', 'Revista Con Enfoque Público', ''],
                    ['revista_enlace', 'Texto del enlace a la página de la revista', 'text', 'Ver todas las ediciones', 'Vacío = no sale.'],
                ],
            ];
        }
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
                ["g{$g}_titulo", 'Título del grupo', 'text', $g_titulo, is_string($tarjetas) ? '' : 'Un grupo sin tarjetas no sale.'],
                ["g{$g}_intro", 'Texto bajo el título', 'textarea', $g_intro, ''],
            ];
            if (is_string($tarjetas)) {
                $campos[] = ["g{$g}_chips", 'Chips', 'textarea', $tarjetas, 'Uno por renglón, en orden. Cada chip lleva a la agenda académica; para otra dirección, escríbelo así: «Finanzas públicas | https://…».'];
                $secciones["Grupo {$g}: {$g_titulo}"] = ['campos' => $campos];
                continue;
            }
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
            'intro' => "Textos y tarjetas de la página {$nombre}. Las tarjetas salen en este orden: 2 por fila si el grupo tiene 1, 2 o 4; si no, 3 por fila.",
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

/**
 * Lleva a cada página de sección los elementos de menú que aún apuntan a «#» ('menu' en inap_seccion_def():
 * '' = la página, «#ancla» = una parte de ella, otra dirección = esa). Una vez por página: lo que el
 * Editor cambie después no se toca.
 */
function inap_semilla_secciones(): void
{
    // Hasta 0.12.1 la opción guardaba la versión (solo existía Institución); desde 0.13.0, las páginas ya hechas.
    $hechas = get_option('inap_semilla_secciones');
    $hechas = is_array($hechas) ? $hechas : ($hechas ? ['institucion'] : []);
    $nuevas = array_diff(array_keys(inap_secciones()), $hechas);
    if (!$nuevas) {
        return;
    }
    update_option('inap_semilla_secciones', array_merge($hechas, $nuevas), false);
    $destinos = [];
    foreach ($nuevas as $clave) {
        foreach (inap_seccion_def($clave)['menu'] ?? [] as $titulo => $url) {
            $destinos[$titulo] = match (true) {
                $url === '' => inap_seccion_url($clave),
                str_starts_with($url, '#') => inap_seccion_url($clave) . $url,
                default => inap_url($url),
            };
        }
    }
    foreach (wp_get_nav_menus() as $menu) {
        foreach ((array) wp_get_nav_menu_items($menu) as $item) {
            if (isset($destinos[$item->title]) && in_array($item->url, ['#', ''], true)) {
                update_post_meta($item->ID, '_menu_item_url', $destinos[$item->title]);
                // Otro sitio (Issuu, CECODINAP): en una pestaña nueva.
                inap_es_externo($destinos[$item->title]) && update_post_meta($item->ID, '_menu_item_target', '_blank');
            }
            if (in_array('formacion', $nuevas, true) && $item->title === 'Formación') {
                // El pie del panel decía «Ver toda la agenda académica»; ahora lleva a la página Formación.
                if (get_post_meta($item->ID, '_inap_hub', true) === 'Ver toda la agenda académica') {
                    update_post_meta($item->ID, '_inap_hub', 'Ver formación');
                }
            }
            if (in_array('fortalecimiento', $nuevas, true) && $item->title === 'Fortalecimiento' && in_array(get_post_meta($item->ID, '_inap_dest_url', true), ['', '#'], true)) {
                // Botón «Solicitar asesoría» de la tarjeta del panel.
                update_post_meta($item->ID, '_inap_dest_url', home_url('/contacto/'));
            }
            if (in_array('recursos', $nuevas, true) && $item->title === 'Recursos' && in_array(get_post_meta($item->ID, '_inap_dest_url', true), ['', '#'], true)) {
                // Botón «Leer edición» de la tarjeta del panel: la 7ma. edición en Issuu.
                update_post_meta($item->ID, '_inap_dest_url', INAP_ISSUU . 'revista_7_edicio_n');
            }
        }
    }
}

/**
 * 0.14.1: los elementos de menú que 0.14.0 llevó a las ediciones en Issuu se abren en una pestaña nueva.
 * Una sola vez, solo si siguen en la misma pestaña.
 */
function inap_semilla_menus_externos(): void
{
    if (get_option('inap_semilla_menus_externos')) {
        return;
    }
    update_option('inap_semilla_menus_externos', INAP_VERSION, false);
    foreach (wp_get_nav_menus() as $menu) {
        foreach ((array) wp_get_nav_menu_items($menu) as $item) {
            if (str_starts_with($item->url, INAP_ISSUU) && $item->target !== '_blank') {
                update_post_meta($item->ID, '_menu_item_target', '_blank');
            }
        }
    }
}
