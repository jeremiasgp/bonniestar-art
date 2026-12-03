<?php
/**
 * Progressive image navigation for native artwork permalinks.
 *
 * @package BonniestarArtPlugin
 */

namespace Bonniestar_Art_Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the main image followed by its unique, ordered details.
 *
 * @return int[]
 */
function viewer_images() {
	if ( ARTWORK_TYPE !== get_post_type() ) {
		return array();
	}
	$images = array_merge( array( get_post_thumbnail_id() ), sanitize_artwork_gallery( get_post_meta( get_the_ID(), GALLERY_META, true ) ) );
	return array_values( array_filter( array_unique( $images ), 'wp_attachment_is_image' ) );
}

/**
 * Preserve descriptive media alts; translate legacy title-only catalog alts.
 *
 * @param int    $image_id Image attachment.
 * @param int    $artwork_id Artwork supplying the context.
 * @param string $fallback Localized title or detail.
 * @return string
 */
function viewer_image_alt( $image_id, $artwork_id, $fallback ) {
	$alt            = artwork_image_alt( $image_id, $fallback );
	$original       = function_exists( 'pll_get_post' ) ? pll_get_post( $artwork_id, 'es' ) : $artwork_id;
	$original_title = $original ? get_the_title( $original ) : '';
	if ( $original_title && ( $alt === $original_title || preg_match( '/^' . preg_quote( $original_title, '/' ) . '\s*[—–-]\s*\d+$/u', $alt ) ) ) {
		return $fallback;
	}
	return $alt;
}

/**
 * Native link back to the gallery and enhanced image controls.
 *
 * @return string
 */
function viewer_navigation() {
	$images = viewer_images();
	if ( ! $images ) {
		return '';
	}
	return '<div class="artwork-viewer__toolbar"><span class="artwork-viewer__counter" aria-live="polite">1 / ' . count( $images ) . '</span><div class="artwork-viewer__controls"><button type="button" data-viewer-previous hidden aria-label="' . esc_attr__( 'Imagen anterior', 'bonniestar-art-plugin' ) . '">←</button><button type="button" data-viewer-next hidden aria-label="' . esc_attr__( 'Imagen siguiente', 'bonniestar-art-plugin' ) . '">→</button><a href="' . esc_url( localized_home_url() ) . '" aria-label="' . esc_attr__( 'Volver a las obras', 'bonniestar-art-plugin' ) . '">×</a></div></div>';
}
add_shortcode( 'bonniestar_art_viewer_navigation', __NAMESPACE__ . '\\viewer_navigation' );

/**
 * Render the main image, with accessible loading/error feedback.
 *
 * @return string
 */
function viewer_stage() {
	$images = viewer_images();
	if ( ! $images ) {
		return '';
	}
	return '<div class="artwork-viewer__stage wp-gallery-lightbox__stage" aria-busy="false">' . wp_get_attachment_image(
		$images[0],
		'full',
		false,
		array(
			'class'         => 'artwork-viewer__image',
			'alt'           => viewer_image_alt( $images[0], get_the_ID(), get_the_title() ),
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			'sizes'         => '(min-width: 960px) 65vw, 100vw',
		)
	) . '<p class="artwork-viewer__status wp-gallery-lightbox__status--loaded" role="status"></p><a class="artwork-viewer__original" hidden>' . esc_html__( 'Abrir imagen original', 'bonniestar-art-plugin' ) . '</a></div>';
}
add_shortcode( 'bonniestar_art_viewer_stage', __NAMESPACE__ . '\\viewer_stage' );

/**
 * Full-size links work even when JavaScript is unavailable.
 *
 * @return string
 */
function viewer_thumbnails() {
	$images = viewer_images();
	$output = '<div class="artwork-viewer__thumbnails" role="group" aria-label="' . esc_attr__( 'Miniaturas de la obra', 'bonniestar-art-plugin' ) . '">';
	foreach ( $images as $position => $image_id ) {
		/* translators: %d: Detail image number within this artwork. */
		$label   = get_the_title() . ( $position ? ' — ' . sprintf( __( 'Detalle %d', 'bonniestar-art-plugin' ), $position ) : '' );
		$alt     = viewer_image_alt( $image_id, get_the_ID(), $label );
		$output .= '<a href="' . esc_url( wp_get_attachment_image_url( $image_id, 'full' ) ) . '" data-viewer-alt="' . esc_attr( $alt ) . '" aria-label="' . esc_attr( $label ) . '"' . ( 0 === $position ? ' aria-current="true"' : '' ) . '>' . wp_get_attachment_image(
			$image_id,
			'medium',
			false,
			array(
				'alt'     => '',
				'loading' => 'lazy',
			)
		) . '</a>';
	}
	return $output . '</div>';
}
add_shortcode( 'bonniestar_art_viewer_thumbnails', __NAMESPACE__ . '\\viewer_thumbnails' );

/**
 * Load the viewer only on artwork pages.
 *
 * @return void
 */
function enqueue_viewer() {
	if ( is_singular( ARTWORK_TYPE ) ) {
		$file = dirname( __DIR__ ) . '/assets/artwork-viewer.js';
		wp_enqueue_script(
			'bonniestar-art-viewer',
			plugins_url( 'assets/artwork-viewer.js', dirname( __DIR__ ) . '/bonniestar-art-plugin.php' ),
			array( 'wp-gallery-lightbox' ),
			(string) filemtime( $file ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_viewer', 20 );

/**
 * Supply a localized alt for normal linked gallery cards.
 *
 * @param string    $content Featured image markup.
 * @param array     $parsed Block attributes.
 * @param \WP_Block $block Block context.
 * @return string
 */
function viewer_preview_alt( $content, $parsed, $block ) {
	$id = absint( $block->context['postId'] ?? 0 );
	if ( ARTWORK_TYPE === get_post_type( $id ) && str_contains( $parsed['attrs']['className'] ?? '', 'bonniestar-art-gallery-image' ) ) {
		$html = new \WP_HTML_Tag_Processor( $content );
		if ( $html->next_tag( 'IMG' ) ) {
			$html->set_attribute( 'alt', viewer_image_alt( get_post_thumbnail_id( $id ), $id, get_the_title( $id ) ) );
			return $html->get_updated_html();
		}
	}
	return $content;
}
add_filter( 'render_block_core/post-featured-image', __NAMESPACE__ . '\\viewer_preview_alt', 12, 3 );
