<?php
/**
 * Localized launch metadata and native WordPress settings.
 *
 * @package BonniestarArtPlugin
 */

namespace Bonniestar_Art_Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SEO_OPTION = 'bonniestar_art_seo';

/**
 * Get configured language slugs without changing the Polylang configuration.
 *
 * @return array
 */
function seo_languages() {
	return function_exists( 'pll_languages_list' ) ? pll_languages_list() : array( 'es', 'en' );
}

/**
 * Get the current content language, independently of an administrator's locale.
 *
 * @return string
 */
function seo_language() {
	$language = function_exists( 'pll_current_language' ) ? pll_current_language() : '';
	return $language ? $language : substr( determine_locale(), 0, 2 );
}

/**
 * Defaults approved in the launch specification; no artwork copy is generated.
 *
 * @return array
 */
function seo_defaults() {
	return array(
		'es' => array(
			'title'       => 'Bonnie Star | Artista visual – Óleo y acrílico',
			'description' => 'Descubrí las obras originales de Bonnie Star, artista visual que explora el surrealismo y la pintura clásica a través del óleo y el acrílico.',
		),
		'en' => array(
			'title'       => 'Bonnie Star | Fine Artist – Oil & Acrylic Paintings',
			'description' => 'Explore original paintings by Bonnie Star, a visual artist blending surrealism and classical aesthetics through oil and acrylic painting.',
		),
	);
}

/**
 * Get editable settings for one language, including its native About page.
 *
 * @param string $language Optional language slug.
 * @return array
 */
function seo_settings( $language = '' ) {
	$language = $language ? $language : seo_language();
	$saved    = get_option( SEO_OPTION, array() );
	return array_merge(
		array(
			'title'       => '',
			'description' => '',
			'image'       => 0,
			'about_page'  => 0,
		),
		seo_defaults()[ $language ] ?? array(),
		is_array( $saved[ $language ] ?? null ) ? $saved[ $language ] : array()
	);
}

/**
 * Resolve the homepage through the existing multilingual architecture.
 *
 * @return string
 */
function localized_home_url() {
	return function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
}

/**
 * Expose About only after its matching native Page has been published.
 *
 * @return string
 */
function about_page_url() {
	$page = absint( seo_settings()['about_page'] );
	if ( ! $page || 'page' !== get_post_type( $page ) || 'publish' !== get_post_status( $page ) ) {
		return '';
	}
	if ( function_exists( 'pll_get_post_language' ) && pll_get_post_language( $page ) !== seo_language() ) {
		return '';
	}
	return get_permalink( $page );
}

/**
 * Use an editorial homepage title; leave singular titles with WordPress.
 *
 * @param string $title Existing title.
 * @return string
 */
function seo_document_title( $title ) {
	$settings = seo_settings();
	if ( is_front_page() && $settings['title'] ) {
		$title = $settings['title'];
		$page  = max( 1, absint( get_query_var( 'paged' ) ), seo_query_page() );
		if ( $page > 1 ) {
			/* translators: %d: Current gallery page. */
			$title .= ' – ' . sprintf( __( 'Página %d', 'bonniestar-art-plugin' ), $page );
		}
	}
	return $title;
}
add_filter( 'pre_get_document_title', __NAMESPACE__ . '\\seo_document_title', 20 );

/**
 * Read only the Query block's validated pagination number.
 *
 * @return int
 */
function seo_query_page() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only pagination input.
	return isset( $_GET['query-1-page'] ) && is_string( $_GET['query-1-page'] ) ? absint( $_GET['query-1-page'] ) : 1;
}

/**
 * Derive metadata only from approved settings and existing published content.
 *
 * @return array
 */
function seo_metadata() {
	$settings    = seo_settings();
	$description = '';
	$image       = absint( $settings['image'] );
	$url         = localized_home_url();
	if ( is_front_page() ) {
		$description = $settings['description'];
		$page        = seo_query_page();
		if ( get_query_var( 'paged' ) > 1 ) {
			$url = get_pagenum_link( absint( get_query_var( 'paged' ) ) );
		} elseif ( $page > 1 ) {
			$url = add_query_arg( 'query-1-page', $page, $url );
		}
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		$url  = wp_get_canonical_url( $post );
		if ( has_post_thumbnail( $post ) ) {
			$image = get_post_thumbnail_id( $post );
		}
		$description = wp_strip_all_tags( strip_shortcodes( get_the_excerpt( $post ) ), true );
		if ( ! $description && ARTWORK_TYPE === $post->post_type ) {
			$facts       = array( get_the_title( $post ) );
			$techniques  = artwork_techniques();
			$technique   = get_post_meta( $post->ID, TECHNIQUE_META, true );
			$facts[]     = isset( $techniques[ $technique ] ) ? artwork_label( $techniques[ $technique ] ) : '';
			$facts[]     = format_artwork_dimensions( get_post_meta( $post->ID, DIMENSIONS_META, true ) );
			$description = implode( ' · ', array_filter( $facts ) );
		}
	} elseif ( is_post_type_archive( ARTWORK_TYPE ) ) {
		$url         = get_post_type_archive_link( ARTWORK_TYPE );
		$description = $settings['description'];
	}
	return array(
		'title'       => wp_get_document_title(),
		'description' => wp_html_excerpt( $description, 320, '…' ),
		'url'         => $url,
		'image'       => $image,
	);
}

/**
 * Print one metadata set. Core owns singular canonicals, Polylang owns hreflang.
 *
 * @return void
 */
function seo_head() {
	if ( is_feed() || is_404() || is_search() || is_preview() || ( ! is_front_page() && ! is_singular() && ! is_post_type_archive( ARTWORK_TYPE ) ) ) {
		return;
	}
	$data = seo_metadata();
	if ( ! is_singular() ) {
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $data['url'] ) );
	}
	$properties = array(
		'og:title'     => $data['title'],
		'og:type'      => is_singular() ? 'article' : 'website',
		'og:url'       => $data['url'],
		'og:site_name' => get_bloginfo( 'name' ),
		'og:locale'    => get_locale(),
	);
	if ( $data['description'] ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $data['description'] ) );
		$properties['og:description'] = $data['description'];
		printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $data['description'] ) );
	}
	$image = $data['image'] ? wp_get_attachment_image_src( $data['image'], 'full' ) : false;
	if ( $image ) {
		$properties['og:image']        = $image[0];
		$properties['og:image:width']  = $image[1];
		$properties['og:image:height'] = $image[2];
		$properties['og:image:type']   = get_post_mime_type( $data['image'] );
		$alt                           = get_post_meta( $data['image'], '_wp_attachment_image_alt', true );
		if ( $alt ) {
			$properties['og:image:alt'] = $alt;
			printf( '<meta name="twitter:image:alt" content="%s">' . "\n", esc_attr( $alt ) );
		}
		printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $image[0] ) );
	}
	foreach ( $properties as $property => $value ) {
		printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( $value ) );
	}
	printf( '<meta name="twitter:card" content="%s">' . "\n", $image ? 'summary_large_image' : 'summary' );
	printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $data['title'] ) );
}
add_action( 'wp_head', __NAMESPACE__ . '\\seo_head', 5 );

/**
 * Validate settings before the native Settings API saves them.
 *
 * @param mixed $input Submitted settings.
 * @return array
 */
function sanitize_seo_settings( $input ) {
	$output = array();
	$input  = is_array( $input ) ? $input : array();
	foreach ( seo_languages() as $language ) {
		$row   = isset( $input[ $language ] ) && is_array( $input[ $language ] ) ? $input[ $language ] : array();
		$image = absint( is_scalar( $row['image'] ?? null ) ? $row['image'] : 0 );
		$page  = absint( is_scalar( $row['about_page'] ?? null ) ? $row['about_page'] : 0 );
		if ( $image && ! wp_attachment_is_image( $image ) ) {
			$image = absint( seo_settings( $language )['image'] );
			add_settings_error( SEO_OPTION, 'invalid_image', __( 'Elegí una imagen de la biblioteca.', 'bonniestar-art-plugin' ) );
		}
		if ( $page && ( 'page' !== get_post_type( $page ) || ( function_exists( 'pll_get_post_language' ) && pll_get_post_language( $page ) !== $language ) ) ) {
			$page = absint( seo_settings( $language )['about_page'] );
			add_settings_error( SEO_OPTION, 'invalid_page', __( 'Elegí una página del idioma correspondiente.', 'bonniestar-art-plugin' ) );
		}
		$output[ $language ] = array(
			'title'       => sanitize_text_field( is_string( $row['title'] ?? null ) ? $row['title'] : '' ),
			'description' => sanitize_textarea_field( is_string( $row['description'] ?? null ) ? $row['description'] : '' ),
			'image'       => $image,
			'about_page'  => $page,
		);
	}
	return $output;
}

/**
 * Register settings with native nonce and capability enforcement.
 *
 * @return void
 */
function register_seo_settings() {
	register_setting(
		SEO_OPTION,
		SEO_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => __NAMESPACE__ . '\\sanitize_seo_settings',
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', __NAMESPACE__ . '\\register_seo_settings' );

/**
 * Register a small native options page.
 *
 * @return void
 */
function seo_menu() {
	add_options_page( __( 'SEO del sitio', 'bonniestar-art-plugin' ), __( 'SEO del sitio', 'bonniestar-art-plugin' ), 'manage_options', 'bonniestar-art-seo', __NAMESPACE__ . '\\seo_settings_page' );
}
add_action( 'admin_menu', __NAMESPACE__ . '\\seo_menu' );

/**
 * Render locale-specific fields and the native media picker.
 *
 * @return void
 */
function seo_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'SEO del sitio', 'bonniestar-art-plugin' ); ?></h1>
		<p><?php esc_html_e( 'Editá los metadatos de la portada y elegí una imagen aprobada para compartir. About se enlaza únicamente al publicar la página del idioma correspondiente.', 'bonniestar-art-plugin' ); ?></p>
		<?php settings_errors( SEO_OPTION ); ?>
		<form method="post" action="options.php">
			<?php settings_fields( SEO_OPTION ); ?>
			<?php foreach ( seo_languages() as $language ) : ?>
				<?php $settings = seo_settings( $language ); ?>
				<h2><?php echo esc_html( strtoupper( $language ) ); ?></h2>
				<table class="form-table" role="presentation"><tbody>
				<?php
				foreach ( array(
					'title'       => __( 'Título de la portada', 'bonniestar-art-plugin' ),
					'description' => __( 'Descripción de la portada', 'bonniestar-art-plugin' ),
				) as $field => $label ) :
					?>
					<tr><th scope="row"><label for="seo-<?php echo esc_attr( $language . '-' . $field ); ?>"><?php echo esc_html( $label ); ?></label></th><td>
						<?php if ( 'description' === $field ) : ?>
						<textarea class="large-text" rows="3" id="seo-<?php echo esc_attr( $language . '-' . $field ); ?>" name="<?php echo esc_attr( SEO_OPTION . '[' . $language . '][' . $field . ']' ); ?>"><?php echo esc_textarea( $settings[ $field ] ); ?></textarea>
					<?php else : ?>
						<input class="large-text" type="text" id="seo-<?php echo esc_attr( $language . '-' . $field ); ?>" name="<?php echo esc_attr( SEO_OPTION . '[' . $language . '][' . $field . ']' ); ?>" value="<?php echo esc_attr( $settings[ $field ] ); ?>">
					<?php endif; ?>
					</td></tr>
				<?php endforeach; ?>
					<tr><th scope="row"><?php esc_html_e( 'Imagen para compartir', 'bonniestar-art-plugin' ); ?></th><td class="bonniestar-seo-image">
						<input type="hidden" name="<?php echo esc_attr( SEO_OPTION . '[' . $language . '][image]' ); ?>" value="<?php echo esc_attr( $settings['image'] ); ?>">
						<div class="bonniestar-seo-preview"><?php echo $settings['image'] ? wp_get_attachment_image( $settings['image'], 'thumbnail' ) : ''; ?></div>
						<button type="button" class="button" data-seo-image="choose"><?php esc_html_e( 'Elegir imagen', 'bonniestar-art-plugin' ); ?></button>
						<button type="button" class="button" data-seo-image="remove"><?php esc_html_e( 'Quitar', 'bonniestar-art-plugin' ); ?></button>
					</td></tr>
					<tr><th scope="row"><label for="seo-about-<?php echo esc_attr( $language ); ?>"><?php esc_html_e( 'Página About', 'bonniestar-art-plugin' ); ?></label></th><td>
						<select id="seo-about-<?php echo esc_attr( $language ); ?>" name="<?php echo esc_attr( SEO_OPTION . '[' . $language . '][about_page]' ); ?>">
							<option value="0"><?php esc_html_e( 'Sin página', 'bonniestar-art-plugin' ); ?></option>
							<?php
							foreach ( get_posts(
								array(
									'post_type'        => 'page',
									'post_status'      => array( 'publish', 'draft', 'pending', 'private' ),
									'posts_per_page'   => -1,
									'orderby'          => 'title',
									'order'            => 'ASC',
									'lang'             => $language,
									'suppress_filters' => false,
								)
							) as $page ) :
								?>
								<option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $settings['about_page'], $page->ID ); ?>><?php echo esc_html( $page->post_title ); ?></option>
							<?php endforeach; ?>
						</select>
					</td></tr>
				</tbody></table>
			<?php endforeach; ?>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Load the existing WordPress media library only on our settings page.
 *
 * @param string $hook Current admin screen.
 * @return void
 */
function seo_assets( $hook ) {
	if ( 'settings_page_bonniestar-art-seo' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	$file = dirname( __DIR__ ) . '/assets/seo-settings.js';
	wp_enqueue_script( 'bonniestar-art-seo', plugins_url( 'assets/seo-settings.js', dirname( __DIR__ ) . '/bonniestar-art-plugin.php' ), array( 'media-editor' ), (string) filemtime( $file ), true );
}
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\seo_assets' );
