<?php
/**
 * v1.20.1 — when a page's content really last changed.
 *
 * Theme pages store only [hcc_page key="..."] in WordPress, so their text can
 * change in a theme release or through new rates while WordPress keeps the
 * date the post was last saved (15 October 2026). "Page updated", the schema's
 * dateModified, the Open Graph dates and the sitemap all use this file instead.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Date (Pakistan time) of the last theme release that changed the page's own
 * text or figures. Change a page's date only in a release that changes that
 * page: not for design, calculator form, menu or related-link changes.
 */
function hcc_page_content_dates() {
	return array(
		'construction-cost-karachi' => '2026-12-26',
		'construction-cost-lahore' => '2026-12-26',
		'lanter-roof-slab-cost-pakistan' => '2026-12-26',
		'1-kanal-house-construction-cost' => '2026-12-24',
		'10-marla-house-construction-cost' => '2026-12-24',
		'120-sq-yard-house-construction-cost-karachi' => '2026-12-24',
		'2-kanal-house-construction-cost' => '2026-12-24',
		'3-marla-house-construction-cost' => '2026-12-24',
		'4-marla-house-construction-cost' => '2026-12-24',
		'5-marla-house-construction-cost' => '2026-12-24',
		'6-marla-house-construction-cost' => '2026-12-24',
		'7-marla-house-construction-cost' => '2026-12-24',
		'8-marla-house-construction-cost' => '2026-12-24',
		'cement-rate-today-pakistan' => '2026-12-24',
		'construction-cost-by-city' => '2026-12-24',
		'construction-cost-faisalabad' => '2026-12-24',
		'construction-cost-gujranwala' => '2026-12-24',
		'construction-cost-guides' => '2026-12-24',
		'construction-cost-islamabad' => '2026-12-24',
		'construction-cost-multan' => '2026-12-24',
		'construction-cost-peshawar' => '2026-12-24',
		'construction-cost-rawalpindi' => '2026-12-24',
		'construction-cost-sargodha' => '2026-12-24',
		'construction-material-rates' => '2026-12-24',
		'double-storey-house-construction-cost' => '2026-12-24',
		'grey-structure-cost-calculator' => '2026-12-24',
		'home' => '2026-12-24',
		'methodology' => '2026-12-24',
		'pakistan-construction-cost-index' => '2026-12-24',
		'steel-saria-rate-today' => '2026-12-24',
		'marla-kanal-standards-pakistan' => '2026-12-03',
	);
}

/** Pages whose text carries no rate or price, so a rates review does not change them. */
function hcc_pages_without_rates() {
	return array( 'marla-kanal-standards-pakistan', 'embed-construction-cost-calculator' );
}

/** Newest date in the steel page's brand price list (its fourth column), Y-m-d or ''. */
function hcc_market_steel_date() {
	$newest = '';
	foreach ( preg_split( '/\r\n|\r|\n/', (string) hcc_opt( 'market_steel' ) ) as $line ) {
		$col = array_map( 'trim', explode( '|', $line ) );
		$t = isset( $col[3] ) && '' !== $col[3] ? strtotime( $col[3] . ' 12:00:00 UTC' ) : false;
		if ( $t ) $newest = max( $newest, gmdate( 'Y-m-d', $t ) );
	}
	return $newest;
}

/**
 * The latest of: the post's own save, the last release that changed the page,
 * the rates review (pages with prices only) and the brand price list (steel
 * page only). A date typed for a later day is ignored until that day.
 */
function hcc_page_updated_date( $key, $post ) {
	$own = $post ? (string) get_post_modified_time( 'Y-m-d', false, $post ) : '';
	$map = hcc_page_content_dates();
	if ( ! isset( $map[ $key ] ) ) {
		if ( ! in_array( $key, hcc_live_page_slugs(), true ) ) return $own;
		$map[ $key ] = '';
	}
	$dates = array( $own, $map[ $key ] );
	if ( ! in_array( $key, hcc_pages_without_rates(), true ) ) $dates[] = hcc_rates_date();
	if ( 'steel-saria-rate-today' === $key ) $dates[] = hcc_market_steel_date();
	$today = gmdate( 'Y-m-d', time() + 5 * 3600 );
	$dates = array_filter( $dates, function ( $d ) use ( $today ) { return '' !== $d && $d <= $today; } );
	return $dates ? max( $dates ) : $own;
}

/** The same date for schema and Open Graph: the exact save time when the post itself is newest. */
function hcc_page_updated_iso( $key, $post ) {
	$d = hcc_page_updated_date( $key, $post );
	return ! $d || $d === get_post_modified_time( 'Y-m-d', false, $post ) ? get_post_modified_time( 'c', true, $post ) : $d . 'T00:00:00+05:00';
}

/** Rank Math's Open Graph dates (og:updated_time, article:modified_time). */
function hcc_og_updated_time( $value ) {
	$key = hcc_page_key();
	$post = $key ? get_post( get_queried_object_id() ) : null;
	return $post ? hcc_page_updated_iso( $key, $post ) : $value;
}
add_filter( 'rank_math/opengraph/facebook/og_updated_time', 'hcc_og_updated_time' );
add_filter( 'rank_math/opengraph/facebook/article_modified_time', 'hcc_og_updated_time' );
