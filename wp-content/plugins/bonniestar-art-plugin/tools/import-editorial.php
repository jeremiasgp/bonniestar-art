<?php
/**
 * Explicit local import of the artist's supplied multilingual editorial manifest.
 *
 * @package BonniestarArtPlugin
 */

namespace Bonniestar_Art_Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() ) {
	return;
}
if ( ! isset( $args[0], $args[1] ) || ! is_readable( $args[0] ) || ! is_dir( $args[1] ) ) {
	\WP_CLI::error( 'Provide the editorial JSON manifest and read-only image directory.' );
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Explicit, local CLI input, never a remote URL.
$editorial = json_decode( file_get_contents( $args[0] ), true );
if ( ! is_array( $editorial ) || count( $editorial['works'] ?? array() ) !== 20 ) {
	\WP_CLI::error( 'Unexpected editorial manifest.' );
}
$editorial_files = array( 'About.jpg', '305519.jpg', 'exhibition-insta.jpg', '20261202_115954_0000.png', 'cafedemonta.jpg', 'expo2025.jpg' );
if ( ( $editorial['files'] ?? null ) !== $editorial_files ) {
	\WP_CLI::error( 'The image manifest must contain exactly the six approved basenames.' );
}
foreach ( $editorial_files as $editorial_file ) {
	if ( ! is_readable( $args[1] . '/' . $editorial_file ) ) {
		\WP_CLI::error( 'Missing supplied image: ' . $editorial_file );
	}
}
foreach ( array( 'es', 'en', 'fr' ) as $editorial_language ) {
	if ( ! in_array( $editorial_language, seo_languages(), true ) || count( $editorial['about'][ $editorial_language ]['paragraphs'] ?? array() ) !== 5 || count( $editorial['captions'][ $editorial_language ] ?? array() ) !== 5 ) {
		\WP_CLI::error( 'Missing language or About content.' );
	}
}

/**
 * Normalize titles solely for matching, preserving the artist's actual wording.
 *
 * @param string $value Supplied or existing title.
 * @return string
 */
function editorial_title_key( $value ) {
	return trim( preg_replace( '/[^a-z0-9]+/', ' ', strtolower( remove_accents( $value ) ) ) );
}

/**
 * Serialize a native paragraph, preserving the supplied text and simple emphasis.
 *
 * @param string $text Source paragraph.
 * @return string
 */
function editorial_paragraph( $text ) {
	$text = preg_replace( '/\*([^*]+)\*/', '<em>$1</em>', esc_html( $text ) );
	return '<!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph -->' . "\n";
}

/**
 * Import a supplied image once using WordPress media APIs.
 *
 * @param string $directory Read-only image directory.
 * @param string $filename Validated basename.
 * @return int
 */
function editorial_import_image( $directory, $filename ) {
	$existing = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'numberposts' => -1,
			'lang'        => '',
		)
	);
	foreach ( $existing as $attachment ) {
		if ( get_post_meta( $attachment->ID, '_bonniestar_art_editorial_image', true ) === $filename ) {
			return $attachment->ID;
		}
	}
	$temp = wp_tempnam( $filename );
	if ( ! $temp || ! copy( $directory . '/' . $filename, $temp ) ) {
		\WP_CLI::error( 'Could not stage a supplied image.' );
	}
	$id = media_handle_sideload(
		array(
			'name'     => $filename,
			'tmp_name' => $temp,
		),
		0,
		'About.jpg' === $filename ? 'Bonnie Star' : $filename
	);
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $temp );
		\WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_bonniestar_art_editorial_image', $filename );
	update_post_meta( $id, '_wp_attachment_image_alt', 'Bonnie Star' );
	return $id;
}

/**
 * Make native Image markup, with an editable localized alt/caption.
 *
 * @param int    $image_id Attachment ID.
 * @param string $alt Approved caption/alternative.
 * @param string $size WordPress size.
 * @param bool   $linked Whether this is a gallery thumbnail.
 * @return string
 */
function editorial_image_block( $image_id, $alt, $size, $linked = false ) {
	$attrs = array(
		'id'              => $image_id,
		'sizeSlug'        => $size,
		'linkDestination' => $linked ? 'media' : 'none',
	);
	if ( ! $linked ) {
		$attrs['className'] = 'no-lightbox';
	}
	$image = '<img src="' . esc_url( wp_get_attachment_image_url( $image_id, $size ) ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . $image_id . '"/>';
	if ( $linked ) {
		$image = '<a href="' . esc_url( wp_get_attachment_image_url( $image_id, 'full' ) ) . '">' . $image . '</a><figcaption class="wp-element-caption">' . esc_html( $alt ) . '</figcaption>';
	}
	return '<!-- wp:image ' . wp_json_encode( $attrs ) . ' --><figure class="wp-block-image size-' . esc_attr( $size ) . ( $linked ? '' : ' no-lightbox' ) . '">' . $image . '</figure><!-- /wp:image -->' . "\n";
}

$editorial_matches = array();
foreach ( $editorial['works'] as $editorial_row ) {
	foreach ( array( 'es', 'en', 'fr' ) as $editorial_language ) {
		$editorial_translation = $editorial_row['languages'][ $editorial_language ] ?? null;
		if ( ! is_array( $editorial_translation ) || ! is_string( $editorial_translation['title'] ?? null ) || ! is_array( $editorial_translation['paragraphs'] ?? null ) ) {
			\WP_CLI::error( 'Incomplete artwork translation.' );
		}
	}
	$editorial_key = editorial_title_key( $editorial_row['languages']['es']['title'] );
	if ( isset( $editorial_matches[ $editorial_key ] ) ) {
		\WP_CLI::error( 'Ambiguous source title match.' );
	}
	$editorial_matches[ $editorial_key ] = $editorial_row;
}
$editorial_works = ordered_artworks();
foreach ( $editorial_works as $editorial_work ) {
	if ( 'es' !== pll_get_post_language( $editorial_work->ID ) || ! isset( $editorial_matches[ editorial_title_key( $editorial_work->post_title ) ] ) ) {
		\WP_CLI::error( 'A current artwork has no unambiguous Spanish source match; nothing imported.' );
	}
}
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$editorial_admins = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
);
if ( ! $editorial_admins ) {
	\WP_CLI::error( 'An administrator is required.' );
}
wp_set_current_user( $editorial_admins[0] );
$editorial_report = array(
	'artworks'  => array(),
	'unmatched' => array(),
	'about'     => array(),
	'images'    => array(),
);
foreach ( $editorial_works as $editorial_position => $editorial_work ) {
	$editorial_key       = editorial_title_key( $editorial_work->post_title );
	$editorial_row       = $editorial_matches[ $editorial_key ];
	$editorial_group     = pll_get_post_translations( $editorial_work->ID );
	$editorial_medium    = strtolower( remove_accents( $editorial_row['languages']['es']['medium'] ) );
	$editorial_technique = str_contains( $editorial_medium, 'oleo' ) && str_contains( $editorial_medium, 'acrilico' ) ? 'mixta' : ( str_contains( $editorial_medium, 'oleo' ) ? 'oleo' : ( str_contains( $editorial_medium, 'acrilico' ) ? 'acrilico' : '' ) );
	if ( $editorial_technique ) {
		update_post_meta( $editorial_work->ID, TECHNIQUE_META, $editorial_technique );
	}
	foreach ( array( 'es', 'en', 'fr' ) as $editorial_language ) {
		$editorial_translation = $editorial_row['languages'][ $editorial_language ];
		$editorial_id          = $editorial_group[ $editorial_language ] ?? wp_insert_post(
			array(
				'post_type'   => ARTWORK_TYPE,
				'post_status' => 'draft',
				'post_title'  => $editorial_translation['title'],
				'post_author' => $editorial_admins[0],
			),
			true
		);
		if ( is_wp_error( $editorial_id ) ) {
			\WP_CLI::error( $editorial_id->get_error_message() );
		}
		pll_set_post_language( $editorial_id, $editorial_language );
		$editorial_body = $editorial_translation['medium'] ? editorial_paragraph( $editorial_translation['medium'] ) : '';
		foreach ( $editorial_translation['paragraphs'] as $editorial_paragraph ) {
			$editorial_body .= editorial_paragraph( $editorial_paragraph );
		}
		$editorial_digest = hash( 'sha256', wp_json_encode( $editorial_translation ) );
		if ( get_post_meta( $editorial_id, '_bonniestar_art_editorial_digest', true ) !== $editorial_digest ) {
			$editorial_result = wp_update_post(
				array(
					'ID'           => $editorial_id,
					'post_title'   => 'es' === $editorial_language ? $editorial_work->post_title : $editorial_translation['title'],
					'post_content' => $editorial_body,
					'post_excerpt' => implode( "\n\n", $editorial_translation['paragraphs'] ),
					'post_status'  => 'publish',
					'menu_order'   => $editorial_position + 1,
				),
				true
			);
			if ( is_wp_error( $editorial_result ) ) {
				\WP_CLI::error( $editorial_result->get_error_message() );
			}
			update_post_meta( $editorial_id, '_bonniestar_art_editorial_digest', $editorial_digest );
		}
		if ( 'es' !== $editorial_language ) {
			foreach ( array( TECHNIQUE_META, DIMENSIONS_META, GALLERY_META, '_thumbnail_id' ) as $editorial_meta_key ) {
				update_post_meta( $editorial_id, $editorial_meta_key, get_post_meta( $editorial_work->ID, $editorial_meta_key, true ) );
			}
		}
		$editorial_group[ $editorial_language ] = $editorial_id;
	}
	pll_save_post_translations( $editorial_group );
	$editorial_report['artworks'][] = array(
		'title'        => $editorial_work->post_title,
		'number'       => $editorial_row['number'],
		'translations' => $editorial_group,
	);
	unset( $editorial_matches[ $editorial_key ] );
}
foreach ( $editorial_matches as $editorial_row ) {
	$editorial_report['unmatched'][] = $editorial_row['languages']['es']['title'];
}
foreach ( $editorial['files'] as $editorial_file ) {
	if ( ! in_array( $editorial_file, $editorial_files, true ) ) {
		\WP_CLI::error( 'Unapproved image basename.' );
	}
	$editorial_report['images'][ $editorial_file ] = editorial_import_image( $args[1], $editorial_file );
}
$editorial_settings = get_option( SEO_OPTION, array() );
$editorial_pages    = array();
foreach ( array( 'es', 'en', 'fr' ) as $editorial_language ) {
	$editorial_about = $editorial['about'][ $editorial_language ];
	$editorial_id    = absint( seo_settings( $editorial_language )['about_page'] );
	if ( ! $editorial_id ) {
		$editorial_id = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'draft',
				'post_title'  => $editorial_about['title'],
				'post_author' => $editorial_admins[0],
			),
			true
		);
	}
	if ( is_wp_error( $editorial_id ) || 'page' !== get_post_type( $editorial_id ) ) {
		\WP_CLI::error( 'About selection is not a native page.' );
	}
	pll_set_post_language( $editorial_id, $editorial_language );
	$editorial_content  = '<!-- wp:columns {"align":"wide","className":"bonniestar-art-about-intro"} --><div class="wp-block-columns alignwide bonniestar-art-about-intro">';
	$editorial_content .= '<!-- wp:column {"width":"42%"} --><div class="wp-block-column" style="flex-basis:42%">' . editorial_image_block(
		$editorial_report['images']['About.jpg'],
		array(
			'es' => 'Bonnie Star pintando en su atelier.',
			'en' => 'Bonnie Star painting in her studio.',
			'fr' => 'Bonnie Star peignant dans son atelier.',
		)[ $editorial_language ],
		'large'
	) . '</div><!-- /wp:column -->';
	$editorial_content .= '<!-- wp:column {"width":"58%"} --><div class="wp-block-column" style="flex-basis:58%">';
	$editorial_content .= '<!-- wp:post-title {"level":1,"className":"bonniestar-art-about-title"} /-->';
	foreach ( $editorial_about['paragraphs'] as $editorial_paragraph ) {
		$editorial_content .= editorial_paragraph( $editorial_paragraph );
	}
	$editorial_content .= '</div><!-- /wp:column --></div><!-- /wp:columns -->';
	$editorial_content .= '<!-- wp:heading {"className":"bonniestar-art-about-exhibitions-title"} --><h2 class="wp-block-heading bonniestar-art-about-exhibitions-title">' . esc_html( $editorial_about['exhibitionHeading'] ) . '</h2><!-- /wp:heading -->';
	$editorial_content .= '<!-- wp:list --><ul class="wp-block-list">';
	foreach ( $editorial_about['exhibitions'] as $editorial_exhibition ) {
		$editorial_content .= '<!-- wp:list-item --><li>' . esc_html( $editorial_exhibition ) . '</li><!-- /wp:list-item -->';
	}
	$editorial_content .= '</ul><!-- /wp:list -->';
	$editorial_content .= '<!-- wp:gallery {"columns":3,"imageCrop":false,"linkTo":"media","className":"is-simple-lightbox bonniestar-art-exhibitions"} --><figure class="wp-block-gallery has-nested-images columns-3 is-simple-lightbox bonniestar-art-exhibitions">';
	foreach ( array_slice( $editorial_files, 1 ) as $editorial_index => $editorial_file ) {
		$editorial_content .= editorial_image_block( $editorial_report['images'][ $editorial_file ], $editorial['captions'][ $editorial_language ][ $editorial_index ], 'medium', true );
	}
	$editorial_content .= '</figure><!-- /wp:gallery -->';
	$editorial_result   = wp_update_post(
		array(
			'ID'           => $editorial_id,
			'post_title'   => $editorial_about['title'],
			'post_content' => $editorial_content,
			'post_excerpt' => $editorial_about['paragraphs'][0],
			'post_status'  => 'publish',
			'post_author'  => $editorial_admins[0],
		),
		true
	);
	if ( is_wp_error( $editorial_result ) ) {
		\WP_CLI::error( $editorial_result->get_error_message() );
	}
	set_post_thumbnail( $editorial_id, $editorial_report['images']['About.jpg'] );
	update_post_meta( $editorial_id, '_wp_page_template', 'artist-about' );
	$editorial_settings[ $editorial_language ]               = seo_settings( $editorial_language );
	$editorial_settings[ $editorial_language ]['about_page'] = $editorial_id;
	$editorial_settings[ $editorial_language ]['image']      = $editorial_report['images']['About.jpg'];
	if ( 'fr' === $editorial_language ) {
		$editorial_settings['fr']['title']       = 'Bonnie Star | Peinture figurative';
		$editorial_settings['fr']['description'] = $editorial_about['paragraphs'][0];
	}
	$editorial_pages[ $editorial_language ] = $editorial_id;
}
pll_save_post_translations( $editorial_pages );
update_option( SEO_OPTION, $editorial_settings );
$editorial_tagline = get_option( 'blogdescription' );
foreach ( array(
	'es' => $editorial_tagline,
	'en' => 'Oil and acrylic painting. Surrealism with classical influences.',
	'fr' => 'Peinture à l’huile et à l’acrylique. Surréalisme et influences classiques.',
) as $editorial_language => $editorial_tagline_translation ) {
	$editorial_mo              = new \PLL_MO();
	$editorial_language_object = PLL()->model->get_language( $editorial_language );
	$editorial_mo->import_from_db( $editorial_language_object );
	$editorial_mo->add_entry(
		new \Translation_Entry(
			array(
				'singular'     => $editorial_tagline,
				'translations' => array( $editorial_tagline_translation ),
			)
		)
	);
	$editorial_mo->export_to_db( $editorial_language_object );
}
$editorial_report['about'] = $editorial_pages;
wp_get_theme()->delete_pattern_cache();
\WP_CLI::line( wp_json_encode( $editorial_report ) );
