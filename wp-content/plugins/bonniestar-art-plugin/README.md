# Obras y lightbox

## Obras

La preparación de lanzamiento está descrita en `docs/ESTADO-LANZAMIENTO.md`.
La interfaz ES/EN usa gettext local. El spinner mantiene el anuncio accesible de
carga y respeta movimiento reducido. Los títulos y descripciones artísticas no
se traducen automáticamente.

`Ajustes → SEO del sitio` controla metadatos de portada e imagen de redes por
idioma. Usa la API nativa de ajustes, permisos `manage_options` y biblioteca de
medios. El canonical de fichas/páginas sigue siendo nativo; hreflang sigue a
cargo de Polylang. La página About seleccionada solo se enlaza al publicarse.

En el administrador aparece **Obras → Añadir obra**. Se usan título, cuerpo
(editor de bloques), imagen destacada y revisiones nativos. El panel «Datos de la
obra» agrega técnica (Óleo, Acrílico, Mixta), medidas e imágenes ordenables desde
la biblioteca. Los campos son opcionales; no se crea contenido de muestra.

La clave interna es `bonniestar_art_obra`, con base de URL `obras`. No hay
categorías, etiquetas ni taxonomías propias. Las taxonomías internas de idioma
las administra Polylang. Si se usan enlaces permanentes simples, WordPress
mantiene URLs por query string; la base `/obras/` se aplica al activar enlaces
permanentes amigables en Ajustes → Enlaces permanentes. Después de incorporar
el módulo a otro sitio, guardar esos ajustes o ejecutar `npm run wp -- rewrite flush`
una sola vez. No se regeneran reglas en cada petición ni se reactiva el plugin.

La técnica guarda `oleo`, `acrilico` o `mixta`; medidas guarda texto; la galería,
una lista ordenada de IDs de imágenes. Estos metadatos privados tienen soporte
de revisiones. El guardado verifica capacidad y nonce, y omite autosaves,
revisiones y acciones que no envían los campos.

Con Polylang, título y cuerpo se traducen por separado; técnica, medidas, galería
e imagen destacada se comparten. Cambiar los datos físicos en una traducción
también actualiza las otras. Se utilizan adjuntos traducidos cuando existen,
sin requerir duplicar el archivo físico. Los textos públicos de técnica y las
etiquetas se pueden traducir en Idiomas → Traducciones, grupo «Obras».
El registro y los campos también funcionan si se desactiva Polylang.

Los bloques Consulta de Obras conservan las piezas del idioma de respaldo cuando
falta una traducción publicada. Cuando existe, muestran la traducción en lugar
del original; también incluyen las Obras creadas directamente en el idioma actual.
No crean copias ni cambian el idioma de los registros. Mantienen filtros,
ordenamiento y paginación del bloque. Este respaldo corresponde al catálogo:
no traduce automáticamente los títulos, las páginas ni los textos del tema.

El tema incluye `single-bonniestar_art_obra.html`, sin fecha editorial. Utiliza
los shortcodes `[bonniestar_art_obra_details]` y `[bonniestar_art_obra_gallery]`
para mostrar metadatos y galería; se pueden insertar con el bloque Shortcode
en otra plantilla. El tema consulta las Obras publicadas para su grilla de portada.

En bloques Imagen destacada de una Obra, la clase `is-artwork-lightbox` activa
la galería de vista previa: imagen principal seguida de todos los detalles,
sin duplicar la principal si ya está entre ellos. Cada tarjeta forma un grupo
independiente. El visor muestra título, técnica disponible y medidas; las imágenes
de detalle se representan con placeholders ocultos y solo se descargan al abrirlas.
El visor presenta título y descripción a la izquierda, imagen completa al centro
y miniaturas verticales a la derecha desde 60 rem. Por debajo usa título, imagen,
miniaturas horizontales y descripción, en ese orden. El borde y `aria-current`
identifican la miniatura seleccionada, incluida la principal. Las miniaturas usan
el tamaño `medium` de WordPress y se cargan al abrir el visor.

La descripción reúne técnica, medidas y hasta 45 palabras del contenido de la
Obra; se completa editando ese contenido en el administrador. No inventa texto
si el contenido está vacío. Los datos viajan como texto escapado mediante
`data-gallery-lightbox-title` y `data-gallery-lightbox-description`, y la fuente
de miniatura mediante `data-gallery-lightbox-thumbnail`. Otras galerías pueden
usar los mismos atributos; sin ellos se conservan los textos alternativos y leyendas.

Los bloques sin esa clase conservan su enlace habitual. La ficha individual sigue
disponible por URL; la portada abre el visor. Sin JavaScript, el enlace abre la
imagen principal. El filtro de desactivación del lightbox también desactiva esta
integración, conservando entonces el enlace original de la plantilla.

### Ordenar obras

En **Obras → Ordenar obras**, arrastrar las obras publicadas y pulsar **Guardar
orden**. También admite controles Subir/Bajar y flechas del teclado sobre el
control de arrastre. La lista reúne el catálogo completo, sin paginación ni
duplicados por idioma. Usa `menu_order` nativo, sin dependencias adicionales.

El orden se comparte con las traducciones, incluidos los borradores, sin cambiar
su estado de publicación. Las nuevas obras se agregan al final; las traducciones
heredan la posición de su original publicado. La portada consulta ese orden con
desempate por título e ID. En masonry se lee de arriba abajo por columna.

Requiere permiso para editar obras ajenas y cada registro afectado. El guardado
verifica nonce, lista completa y estado previo; rechaza listas desactualizadas.
Los cambios permanecen pendientes si falla la petición y se avisa antes de salir
sin guardar. Los assets se cargan únicamente en esta pantalla del administrador.

La prueba local usa registros temporales y los elimina al terminar:

```text
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tests/order.php
```

Verifica persistencia, render de la portada, traducciones, permisos y solicitudes
inválidas o desactualizadas. Requiere Polylang con es/en/fr y un administrador.

### Importación explícita del catálogo local

`tools/import-catalog.php` es una herramienta para WP-CLI, nunca cargada por el
plugin. Solo funciona en el entorno `local`. Recibe un manifiesto JSON y una
carpeta de imágenes montados de solo lectura; no incorpora medios al repositorio.

Cada entrada del manifiesto contiene `titulo`, `medidas`, `principal` (basename
`obra_*.jpg`) y `detalles` (lista ordenada de basenames). Con la carpeta externa
montada como `/catalog`, ejecutar explícitamente:

```text
wp eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tools/import-catalog.php /catalog/manifest.json /catalog
```

Valida las rutas locales antes de importar, crea Obras en español y usa las APIs
de medios de WordPress para copiar y generar tamaños responsive. Asocia imagen
destacada, medidas y detalles; no infiere la técnica. Publica cada pieza nueva
cuando termina de importar sus imágenes.

Un marcador de origen permite repetir la ejecución sin duplicar Obras ni medios.
Conserva títulos, contenido, medidas e imágenes destacadas ya editados y combina
los detalles sin duplicados. Detiene la ejecución si un slug existente pertenece
a otra obra. No elimina registros ni archivos y no se ejecuta durante setup.

### Preparación de medios y publicación

`tools/optimize-images.php` se ejecuta explícitamente mediante
`npm run media:optimize`, que primero exporta la base y uploads. Conserva los
originales y el snapshot de metadatos en `_bonniestar_art_webp_original`; mantiene
IDs, dimensiones y galerías. Genera WebP 85 para full y 80 para tamaños menores,
y solo cambia cada archivo servido cuando el nuevo pesa menos. Los adjuntos
procesados se omiten en ejecuciones posteriores. No se carga en el frontend.

`tools/release-inventory.php` informa versiones y conteos sin credenciales.
`npm run release:prepare -- --url https://bonniestar.art` exporta paquetes privados
y SQL con URLs adaptadas sin modificar la base local. Ver `docs/PUBLICACION.md`.

Comprobación de medios de solo lectura:

```text
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tests/media.php
```

Comprueba archivos, MIME, dimensiones completas/responsive y originales.

### REST y autenticación

La API requiere autenticación para todas sus rutas. El editor nativo mantiene
REST habilitada para usuarios autenticados; los permisos y nonces de WordPress
siguen aplicándose. Los visitantes reciben HTTP 401 tanto en `/wp-json/` como
con `?rest_route=...`. Esto no restringe las páginas web públicas. Los nuevos
campos no se exponen como metadatos REST y no se agregan endpoints personalizados.
Si un futuro plugin necesita REST anónima, habrá que definir una excepción explícita.

### Verificar Obras

```text
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tests/artworks.php
```

La prueba requiere el proyecto local, Polylang con es/en/fr y un administrador
existente. Crea Obras y un registro de medio temporales; publica brevemente las
Obras de prueba para verificar el reemplazo por traducciones y elimina todos
sus registros en `finally`.

## Lightbox de imágenes y galerías

Funcionalidad independiente del tema, sin librerías, bundler, opciones guardadas,
tablas ni endpoints. Se integra con bloques Imagen/Galería y galerías clásicas.
El JavaScript y el CSS no dependen del nombre del proyecto.

## Comportamiento

- Cada galería tiene su propia navegación circular. Las imágenes individuales
  se abren sin controles anterior/siguiente. También se admiten contenedores
  personalizados con `data-gallery-lightbox`.
- Botones, flechas del teclado, Inicio/Fin y gestos horizontales en pantallas
  táctiles. Escape cierra; el foco vuelve al elemento que abrió el modal.
- `<dialog>` nativo mantiene el resto del documento inerte y el foco dentro del
  modal. El fondo no se desplaza. En navegadores sin soporte se conserva la
  imagen/enlace normal, sin cargar polyfills.
- El modal muestra la imagen sin recortar y sin agrandarla por encima de sus
  dimensiones naturales. Las leyendas se leen como texto, nunca como HTML.
- Estados de carga/error, anuncios para lectores de pantalla, objetivos táctiles
  de 44 px y respeto por reducción de movimiento. No hay reproducción automática.
- Respeta enlaces a páginas, adjuntos, tiendas y enlaces de descarga; los enlaces
  directos a imágenes se abren en el modal. Ctrl/Cmd/clic conserva su acción normal.
- Se pueden agregar imágenes al DOM después de cargar la página.

## Resolución

En la biblioteca de WordPress se obtiene `wp_get_attachment_image_src( $id, 'full' )`.
Esto respeta el tamaño completo que WordPress sirve (incluida su versión `-scaled`
cuando corresponde). No se adivinan nombres quitando sufijos ni se carga el archivo
original de cámara por defecto. Solo se descarga la imagen grande al abrirla; no
se precarga toda la galería.

Para imágenes externas se usa `data-gallery-lightbox-src`/`data-full-url`, el enlace
directo al archivo o el candidato más ancho del `srcset`. Sin esa información se
usa la fuente disponible: el visor no puede recuperar resolución que no exista.
Los protocolos admitidos son HTTP/HTTPS. No se hacen peticiones remotas desde PHP.

## Integración y reutilización

`includes/lightbox.php` registra los assets con `wp_enqueue_scripts`: CSS y script
en el head, con `defer` para no bloquear el parseo. Se cargan en el frontend también
cuando las galerías proceden de plantillas, patrones o contenido dinámico; el modal
se crea al primer clic. No se cargan en administración, feeds o peticiones JSON.

El render de bloques desactiva temporalmente el lightbox de core, incluso para
bloques existentes que lo tenían habilitado. No cambia contenido ni preferencias
guardadas. La opción nativa del editor no controla este visor.

Para excluir una imagen/galería/contenedor usar la clase `no-lightbox` o el atributo
`data-no-lightbox`. Para desactivar toda la integración en ciertas páginas, usar el
filtro `bonniestar_art_lightbox_enabled` (también restituye el comportamiento de core).

El CSS del plugin tiene colores del sistema como fallback y hereda la fuente.
El tema adapta estas variables en `.wp-gallery-lightbox` usando sus propios tokens:

```css
.wp-gallery-lightbox {
    --gallery-lightbox-surface: var(--wp--preset--color--surface);
    --gallery-lightbox-text: var(--wp--preset--color--ink);
    --gallery-lightbox-accent: var(--wp--preset--color--accent);
    --gallery-lightbox-backdrop: var(--wp--preset--color--ink);
}
```

Para trasladarlo al boilerplate copiar `includes/lightbox.php`, `assets/lightbox.js`
y `assets/lightbox.css`, e incluir el PHP desde el bootstrap. Adaptar namespace,
dominio de traducción, ruta al archivo principal y filtro al plugin de destino.
Las etiquetas del visor se traducen en PHP y se pasan mediante `wp_localize_script`.
Las plantillas y la grilla de miniaturas siguen siendo responsabilidad del tema.

## Comprobaciones

Con el proyecto iniciado:

```text
npm run wp -- eval-file /var/www/html/wp-content/plugins/bonniestar-art-plugin/tests/integration.php
```

La prueba usa datos de adjuntos solo en la caché de esa ejecución, sin escribir
entradas, opciones o archivos en la biblioteca. Para probar las interacciones en
Chrome/Chromium con Node 20 (indicar la ruta al navegador instalado):

```text
node --experimental-websocket wp-content/plugins/bonniestar-art-plugin/tests/browser.mjs "C:/Program Files/Google/Chrome/Application/chrome.exe"
```

El servidor, perfil y medios sintéticos de esa prueba son temporales e independientes
de WordPress. No se incorporan obras de muestra al sitio.
