<?php
/**
 * Keyword plan (modules/keyword-plan.php): plugin-side checks that need no WordPress.
 *
 *   php tests/keyword-plan-test.php
 *
 * Stubs the few WordPress functions the module uses, then checks:
 *   - the request wrapper: GET and POST, any 2xx, the site's headers, errors for 402/404/429/401;
 *   - the user view keeps only its own fields (figures the server might send are dropped);
 *   - publishing reports a Content v3 post once, in the background, and never a post from no plan.
 * Exits 1 on a failure. Not shipped: tests/ is in .distignore.
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'HOUR_IN_SECONDS', 3600 );

$GLOBALS['t']       = array( 'pass' => 0, 'fail' => 0 );
$GLOBALS['options'] = array( 'improveseo_api_key' => 'key', 'improveseo_site_code' => 'SITE' );
$GLOBALS['meta']    = array();
$GLOBALS['cron']    = array();
$GLOBALS['http']    = array();
$GLOBALS['reply']   = array( 200, array( 'success' => true, 'data' => array() ) );

function ok( $cond, $what ) {
	$GLOBALS['t'][ $cond ? 'pass' : 'fail' ]++;
	echo ( $cond ? '  ok   ' : '  FAIL ' ) . $what . "\n";
}

// ---- WordPress stubs
class WP_Error { public $m; function __construct( $c, $m ) { $this->m = $m; } function get_error_message() { return $this->m; } }
class WP_Post { public $ID; function __construct( $id ) { $this->ID = $id; } }
function add_action() {}
function __( $s ) { return $s; }
function get_option( $k, $d = false ) { return isset( $GLOBALS['options'][ $k ] ) ? $GLOBALS['options'][ $k ] : $d; }
function sanitize_text_field( $s ) { return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $s ) ) ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function esc_url_raw( $u ) { return preg_match( '#^https?://#', $u ) ? $u : ''; }
function absint( $v ) { return abs( (int) $v ); }
function wp_unslash( $v ) { return $v; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function improveseo_keyword_data_server_url() { return 'https://server.test'; }
function improveseo_connection_domain_header() { return 'example.com'; }
function improveseo_keyword_data_error_message( $status, $code, $msg ) { return 'mapped:' . $status . ':' . $code; }
function iseo_http( $method, $url, $args ) {
	$GLOBALS['http'][] = array( 'method' => $method, 'url' => $url, 'args' => $args );
	if ( 'down' === $GLOBALS['reply'] ) {
		return new WP_Error( 'x', 'timed out' );
	}
	return array( 'code' => $GLOBALS['reply'][0], 'body' => json_encode( $GLOBALS['reply'][1] ) );
}
function wp_remote_post( $url, $args ) { return iseo_http( 'POST', $url, $args ); }
function wp_remote_get( $url, $args ) { return iseo_http( 'GET', $url, $args ); }
function wp_remote_retrieve_response_code( $r ) { return $r['code']; }
function wp_remote_retrieve_body( $r ) { return $r['body']; }
ini_set( "error_log", PHP_OS_FAMILY === "Windows" ? "NUL" : "/dev/null" );
function get_post_meta( $id, $k, $single ) { return isset( $GLOBALS['meta'][ $id ][ $k ] ) ? $GLOBALS['meta'][ $id ][ $k ] : ''; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ $id ][ $k ] = $v; }
function wp_next_scheduled( $hook, $args ) { return in_array( array( $hook, $args ), $GLOBALS['cron'], true ); }
function wp_schedule_single_event( $time, $hook, $args ) { $GLOBALS['cron'][] = array( $hook, $args ); }
function get_post_status( $id ) { return 'publish'; }
function get_permalink( $id ) { return 'https://example.com/post-' . $id . '/'; }

require dirname( __DIR__ ) . '/modules/keyword-plan.php';

echo "Request wrapper\n";
$GLOBALS['reply'] = array( 202, array( 'success' => true, 'data' => array( 'plan_id' => 7, 'status' => 'running' ) ) );
$err  = '';
$nc   = false;
$code = '';
$d    = improveseo_keyword_plan_request( 'POST', '/api/v1/keyword-finder/site/plans', array( 'seed' => 'roof repair' ), $err, $nc, 30, $code );
ok( is_array( $d ) && 7 === $d['plan_id'], 'starting a plan answers 202: taken as success' );
$call = end( $GLOBALS['http'] );
ok( 'POST' === $call['method'] && 'https://server.test/api/v1/keyword-finder/site/plans' === $call['url'], 'posted to the site plans route' );
ok( 'key' === $call['args']['headers']['X-API-Key'] && 'SITE' === $call['args']['headers']['X-Site-Code'] && 'example.com' === $call['args']['headers']['X-Site-Domain'], 'with the site key, code and domain' );
ok( array( 'seed' => 'roof repair' ) === json_decode( $call['args']['body'], true ), 'and the JSON body' );

$GLOBALS['reply'] = array( 200, array( 'success' => true, 'data' => array( 'id' => 7 ) ) );
improveseo_keyword_plan_request( 'GET', '/api/v1/keyword-finder/site/plans/7', null, $err, $nc, 20, $code );
$call = end( $GLOBALS['http'] );
ok( 'GET' === $call['method'] && ! isset( $call['args']['body'] ), 'reading a plan is a GET with no body' );

$GLOBALS['reply'] = array( 402, array( 'success' => false, 'error' => 'You need 14 credits.', 'code' => 'INSUFFICIENT_CREDITS' ) );
ok( null === improveseo_keyword_plan_request( 'POST', '/x', array(), $err, $nc, 30, $code ) && 'INSUFFICIENT_CREDITS' === $code && 'You need 14 credits.' === $err, '402: the server\'s message, coded as no credits' );
$GLOBALS['reply'] = array( 404, array( 'success' => false, 'error' => 'Plan not found.' ) );
improveseo_keyword_plan_request( 'GET', '/x', null, $err, $nc, 20, $code );
ok( 'Plan not found.' === $err, '404: the server\'s message' );
$GLOBALS['reply'] = array( 429, array( 'success' => false, 'error' => 'limit', 'code' => 'KEYWORD_FINDER_DAILY_LIMIT_REACHED' ) );
improveseo_keyword_plan_request( 'POST', '/x', array(), $err, $nc, 30, $code );
ok( 'KEYWORD_FINDER_DAILY_LIMIT_REACHED' === $code && 'mapped:429:KEYWORD_FINDER_DAILY_LIMIT_REACHED' === $err, 'the daily cap: the shared message' );
$GLOBALS['reply'] = array( 401, array( 'success' => false, 'error' => 'bad key' ) );
improveseo_keyword_plan_request( 'GET', '/x', null, $err, $nc, 20, $code );
ok( true === $nc, '401: not connected' );
$GLOBALS['reply'] = 'down';
ok( null === improveseo_keyword_plan_request( 'GET', '/x', null, $err, $nc, 20, $code ) && false !== strpos( $err, 'Could not reach' ), 'unreachable: a plain message' );
$GLOBALS['options'] = array();
ok( null === improveseo_keyword_plan_request( 'GET', '/x', null, $err, $nc, 20, $code ) && false !== strpos( $err, 'not saved' ), 'no key saved: no call' );
$GLOBALS['options'] = array( 'improveseo_api_key' => 'key', 'improveseo_site_code' => 'SITE' );

echo "User view\n";
$view = improveseo_keyword_plan_view_payload(
	array(
		'id'               => 7,
		'status'           => 'running',
		'stage_label'      => 'Checking page one…',
		'seed'             => 'roof repair',
		'area_label'       => 'Tampa, FL',
		'credits_charged'  => 14,
		'items'            => array(
			array(
				'id' => 3, 'page_type' => 'service', 'page_label' => 'Service page', 'main_keyword' => 'roof repair tampa',
				'supporting' => array( 'roof repair near tampa', '<script>x</script>' ), 'demand_label' => 'Proven',
				'outline' => array( 'How much does roof repair cost?' ), 'local_details' => array( 'Hillsborough County' ),
				'map_firms' => array( array( 'name' => 'Bay Roofing', 'rating' => 4.84, 'reviews' => 210 ), array( 'rating' => 5 ) ),
				'status' => 'suggested', 'written' => false, 'published_url' => null, 'can_write' => true,
				'score' => 812.5, 'chance' => 0.6, 'volume' => 1900,
			),
			array( 'id' => 4, 'page_type' => 'evil', 'main_keyword' => 'roof leak', 'status' => 'hacked', 'published_url' => 'javascript:alert(1)' ),
			array( 'id' => 0, 'main_keyword' => 'no id' ),
		),
	)
);
ok( ! isset( $view['credits_charged'] ), 'no credit figure on the page' );
ok( 2 === count( $view['items'] ), 'items without an id are dropped' );
$i = $view['items'][0];
ok( ! isset( $i['score'] ) && ! isset( $i['chance'] ) && ! isset( $i['volume'] ), 'no score, chance or volume, even when the server sends them' );
ok( array( 'roof repair near tampa', 'x' ) === $i['supporting'], 'searches are cleaned of markup' );
ok( array( array( 'name' => 'Bay Roofing', 'rating' => 4.8, 'reviews' => 210 ) ) === $i['map_firms'], 'map firms: named ones only, rating to one place' );
ok( 'wider_article' === $view['items'][1]['page_type'] && 'suggested' === $view['items'][1]['status'] && '' === $view['items'][1]['published_url'], 'unknown type, status or a script address fall back safely' );
ok( 'running' === $view['status'] && 'Checking page one…' === $view['stage_label'], 'status and stage label pass through' );
ok( 'failed' === improveseo_keyword_plan_view_payload( array( 'status' => 'weird' ) )['status'], 'an unknown plan status reads as failed' );

echo "Publishing reports the page once\n";
improveseo_keyword_plan_on_publish( 'publish', 'draft', new WP_Post( 10 ) );
ok( array() === $GLOBALS['cron'], 'a post from no Content v3 article: nothing scheduled' );
$GLOBALS['meta'][11]['_iseo_v3_generation_id'] = 555;
improveseo_keyword_plan_on_publish( 'publish', 'publish', new WP_Post( 11 ) );
ok( array() === $GLOBALS['cron'], 'an update to a live post: nothing scheduled' );
improveseo_keyword_plan_on_publish( 'publish', 'future', new WP_Post( 11 ) );
improveseo_keyword_plan_on_publish( 'publish', 'draft', new WP_Post( 11 ) );
ok( array( array( 'improveseo_keyword_plan_report_published', array( 11 ) ) ) === $GLOBALS['cron'], 'going live: one background report, not two' );

$GLOBALS['reply'] = 'down';
improveseo_keyword_plan_report_published( 11 );
ok( '' === get_post_meta( 11, '_iseo_plan_reported', true ) && 2 === count( $GLOBALS['cron'] ), 'a failed report is not marked and is tried again later' );
for ( $n = 0; $n < 6; $n++ ) {
	improveseo_keyword_plan_report_published( 11 );
}
ok( 7 === $GLOBALS['meta'][11]['_iseo_plan_report_tries'], 'tries are counted' );
ok( 5 === count( $GLOBALS['cron'] ), 'and stop after five (the publish, then four retries)' );
$GLOBALS['reply'] = array( 200, array( 'success' => true ) );
$GLOBALS['http']  = array();
improveseo_keyword_plan_report_published( 11 );
$call = end( $GLOBALS['http'] );
ok( 'https://server.test/api/v1/keyword-finder/site/plans/published' === $call['url'] && array( 'generation_id' => 555, 'url' => 'https://example.com/post-11/' ) === json_decode( $call['args']['body'], true ), 'reported by the article it was written from, with its address' );
ok( 1 === get_post_meta( 11, '_iseo_plan_reported', true ), 'and marked' );
$GLOBALS['http'] = array();
improveseo_keyword_plan_report_published( 11 );
ok( array() === $GLOBALS['http'], 'never reported twice' );

printf( "\n%d passed, %d failed\n", $GLOBALS['t']['pass'], $GLOBALS['t']['fail'] );
exit( $GLOBALS['t']['fail'] ? 1 : 0 );
