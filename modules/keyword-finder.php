<?php
/**
 * Keyword Finder: the user view (Nathan's changes 2 to 5, 23 Nov 2026).
 *
 * The Keywords page gets a Finder panel (views/features/keyword.php, assets/js/keyword-finder.js):
 *
 *   keyword · verdict (Easy win / Possible / Skip) · one-line reason · "Write this post"
 *
 * plus the label "Long-tail: fewer searches, ready to buy" under long-tail keywords and one Google
 * Business Profile tip for the "near me" keywords. No search volume, difficulty, intent, score or
 * cost is ever shown here: the server's site route sends none of them, and this file passes on
 * only the whitelisted fields below (defence in depth). The full table stays in the ImproveSEO
 * admin panel.
 *
 * Flow: browser → admin-ajax `improveseo_keyword_finder` (nonce + manage_options) → server
 * POST /api/v1/keyword-finder/site/discover (x-api-key + x-site-code, the same helper and headers
 * as the keyword metrics call). The business context for the relevance check (change 1) comes
 * from Business details: niche (label), business type, services and description. Where the search
 * runs is the service area saved in Business details (towns, statewide or nationwide; decided 20 Dec
 * 2026); the only choice on the page is "Search nationwide instead".
 *
 * Saving a list and creating a bulk project reuse the existing handler
 * (sw_saved_search_results_keyword) and the Bulk wizard; "Write this post" reuses the existing
 * hand-off into the single wizard (&keyword=…&kw_src=finder).
 *
 * @package ImproveSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The server's code for a site that has used today's searches (D13). */
define( 'IMPROVESEO_KEYWORD_FINDER_LIMIT_CODE', 'KEYWORD_FINDER_DAILY_LIMIT_REACHED' );

/**
 * The Finder panel shows while Content v3 is switched on for this site (Settings), because
 * "Write this post" hands over to the v3 single wizard. Filterable for a staged rollout.
 *
 * @return bool
 */
function improveseo_keyword_finder_enabled() {
	$on = function_exists( 'improveseo_content_v3_site_enabled' ) && improveseo_content_v3_site_enabled();
	return (bool) apply_filters( 'improveseo_keyword_finder_enabled', $on );
}

/**
 * The niche's label ("Dental / Orthodontics") from the cached niche list, else the stored key in
 * words. The relevance check reads words, not keys.
 *
 * @return string
 */
function improveseo_keyword_finder_niche_label() {
	$key = sanitize_key( (string) get_option( 'improveseo_business_niche', '' ) );
	if ( '' === $key ) {
		return '';
	}
	// The niche list is cached for the Business details picker; fetched once if it is not.
	$list = function_exists( 'improveseo_content_v3_niches' ) ? improveseo_content_v3_niches() : get_transient( 'improveseo_content_v3_niches' );
	if ( is_array( $list ) && ! empty( $list['niches'] ) ) {
		foreach ( (array) $list['niches'] as $n ) {
			if ( is_array( $n ) && isset( $n['key'], $n['label'] ) && $key === $n['key'] ) {
				return sanitize_text_field( (string) $n['label'] );
			}
		}
	}
	return ucwords( str_replace( array( '_', '-' ), ' ', $key ) );
}

/**
 * Business context for the relevance check (change 1, D2): niche first, then business type,
 * services and description. Empty values are left out.
 *
 * @return array<string,string>
 */
function improveseo_keyword_finder_business() {
	$services = function_exists( 'improveseo_business_services' ) ? improveseo_business_services() : array();
	$out      = array(
		'niche'         => improveseo_keyword_finder_niche_label(),
		'business_type' => sanitize_text_field( (string) get_option( 'improveseo_business_type', '' ) ),
		'services'      => sanitize_text_field( implode( ', ', array_map( 'strval', (array) $services ) ) ),
		'description'   => sanitize_textarea_field( (string) get_option( 'improveseo_business_description', '' ) ),
	);
	$limits = array( 'niche' => 120, 'business_type' => 120, 'services' => 600, 'description' => 1000 );
	foreach ( $out as $k => $v ) {
		$v = trim( $v );
		$v = function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $limits[ $k ] ) : substr( $v, 0, $limits[ $k ] );
		if ( '' === $v ) {
			unset( $out[ $k ] );
		} else {
			$out[ $k ] = $v;
		}
	}
	return $out;
}

/**
 * The service area the search runs for (Business details). With $nationwide, national figures
 * instead, still checking page one from the business city.
 *
 * @param bool $nationwide The user ticked "Search nationwide instead".
 * @return array{kind:string,towns:string[],states:string[]}
 */
function improveseo_keyword_finder_area( $nationwide = false ) {
	$area = function_exists( 'improveseo_business_service_area' )
		? improveseo_business_service_area()
		: array( 'kind' => 'nationwide', 'towns' => array(), 'states' => array() );
	if ( $nationwide ) {
		return array( 'kind' => 'nationwide', 'towns' => array_slice( $area['towns'], 0, 1 ), 'states' => array() );
	}
	return $area;
}

/**
 * The service area in words for the page: "Tampa, FL and 3 more towns", "FL and GA", or '' for
 * nationwide.
 *
 * @param array $area improveseo_keyword_finder_area().
 * @return string
 */
function improveseo_keyword_finder_area_label( array $area ) {
	if ( 'towns' === $area['kind'] && ! empty( $area['towns'] ) ) {
		$more = count( $area['towns'] ) - 1;
		/* translators: 1: the business city, 2: how many other towns */
		return $more > 0 ? sprintf( _n( '%1$s and %2$d more town', '%1$s and %2$d more towns', $more, 'improveseo' ), $area['towns'][0], $more ) : $area['towns'][0];
	}
	if ( 'statewide' === $area['kind'] && ! empty( $area['states'] ) ) {
		$states = $area['states'];
		$last   = array_pop( $states );
		/* translators: 1: states, comma separated, 2: the last state */
		return empty( $states ) ? $last : sprintf( __( '%1$s and %2$s', 'improveseo' ), implode( ', ', $states ), $last );
	}
	return '';
}

/**
 * Keep only the user-view fields from the server's answer. Anything else is dropped, so even a
 * server that sent a figure by mistake could not put it on the page.
 *
 * @param array $data Decoded server JSON.
 * @return array
 */
function improveseo_keyword_finder_user_payload( array $data ) {
	$allowed = array( 'Easy win', 'Possible', 'Skip' );
	$items   = array();
	foreach ( (array) ( isset( $data['items'] ) ? $data['items'] : array() ) as $item ) {
		if ( ! is_array( $item ) || empty( $item['keyword'] ) || ! isset( $item['verdict'] ) || ! in_array( $item['verdict'], $allowed, true ) ) {
			continue;
		}
		$items[] = array(
			'keyword'   => sanitize_text_field( (string) $item['keyword'] ),
			'verdict'   => (string) $item['verdict'],
			'reason'    => isset( $item['reason'] ) ? sanitize_text_field( (string) $item['reason'] ) : '',
			'long_tail' => ! empty( $item['long_tail'] ),
			'can_write' => ! empty( $item['can_write'] ) && 'Skip' !== $item['verdict'],
		);
	}
	$tip = null;
	if ( isset( $data['tip'] ) && is_array( $data['tip'] ) && ! empty( $data['tip']['keywords'] ) ) {
		$tip = array(
			'example'  => sanitize_text_field( (string) ( isset( $data['tip']['example'] ) ? $data['tip']['example'] : '' ) ),
			'keywords' => array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', (array) $data['tip']['keywords'] ) ) ) ),
		);
	}
	return array(
		'seed'                => isset( $data['seed'] ) ? sanitize_text_field( (string) $data['seed'] ) : '',
		'place'               => isset( $data['place'] ) && is_string( $data['place'] ) ? sanitize_text_field( $data['place'] ) : '',
		'town_found'          => isset( $data['town_found'] ) ? ( null === $data['town_found'] ? null : (bool) $data['town_found'] ) : null,
		'not_found'           => isset( $data['not_found'] ) && is_array( $data['not_found'] ) ? array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', array_slice( $data['not_found'], 0, 35 ) ) ) ) ) : array(),
		'items'               => $items,
		'tip'                 => $tip,
		'searches_left_today' => isset( $data['searches_left_today'] ) ? max( 0, (int) $data['searches_left_today'] ) : null,
	);
}

add_action( 'wp_ajax_improveseo_keyword_finder', 'improveseo_ajax_keyword_finder' );
/**
 * AJAX: run one Finder search for this site.
 *
 * POST: nonce, seed, nationwide ('1' = search nationwide instead of the service area).
 */
function improveseo_ajax_keyword_finder() {
	check_ajax_referer( 'improveseo_ajax', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'improveseo' ) ), 403 );
	}
	if ( ! improveseo_keyword_finder_enabled() ) {
		wp_send_json_error( array( 'message' => __( 'The Keyword Finder is not enabled on this site.', 'improveseo' ) ), 400 );
	}

	$seed = isset( $_POST['seed'] ) ? sanitize_text_field( wp_unslash( $_POST['seed'] ) ) : '';
	$seed = trim( function_exists( 'mb_substr' ) ? mb_substr( $seed, 0, 200 ) : substr( $seed, 0, 200 ) );
	if ( '' === $seed ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a keyword to search for.', 'improveseo' ) ), 400 );
	}

	$nationwide = isset( $_POST['nationwide'] ) && '1' === $_POST['nationwide']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared to a literal.
	$area       = improveseo_keyword_finder_area( $nationwide );

	$body = array(
		'seed'         => $seed,
		'service_area' => $area,
	);
	// A server from before the service area reads only `town`: the business city keeps it local.
	if ( 'towns' === $area['kind'] ) {
		$body['town'] = $area['towns'][0];
	}
	$hint = function_exists( 'improveseo_business_state_hint' ) ? improveseo_business_state_hint() : '';
	if ( '' !== $hint && ! empty( $area['towns'] ) ) {
		$body['state_hint'] = $hint;
	}
	$business = improveseo_keyword_finder_business();
	if ( ! empty( $business ) ) {
		$body['business'] = $business;
	}

	// One search checks up to 100 keywords and the first page for the best ten: allow it the time.
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 200 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- disabled on some hosts; the request still runs.
	}
	$error            = '';
	$is_not_connected = false;
	$code             = '';
	$data             = improveseo_keyword_data_request( '/api/v1/keyword-finder/site/discover', $body, $error, $is_not_connected, 170, $code );
	if ( null === $data ) {
		wp_send_json_error(
			array(
				'message'       => $error,
				'not_connected' => (bool) $is_not_connected,
				'limit_reached' => IMPROVESEO_KEYWORD_FINDER_LIMIT_CODE === $code,
			)
		);
	}
	wp_send_json_success( improveseo_keyword_finder_user_payload( $data ) );
}

add_action( 'admin_enqueue_scripts', 'improveseo_keyword_finder_assets', 20 );
/**
 * Keyword Generator page only, and only while the Finder is enabled.
 */
function improveseo_keyword_finder_assets() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading the current admin screen, not acting on input.
	if ( ! isset( $_GET['page'] ) || 'improveseo_keyword_generator' !== sanitize_key( wp_unslash( $_GET['page'] ) ) || ! improveseo_keyword_finder_enabled() ) {
		return;
	}
	wp_enqueue_style( 'improveseo-keyword-finder', IMPROVESEO_DIR . '/assets/css/keyword-finder.css', array(), improveseo_asset_ver( 'assets/css/keyword-finder.css' ) );
	wp_enqueue_script( 'improveseo-keyword-finder', IMPROVESEO_DIR . '/assets/js/keyword-finder.js', array( 'jquery', 'improveseo-popups' ), improveseo_asset_ver( 'assets/js/keyword-finder.js' ), true );
	wp_localize_script(
		'improveseo-keyword-finder',
		'improveseoKeywordFinder',
		array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'improveseo_ajax' ),
			// Raw rather than esc_url(): assigned to hrefs from JS, where an entity-encoded & breaks.
			'writePostUrl' => esc_url_raw( admin_url( 'admin.php?page=improveseo_posting&action=create_post_single' ) ),
			'bulkUrl'      => esc_url_raw( admin_url( 'admin.php?page=improveseo_posting&action=create_post_bulk' ) ),
			'listsUrl'     => esc_url_raw( admin_url( 'admin.php?page=improveseo_lists' ) ),
			'i18n'         => array(
				'keyword'        => __( 'Keyword', 'improveseo' ),
				'verdict'        => __( 'Verdict', 'improveseo' ),
				'why'            => __( 'Why', 'improveseo' ),
				'actions'        => __( 'Actions', 'improveseo' ),
				'writePost'      => __( 'Write this post', 'improveseo' ),
				'longTail'       => __( 'Long-tail: fewer searches, ready to buy', 'improveseo' ),
				'verdicts'       => array(
					'Easy win' => __( 'Easy win', 'improveseo' ),
					'Possible' => __( 'Possible', 'improveseo' ),
					'Skip'     => __( 'Skip', 'improveseo' ),
				),
				/* translators: %s: the seed as a near-me search, e.g. "dentist near me" */
				'tip'            => __( 'Searches like "%s" mostly show Google Maps results, so a blog post won\'t rank for them. To show up there, keep your Google Business Profile complete and current: services, hours, photos and recent reviews.', 'improveseo' ),
				'tipTitle'       => __( 'Google Business Profile tip', 'improveseo' ),
				'tipKeywords'    => __( 'Searches this covers:', 'improveseo' ),
				/* translators: 1: the seed keyword, 2: the place, e.g. "Palo Alto, California" */
				'ideasFor'       => __( 'Post ideas for %1$s in %2$s', 'improveseo' ),
				/* translators: %s: the seed keyword */
				'ideasForNation' => __( 'Post ideas for %s', 'improveseo' ),
				'townNotFound'   => __( 'We could not find that town in Google\'s list, so these ideas are for the whole country.', 'improveseo' ),
				/* translators: %s: towns or states, comma separated */
				'notFound'       => __( 'We could not find these places in Google\'s list, so they were left out: %s. Add the state to a town (e.g. "Española, NM") in Business details.', 'improveseo' ),
				'loading'        => __( 'Finding keywords your customers search for. This can take up to a minute…', 'improveseo' ),
				'failed'         => __( 'The keyword search failed. Please try again.', 'improveseo' ),
				'empty'          => __( 'No post ideas came back for that keyword. Try a broader keyword, such as your main service.', 'improveseo' ),
				'seedRequired'   => __( 'Please enter a keyword to search for.', 'improveseo' ),
				'selectAll'      => __( 'Select all', 'improveseo' ),
				'selected'       => __( 'selected', 'improveseo' ),
				'saveList'       => __( 'Save as keyword list', 'improveseo' ),
				'bulkSelected'   => __( 'Create bulk project', 'improveseo' ),
				'saving'         => __( 'Saving…', 'improveseo' ),
				'saved'          => __( 'Saved as a keyword list.', 'improveseo' ),
				'viewLists'      => __( 'View keyword lists', 'improveseo' ),
				'saveFailed'     => __( 'The keyword list could not be saved. Please try again.', 'improveseo' ),
				'selection'      => __( 'ideas', 'improveseo' ),
				/* translators: %d: searches left today */
				'left'           => __( 'Searches left today: %d', 'improveseo' ),
				'limitTitle'     => __( 'Daily limit reached', 'improveseo' ),
				'limitMessage'   => __( 'You\'ve used today\'s keyword searches for this site. You can search again tomorrow.', 'improveseo' ),
			),
		)
	);
}
