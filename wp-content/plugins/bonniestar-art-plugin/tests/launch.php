<?php
/**
 * Local launch integration checks with isolated, removable fixture records.
 *
 * @package BonniestarArtPlugin
 */

namespace Bonniestar_Art_Plugin\Tests;

use function Bonniestar_Art_Plugin\seo_head;
use function Bonniestar_Art_Plugin\seo_metadata;
use function Bonniestar_Art_Plugin\seo_document_title;
use function Bonniestar_Art_Plugin\sanitize_seo_settings;
use function Bonniestar_Art_Plugin\about_page_url;
use function Bonniestar_Art_Plugin\artwork_preview_lightbox;
use const Bonniestar_Art_Plugin\SEO_OPTION;
use const Bonniestar_Art_Plugin\ARTWORK_TYPE;

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() ) {
	exit;
}
// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- Isolated rendering tests simulate WordPress request context and restore every global in finally.
$assert           = static function ( $value, $message ) {
	if ( ! $value ) {
		throw new \RuntimeException( esc_html( $message ) );
	}
};
$fixture_ids      = array();
$fixture_settings = array();
$old_query        = $GLOBALS['wp_query'];
$old_post         = $GLOBALS['post'] ?? null;
$old_language     = PLL()->curlang ?? null;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preserve read-only pagination while testing public canonical URLs.
$old_get        = $_GET;
$failure        = null;
$locale_changed = switch_to_locale( 'en_US' );
$option_filter  = static function () use ( &$fixture_settings ) {
	return $fixture_settings;
};
$image_filter   = static function ( $result, $id ) use ( &$fixture_ids ) {
	return ( $fixture_ids['image'] ?? 0 ) === $id ? array( home_url( '/launch-fixture.jpg' ), 1200, 900, false ) : $result;
};

try {
	$assert( 'Close' === __( 'Cerrar', 'bonniestar-art-plugin' ), 'Plugin English interface catalog must load.' );
	$assert( 'Copy email' === __( 'Copiar correo', 'bonniestar-art-theme' ), 'Theme English interface catalog must load.' );
	$fixture_ids['page'] = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => 'Launch fixture',
			'post_excerpt' => 'Approved fixture description.',
		),
		true
	);
	$assert( ! is_wp_error( $fixture_ids['page'] ), 'Fixture page creation failed.' );
	pll_set_post_language( $fixture_ids['page'], 'en' );
	$fixture_ids['image'] = wp_insert_attachment(
		array(
			'post_title'     => 'Launch media fixture',
			'post_mime_type' => 'image/jpeg',
			'post_status'    => 'inherit',
		),
		false,
		0,
		true
	);
	$assert( ! is_wp_error( $fixture_ids['image'] ), 'Fixture image creation failed.' );
	update_post_meta( $fixture_ids['image'], '_wp_attachment_image_alt', 'Editorial alternative < & >' );
	$fixture_ids['artwork'] = wp_insert_post(
		array(
			'post_type'   => ARTWORK_TYPE,
			'post_status' => 'draft',
			'post_title'  => 'Original artwork title',
		),
		true
	);
	$assert( ! is_wp_error( $fixture_ids['artwork'] ), 'Fixture artwork creation failed.' );
	// Native set_post_thumbnail requires resolvable image data; the isolated filter supplies it.
	add_filter( 'image_downsize', $image_filter, 10, 2 );
	set_post_thumbnail( $fixture_ids['artwork'], $fixture_ids['image'] );
	$block = new \WP_Block(
		array( 'blockName' => 'core/post-featured-image' ),
		array(
			'postId'   => $fixture_ids['artwork'],
			'postType' => ARTWORK_TYPE,
		)
	);
	$html  = artwork_preview_lightbox( '<figure><a href="#"><img alt="Old fallback"></a></figure>', array( 'attrs' => array( 'className' => 'is-artwork-lightbox' ) ), $block );
	$assert( str_contains( $html, 'alt="Editorial alternative &lt; &amp; &gt;"' ), 'Gallery cards must preserve and escape editorial alt text.' );
	$fixture_settings = array(
		'en' => array(
			'about_page' => $fixture_ids['page'],
			'image'      => $fixture_ids['image'],
		),
	);
	add_filter( 'pre_option_' . SEO_OPTION, $option_filter );
	PLL()->curlang = PLL()->model->get_language( 'en' );
	$assert( '' === about_page_url(), 'Draft About pages must not become public links.' );
	wp_update_post(
		array(
			'ID'          => $fixture_ids['page'],
			'post_status' => 'publish',
		)
	);
	$assert( get_permalink( $fixture_ids['page'] ) === about_page_url(), 'Published matching About page must be linked.' );
	$GLOBALS['wp_query'] = new \WP_Query(
		array(
			'page_id' => $fixture_ids['page'],
			'lang'    => '',
		)
	);
	$GLOBALS['post']     = get_post( $fixture_ids['page'] );
	$data                = seo_metadata();
	$assert( 'Approved fixture description.' === $data['description'], 'Singular metadata must use existing editorial text.' );
	ob_start();
	seo_head();
	\rel_canonical();
	$head = ob_get_clean();
	$assert( 1 === substr_count( $head, 'rel="canonical"' ), 'Singular metadata must retain one native canonical.' );
	$assert( 1 === substr_count( $head, 'name="description"' ), 'Descriptions must not be duplicated.' );
	$assert( str_contains( $head, 'property="og:image"' ) && str_contains( $head, 'name="twitter:image"' ), 'Approved sharing images must populate Open Graph and X Cards.' );
	$assert( str_contains( $head, 'Editorial alternative &lt; &amp; &gt;' ), 'Metadata must escape editorial image alternatives.' );
	$GLOBALS['wp_query']          = new \WP_Query();
	$GLOBALS['wp_query']->is_home = true;
	$GLOBALS['post']              = null;
	$_GET['query-1-page']         = '2';
	$assert( str_contains( seo_metadata()['url'], 'query-1-page=2' ), 'Gallery pagination must have a self canonical.' );
	$assert( str_contains( seo_document_title( '' ), 'Page 2' ), 'Gallery pagination must have a localized title suffix.' );
	$invalid = sanitize_seo_settings(
		array(
			'en' => array(
				'title'      => '<script>bad</script><b>Clean</b>',
				'image'      => $fixture_ids['page'],
				'about_page' => $fixture_ids['artwork'],
			),
		)
	);
	$assert( ! str_contains( $invalid['en']['title'], '<' ), 'Settings text must be sanitized.' );
	$assert( $invalid['en']['image'] === $fixture_ids['image'] && $invalid['en']['about_page'] === $fixture_ids['page'], 'Invalid image/page IDs must not replace valid selections.' );
	$assert( '0' === (string) get_option( 'blog_public' ), 'Testing must remain non-indexable.' );
} catch ( \Throwable $error ) {
	$failure = $error->getMessage();
} finally {
	remove_filter( 'pre_option_' . SEO_OPTION, $option_filter );
	remove_filter( 'image_downsize', $image_filter, 10 );
	$GLOBALS['wp_query'] = $old_query;
	$GLOBALS['post']     = $old_post;
	PLL()->curlang       = $old_language;
	$_GET                = $old_get;
	if ( $locale_changed ) {
		restore_previous_locale();
	}
	foreach ( $fixture_ids as $fixture_id ) {
		if ( is_int( $fixture_id ) ) {
			wp_delete_post( $fixture_id, true );
		}
	}
}
if ( $failure ) {
	\WP_CLI::error( $failure );
}
\WP_CLI::success( 'English catalogs, editorial alt text, About visibility, native canonical, sharing metadata, pagination, sanitization and noindex verified; fixtures removed.' );
