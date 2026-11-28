<?php
/**
 * Content v3, "changes to apply" of 23 Nov 2026 (Phase 8): plugin-side checks.
 *
 *   docker exec improveseo_wp php /var/www/html/wp-content/plugins/improveseo/tests/v3-nov23-test.php
 *
 *   8.1  "Proof you can back up" (11.1): saved, sent at Approve title, with the article, and in bulk.
 *   8.2  up to 10 owner questions reach step 2 (5.1, 11.3); step 2 shows 5 (assets/js, E2E).
 *   8.3  up to 5 owner answers are sent (11.2).
 *   8.4  the table of contents setting (6.1), sent as toc_pref.
 *   8.5  step 4: owner answers used and Repair's not_fixed messages (11.2, R4).
 *   8.6  the niche label and the yoga synonym (12.1).
 *
 * Same harness as v3-conformance-test.php: every outbound HTTP call is intercepted (v3 calls are
 * recorded and answered here, anything else refused), and every option touched is restored.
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
$touched_options = array( 'improveseo_content_v3', 'improveseo_business_stand_out', 'improveseo_business_proof', 'improveseo_business_proof_level', 'improveseo_business_name', 'improveseo_business_reach', 'improveseo_business_towns', 'improveseo_content_v3_site_blueprint_prefs', 'improveseo_api_key', 'improveseo_site_code', 'improveseo_business_niche' );
$backup = array();
foreach ( $touched_options as $o ) {
	$backup[ $o ] = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $o ) );
}
$status_backup = get_transient( IMPROVESEO_CONTENT_V3_STATUS_TRANSIENT );
$set_raw = function ( $name, $value ) use ( $wpdb ) {
	$wpdb->replace( $wpdb->options, array( 'option_name' => $name, 'option_value' => maybe_serialize( $value ), 'autoload' => 'no' ) );
	wp_cache_delete( $name, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
};
$set_raw( 'improveseo_content_v3', '1' );
$set_raw( 'improveseo_api_key', 'iseo_test_dummy_key_not_real' );
$set_raw( 'improveseo_site_code', 'TEST' );
$set_raw( 'improveseo_business_proof_level', 'standard' );
$set_raw( 'improveseo_business_name', 'Casa Luz Yoga' );
$set_raw( 'improveseo_business_reach', 'local' );
$set_raw( 'improveseo_business_towns', 'Santa Fe, NM' );
$set_raw( 'improveseo_business_stand_out', 'Every beginner series starts with a 20-minute one-on-one.' );
$set_raw( 'improveseo_business_proof', 'Teaching yoga since 2011. Registered with Yoga Alliance at the 500-hour level.' );
set_transient( IMPROVESEO_CONTENT_V3_STATUS_TRANSIENT, array( 'enabled' => true, 'disclaimer_niches' => array(), 'at' => time() ), 600 );
wp_set_current_user( 1 );

$ten = array();
for ( $i = 1; $i <= 11; $i++ ) {
	$ten[] = "Owner question {$i}?";
}
$GLOBALS['iseo_calls'] = array();
add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( $ten ) {
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( false === strpos( $path, '/api/v1/content-v3/' ) ) {
		return new WP_Error( 'iseo_test_blocked', 'blocked by the test: ' . $url );
	}
	$body = isset( $args['body'] ) ? json_decode( (string) $args['body'], true ) : null;
	$GLOBALS['iseo_calls'][] = array( 'path' => $path, 'body' => $body );
	$data = array( 'success' => true, 'data' => array() );
	if ( false !== strpos( $path, '/wizard/title' ) ) {
		$data['data'] = array( 'title' => 'What to expect at your first beginner yoga class in Santa Fe' );
	} elseif ( false !== strpos( $path, '/wizard/approve' ) ) {
		$data['data'] = array( 'title' => $body['title'] ?? '', 'plan' => array( 'article_type' => 'question', 'post_size' => 'small', 'minimum_size' => 'small', 'size_reason' => 'r', 'owner_questions' => $ten ), 'regulated' => array( 'suggested' => false ) );
	} elseif ( false !== strpos( $path, '/article' ) ) {
		$data['data'] = array(
			'content'       => '<h2 data-iseo="body">What happens</h2><p>Article body.</p>',
			'meta_title'    => '',
			'meta_description' => '',
			'proof_level'   => 'standard',
			'needs_review'  => false,
			'owner_answers' => array( 'used' => array( 'O1', 'O3', 'bad id', 'O1' ), 'given' => 5 ),
			'repair'        => array( 'status' => 'skipped', 'not_fixed' => array(
				array( 'check' => 'swap_test', 'reason' => 'nothing_to_add', 'message' => "Couldn't add business detail: answer the owner questions to make this article yours." ),
				array( 'check' => 'x', 'reason' => 'y', 'message' => '<b>Shown as text</b>' ),
			) ),
		);
	}
	return array( 'headers' => array(), 'body' => wp_json_encode( $data ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
}, 10, 3 );

function iseo_ajax( $handler, array $post, $nonce_action = 'improveseo_ajax' ) {
	$_POST = $_REQUEST = array_merge( array( 'nonce' => wp_create_nonce( $nonce_action ) ), $post );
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
function iseo_last_call( $part ) {
	foreach ( array_reverse( $GLOBALS['iseo_calls'] ) as $c ) {
		if ( false !== strpos( $c['path'], $part ) ) {
			return $c;
		}
	}
	return null;
}
$key = 'iseo_tk_0123456789abcdef0123456789abcdef';

echo "8.1 / 8.2 Approve title: stand-out and proof sent; up to 10 owner questions back\n";
$r = iseo_ajax( 'improveseo_ajax_v3_approve_title', array( 'session_key' => $key, 'seed_keyword' => 'beginner yoga classes santa fe', 'title' => 'What to expect at your first beginner yoga class in Santa Fe', 'target_town' => 'Santa Fe, NM' ) );
$c = iseo_last_call( '/wizard/approve' );
iseo_ok( $c && 'Teaching yoga since 2011. Registered with Yoga Alliance at the 500-hour level.' === ( $c['body']['proof'] ?? '' ), 'approve: proof from Business details' );
iseo_ok( $c && 'Every beginner series starts with a 20-minute one-on-one.' === ( $c['body']['stand_out'] ?? '' ), 'approve: stand-out from Business details (5.2)' );
iseo_ok( $r && ! empty( $r['success'] ) && 10 === count( $r['data']['plan']['owner_questions'] ), 'approve: 10 of the 11 questions reach step 2 (was 2)' );
iseo_ok( $r && 'Owner question 1?' === $r['data']['plan']['owner_questions'][0], 'approve: the Planner\'s order (most useful first) is kept' );

echo "8.1 save prompt: proof is saved only when ticked\n";
$r = iseo_ajax( 'improveseo_ajax_v3_save_details', array( 'details' => array( 'proof' => "  Licensed since 2009.\n<script>x</script> " ) ) );
wp_cache_delete( 'improveseo_business_proof', 'options' );
iseo_ok( $r && ! empty( $r['success'] ) && array( 'proof' ) === $r['data']['saved'], 'proof is one of the details the save prompt can save' );
iseo_ok( 0 === strpos( (string) get_option( 'improveseo_business_proof' ), 'Licensed since 2009.' ) && false === strpos( (string) get_option( 'improveseo_business_proof' ), '<script' ), 'saved sanitized' );
$set_raw( 'improveseo_business_proof', 'Teaching yoga since 2011.' );

echo "8.3 / 8.4 / 8.1 the article request\n";
$set_raw( 'improveseo_content_v3_site_blueprint_prefs', array( 'toc' => 'include' ) );
$arr = array( 'target_key' => $key, 'iseo_v3_post_size' => 'small', 'content_lang' => 'US English', 'point_of_view' => 'i', 'iseo_v3_owner_q' => array(), 'iseo_v3_owner_a' => array() );
for ( $i = 1; $i <= 6; $i++ ) {
	$arr['iseo_v3_owner_q'][] = "Q{$i}?";
	$arr['iseo_v3_owner_a'][] = 3 === $i ? '   ' : "Answer {$i}";
}
$out = improveseo_content_v3_generate_article( $arr, 'What to expect at your first beginner yoga class in Santa Fe' );
$c   = iseo_last_call( '/content-v3/article' );
$sent = $c ? array_map( function ( $a ) { return $a['answer']; }, $c['body']['owner_answers'] ?? array() ) : array();
iseo_ok( array( 'Answer 1', 'Answer 2', 'Answer 4', 'Answer 5', 'Answer 6' ) === $sent, '8.3: up to 5 answered questions are sent, in order; an empty answer is skipped' );
iseo_ok( $c && 'Teaching yoga since 2011.' === ( $c['body']['proof'] ?? '' ), '8.1: proof from Business details when step 2 did not change it' );
iseo_ok( $c && 'include' === ( $c['body']['toc_pref'] ?? '' ), '8.4: the TOC setting is sent as toc_pref' );
$arr['iseo_v3_proof'] = 'Edited proof for this post';
improveseo_content_v3_generate_article( $arr, 'What to expect' );
$c = iseo_last_call( '/content-v3/article' );
iseo_ok( $c && 'Edited proof for this post' === ( $c['body']['proof'] ?? '' ), '8.1: step 2\'s proof is used for this post' );
iseo_ok( 'Teaching yoga since 2011.' === improveseo_business_proof(), '8.1: ... and not saved' );

echo "8.5 step 4 data\n";
iseo_ok( is_array( $out ) && array( 'used' => array( 'O1', 'O3' ), 'used_count' => 2, 'given' => 5 ) === $out['v3']['owner_answers'], 'owner answers used: valid IDs only, once each; their count; given count' );
iseo_ok( is_array( $out ) && "Couldn't add business detail: answer the owner questions to make this article yours." === $out['v3']['not_fixed'][0], 'Repair\'s plain-word message reaches step 4' );
iseo_ok( is_array( $out ) && 'Shown as text' === $out['v3']['not_fixed'][1], 'messages are sanitized to text' );
// Audit D-1: the exact shape the server's /article sends (content-v3-article.handler.ts), and the
// older count/string shape, both give the right step 4 numbers and messages.
$real = array( 'owner_answers' => array( 'used' => array( 'O1', 'O2', 'O4' ), 'given' => 5 ), 'repair' => array( 'ran' => true, 'not_fixed' => array( array( 'check' => 'word_count', 'message' => 'The article is shorter or longer than its size; it was not padded or cut.' ) ) ) );
iseo_ok( 3 === improveseo_v3_owner_answers_used( $real )['used_count'] && 5 === improveseo_v3_owner_answers_used( $real )['given'], 'the server\'s real shape: 3 of 5 answers used' );
iseo_ok( array( 'The article is shorter or longer than its size; it was not padded or cut.' ) === improveseo_v3_not_fixed_messages( $real ), 'the server\'s real shape: {check, message} gives the message' );
$older = array( 'owner_answers' => array( 'used' => 2, 'given' => 4 ), 'repair' => array( 'not_fixed' => array( 'A plain message.' ) ) );
iseo_ok( 2 === improveseo_v3_owner_answers_used( $older )['used_count'] && array( 'A plain message.' ) === improveseo_v3_not_fixed_messages( $older ), 'an older count/string shape still works' );

echo "8.4 the setting\n";
iseo_ok( array( 'toc' => 'omit' ) === improveseo_sanitize_v3_blueprint_prefs( array( 'toc' => 'omit' ) ), 'omit kept' );
iseo_ok( array( 'toc' => 'auto' ) === improveseo_sanitize_v3_blueprint_prefs( array( 'toc' => 'always' ) ) && array( 'toc' => 'auto' ) === improveseo_sanitize_v3_blueprint_prefs( 'x' ), 'anything else becomes auto' );
$r = iseo_ajax( 'improveseo_save_feature_toggles', array( 'v3_toc' => 'omit' ), 'improveseo_feature_toggles_nonce' );
wp_cache_delete( 'improveseo_content_v3_site_blueprint_prefs', 'options' );
iseo_ok( $r && ! empty( $r['success'] ) && 'omit' === improveseo_v3_toc_pref(), 'the Content Features card saves it (auto-save)' );
$r = iseo_ajax( 'improveseo_save_feature_toggles', array( 'v3_toc' => '<b>' ), 'improveseo_feature_toggles_nonce' );
wp_cache_delete( 'improveseo_content_v3_site_blueprint_prefs', 'options' );
iseo_ok( 'auto' === improveseo_v3_toc_pref(), 'a bad value saves as auto' );
$wpdb->delete( $wpdb->options, array( 'option_name' => 'improveseo_content_v3_site_blueprint_prefs' ) );
wp_cache_delete( 'improveseo_content_v3_site_blueprint_prefs', 'options' );
iseo_ok( 'auto' === improveseo_v3_toc_pref(), 'never set: auto' );

echo "8.1 / 8.4 bulk\n";
$set_raw( 'improveseo_content_v3_site_blueprint_prefs', array( 'toc' => 'omit' ) );
$task = (object) array( 'id' => 77, 'bulktask_id' => 9, 'keyword_name' => 'yoga for beginners', 'content_lang' => 'US English', 'nos_of_words' => '600 to 1200 words', 'point_of_view' => 'First person singular', 'tone_of_voice' => 'Friendly', 'call_to_action' => '', 'details_to_include' => '' );
improveseo_bulk_v3_article( $task, 'Yoga for beginners in Santa Fe' );
$a = iseo_last_call( '/wizard/approve' );
$c = iseo_last_call( '/content-v3/article' );
iseo_ok( $a && 'Teaching yoga since 2011.' === ( $a['body']['proof'] ?? '' ) && ! empty( $a['body']['stand_out'] ), 'bulk approve: proof and stand-out' );
iseo_ok( $c && 'Teaching yoga since 2011.' === ( $c['body']['proof'] ?? '' ) && 'omit' === ( $c['body']['toc_pref'] ?? '' ), 'bulk article: proof and toc_pref' );
iseo_ok( $c && ! isset( $c['body']['owner_answers'] ), 'bulk sends no owner answers (as today)' );

echo "8.6 niche label\n";
$view = file_get_contents( dirname( __DIR__ ) . '/views/GenerateAIpopup/GenerateAIpopuphtml.php' );
iseo_ok( false !== strpos( $view, "'fitness' => 'Fitness / Yoga / Personal Training'" ), 'the dropdown says Yoga' );
iseo_ok( false !== strpos( $view, "'yoga' => 'fitness'" ), 'a business type with "yoga" maps to the fitness niche' );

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
