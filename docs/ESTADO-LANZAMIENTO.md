# Bonnie Star: actualización editorial y páginas de obras

Estado local del 2 de diciembre de 2026. Tema 1.8.0 y plugin 1.4.0.

## Contenido incorporado

- Se cotejaron los títulos de `descripciones.doc` con las 17 obras existentes.
  Cada obra tiene ahora título y descripción en español, inglés y francés:
  51 entradas publicadas, agrupadas con Polylang. Se mantienen los IDs y las
  URLs españolas, las medidas, las imágenes compartidas y el orden manual.
  Las medidas se guardan en centímetros para todos los idiomas. La interfaz
  inglesa las convierte a pulgadas (`in`), conservando el orden de los ejes,
  redondeadas a dos decimales y señaladas con `≈`. Español y francés conservan
  centímetros. La conversión utiliza 1 in = 2,54 cm; no modifica la base.
- Los soportes y técnicas se toman del documento; no se agregan fechas, precios
  ni disponibilidad. Las tres Gracias no especifica técnica: se mantiene vacía.
- About utiliza las tres versiones de `about.doc`, cinco párrafos y cinco
  exposiciones/premios por idioma. Son páginas nativas publicadas y enlazadas en
  el menú: ES 191, EN 192 y FR 311. El título «Sobre mí», con
  sus traducciones «About me» y «À propos de moi», está en la columna de biografía, a la derecha de la
  foto. La plantilla nativa `artist-about` evita duplicarlo encima del contenido.
  Todo el contenido es editable con bloques. El menú está centrado en escritorio,
  con «Obras» y «Sobre mí», traducidos por idioma. Los selectores nativos muestran
  ES, US y FR en lugar de banderas, ocultando el idioma actual y manteniendo URLs,
  hreflang y el selector móvil dentro del menú. El encabezado de exposiciones
  tiene menor tamaño que H1.
- `About.jpg` acompaña la biografía. Debajo de las exposiciones hay tres
  miniaturas originales más `cafedemonta.jpg` y `expo2025.jpg`: cinco imágenes
  con enlaces a sus versiones completas y leyendas localizadas. El
  lightbox sencillo conserva controles, teclado y devolución del foco.
  La leyenda está centrada dentro del contenedor de imagen; el nombre accesible
  del visor no se muestra como encabezado visual.
- La portada enlaza las páginas individuales de Obras. El visor de cada página
  conserva título/descripción a la izquierda, imagen central y miniaturas a la
  derecha. En móvil: título, imagen, miniaturas y descripción. Incluye la imagen
  principal y todos sus detalles, controles, spinner, movimiento reducido y
  recuperación ante errores. El header y el footer forman parte de la página.
  El contenedor de imagen conserva su altura al navegar entre miniaturas,
  durante la carga y al mostrar imágenes de diferentes proporciones.
- Open Graph y X Cards de portada/About utilizan la foto del atelier. Las 51
  fichas utilizan su imagen destacada completa. Se reutiliza el SEO existente,
  el canonical nativo y hreflang de Polylang.
- Los catálogos gettext cubren español, inglés y francés en el frontend y en
  las pantallas propias del administrador. Los `.po` se compilan con
  `npm run translations:build`. La descripción corta del footer tiene sus
  traducciones nativas en Polylang.

## Observaciones editoriales

Los siguientes títulos están en el documento, pero no tienen una obra existente
con la cual vincularlos. No se crearon fichas incompletas:

- Muchos juegos, un solo destino.
- Mujer con Hámster.
- Mujer con Golondrinas.

Se preservó la redacción suministrada, incluidas estas diferencias que conviene
revisar editorialmente:

- Chica con hurón: español indica lienzo; inglés/francés indican cartón
  entelado. El párrafo inglés comienza con un fragmento de oración.
- About presenta la exposición de 2026 como vigente; el afiche suministrado
  anuncia enero a marzo. La leyenda del afiche utiliza sus fechas impresas.
- Los alt de las obras usan los títulos traducidos cuando el alt anterior era
  solamente el título español. Se conservan los alt descriptivos editoriales.
  Una revisión descriptiva de accesibilidad de cada detalle sigue siendo una
  mejora editorial posible.

Estas observaciones no impiden revisar las 17 obras actuales; no se inventaron
datos para resolverlas.

## Importación y respaldo

La base anterior está guardada en
`.cache/before-editorial-1796230760327/database.sql`.
Los documentos originales no se modificaron. Los nuevos medios viven en el
volumen de uploads de WordPress; no se copian dentro del tema ni del plugin.

`tools/import-editorial.php` es una herramienta explícita de WP-CLI, habilitada
únicamente en el entorno local. Recibe el manifiesto editorial JSON y un
directorio de medios de solo lectura. Valida las coincidencias antes de escribir,
reutiliza las traducciones y adjuntos por ID/marcador y evita reimportar obras
sin cambios de texto. El manifiesto extraído y el informe de esta ejecución
están en `.cache/editorial-manifest.json` y `.cache/editorial-import-report.json`.
No ejecutarla en producción ni como parte del arranque del plugin.

## Verificación

- `npm run translations:build`: cobertura y placeholders EN/FR completos.
- `npm run verify:static`, `npm test` (16 pruebas), `npm run verify`:
  estructura, Composer lock, PHP lint, WPCS, WordPress y respuesta HTTP.
- Pruebas locales `launch.php`, `artworks.php`, `order.php`, `media.php` e
  `integration.php`: correctas; los fixtures temporales se eliminan al finalizar.
- Comparación de la base con las fuentes: prosa completa de las 51 entradas,
  tres biografías y exposiciones, relaciones de traducción, imágenes y orden
  compartidos; ninguna diferencia de medidas respecto del documento.
- HTTP 200 en 57 páginas: 51 obras, tres About y tres portadas. Idioma, canonical
  único e imagen completa de Open Graph/X verificados en todas.
- Chrome: páginas reales ES/EN/FR, 17 tarjetas por idioma, navegación a singles,
  selección de detalles y About. Layout del single comprobado a 1440, 960, 768,
  430, 390 y 320 px; sin desbordamiento horizontal. About comprobado en desktop
  y móvil; todos sus bloques son válidos en el editor nativo.
- Prueba independiente en Chrome: lightbox normal/sencillo y visor de página,
  spinner, errores, recuperación, solicitudes fuera de orden, teclado, foco,
  exclusiones y límites responsive. Sin dependencias adicionales.

```text
npm run translations:build
npm run verify:static
npm test
npm run verify
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tests/launch.php
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tests/artworks.php
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tests/order.php
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tests/media.php
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tests/integration.php
node --experimental-websocket wp-content/plugins/bonniestar-art-plugin/tests/browser.mjs "C:/Program Files/Google/Chrome/Application/chrome.exe"
```

Las pruebas locales no equivalen a validación de HTTPS, cachés o rendimiento del
hosting ni a una auditoría completa con lector de pantalla. La indexación local
sigue deshabilitada; se debe revisar su valor al publicar.

## Entrega

Esta actualización necesita código, medios y base: `release:code` solo no
traslada los textos, las páginas ni las relaciones de idiomas. Preparar con
`npm run release:prepare -- --url https://bonniestar.art` y seguir
[PUBLICACION.md](PUBLICACION.md), sección de actualización editorial con base.
El paquete es privado e incluye cuentas y hashes de contraseñas.

No se realizó commit, tag, push ni despliegue. La publicación requiere la
revisión y autorización del usuario.
