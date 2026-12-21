<?php
/**
 * Keyword Finder user view (Task 2 round 2, 23 Nov 2026): plugin-side checks.
 *
 *   docker exec improveseo_wp php /var/www/html/wp-content/plugins/improveseo/tests/keyword-finder-test.php
 *
 * Loads WordPress and intercepts every outbound HTTP call (pre_http_request): the Finder's site
 * route is recorded and answered locally (including fields the user view must never show, to
 * prove they are dropped), anything else is refused. Every option and transient it touches is
 * restored at the end. Exits 1 on a failure. Not shipped: tests/ is in .distignore.
 */

define( 'DISABLE_WP_CRON', true );
define( 'DOING_AJAX', true );
$_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST'] ?? 'localhost:8088';
$_SERVER['REQUEST_URI'] = '/wp-admin/admin-ajax.php';
require dirname( __DIR__, 4 ) . '/wp-load.php';

$GLOBALS['iseo_t'] = array( 'pass' => 0, 'fail' => 0 );
function iseo_ok( $cond, $what ) {
	if ( $cond ) {
		$GLOBALS['iseo_t']['pass']++;
		echo "  ok   {$what}\n";
	} else {
		$GLOBALS['iseo_t']['fail']++;
		echo "  FAIL {$what}\n";
	}
}

global $wpdb;
$touched = array( 'improveseo_content_v3', 'improveseo_api_key', 'improveseo_site_code', 'improveseo_business_niche', 'improveseo_business_type', 'improveseo_business_service', 'improveseo_business_services', 'improveseo_business_description', 'improveseo_business_towns', 'improveseo_business_reach', 'improveseo_business_city', 'improveseo_business_states' );
$backup  = array();
foreach ( $touched as $o ) {
	$backup[ $o ] = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $o ) );
}
$niches_backup = get_transient( 'improveseo_content_v3_niches' );
$set_raw = function ( $name, $value ) use ( $wpdb ) {
	if ( null === $value ) {
		$wpdb->delete( $wpdb->options, array( 'option_name' => $name ) );
	} else {
		$wpdb->replace( $wpdb->options, array( 'option_name' => $name, 'option_value' => maybe_serialize( $value ), 'autoload' => 'no' ) );
	}
	wp_cache_delete( $name, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
};
$set_raw( 'improveseo_content_v3', '1' );
$set_raw( 'improveseo_api_key', 'iseo_test_dummy_key_not_real' );
$set_raw( 'improveseo_site_code', 'TEST' );
$set_raw( 'improveseo_business_niche', 'dental' );
$set_raw( 'improveseo_business_type', 'Dentist' );
$set_raw( 'improveseo_business_service', 'Cleanings' );
$set_raw( 'improveseo_business_services', array( 'Cleanings', 'Implants' ) );
$set_raw( 'improveseo_business_description', 'Family dental practice in Palo Alto.' );
$set_raw( 'improveseo_business_towns', "Palo Alto, CA" );
$set_raw( 'improveseo_business_reach', 'local' );
$set_raw( 'improveseo_business_city', null );
set_transient( 'improveseo_content_v3_niches', array( 'niches' => array( array( 'key' => 'dental', 'label' => 'Dental/Orthodontics' ) ), 'profiles' => array() ), 600 );
wp_set_current_user( 1 );

// ---- outbound HTTP
$GLOBALS['iseo_calls'] = array();
$GLOBALS['iseo_reply'] = 'ok';
add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( '/api/v1/keyword-finder/site/discover' !== $path ) {
		return new WP_Error( 'iseo_test_blocked', 'blocked by the test: ' . $url );
	}
	$GLOBALS['iseo_calls'][] = array( 'path' => $path, 'body' => json_decode( (string) $args['body'], true ), 'headers' => $args['headers'], 'timeout' => $args['timeout'] );
	if ( 'limit' === $GLOBALS['iseo_reply'] ) {
		$body = array( 'success' => false, 'error' => "You've used today's keyword searches for this site. You can search again tomorrow.", 'code' => 'KEYWORD_FINDER_DAILY_LIMIT_REACHED', 'limit' => 5 );
		return array( 'headers' => array(), 'body' => wp_json_encode( $body ), 'response' => array( 'code' => 429, 'message' => 'Too Many Requests' ), 'cookies' => array(), 'filename' => null );
	}
	// A reply carrying fields the user view must never show: they have to be dropped here.
	$body = array(
		'success'             => true,
		'seed'                => 'dentist',
		'place'               => 'Palo Alto, California',
		'town_found'          => true,
		'not_found'           => array( 'Atlantis, CA', '<b>X</b>' ),
		'searches_left_today' => 4,
		'cost_usd'            => 0.1626,
		'items'               => array(
			array( 'keyword' => 'dentist', 'verdict' => 'Possible', 'reason' => 'People search this, but established pages rank for it. A thorough post can compete.', 'long_tail' => false, 'can_write' => true, 'volume_used' => 480, 'opportunity_score' => 23, 'keyword_difficulty' => 45, 'intent' => 'informational' ),
			array( 'keyword' => 'what type of dentist do i need', 'verdict' => 'Easy win', 'reason' => 'Forum and social posts fill the first page, so a solid post has room.', 'long_tail' => true, 'can_write' => true ),
			array( 'keyword' => 'find a dentist by name', 'verdict' => 'Skip', 'reason' => 'Strong sites hold the first page, so a new post is unlikely to rank.', 'long_tail' => true, 'can_write' => true ),
			array( 'keyword' => 'odd row', 'verdict' => 'Worth it', 'reason' => 'x', 'long_tail' => false, 'can_write' => true ),
			array( 'keyword' => '<script>alert(1)</script>dentist fees', 'verdict' => 'Possible', 'reason' => '<b>bold</b> reason', 'long_tail' => false, 'can_write' => true ),
		),
		'tip'                 => array( 'example' => 'dentist near me', 'keywords' => array( 'dentist near me', 'closest dentist' ), 'volume' => 720 ),
		'excluded'            => array( array( 'keyword' => 'dentist salary' ) ),
	);
	return array( 'headers' => array(), 'body' => wp_json_encode( $body ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
}, 10, 3 );

function iseo_ajax( $handler, array $post ) {
	$_POST = $_REQUEST = array_merge( array( 'nonce' => wp_create_nonce( 'improveseo_ajax' ) ), $post );
	add_filter( 'wp_die_ajax_handler', function () {
		return function () { throw new RuntimeException( 'iseo_ajax_done' ); };
	} );
	ob_start();
	try {
		call_user_func( $handler );
	} catch ( RuntimeException $e ) {
		// wp_send_json() ends with wp_die(); the JSON is in the buffer.
	}
	return json_decode( ob_get_clean(), true );
}

echo "Gate and business context\n";
iseo_ok( improveseo_keyword_finder_enabled(), 'the Finder shows while Content v3 is on for the site' );
$set_raw( 'improveseo_content_v3', '0' );
iseo_ok( ! improveseo_keyword_finder_enabled(), 'and not while it is off' );
$set_raw( 'improveseo_content_v3', '1' );
$biz = improveseo_keyword_finder_business();
iseo_ok( array( 'niche' => 'Dental/Orthodontics', 'business_type' => 'Dentist', 'services' => 'Cleanings, Implants', 'description' => 'Family dental practice in Palo Alto.' ) === $biz, 'niche label first, then type, services and description (D2)' );
echo "Service area (20 Dec 2026)\n";
iseo_ok( array( 'kind' => 'towns', 'towns' => array( 'Palo Alto, CA' ), 'states' => array() ) === improveseo_keyword_finder_area(), 'a local business with one town: that town is the service area' );
$set_raw( 'improveseo_business_city', 'Palo Alto, CA' );
$set_raw( 'improveseo_business_towns', "Menlo Park, CA\nMountain View, CA" );
iseo_ok( array( 'Palo Alto, CA', 'Menlo Park, CA', 'Mountain View, CA' ) === improveseo_keyword_finder_area()['towns'], 'several towns, the business city first' );
iseo_ok( 'Palo Alto, CA and 2 more towns' === improveseo_keyword_finder_area_label( improveseo_keyword_finder_area() ), 'shown as "Palo Alto, CA and 2 more towns"' );
iseo_ok( array( 'kind' => 'nationwide', 'towns' => array( 'Palo Alto, CA' ), 'states' => array() ) === improveseo_keyword_finder_area( true ), '"Search nationwide instead": national, page one still from the business city' );
$set_raw( 'improveseo_business_reach', 'statewide' );
$set_raw( 'improveseo_business_states', '' );
iseo_ok( array( 'kind' => 'statewide', 'towns' => array( 'Palo Alto, CA' ), 'states' => array( 'CA' ) ) === improveseo_keyword_finder_area(), 'statewide with no states saved: the business city\'s state' );
$set_raw( 'improveseo_business_states', "CA\nNevada" );
iseo_ok( array( 'CA', 'Nevada' ) === improveseo_keyword_finder_area()['states'], 'statewide: the saved states' );
iseo_ok( 'CA and Nevada' === improveseo_keyword_finder_area_label( improveseo_keyword_finder_area() ), 'shown as "CA and Nevada"' );
iseo_ok( 'local' === improveseo_business_reach(), 'Content v3 still sees a statewide business as local (its server knows local and nationwide only)' );
iseo_ok( "FL\nGeorgia\nx" === improveseo_sanitize_business_states( "FL\n\nfl, Georgia\n<b>x</b>" ), 'states: one per line or comma, duplicates and markup removed' );
$set_raw( 'improveseo_business_reach', 'nationwide' );
iseo_ok( 'nationwide' === improveseo_keyword_finder_area()['kind'] && '' === improveseo_keyword_finder_area_label( improveseo_keyword_finder_area() ), 'a nationwide business searches nationwide' );
$set_raw( 'improveseo_business_reach', 'local' );
$set_raw( 'improveseo_business_city', null );
$set_raw( 'improveseo_business_towns', "Palo Alto, CA" );
$set_raw( 'improveseo_business_states', null );

echo "AJAX: a search\n";
$r = iseo_ajax( 'improveseo_ajax_keyword_finder', array( 'seed' => '  dentist ' ) );
$c = end( $GLOBALS['iseo_calls'] );
iseo_ok( ! empty( $r['success'] ), 'success' );
iseo_ok( $c && array( 'seed' => 'dentist', 'service_area' => array( 'kind' => 'towns', 'towns' => array( 'Palo Alto, CA' ), 'states' => array() ), 'town' => 'Palo Alto, CA', 'business' => $biz ) === $c['body'], 'the server gets the seed, the service area (plus the town, for an older server) and the business, nothing else' );
iseo_ok( array( 'Atlantis, CA', 'X' ) === $r['data']['not_found'], 'places Google did not know are passed on, sanitized' );
$r2 = iseo_ajax( 'improveseo_ajax_keyword_finder', array( 'seed' => 'dentist', 'nationwide' => '1' ) );
$c2 = end( $GLOBALS['iseo_calls'] );
iseo_ok( $c2 && 'nationwide' === $c2['body']['service_area']['kind'] && ! isset( $c2['body']['town'] ), '"Search nationwide instead" sends a nationwide area and no town' );
iseo_ok( $c && 'iseo_test_dummy_key_not_real' === $c['headers']['X-API-Key'] && 'TEST' === $c['headers']['X-Site-Code'], 'with the plugin credentials as headers (never sent to the browser)' );
iseo_ok( $c && $c['timeout'] >= 150, 'with a timeout long enough for a full search' );
$d = $r['data'];
iseo_ok( array( 'items', 'not_found', 'place', 'searches_left_today', 'seed', 'tip', 'town_found' ) === ( function ( $k ) { sort( $k ); return $k; } )( array_keys( $d ) ), 'the browser gets only the user-view keys (no cost, no excluded)' );
iseo_ok( 4 === count( $d['items'] ), 'a row with a verdict other than Easy win / Possible / Skip is dropped' );
$keys_ok = true;
foreach ( $d['items'] as $it ) {
	$k = array_keys( $it );
	sort( $k );
	$keys_ok = $keys_ok && array( 'can_write', 'keyword', 'long_tail', 'reason', 'verdict' ) === $k;
}
iseo_ok( $keys_ok, 'each row has only keyword, verdict, reason, long_tail, can_write (volume, score, difficulty, intent dropped)' );
iseo_ok( false === $d['items'][2]['can_write'], 'a Skip row never gets the button, whatever the server says (D7)' );
iseo_ok( true === $d['items'][1]['long_tail'], 'the long-tail flag is passed on' );
iseo_ok( false === strpos( wp_json_encode( $d ), '<' ), 'markup in a keyword or reason is stripped' );
iseo_ok( array( 'example' => 'dentist near me', 'keywords' => array( 'dentist near me', 'closest dentist' ) ) === $d['tip'], 'the tip keeps only the example and the keywords' );
iseo_ok( ! preg_match( '/volume|score|difficulty|intent|cost|excluded|salary/i', wp_json_encode( $d ) ), 'nothing numeric about search data reaches the browser' );

echo "AJAX: refused before any server call\n";
$before = count( $GLOBALS['iseo_calls'] );
$r = iseo_ajax( 'improveseo_ajax_keyword_finder', array( 'seed' => '   ', 'town' => '' ) );
iseo_ok( empty( $r['success'] ) && count( $GLOBALS['iseo_calls'] ) === $before, 'an empty keyword' );
$editor = wp_insert_user( array( 'user_login' => 'iseo_kf_test_editor', 'user_pass' => wp_generate_password( 24 ), 'user_email' => 'iseo-kf-test-editor@example.invalid', 'role' => 'editor' ) );
wp_set_current_user( $editor );
$r = iseo_ajax( 'improveseo_ajax_keyword_finder', array( 'seed' => 'dentist', 'town' => '' ) );
iseo_ok( empty( $r['success'] ) && 'Insufficient permissions.' === $r['data']['message'] && count( $GLOBALS['iseo_calls'] ) === $before, 'an Editor (no manage_options), even with a valid nonce' );
wp_set_current_user( 1 );
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $editor );

echo "AJAX: daily limit (D13)\n";
$GLOBALS['iseo_reply'] = 'limit';
$r = iseo_ajax( 'improveseo_ajax_keyword_finder', array( 'seed' => 'dentist', 'town' => '' ) );
iseo_ok( empty( $r['success'] ) && true === $r['data']['limit_reached'], 'the limit is flagged for the modal' );
iseo_ok( "You've used today's keyword searches for this site. You can search again tomorrow." === $r['data']['message'], 'with the daily-limit sentence, not the generic "too many requests"' );
$GLOBALS['iseo_reply'] = 'ok';
iseo_ok( 'Too many keyword data requests. Please wait a minute and try again.' === improveseo_keyword_data_error_message( 429, '', '' ), 'other 429s keep their old message' );

// ---- restore
foreach ( $backup as $o => $v ) {
	if ( null === $v ) {
		$wpdb->delete( $wpdb->options, array( 'option_name' => $o ) );
	} else {
		$wpdb->replace( $wpdb->options, array( 'option_name' => $o, 'option_value' => $v, 'autoload' => 'no' ) );
	}
	wp_cache_delete( $o, 'options' );
}
wp_cache_delete( 'alloptions', 'options' );
wp_cache_delete( 'notoptions', 'options' );
if ( false === $niches_backup ) {
	delete_transient( 'improveseo_content_v3_niches' );
} else {
	set_transient( 'improveseo_content_v3_niches', $niches_backup, 600 );
}

printf( "\n%d passed, %d failed\n", $GLOBALS['iseo_t']['pass'], $GLOBALS['iseo_t']['fail'] );
exit( $GLOBALS['iseo_t']['fail'] ? 1 : 0 );
