# Manual del sitio INAP (sitio en línea)

Sitio estático del manual de uso del administrador de WordPress, para Comunicación Social.
Astro + [Starlight](https://starlight.astro.build): menú lateral por partes, buscador (Pagefind), modo oscuro, accesible.

**El contenido no se escribe aquí.** Sale de [`../docs/manual-de-uso.md`](../docs/manual-de-uso.md) y de las capturas de
[`../docs/capturas/`](../docs/capturas/). `scripts/dividir-manual.mjs` lo convierte en páginas en cada `dev` y `build`
(lo generado está en `.gitignore`).

## Comandos

Requiere Node 24 (`nvm use`).

```bash
npm install
npm run dev        # http://localhost:4321
npm run build      # → dist/
npm run capturas   # rehace las capturas desde el WordPress local (docker compose up -d en ../)
npm run capturas -- 9-1 9-2   # solo las que empiezan así
```

`npm run build` avisa si un enlace interno del manual no tiene destino y falla si falta una captura.

## Capturas

`scripts/capturas.mjs` abre el WordPress local con Chrome como el usuario Editor `comunicacion` (lo crea si no existe;
entra con una cookie generada por wp-cli, sin contraseña), toma cada pantalla de su lista y la guarda en `../docs/capturas/`.
Los recuadros naranjas marcan lo que explica el texto. Crea un mensaje de contacto y una solicitud de muestra (datos ficticios)
solo en el WordPress local.

Para agregar una: súmala a la lista `CAPTURAS` del script y enlázala en el manual, debajo de la parte que ilustra:

```md
![Texto alternativo](capturas/9-1-buscador-sitio.png)
*Pie de foto.*
```

## Vercel

Proyecto nuevo desde el repositorio `inap-wordpress-site`:

| Ajuste | Valor |
| --- | --- |
| Root Directory | `manual` |
| Framework | Astro (lo detecta solo) |
| Include files outside the Root Directory | Activado (lee `../docs/` y la versión del tema) |
| Production Branch | `main` |
| Node.js | 24.x (de `package.json`) |

Las ramas `develop` y `feature/*` generan vistas previas. El sitio lleva `noindex`: es un manual interno.
Para limitar quién lo ve, activar **Deployment Protection** en Vercel.
