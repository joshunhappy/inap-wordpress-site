// Toma las capturas del manual desde el WordPress local (docker compose) y las guarda en ../docs/capturas/.
// Entra como el usuario Editor «comunicacion» con una cookie generada por wp-cli: no escribe contraseñas.
// Si el usuario no existe, lo crea (solo en el WordPress local).
//
// Uso (desde manual/):  npm run capturas              → todas
//                       npm run capturas -- 5-2 9-1   → solo las que empiezan así
// Requiere: docker compose up -d en ../ y Google Chrome instalado.
import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { chromium } from 'playwright-core';
import sharp from 'sharp';

const RAIZ = path.resolve(path.dirname(new URL(import.meta.url).pathname), '..');
const WP_DIR = path.resolve(RAIZ, '..');
const SALIDA = path.resolve(WP_DIR, 'docs/capturas');
const BASE = process.env.WP_URL || 'http://localhost:8080';
const CHROME = process.env.CHROME || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const USUARIO = 'comunicacion';
const filtro = process.argv.slice(2);

const wp = (...args) =>
  execFileSync('docker', ['compose', 'run', '--rm', '-T', 'cli', 'wp', ...args], { cwd: WP_DIR, stdio: ['ignore', 'pipe', 'ignore'] }).toString().trim();

// ── Preparar: usuario Editor, preferencias del editor y datos de muestra ──────
const preparar = `
$u = get_user_by('login', '${USUARIO}');
if (!$u) {
  $id = wp_insert_user(['user_login' => '${USUARIO}', 'user_email' => '${USUARIO}@example.test', 'display_name' => 'Comunicación Social', 'role' => 'editor', 'user_pass' => wp_generate_password(32), 'locale' => 'es_ES']);
  $u = get_user_by('id', $id);
}
global $wpdb;
update_user_meta($u->ID, $wpdb->get_blog_prefix() . 'persisted_preferences', ['core/edit-post' => ['welcomeGuide' => false], 'core' => ['fullscreenMode' => false], '_modified' => gmdate('c')]);
// Un mensaje de contacto y una solicitud de muestra (datos ficticios), una sola vez.
$muestras = [
  ['inap_mensaje', 'Formación — María López', 'Quisiera saber si el diplomado en gestión pública tiene una cohorte en enero.', ['nombre' => 'María', 'apellidos' => 'López', 'correo' => 'maria@example.test', 'telefono' => '5555 0000', 'institucion' => 'Municipalidad de Ejemplo', 'tema' => 'Formación', 'destinatario' => 'formacion@example.test', 'enviado' => '1']],
  ['inap_solicitud', 'Carlos Pérez', 'Solicito el listado de cursos impartidos en 2025 por departamento.', ['nombre' => 'Carlos', 'apellidos' => 'Pérez', 'tipo_id' => 'DPI', 'numero_id' => '0000 00000 0000', 'correo' => 'carlos@example.test', 'telefono' => '5555 0001', 'archivo' => '', 'destinatario' => 'transparencia@example.test', 'enviado' => '1']],
];
foreach ($muestras as [$tipo, $titulo, $texto, $meta]) {
  if (get_posts(['post_type' => $tipo, 'post_status' => 'any', 'meta_key' => '_inap_captura', 'numberposts' => 1])) continue;
  $id = wp_insert_post(['post_type' => $tipo, 'post_status' => 'private', 'post_title' => $titulo, 'post_content' => $texto, 'post_author' => $u->ID]);
  foreach ($meta as $k => $v) update_post_meta($id, "_inap_{$k}", $v);
  update_post_meta($id, '_inap_captura', '1');
}
$e = time() + 2 * HOUR_IN_SECONDS;
echo COOKIEHASH, "\\n", wp_generate_auth_cookie($u->ID, $e, 'auth'), "\\n", wp_generate_auth_cookie($u->ID, $e, 'logged_in');
`;
const [hash, auth, sesion] = wp('eval', preparar).split('\n').slice(-3);
const id = (tipo) => wp('post', 'list', `--post_type=${tipo}`, '--post_status=any', '--meta_key=_inap_captura', '--field=ID', '--posts_per_page=1');
// El número del numeral es su menu_order.
const numeral = (n) => wp('eval', `foreach (get_posts(['post_type' => 'inap_numeral', 'numberposts' => -1]) as $p) if ((int) $p->menu_order === ${n}) { echo $p->ID; break; }`);
const primero = (tipo) => wp('post', 'list', `--post_type=${tipo}`, '--post_status=publish', '--field=ID', '--posts_per_page=1');
const menu = (ubicacion) => JSON.parse(wp('menu', 'list', '--format=json')).find((m) => (m.locations || []).includes(ubicacion))?.term_id;
const urlDe = (pid) => wp('post', 'url', pid);

// ── Utilidades de página ─────────────────────────────────────────────────────
const ESTILO = `
  #nav-menu-footer, .edit-post-meta-boxes-area { position: static !important; }
  .update-nag, #wpfooter, .notice:not(.inap-notice), #screen-meta-links { display: none !important; }
  .captura-resaltado { outline: 3px solid #e8590c !important; outline-offset: 3px; border-radius: 4px; }
  #adminmenu .captura-resaltado { outline-offset: -3px; }
`;

/** Rectángulo de una sección de una pantalla de ajustes: el h2 con ese texto y lo que sigue hasta el próximo h2. */
async function rectSeccion(page, titulo) {
  return page.evaluate((titulo) => {
    const h2 = [...document.querySelectorAll('#wpbody form h2')].find((h) => h.textContent.trim() === titulo);
    if (!h2) return null;
    const partes = [h2];
    for (let el = h2.nextElementSibling; el && el.tagName !== 'H2' && !el.matches('p.submit'); el = el.nextElementSibling) partes.push(el);
    return unir(partes);
    function unir(els) {
      const r = els.map((e) => e.getBoundingClientRect());
      const x = Math.min(...r.map((b) => b.left)), y = Math.min(...r.map((b) => b.top));
      return { x: x + scrollX, y: y + scrollY, w: Math.max(...r.map((b) => b.right)) - x, h: Math.max(...r.map((b) => b.bottom)) - y };
    }
  }, titulo);
}

async function rectSelector(page, sel) {
  return page.evaluate((sel) => {
    const el = document.querySelector(sel);
    if (!el) return null;
    const b = el.getBoundingClientRect();
    return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height };
  }, sel);
}

// ── Lista de capturas ────────────────────────────────────────────────────────
// recorte: 'pantalla' (lo visible), { seccion: 'Título h2' }, { selector }, opcional alto máximo `maxAlto`.
const admin = (p) => `/wp-admin/${p}`;
const N8 = numeral(8), N4 = numeral(4), N21 = numeral(21);
const NOTICIA = primero('post'), EVENTO = primero('inap_evento');
const CAPTURAS = [
  { archivo: '1-2-menu-administrador.png', url: admin(''), recorte: { selector: '#adminmenu' }, resaltar: ['#toplevel_page_inap_inicio_portada > a', '#menu-posts > a', '#menu-posts-inap_evento > a', '#menu-posts-inap_numeral > a', '#menu-posts-inap_mensaje > a'] },

  { archivo: '2-1-inicio-sitio.png', url: '/', recorte: 'pantalla' },
  { archivo: '2-2-portada-encabezado.png', url: admin('admin.php?page=inap_inicio_portada'), recorte: { seccion: 'Encabezado' }, ancho: 1100 },
  { archivo: '2-2-portada-tarjeta.png', url: admin('admin.php?page=inap_inicio_portada'), recorte: { seccion: 'Tarjeta destacada' }, ancho: 1100 },
  { archivo: '2-3-cursos-destacados.png', url: admin('admin.php?page=inap_inicio_cursos'), recorte: { selector: '#wpbody-content .wrap' }, maxAlto: 1000, ancho: 1100 },
  { archivo: '2-4-noticias-y-eventos.png', url: admin('admin.php?page=inap_inicio_noticias'), recorte: { selector: '#wpbody-content .wrap' }, ancho: 1100 },
  { archivo: '2-5-fortalecimiento.png', url: admin('admin.php?page=inap_inicio_fortalecimiento'), recorte: { selector: '#wpbody-content .wrap' }, maxAlto: 1000, ancho: 1100 },
  { archivo: '2-6-recursos.png', url: admin('admin.php?page=inap_inicio_recursos'), recorte: { selector: '#wpbody-content .wrap' }, maxAlto: 1000, ancho: 1100 },

  { archivo: '3-1-editor-noticia.png', url: admin(`post.php?post=${NOTICIA}&action=edit`), recorte: 'pantalla', vista: { width: 1440, height: 900 }, espera: 'iframe[name="editor-canvas"], .editor-header' },
  { archivo: '3-3-temas.png', url: admin('edit-tags.php?taxonomy=category'), recorte: 'pantalla' },
  { archivo: '3-6-noticias-sitio.png', url: '/noticias/', recorte: 'pantalla' },
  { archivo: '3-7-pagina-de-noticias.png', url: admin('edit.php?page=inap_noticias'), recorte: { selector: '#wpbody-content .wrap' }, maxAlto: 1000, ancho: 1100 },
  { archivo: '3-8-noticia-sitio.png', url: () => urlDe(NOTICIA).replace(/^https?:\/\/[^/]+/, ''), recorte: 'pantalla' },

  { archivo: '4-1-datos-del-evento.png', url: admin(`post.php?post=${EVENTO}&action=edit`), recorte: { selector: '#inap-evento' } },
  { archivo: '4-1-editor-evento.png', url: admin(`post.php?post=${EVENTO}&action=edit`), recorte: 'pantalla', resaltar: ['#inap_tipo_eventodiv', '#postimagediv'] },
  { archivo: '4-4-eventos-sitio.png', url: '/eventos/', recorte: 'pantalla' },
  { archivo: '4-5-tipos-de-evento.png', url: admin('edit-tags.php?taxonomy=inap_tipo_evento&post_type=inap_evento'), recorte: 'pantalla' },
  { archivo: '4-6-pagina-de-eventos.png', url: admin('edit.php?post_type=inap_evento&page=inap_eventos'), recorte: { selector: '#wpbody-content .wrap' }, maxAlto: 1000, ancho: 1100 },

  { archivo: '5-2-numeral-lista.png', url: admin(`post.php?post=${N8}&action=edit`), recorte: 'pantalla', vista: { width: 1440, height: 1000 }, resaltar: ['#inap-numeral table:not(.form-table) tbody tr:first-child'] },
  { archivo: '5-2-numeral-sitio.png', url: '/transparencia/articulo-10/8-informes-de-ejecucion-presupuestaria/', recorte: 'pantalla' },
  { archivo: '5-3-numeral-apartados.png', url: admin(`post.php?post=${N4}&action=edit`), recorte: { selector: '#inap-numeral' }, maxAlto: 1200, vista: { width: 1440, height: 1000 } },

  { archivo: '6-numerales.png', url: admin('edit.php?post_type=inap_numeral'), recorte: 'pantalla' },
  { archivo: '6-1-campos-del-numeral.png', url: admin(`post.php?post=${N8}&action=edit`), recorte: { selector: '#inap-numeral' }, maxAlto: 520, vista: { width: 1440, height: 1000 } },
  { archivo: '6-2-numeral-aviso-sitio.png', url: '/transparencia/articulo-10/21-fideicomisos-con-fondos-publicos/', recorte: 'pantalla' },
  { archivo: '6-2-numeral-apartados-sitio.png', url: '/transparencia/articulo-10/4-personal-y-remuneraciones/', recorte: 'pantalla' },

  { archivo: '7-textos-y-ajustes.png', url: admin('edit.php?post_type=inap_numeral&page=inap_transparencia'), recorte: { selector: '#wpbody-content .wrap' }, maxAlto: 1000, ancho: 1100 },
  { archivo: '7-1-solicitudes.png', url: admin('edit.php?post_type=inap_solicitud'), recorte: 'pantalla' },
  { archivo: '7-1-solicitud.png', url: () => admin(`post.php?post=${id('inap_solicitud')}&action=edit`), recorte: 'pantalla' },

  { archivo: '8-1-menus.png', url: () => admin(`nav-menus.php?action=edit&menu=${menu('principal')}`), recorte: 'pantalla', vista: { width: 1440, height: 1000 } },
  {
    archivo: '8-5-campos-mega-menu.png', url: () => admin(`nav-menus.php?action=edit&menu=${menu('principal')}`), vista: { width: 1440, height: 1000 },
    accion: async (page) => { await page.locator('#menu-to-edit > li .item-edit').first().click(); await page.waitForTimeout(400); },
    recorte: { selector: '#menu-to-edit > li.menu-item-edit-active' },
  },
  {
    archivo: '8-3-mega-menu-sitio.png', url: '/noticias/', recorte: 'pantalla',
    accion: async (page) => { await page.locator('button[aria-controls="nav-mega-0"]').click(); await page.waitForTimeout(400); },
  },
  { archivo: '8-6-pie-sitio.png', url: '/', recorte: { selector: 'body > footer, footer[role="contentinfo"], footer' } },

  { archivo: '9-contacto-general.png', url: admin('options-general.php?page=inap_ajustes'), recorte: { seccion: 'Contacto general' }, ancho: 1100 },
  { archivo: '9-aviso-del-sitio.png', url: admin('options-general.php?page=inap_ajustes'), recorte: { seccion: 'Aviso del sitio' }, ancho: 1100 },
  { archivo: '9-1-buscador-ajustes.png', url: admin('options-general.php?page=inap_ajustes'), recorte: { seccion: 'Buscador del sitio' }, ancho: 1100 },
  {
    archivo: '9-1-buscador-sitio.png', url: '/noticias/', recorte: 'pantalla',
    accion: async (page) => { await page.locator('header input[name="s"]').first().focus(); await page.waitForTimeout(700); },
  },
  { archivo: '9-2-404-ajustes.png', url: admin('options-general.php?page=inap_ajustes'), recorte: { seccion: 'Página no encontrada (404)' }, ancho: 1100 },
  { archivo: '9-2-404-sitio.png', url: '/esta-pagina-no-existe/', recorte: 'pantalla' },
  { archivo: '9-3-pagina-de-contacto.png', url: admin('edit.php?post_type=inap_mensaje&page=inap_contacto'), recorte: { selector: '#wpbody-content .wrap' }, maxAlto: 1000, ancho: 1100 },
  { archivo: '9-3-mensajes.png', url: admin('edit.php?post_type=inap_mensaje'), recorte: 'pantalla' },
  { archivo: '9-3-contacto-sitio.png', url: '/contacto/', recorte: 'pantalla' },
  { archivo: '9-4-busqueda-ajustes.png', url: admin('options-general.php?page=inap_ajustes'), recorte: { seccion: 'Página de resultados de búsqueda' }, ancho: 1100 },
  { archivo: '9-4-busqueda-sitio.png', url: '/?s=foro', recorte: 'pantalla' },
];

// ── Tomar ────────────────────────────────────────────────────────────────────
fs.mkdirSync(SALIDA, { recursive: true });
const navegador = await chromium.launch({ executablePath: CHROME, args: ['--lang=es-GT'] });
let hechas = 0;
const fallos = [];
for (const c of CAPTURAS) {
  if (filtro.length && !filtro.some((f) => c.archivo.startsWith(f))) continue;
  const vista = c.vista || { width: 1280, height: 800 };
  const ctx = await navegador.newContext({ viewport: vista, deviceScaleFactor: 2, locale: 'es-GT', colorScheme: 'light', reducedMotion: 'reduce' });
  await ctx.addCookies([
    { name: `wordpress_${hash}`, value: auth, domain: 'localhost', path: '/' },
    { name: `wordpress_logged_in_${hash}`, value: sesion, domain: 'localhost', path: '/' },
  ]);
  const page = await ctx.newPage();
  try {
    const url = typeof c.url === 'function' ? c.url() : c.url;
    // El editor de bloques nunca queda «sin red» (latido de WordPress): se espera a un elemento.
    await page.goto(BASE + url, { waitUntil: c.espera ? 'load' : 'networkidle', timeout: 60000 });
    if (c.espera) { await page.locator(c.espera).first().waitFor({ timeout: 60000 }); await page.waitForTimeout(1500); }
    await page.addStyleTag({ content: ESTILO + (url.startsWith('/wp-admin') ? '' : '#wpadminbar{display:none!important} html{margin-top:0!important}') });
    if (await page.locator('.components-modal__frame').count()) await page.keyboard.press('Escape');
    if (c.accion) await c.accion(page);
    for (const sel of c.resaltar || []) await page.locator(sel).first().evaluate((e) => e.classList.add('captura-resaltado')).catch(() => {});
    await page.waitForTimeout(250);

    let clip = null;
    if (c.recorte !== 'pantalla') {
      const r = c.recorte.seccion ? await rectSeccion(page, c.recorte.seccion) : await rectSelector(page, c.recorte.selector);
      if (!r) throw new Error(`no se encontró ${JSON.stringify(c.recorte)}`);
      const m = 12;
      clip = { x: Math.max(0, r.x - m), y: Math.max(0, r.y - m), width: Math.min(c.ancho || r.w + 2 * m, r.w + 2 * m), height: Math.min(r.h + 2 * m, c.maxAlto || Infinity) };
    }
    const png = await page.screenshot(clip ? { clip, fullPage: true } : {});
    // PNG con paleta: texto nítido y archivos ~3 veces más livianos.
    await sharp(png).png({ palette: true, quality: 90, effort: 8 }).toFile(path.join(SALIDA, c.archivo));
    hechas++;
    console.log('✓', c.archivo);
  } catch (e) {
    fallos.push(c.archivo);
    console.error('✗', c.archivo, e.message.split('\n')[0]);
  }
  await ctx.close();
}
await navegador.close();
console.log(`${hechas} capturas en docs/capturas/${fallos.length ? `; fallaron: ${fallos.join(', ')}` : ''}`);
if (fallos.length) process.exitCode = 1;
