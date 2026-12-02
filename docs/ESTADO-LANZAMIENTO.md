# Bonnie Star: candidato para revisión

## Implementación

- Se conserva el tema de bloques y el plugin propios, sin dependencias nuevas.
- Interfaz ES/EN mediante catálogos gettext locales, incluidos administrador,
  lightbox, contacto y SEO. Los `.po` son editables; `npm run translations:build`
  valida cobertura/placeholders y genera los `.mo` estándar. Francés sigue visible
  por decisión editorial; sus textos actuales conservan el respaldo existente.
- `Ajustes → SEO del sitio` permite editar título, descripción e imagen de la
  portada por idioma, y elegir la página About correspondiente. Los valores
  iniciales ES/EN son los del documento de lanzamiento aprobado. Francés no
  recibe textos artísticos inventados.
- Open Graph y X Cards usan los datos aprobados del administrador y las imágenes
  destacadas existentes en páginas/fichas. Sin una imagen de portada elegida no se
  inventa una imagen de redes ni se usa un favicon como reemplazo.
- Se mantiene el canonical nativo de páginas/fichas. La portada y la paginación
  tienen canonical propio. Hreflang sigue a cargo de Polylang; sitemap y robots,
  de WordPress. No se agregan servicios ni otro plugin de SEO.
- About ES/EN son páginas nativas enlazadas como traducciones, **en borrador**.
  No se muestran enlaces públicos hasta publicar la página del idioma actual.
  Se puede insertar retrato, biografía y statement con bloques Imagen, Párrafo y
  Encabezado. Un PDF futuro puede usar Archivo; no hay secciones vacías públicas.
- Se respeta el alt editorial de la biblioteca, con preferencia por el adjunto
  traducido si existe. Sin alt se conserva el respaldo anterior; no se inventan
  descripciones de imágenes.
- About es una página nativa de WordPress por idioma y se enlaza desde el menú
  principal de escritorio y móvil cuando está publicada. El footer muestra
  únicamente la descripción corta. El contacto permanece en el header.
- El lightbox muestra un spinner CSS durante la carga; el texto localizado sigue
  disponible para lectores de pantalla. Con movimiento reducido el aro es estático.
  Los errores siguen siendo visibles y conservan el enlace a la imagen original.
- Las candidatas responsive de la grilla siguen los tokens de columnas, márgenes
  y separación. La primera imagen se carga sin lazy loading y con prioridad alta;
  el resto conserva la carga diferida. No se recomprimen originales.

## Preparación local

Se respaldó la base antes de modificar contenido en `.cache/launch/before-launch.sql`.
En el entorno local, la indexación quedó desactivada, los ejemplos predeterminados
«Hello world!» y «Sample Page» fueron enviados a la papelera, y se crearon los
borradores About. No se cambió el hosting ni se eliminaron datos de francés.

Herramienta repetible, solo local y con ejecución explícita:

```text
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tools/prepare-launch.php apply
```

No publica About ni sobrescribe páginas existentes. No ejecutar sobre producción.

## Pendientes editoriales

El sitio **no está aprobado para publicación pública** hasta completar o aceptar
explícitamente los pendientes siguientes:

| Contenido | Pendiente |
| --- | --- |
| About ES | Biografía y statement aprobados; retrato y alt si se incluye |
| About EN | Versiones aprobadas de esos textos; publicar cuando estén listas |
| Portada ES/EN | Seleccionar la imagen de redes aprobada en Ajustes → SEO del sitio |
| Obras | Aprobar título inglés o conservación del original por cada pieza |
| Imágenes | Revisar alternativas descriptivas ES/EN de las 17 principales y 43 detalles |
| Descripción corta | Aprobar la traducción inglesa en Idiomas → Traducciones |
| Francés | Continúa visible con respaldo; sus traducciones editoriales no se consideran completas |

Las 17 obras conservan títulos, dimensiones y orden. Técnica y descripción siguen
vacías donde la fuente no las especificaba. Confirmarlas es opcional; no se infiere
óleo/acrílico ni se crean años, disponibilidad, soportes o precios.

Títulos a revisar:

- Oda a la gran desconexión
- Las tres musas de la desesperación
- Soñando con Kingslanding
- Frío ruso
- Estudio de los colores cuaternarios y pardos
- Cersei Lannister
- Imagen del Paraíso
- La Doncella
- Las tres Gracias
- Reina Roja, Blanca y Negra
- Rosas de la Candelaria
- Chica con hurón
- Mujer con gato
- Niña con un conejo de las nieves
- Mujer con faisán verde
- Mujer con ardilla blanca
- Chica con perro

No se crearon traducciones ficticias de esas obras. El catálogo en inglés sigue
mostrando los originales cuando falta una traducción publicada, según el respaldo
ya existente. Se pueden agregar traducciones en el editor de Obras sin duplicar
archivos de imagen; el orden manual se comparte.

## Verificación

Comprobado en esta preparación:

- Verificación estática, 16 pruebas Node, PHP lint, WPCS y verificación de WordPress.
- Pruebas de lanzamiento, Obras, orden, medios e integración del lightbox.
- Chrome: ES/EN/FR a 1440, 768, 390 y 320 px; 17 obras por idioma, un canonical,
  `noindex`, navegación localizada y consola sin excepciones JavaScript.
- Editor de bloques sin bloques inválidos; vista previa del borrador About y
  pantalla SEO con campos por idioma, nonce y selector de medios nativo.
- HTTP 200 para las 17 fichas y las 60 imágenes principales/detalles.
- 420 versiones de imagen legibles, 378 WebP, dimensiones y originales conservados.
- Spinner con carga lenta, navegación rápida, errores y movimiento reducido;
  contacto con copia real al portapapeles y confirmación solo accesible.
- Muestreo local de carga sin throttling: LCP entre aproximadamente 0,33 y 0,94 s
  y CLS 0 en las doce observaciones. No es una medición de campo ni de INP.

```text
npm run translations:build
npm run verify:static
npm test
npm run verify
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tests/launch.php
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tests/artworks.php
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tests/order.php
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tests/media.php
node --experimental-websocket wp-content/plugins/bonniestar-art-plugin/tests/browser.mjs "C:/Program Files/Google/Chrome/Application/chrome.exe"
```

`launch.php`, `artworks.php` y `order.php` usan fixtures locales y los eliminan al
terminar; nunca deben ejecutarse sobre la base de producción. La prueba del
lightbox usa un servidor y medios sintéticos independientes.

Los controles en navegador no equivalen a una certificación completa WCAG. Quedan
pendientes revisión con lector de pantalla real, métricas de campo (LCP/INP/CLS),
HTTPS y pruebas en el hosting. Las mediciones locales no predicen el rendimiento
con tráfico público. No se habilita indexación para comprobar el sitemap: con
`blog_public=0`, su desactivación nativa es deliberada.

## Entrega y autorización

`release:prepare` exige noindex en el entorno local y produce un candidato marcado
`review-candidate`. Su manifiesto enumera imágenes de redes y About pendientes.
Mantener una pausa de edición mientras se exporta base y archivos.

La evaluación de `Person`/`WebSite` quedó documentada: hay datos verificados para
un esquema básico, pero no es un requisito de la primera versión y no se añadió
JSON-LD. `VisualArtwork` extendido, PDF y campos adicionales continúan opcionales.
Las URLs permanentes de Obras ya existen; no se reimplementan.

Commit, tag, despliegue e indexación pública requieren autorización separada.
