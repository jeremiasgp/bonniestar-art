<?php
/**
 * Artwork content model and reusable public rendering.
 *
 * @package BonniestarArtPlugin
 */

namespace Bonniestar_Art_Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ARTWORK_TYPE    = 'bonniestar_art_obra';
const TECHNIQUE_META  = '_bonniestar_art_technique';
const DIMENSIONS_META = '_bonniestar_art_dimensions';
const GALLERY_META    = '_bonniestar_art_gallery';

/**
 * Technique keys remain unchanged across languages.
 *
 * @return array
 */
function artwork_techniques() {
	return array(
		'oleo'     => __( 'Óleo', 'bonniestar-art-plugin' ),
		'acrilico' => __( 'Acrílico', 'bonniestar-art-plugin' ),
		'mixta'    => __( 'Mixta', 'bonniestar-art-plugin' ),
	);
}

/**
 * Register the post type and private, revision-enabled metadata.
 *
 * @return void
 */
function register_artworks() {
	register_post_type(
		ARTWORK_TYPE,
		array(
			'labels'       => array(
				'name'               => __( 'Obras', 'bonniestar-art-plugin' ),
				'singular_name'      => __( 'Obra', 'bonniestar-art-plugin' ),
				'add_new'            => __( 'Añadir obra', 'bonniestar-art-plugin' ),
				'add_new_item'       => __( 'Añadir nueva obra', 'bonniestar-art-plugin' ),
				'edit_item'          => __( 'Editar obra', 'bonniestar-art-plugin' ),
				'new_item'           => __( 'Nueva obra', 'bonniestar-art-plugin' ),
				'view_item'          => __( 'Ver obra', 'bonniestar-art-plugin' ),
				'view_items'         => __( 'Ver obras', 'bonniestar-art-plugin' ),
				'search_items'       => __( 'Buscar obras', 'bonniestar-art-plugin' ),
				'not_found'          => __( 'No se encontraron obras.', 'bonniestar-art-plugin' ),
				'not_found_in_trash' => __( 'No hay obras en la papelera.', 'bonniestar-art-plugin' ),
				'all_items'          => __( 'Todas las obras', 'bonniestar-art-plugin' ),
				'featured_image'     => __( 'Imagen destacada de la obra', 'bonniestar-art-plugin' ),
				'set_featured_image' => __( 'Establecer imagen destacada', 'bonniestar-art-plugin' ),
				'item_updated'       => __( 'Obra actualizada.', 'bonniestar-art-plugin' ),
				'item_published'     => __( 'Obra publicada.', 'bonniestar-art-plugin' ),
			),
			'public'       => true,
			'show_in_rest' => true, // Required by the authenticated native block editor.
			'rest_base'    => 'obras',
			'has_archive'  => 'obras',
			'rewrite'      => array(
				'slug'       => 'obras',
				'with_front' => false,
			),
			'menu_icon'    => 'dashicons-art',
			'supports'     => array( 'title', 'editor', 'thumbnail', 'revisions' ),
			'taxonomies'   => array(),
		)
	);
	foreach ( array(
		TECHNIQUE_META  => 'string',
		DIMENSIONS_META => 'string',
		GALLERY_META    => 'array',
	) as $key => $type ) {
		register_post_meta(
			ARTWORK_TYPE,
			$key,
			array(
				'type'              => $type,
				'single'            => true,
				'default'           => 'array' === $type ? array() : '',
				'show_in_rest'      => false,
				'revisions_enabled' => true,
				'sanitize_callback' => GALLERY_META === $key ? __NAMESPACE__ . '\\sanitize_artwork_gallery' : ( TECHNIQUE_META === $key ? __NAMESPACE__ . '\\sanitize_artwork_technique' : 'sanitize_text_field' ),
			)
		);
	}
}
add_action( 'init', __NAMESPACE__ . '\\register_artworks' );

/**
 * Validate a technique against the fixed option list.
 *
 * @param mixed $value Submitted value.
 * @return string
 */
function sanitize_artwork_technique( $value ) {
	return is_string( $value ) && isset( artwork_techniques()[ $value ] ) ? $value : '';
}

/**
 * Keep ordered, unique IDs of existing image attachments.
 *
 * @param mixed $value Array of IDs or a comma-separated form value.
 * @return array
 */
function sanitize_artwork_gallery( $value ) {
	$values = is_string( $value ) ? explode( ',', $value ) : $value;
	$result = array();
	if ( ! is_array( $values ) ) {
		return $result;
	}
	foreach ( $values as $id ) {
		if ( ! is_int( $id ) && ! ( is_string( $id ) && ctype_digit( trim( $id ) ) ) ) {
			continue;
		}
		$id = (int) $id;
		if ( $id > 0 && 'attachment' === get_post_type( $id ) && wp_attachment_is_image( $id ) && ! in_array( $id, $result, true ) ) {
			$result[] = $id;
		}
	}
	return $result;
}

/**
 * Translate public field labels using Polylang when available.
 *
 * @param string $label Already gettext-translated label.
 * @return string
 */
function artwork_label( $label ) {
	return function_exists( 'pll__' ) ? pll__( $label ) : $label;
}

/**
 * Display canonical centimetres in US inches for the English interface.
 *
 * Only unambiguous rectangular centimetre dimensions are converted. Unknown
 * units or editorial annotations remain intact. One inch is exactly 2.54 cm;
 * the approximation sign identifies the rounded, two-decimal presentation.
 *
 * @param string      $dimensions Stored dimensions, never modified here.
 * @param string|null $language Optional content language for explicit formatting.
 * @return string
 */
function format_artwork_dimensions( $dimensions, $language = null ) {
	$language = null === $language ? seo_language() : $language;
	if ( 'en' !== $language || ! preg_match( '/^\s*(\d+(?:[.,]\d+)?)\s*[×xX]\s*(\d+(?:[.,]\d+)?)\s*cm\s*$/iu', $dimensions, $matches ) ) {
		return $dimensions;
	}
	$values = array( (float) str_replace( ',', '.', $matches[1] ), (float) str_replace( ',', '.', $matches[2] ) );
	if ( min( $values ) <= 0 ) {
		return $dimensions;
	}
	$inches = array_map(
		static function ( $value ) {
			return rtrim( rtrim( number_format( $value / 2.54, 2, '.', '' ), '0' ), '.' );
		},
		$values
	);
	return '≈ ' . implode( ' × ', $inches ) . ' in';
}

/**
 * Render artwork facts in a native Shortcode block or another theme.
 *
 * @return string
 */
function artwork_details_shortcode() {
	$id = get_the_ID();
	if ( ARTWORK_TYPE !== get_post_type( $id ) ) {
		return '';
	}
	$technique  = get_post_meta( $id, TECHNIQUE_META, true );
	$dimensions = format_artwork_dimensions( get_post_meta( $id, DIMENSIONS_META, true ) );
	$choices    = artwork_techniques();
	$fields     = array();
	if ( isset( $choices[ $technique ] ) ) {
		$fields[ artwork_label( __( 'Técnica', 'bonniestar-art-plugin' ) ) ] = artwork_label( $choices[ $technique ] );
	}
	if ( '' !== $dimensions ) {
		$fields[ artwork_label( __( 'Medidas', 'bonniestar-art-plugin' ) ) ] = $dimensions;
	}
	if ( ! $fields ) {
		return '';
	}
	$output = '<dl class="artwork-details">';
	foreach ( $fields as $label => $value ) {
		$output .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
	}
	return $output . '</dl>';
}
add_shortcode( 'bonniestar_art_obra_details', __NAMESPACE__ . '\\artwork_details_shortcode' );

/**
 * Render gallery images using media APIs and the existing lightbox.
 *
 * @return string
 */
function artwork_gallery_shortcode() {
	$id = get_the_ID();
	if ( ARTWORK_TYPE !== get_post_type( $id ) ) {
		return '';
	}
	$images = sanitize_artwork_gallery( get_post_meta( $id, GALLERY_META, true ) );
	if ( ! $images ) {
		return '';
	}
	$output = '<div class="artwork-gallery"' . artwork_lightbox_attributes( $id ) . ' role="group" aria-label="' . esc_attr( artwork_label( __( 'Galería de la obra', 'bonniestar-art-plugin' ) ) ) . '">';
	foreach ( $images as $image_id ) {
		$output .= '<figure class="wp-block-image">' . wp_get_attachment_image( $image_id, 'large' );
		$caption = wp_get_attachment_caption( $image_id );
		if ( $caption ) {
			$output .= '<figcaption>' . esc_html( $caption ) . '</figcaption>';
		}
		$output .= '</figure>';
	}
	return $output . '</div>';
}
add_shortcode( 'bonniestar_art_obra_gallery', __NAMESPACE__ . '\\artwork_gallery_shortcode' );

/**
 * Supply plain-text artwork information for the reusable gallery viewer.
 *
 * @param int $id Artwork post ID.
 * @return string Escaped HTML attributes.
 */
function artwork_lightbox_attributes( $id ) {
	$description = array();
	$technique   = get_post_meta( $id, TECHNIQUE_META, true );
	$choices     = artwork_techniques();
	if ( isset( $choices[ $technique ] ) ) {
		$description[] = artwork_label( $choices[ $technique ] );
	}
	$dimensions = format_artwork_dimensions( get_post_meta( $id, DIMENSIONS_META, true ) );
	if ( $dimensions ) {
		$description[] = $dimensions;
	}
	$summary = wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_the_excerpt( $id ) ), true ), 45 );
	if ( $summary ) {
		$description[] = $summary;
	}
	return ' data-gallery-lightbox data-gallery-lightbox-title="' . esc_attr( get_the_title( $id ) ) . '" data-gallery-lightbox-description="' . esc_attr( implode( "\n\n", $description ) ) . '"';
}

/**
 * Preserve editorial alt text, preferring a translated media record when present.
 *
 * @param int    $image_id Attachment ID.
 * @param string $fallback Existing non-editorial fallback.
 * @return string
 */
function artwork_image_alt( $image_id, $fallback ) {
	if ( function_exists( 'pll_current_language' ) && function_exists( 'pll_get_post' ) && pll_current_language() ) {
		$translated = pll_get_post( $image_id, pll_current_language() );
		if ( $translated ) {
			$image_id = $translated;
		}
	}
	$alt = trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) );
	return $alt ? $alt : $fallback;
}

/**
 * Turn an opted-in artwork preview into its own lightbox gallery.
 *
 * Hidden details use an inline placeholder, so full images load only on demand.
 * The unenhanced main link opens the image when JavaScript is unavailable.
 *
 * @param string    $content Rendered featured image.
 * @param array     $parsed  Parsed block attributes.
 * @param \WP_Block $block   Block providing the query's post context.
 * @return string
 */
function artwork_preview_lightbox( $content, $parsed, $block ) {
	$classes = explode( ' ', $parsed['attrs']['className'] ?? '' );
	$id      = absint( $block->context['postId'] ?? 0 );
	if ( ! lightbox_enabled() || ! in_array( 'is-artwork-lightbox', $classes, true ) || ARTWORK_TYPE !== get_post_type( $id ) ) {
		return $content;
	}
	$featured = get_post_thumbnail_id( $id );
	$full     = wp_get_attachment_image_url( $featured, 'full' );
	if ( ! $full ) {
		return $content;
	}
	$title     = get_the_title( $id );
	$facts     = array( $title );
	$technique = get_post_meta( $id, TECHNIQUE_META, true );
	$choices   = artwork_techniques();
	if ( isset( $choices[ $technique ] ) ) {
		$facts[] = artwork_label( $choices[ $technique ] );
	}
	$dimensions = format_artwork_dimensions( get_post_meta( $id, DIMENSIONS_META, true ) );
	if ( $dimensions ) {
		$facts[] = $dimensions;
	}
	$caption = implode( ' · ', $facts );
	$html    = new \WP_HTML_Tag_Processor( $content );
	if ( ! $html->next_tag( 'A' ) ) {
		return $content;
	}
	$html->set_attribute( 'href', $full );
	$html->set_attribute( 'aria-label', $caption );
	if ( $html->next_tag( 'IMG' ) ) {
		$html->set_attribute( 'alt', artwork_image_alt( $featured, $title ) );
		$html->set_attribute( 'data-gallery-lightbox-src', $full );
	}
	$content = str_replace( '</figure>', '<figcaption hidden>' . esc_html( $caption ) . '</figcaption></figure>', $html->get_updated_html() );
	$output  = '<div class="artwork-preview"' . artwork_lightbox_attributes( $id ) . '>' . $content . '<div hidden>';
	$images  = sanitize_artwork_gallery( get_post_meta( $id, GALLERY_META, true ) );
	foreach ( array_values( array_diff( $images, array( $featured ) ) ) as $index => $image_id ) {
		$source = wp_get_attachment_image_url( $image_id, 'full' );
		if ( ! $source ) {
			continue;
		}
		/* translators: %d: Detail image number within this artwork. */
		$detail    = $caption . ' — ' . sprintf( __( 'Detalle %d', 'bonniestar-art-plugin' ), $index + 1 );
		$thumbnail = wp_get_attachment_image_url( $image_id, 'medium' );
		$alt       = artwork_image_alt( $image_id, $detail );
		$output   .= '<figure><img src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" data-gallery-lightbox-src="' . esc_url( $source ) . '" data-gallery-lightbox-thumbnail="' . esc_url( $thumbnail ? $thumbnail : $source ) . '" alt="' . esc_attr( $alt ) . '"><figcaption>' . esc_html( $detail ) . '</figcaption></figure>';
	}
	return $output . '</div></div>';
}
add_filter( 'render_block_core/post-featured-image', __NAMESPACE__ . '\\artwork_preview_lightbox', 10, 3 );
