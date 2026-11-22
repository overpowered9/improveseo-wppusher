<?php
/**
 * Content v3 single wizard conformance (Task 1, 23 Nov 2026): plugin-side checks.
 *
 *   docker exec improveseo_wp php /var/www/html/wp-content/plugins/improveseo/tests/v3-conformance-test.php
 *
 * Loads WordPress, switches Content v3 on for the run (site option + cached server status), and
 * intercepts every outbound HTTP call (pre_http_request): calls to the v3 server are recorded and
 * answered locally, anything else is refused, so nothing leaves the machine. Every option and
 * transient it touches is restored at the end; temporary posts are deleted. Exits 1 on a failure.
 * Not shipped: tests/ is in .distignore.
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

// ---- state we touch, restored at the end
global $wpdb;
$touched_options = array( 'improveseo_content_v3', 'improveseo_business_service', 'improveseo_business_services', 'improveseo_business_ideal_client', 'improveseo_business_description', 'improveseo_business_stand_out', 'improveseo_business_pov', 'improveseo_business_towns', 'improveseo_business_proof_level', 'improveseo_business_name', 'improveseo_api_key', 'improveseo_site_code' );
$backup = array();
foreach ( $touched_options as $o ) {
	$backup[ $o ] = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $o ) );
}
$status_backup = get_transient( IMPROVESEO_CONTENT_V3_STATUS_TRANSIENT );
$set_raw = function ( $name, $value ) use ( $wpdb ) {
	// Direct writes: update_option() hooks on the connection options would call the live server.
	$wpdb->replace( $wpdb->options, array( 'option_name' => $name, 'option_value' => maybe_serialize( $value ), 'autoload' => 'no' ) );
	wp_cache_delete( $name, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
};
$set_raw( 'improveseo_content_v3', '1' );
$set_raw( 'improveseo_api_key', 'iseo_test_dummy_key_not_real' );
$set_raw( 'improveseo_site_code', 'TEST' );
$set_raw( 'improveseo_business_proof_level', 'standard' );
set_transient( IMPROVESEO_CONTENT_V3_STATUS_TRANSIENT, array( 'enabled' => true, 'disclaimer_niches' => array(), 'at' => time() ), 600 );
wp_set_current_user( 1 );

// ---- outbound HTTP: record v3 calls, answer them, refuse everything else
$GLOBALS['iseo_calls'] = array();
add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( false === strpos( $path, '/api/v1/content-v3/' ) ) {
		return new WP_Error( 'iseo_test_blocked', 'blocked by the test: ' . $url );
	}
	$body = isset( $args['body'] ) ? json_decode( (string) $args['body'], true ) : null;
	$GLOBALS['iseo_calls'][] = array( 'path' => $path, 'body' => $body );
	$data = array( 'success' => true, 'data' => array() );
	if ( false !== strpos( $path, '/wizard/title' ) ) {
		$data['data'] = array( 'title' => 'Water heater repair cost in Palo Alto' );
	} elseif ( false !== strpos( $path, '/wizard/approve' ) ) {
		$data['data'] = array( 'title' => $body['title'] ?? '', 'number_only' => true, 'plan' => array( 'article_type' => 'cost', 'post_size' => 'medium', 'minimum_size' => 'medium', 'size_reason' => 'r', 'owner_questions' => array() ), 'regulated' => array( 'suggested' => false ) );
	} elseif ( false !== strpos( $path, '/meta' ) ) {
		$data['data'] = array( 'meta_title' => 'Water heater repair cost in Palo Alto: what to expect', 'meta_description' => str_repeat( 'd', 155 ) );
	} elseif ( false !== strpos( $path, '/article' ) ) {
		$data['data'] = array( 'content' => '<p>Article</p>', 'meta_title' => '', 'meta_description' => '', 'proof_level' => 'standard' );
	}
	return array( 'headers' => array(), 'body' => wp_json_encode( $data ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
}, 10, 3 );

// ---- run an AJAX handler, capturing its JSON (wp_send_json → wp_die)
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
	$out = ob_get_clean();
	return json_decode( $out, true );
}
function iseo_last_call( $part ) {
	foreach ( array_reverse( $GLOBALS['iseo_calls'] ) as $c ) {
		if ( false !== strpos( $c['path'], $part ) ) {
			return $c;
		}
	}
	return null;
}

echo "FD9 tones\n";
iseo_ok( improveseo_v3_tones() === array( 'friendly', 'professional', 'casual', 'authoritative', 'neutral', 'encouraging', 'witty' ), 'exactly the seven tones, in the documented order' );
$map = array( 'informational' => 'neutral', 'transactional' => 'professional', 'persuasive' => 'professional', 'inspirational' => 'encouraging', 'poetic' => 'friendly', 'casual' => 'casual', 'nonsense' => 'professional' );
foreach ( $map as $in => $want ) {
	iseo_ok( improveseo_v3_tone( $in ) === $want, "tone {$in} -> {$want}" );
}

echo "FD1 language default\n";
$locale_filter = function () { return 'en_GB'; };
add_filter( 'locale', $locale_filter );
iseo_ok( 'UK English' === improveseo_v3_default_language(), 'en_GB site -> UK English' );
remove_filter( 'locale', $locale_filter );
$de = function () { return 'de_DE'; };
add_filter( 'locale', $de );
iseo_ok( 'German' === improveseo_v3_default_language(), 'de_DE site -> German' );
remove_filter( 'locale', $de );
$fr = function () { return 'fr_FR'; };
add_filter( 'locale', $fr );
iseo_ok( 'US English' === improveseo_v3_default_language(), 'a site language the wizard does not offer -> English (US)' );
remove_filter( 'locale', $fr );

echo "FD4 services\n";
$set_raw( 'improveseo_business_service', 'Water heater repair' );
$set_raw( 'improveseo_business_services', array( 'Drain cleaning', 'Water heater repair' ) );
iseo_ok( improveseo_business_services() === array( 'Drain cleaning', 'Water heater repair' ), 'the list, with the older single service folded in once' );

echo "FD2/FD4 per-post values reach Generate title and Approve title\n";
$set_raw( 'improveseo_business_ideal_client', 'Saved ideal client' );
$r = iseo_ajax( 'improveseo_ajax_v3_generate_title', array( 'session_key' => 'iseo_tk_0123456789abcdef0123456789abcdef', 'seed_keyword' => 'water heater repair cost', 'target_town' => 'Palo Alto, CA', 'ideal_client' => 'Landlords with old buildings', 'featured_service' => 'Drain cleaning' ) );
$c = iseo_last_call( '/wizard/title' );
iseo_ok( $r && ! empty( $r['success'] ), 'Generate title answered' );
iseo_ok( $c && 'Landlords with old buildings' === ( $c['body']['ideal_client'] ?? '' ), 'title: the wizard\'s ideal client is sent' );
iseo_ok( $c && 'Drain cleaning' === ( $c['body']['featured_service'] ?? '' ), 'title: the chosen service is sent' );
$r = iseo_ajax( 'improveseo_ajax_v3_approve_title', array( 'session_key' => 'iseo_tk_0123456789abcdef0123456789abcdef', 'seed_keyword' => 'water heater repair cost', 'title' => '9 signs your water heater is failing', 'target_town' => 'Palo Alto, CA', 'featured_service' => '' ) );
$c = iseo_last_call( '/wizard/approve' );
iseo_ok( $c && ! isset( $c['body']['featured_service'] ), 'approve: "— None —" sends no service (not the saved one)' );
iseo_ok( $c && 'Saved ideal client' === ( $c['body']['ideal_client'] ?? '' ), 'approve: without the field, the Business details ideal client is used (bulk, older pages)' );
iseo_ok( $r && ! empty( $r['data']['number_only'] ), 'approve: the server\'s number-only answer is passed to the wizard (RO4)' );

echo "FD11 / RO7 article request\n";
$arr = array(
	'target_key' => 'iseo_tk_0123456789abcdef0123456789abcdef', 'iseo_v3_post_size' => 'medium', 'content_type' => 'poetic', 'content_lang' => 'US English',
	'call_to_action' => 'Book a check', 'cta_url' => 'https://example.com/book', 'iseo_v3_cta_phone' => '650-555-0100', 'iseo_v3_cta_mode' => 'both',
	'iseo_v3_stand_out' => 'Written quotes for this post', 'iseo_v3_business_description' => 'Edited description', 'iseo_v3_anything_else' => 'Mention tankless units.',
	'point_of_view' => 'we',
);
improveseo_content_v3_generate_article( $arr, 'Water heater repair cost' );
$c = iseo_last_call( '/content-v3/article' );
iseo_ok( $c && true === ( $c['body']['meta_on_approve'] ?? null ), 'RO7: the single wizard asks for meta on Approve Content' );
iseo_ok( $c && '650-555-0100' === ( $c['body']['cta_phone'] ?? '' ) && 'https://example.com/book' === ( $c['body']['cta_url'] ?? '' ), 'FD11: "both" sends the link and the phone' );
iseo_ok( $c && 'friendly' === ( $c['body']['tone'] ?? '' ), 'FD9: a removed tone (Poetic) is mapped before it is sent' );
iseo_ok( $c && 'Written quotes for this post' === ( $c['body']['stand_out'] ?? '' ) && 'Edited description' === ( $c['body']['business_description'] ?? '' ), 'FD11: step 2\'s description and stand-out are used for this post' );
iseo_ok( $c && false !== strpos( (string) ( $c['body']['anything_else'] ?? '' ), 'Mention tankless units.' ), 'FD11: "anything else" travels as anything_else' );
$arr['iseo_v3_cta_mode'] = 'phone';
improveseo_content_v3_generate_article( $arr, 'Water heater repair cost' );
$c = iseo_last_call( '/content-v3/article' );
iseo_ok( $c && ! isset( $c['body']['cta_url'] ) && '650-555-0100' === ( $c['body']['cta_phone'] ?? '' ), 'FD11: "phone" sends the phone only' );
$arr['iseo_v3_cta_mode'] = 'link';
improveseo_content_v3_generate_article( $arr, 'Water heater repair cost' );
$c = iseo_last_call( '/content-v3/article' );
iseo_ok( $c && ! isset( $c['body']['cta_phone'] ), 'FD11: "link" never sends the phone' );

echo "RO7 meta on Approve Content\n";
$r = iseo_ajax( 'improveseo_ajax_v3_meta', array( 'session_key' => 'iseo_tk_0123456789abcdef0123456789abcdef', 'content' => '<h2 data-iseo="body">Repair prices</h2><p>The approved article.</p><script>x</script>' ) );
$c = iseo_last_call( '/content-v3/meta' );
iseo_ok( $r && ! empty( $r['success'] ) && 'Water heater repair cost in Palo Alto: what to expect' === $r['data']['meta_title'], 'meta comes back to step 5' );
iseo_ok( $c && false !== strpos( $c['body']['content'], 'The approved article.' ) && false === strpos( $c['body']['content'], '<script' ), 'the approved article is sent, kses-cleaned' );
$r = iseo_ajax( 'improveseo_ajax_v3_meta', array( 'session_key' => 'iseo_tk_0123456789abcdef0123456789abcdef', 'content' => '   ' ) );
iseo_ok( $r && empty( $r['success'] ), 'an empty article is refused' );
$bad = iseo_ajax( 'improveseo_ajax_v3_meta', array( 'nonce' => 'bad', 'session_key' => 'iseo_tk_0123456789abcdef0123456789abcdef', 'content' => '<p>x</p>' ) );
iseo_ok( null === $bad || empty( $bad['success'] ), 'a bad nonce is refused' );

echo "RO5 save prompt: only ticked details are saved\n";
$set_raw( 'improveseo_business_towns', "Palo Alto, CA" );
$set_raw( 'improveseo_business_pov', 'we' );
$r = iseo_ajax( 'improveseo_ajax_v3_save_details', array( 'details' => array( 'town' => 'Menlo Park, CA', 'service' => 'Leak detection', 'ideal_client' => 'Property managers', 'point_of_view' => 'i', 'unknown_field' => 'x' ) ) );
wp_cache_delete( 'alloptions', 'options' );
iseo_ok( $r && ! empty( $r['success'] ) && array( 'town', 'service', 'ideal_client', 'point_of_view' ) === $r['data']['saved'], 'the four known details are saved; an unknown field is ignored' );
iseo_ok( in_array( 'Menlo Park, CA', improveseo_business_towns(), true ), 'the new town is added to the saved towns' );
iseo_ok( in_array( 'Leak detection', improveseo_business_services(), true ), 'the new service is added to the saved services' );
iseo_ok( 'Property managers' === get_option( 'improveseo_business_ideal_client' ) && 'i' === get_option( 'improveseo_business_pov' ), 'ideal client and point of view saved' );
wp_set_current_user( 0 );
$r = iseo_ajax( 'improveseo_ajax_v3_save_details', array( 'details' => array( 'ideal_client' => 'hacker' ) ) );
iseo_ok( null === $r || empty( $r['success'] ), 'a user without manage_options cannot save Business details' );
wp_set_current_user( 1 );

echo "RO9 article schema and draft\n";
iseo_ok( improveseo_v3_is_single_project( array( 'ai_v3_proof_level' => 'standard' ) ) && ! improveseo_v3_is_single_project( array( 'ai_seed_keyword' => 'x' ) ), 'v3 single projects are recognised; v2 ones are not' );
$set_raw( 'improveseo_business_name', 'Bay Flow Plumbing' );
$pid = wp_insert_post( array( 'post_title' => 'Water heater repair cost in Palo Alto', 'post_content' => '<p>Body text for the schema test.</p>', 'post_status' => 'draft', 'post_author' => 1 ) );
update_post_meta( $pid, '_iseo_proof_level', 'standard' );
update_post_meta( $pid, 'improveseo_custom_description', 'A leaking water heater raises one question: repair or replace?' );
$schema = improveseo_v3_article_schema( get_post( $pid ) );
iseo_ok( is_array( $schema ) && 'BlogPosting' === $schema['@type'] && 'Water heater repair cost in Palo Alto' === $schema['headline'], 'BlogPosting with the headline' );
iseo_ok( is_array( $schema ) && 'A leaking water heater raises one question: repair or replace?' === $schema['description'] && ! empty( $schema['datePublished'] ) && ! empty( $schema['dateModified'] ), 'description and dates' );
iseo_ok( is_array( $schema ) && 'Bay Flow Plumbing' === $schema['publisher']['name'] && home_url( '/' ) === $schema['publisher']['url'] && ! empty( $schema['author']['name'] ), 'author, and the business as publisher (pointing back to the site)' );
$pid2 = wp_insert_post( array( 'post_title' => 'v2 post', 'post_content' => '<p>x</p>', 'post_status' => 'draft' ) );
iseo_ok( null === improveseo_v3_article_schema( get_post( $pid2 ) ), 'a v2 post gets no v3 schema' );
wp_delete_post( $pid, true );
wp_delete_post( $pid2, true );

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
if ( false === $status_backup ) {
	delete_transient( IMPROVESEO_CONTENT_V3_STATUS_TRANSIENT );
} else {
	set_transient( IMPROVESEO_CONTENT_V3_STATUS_TRANSIENT, $status_backup, 600 );
}

printf( "\n%d passed, %d failed\n", $GLOBALS['iseo_t']['pass'], $GLOBALS['iseo_t']['fail'] );
exit( $GLOBALS['iseo_t']['fail'] ? 1 : 0 );
