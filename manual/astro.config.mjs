// Sitio del manual de uso del administrador de WordPress del INAP.
// El contenido se genera desde ../docs/manual-de-uso.md con scripts/dividir-manual.mjs.
import fs from 'node:fs';
import { defineConfig } from 'astro/config';
import starlight from '@astrojs/starlight';

const capitulos = fs.existsSync('./src/capitulos.json') ? JSON.parse(fs.readFileSync('./src/capitulos.json', 'utf8')) : [];

export default defineConfig({
  site: process.env.SITIO_URL || (process.env.VERCEL_PROJECT_PRODUCTION_URL ? `https://${process.env.VERCEL_PROJECT_PRODUCTION_URL}` : undefined),
  trailingSlash: 'always',
  integrations: [
    starlight({
      title: 'Manual del sitio INAP',
      description: 'Manual de uso del administrador de WordPress del sitio institucional del INAP, para Comunicación Social.',
      logo: { light: './src/logo-color.svg', dark: './src/logo-white.svg', alt: 'INAP' },
      favicon: '/favicon.svg',
      locales: { root: { label: 'Español', lang: 'es' } },
      customCss: ['@fontsource-variable/montserrat', './src/styles/inap.css'],
      tableOfContents: { minHeadingLevel: 2, maxHeadingLevel: 2 },
      lastUpdated: false,
      pagination: true,
      sidebar: [
        { label: 'Inicio del manual', link: '/' },
        ...capitulos.map((c) => ({ label: c.label, link: `/${c.slug}/` })),
      ],
      head: [
        // Manual interno: que los buscadores no lo indexen.
        { tag: 'meta', attrs: { name: 'robots', content: 'noindex, nofollow' } },
      ],
    }),
  ],
});
