<?php
/**
 * Explicit local preparation: native indexing, default content and About drafts.
 *
 * @package BonniestarArtPlugin
 */

namespace Bonniestar_Art_Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() || ! isset( $args[0] ) || 'apply' !== $args[0] ) {
	return;
}
if ( ! function_exists( 'pll_set_post_language' ) || ! in_array( 'en', seo_languages(), true ) || ! in_array( 'es', seo_languages(), true ) ) {
	\WP_CLI::error( 'Configured Spanish and English in Polylang are required.' );
}
update_option( 'blog_public', '0' );
$removed = array();
foreach ( array(
	'hello-world' => 'Hello world!',
	'sample-page' => 'Sample Page',
) as $slug => $default_title ) {
	$existing = get_posts(
		array(
			'name'        => $slug,
			'post_type'   => array( 'post', 'page' ),
			'post_status' => 'publish',
			'numberposts' => 1,
			'lang'        => '',
		)
	);
	if ( $existing && $existing[0]->post_title === $default_title && ( str_contains( $existing[0]->post_content, 'Welcome to WordPress' ) || str_contains( $existing[0]->post_content, 'This is an example page' ) ) ) {
		wp_trash_post( $existing[0]->ID );
		$removed[] = $default_title;
	}
}
$settings    = get_option( SEO_OPTION, array() );
$about_pages = array();
foreach ( array(
	'es' => array( 'Sobre Bonnie Star', 'sobre-bonnie-star' ),
	'en' => array( 'About Bonnie Star', 'about' ),
) as $language => $definition ) {
	$existing = get_page_by_path( $definition[1], OBJECT, 'page' );
	if ( $existing && pll_get_post_language( $existing->ID ) !== $language ) {
		\WP_CLI::error( 'About slug collision; no existing page was overwritten.' );
	}
	$page_id = $existing ? $existing->ID : wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_title'  => $definition[0],
			'post_name'   => $definition[1],
			'post_status' => 'draft',
		),
		true
	);
	if ( is_wp_error( $page_id ) ) {
		\WP_CLI::error( $page_id->get_error_message() );
	}
	pll_set_post_language( $page_id, $language );
	$about_pages[ $language ]            = $page_id;
	$settings[ $language ]               = seo_settings( $language );
	$settings[ $language ]['about_page'] = $page_id;
}
pll_save_post_translations( $about_pages );
update_option( SEO_OPTION, $settings );
wp_get_theme()->delete_pattern_cache();
\WP_CLI::line(
	wp_json_encode(
		array(
			'indexing'         => get_option( 'blog_public' ),
			'trashed_defaults' => $removed,
			'about_pages'      => $about_pages,
			'public_languages' => seo_languages(),
		)
	)
);
