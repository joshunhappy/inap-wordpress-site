// Arma las páginas del sitio a partir de ../docs/manual-de-uso.md (la única fuente del manual).
// - Cada parte «## N. Título» es una página; sus «### N.M» pasan a ser secciones de esa página.
// - Los enlaces internos (#22-portada-…) se reescriben a la página donde está ese título.
// - Las capturas (![…](capturas/x.png), relativas a docs/) se copian a src/assets/capturas/.
// - Las citas «> …» se muestran como notas.
// Lo que escribe este script está en .gitignore: se genera en cada `npm run dev` y `npm run build`.
import fs from 'node:fs';
import path from 'node:path';
import GithubSlugger from 'github-slugger';

const RAIZ = path.resolve(path.dirname(new URL(import.meta.url).pathname), '..');
const DOCS = path.resolve(RAIZ, '../docs');
const FUENTE = path.join(DOCS, 'manual-de-uso.md');
const SALIDA = path.join(RAIZ, 'src/content/docs');
const CAPTURAS_ORIGEN = path.join(DOCS, 'capturas');
const CAPTURAS_DESTINO = path.join(RAIZ, 'src/assets/capturas');
const TEMA = path.resolve(RAIZ, '../wp-content/themes/inap/functions.php');

const texto = fs.readFileSync(FUENTE, 'utf8').replace(/\r\n/g, '\n');
const version = (fs.readFileSync(TEMA, 'utf8').match(/INAP_VERSION\s*=\s*'([^']+)'/) || [])[1] || '';

// ── 1. Partir en portada + capítulos ─────────────────────────────────────────
const lineas = texto.split('\n');
const capitulos = [];
let portada = [];
let actual = null;
let enCodigo = false;
for (const linea of lineas) {
  if (linea.startsWith('```')) enCodigo = !enCodigo;
  const m = !enCodigo && linea.match(/^## (\d+)\. (.+)$/);
  if (m) {
    actual = { numero: Number(m[1]), titulo: m[2].trim(), encabezado: linea.slice(3).trim(), lineas: [] };
    capitulos.push(actual);
    continue;
  }
  (actual ? actual.lineas : portada).push(linea);
}

const slugArchivo = (s) =>
  s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');

for (const c of capitulos) c.slug = `${c.numero}-${slugArchivo(c.titulo)}`;

// ── 2. Mapa ancla → página (mismo algoritmo que GitHub y Starlight) ──────────
const anclas = new Map();
for (const c of capitulos) {
  const sl = new GithubSlugger();
  anclas.set(new GithubSlugger().slug(c.encabezado), { pagina: c.slug, ancla: null });
  let codigo = false;
  for (const l of c.lineas) {
    if (l.startsWith('```')) codigo = !codigo;
    const h = !codigo && l.match(/^#{3,6} (.+)$/);
    if (h) {
      const id = sl.slug(h[1].replace(/[*`]/g, ''));
      anclas.set(id, { pagina: c.slug, ancla: id });
    }
  }
}

const decodificar = (a) => { try { return decodeURIComponent(a); } catch { return a; } };
const faltantes = new Set();
function enlaces(md) {
  return md.replace(/\]\(#([^)\s]+)\)/g, (todo, a) => {
    const destino = anclas.get(decodificar(a));
    if (!destino) { faltantes.add(a); return todo; }
    return `](/${destino.pagina}/${destino.ancla ? '#' + destino.ancla : ''})`;
  });
}

// ── 3. Capturas ──────────────────────────────────────────────────────────────
fs.rmSync(CAPTURAS_DESTINO, { recursive: true, force: true });
if (fs.existsSync(CAPTURAS_ORIGEN)) fs.cpSync(CAPTURAS_ORIGEN, CAPTURAS_DESTINO, { recursive: true });
const sinCaptura = new Set();
function capturas(md) {
  return md.replace(/!\[([^\]]*)\]\(capturas\/([^)\s]+)\)/g, (todo, alt, archivo) => {
    if (!fs.existsSync(path.join(CAPTURAS_ORIGEN, archivo))) sinCaptura.add(archivo);
    return `![${alt}](../../assets/capturas/${archivo})`;
  });
}

// ── 4. Citas «> …» → notas de Starlight ──────────────────────────────────────
function notas(md) {
  const out = [];
  const ls = md.split('\n');
  for (let i = 0; i < ls.length; i++) {
    if (ls[i].startsWith('> ') || ls[i] === '>') {
      const bloque = [];
      while (i < ls.length && (ls[i].startsWith('> ') || ls[i] === '>')) bloque.push(ls[i++].replace(/^> ?/, ''));
      i--;
      out.push(':::note', ...bloque, ':::');
    } else out.push(ls[i]);
  }
  return out.join('\n');
}

const limpiar = (ls) => {
  const md = ls.join('\n').replace(/\n---\s*$/g, '').trim();
  return notas(capturas(enlaces(md)));
};

// ── 5. Escribir ──────────────────────────────────────────────────────────────
fs.rmSync(SALIDA, { recursive: true, force: true });
fs.mkdirSync(SALIDA, { recursive: true });
const yaml = (s) => JSON.stringify(s);

for (const c of capitulos) {
  // Las secciones «### 2.3 …» pasan a «## 2.3 …» (el título del capítulo es el h1 de la página).
  let codigo = false;
  const cuerpo = c.lineas.map((l) => {
    if (l.startsWith('```')) codigo = !codigo;
    return !codigo && /^#{3,6} /.test(l) ? l.slice(1) : l;
  });
  const fm = ['---', `title: ${yaml(c.encabezado)}`, `sidebar:`, `  order: ${c.numero}`, `  label: ${yaml(c.encabezado)}`, '---', ''];
  fs.writeFileSync(path.join(SALIDA, `${c.slug}.md`), fm.join('\n') + limpiar(cuerpo) + '\n');
}

// Portada: introducción y «Buscar por tarea» (el índice lo da el menú lateral).
const titulo = (portada.find((l) => l.startsWith('# ')) || '# Manual de uso').slice(2).trim();
const sinTitulo = portada.filter((l) => !l.startsWith('# ')).join('\n');
const sinIndice = sinTitulo.replace(/## Índice\n[\s\S]*?(?=\n### )/, '').replace(/^### Buscar por tarea/m, '## Buscar por tarea');
const fmPortada = [
  '---',
  `title: ${yaml(titulo)}`,
  'description: "Cómo editar el sitio institucional del INAP desde el administrador de WordPress: inicio, noticias, eventos, Transparencia, menús y ajustes."',
  'sidebar:',
  '  order: 0',
  '  label: "Inicio del manual"',
  '---',
  '',
].join('\n');
const pie = version ? `\n\n:::note[Versión]\nEste manual corresponde a la versión **${version}** del tema del sitio.\n:::\n` : '\n';
fs.writeFileSync(path.join(SALIDA, 'index.md'), fmPortada + limpiar(sinIndice.split('\n')) + pie);

// Para el menú lateral (astro.config.mjs lo lee).
fs.writeFileSync(path.join(RAIZ, 'src/capitulos.json'), JSON.stringify(capitulos.map((c) => ({ slug: c.slug, label: c.encabezado })), null, 2));

console.log(`Manual: ${capitulos.length} partes${version ? `, tema ${version}` : ''}.`);
if (faltantes.size) console.warn('Enlaces sin destino:', [...faltantes].join(', '));
if (sinCaptura.size) { console.error('Capturas que no existen en docs/capturas/:', [...sinCaptura].join(', ')); process.exitCode = 1; }
