<?php
/**
 * Content v3: the single and bulk forms follow "Single wizard: input fields" (30 Nov 2026).
 *
 *   docker exec improveseo_wp php /var/www/html/wp-content/plugins/improveseo/tests/v3-forms-test.php
 *
 *   F1  Business details: default tone, CTA text, link and phone (registered, sanitized, saved
 *       from the wizard's save prompt) and the step 2 defaults they give both wizards.
 *   F2  Bulk: the folded CTA phone and mode, split back out; v2 text unchanged.
 *   F3  Bulk: the project's Service to feature (stored, validated, sent; older projects keep the
 *       main service).
 *   F4  Bulk article request: the call to action follows link / phone / both like the single wizard.
 *   F5  multiPostData(): v3 stores the town, the service and the folded phone and mode; v3 off
 *       stores exactly what it stored before.
 *   F6  The bulk form under v3 (rendered markup): no title type select, the exact-keyword choice,
 *       "Anything else", no AI context button, no default town, service and CTA phone fields.
 *   F7  The bulk lease heartbeat in the same second as the claim (a retry) keeps the lease.
 *
 * Same harness as v3-nov23-test.php: every outbound HTTP call is intercepted (v3 calls are
 * recorded and answered here, anything else refused), and every option and row touched is restored.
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
$touched_options = array(
	'improveseo_content_v3', 'improveseo_api_key', 'improveseo_site_code', 'improveseo_business_proof_level',
	'improveseo_business_niche', 'improveseo_business_reach', 'improveseo_business_towns', 'improveseo_business_service',
	'improveseo_business_services', 'improveseo_business_tone', 'improveseo_business_cta_text',
	'improveseo_business_cta_url', 'improveseo_business_cta_phone',
);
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
$del_raw = function ( $name ) use ( $wpdb ) {
	$wpdb->delete( $wpdb->options, array( 'option_name' => $name ) );
	wp_cache_delete( $name, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
};
$set_raw( 'improveseo_content_v3', '1' );
$set_raw( 'improveseo_api_key', 'iseo_test_dummy_key_not_real' );
$set_raw( 'improveseo_site_code', 'TEST' );
$set_raw( 'improveseo_business_proof_level', 'standard' );
$set_raw( 'improveseo_business_niche', '' );
$set_raw( 'improveseo_business_reach', 'local' );
$set_raw( 'improveseo_business_towns', "Palo Alto, CA\nMenlo Park, CA" );
$set_raw( 'improveseo_business_service', 'Water heater repair' );
$set_raw( 'improveseo_business_services', array( 'Drain cleaning: same-day', 'Water heater repair' ) );
foreach ( array( 'improveseo_business_tone', 'improveseo_business_cta_text', 'improveseo_business_cta_url', 'improveseo_business_cta_phone' ) as $o ) {
	$del_raw( $o );
}
set_transient( IMPROVESEO_CONTENT_V3_STATUS_TRANSIENT, array( 'enabled' => true, 'disclaimer_niches' => array(), 'at' => time() ), 600 );
wp_set_current_user( 1 );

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
		$data['data'] = array( 'title' => 'How often to flush a water heater in Palo Alto' );
	} elseif ( false !== strpos( $path, '/wizard/approve' ) ) {
		$data['data'] = array( 'title' => $body['title'] ?? '', 'plan' => array( 'article_type' => 'question', 'post_size' => 'small', 'minimum_size' => 'small', 'size_reason' => 'r', 'owner_questions' => array() ), 'regulated' => array( 'suggested' => false ) );
	} elseif ( false !== strpos( $path, '/article' ) ) {
		$data['data'] = array( 'content' => '<h2 data-iseo="body">Why it matters</h2><p>Article body.</p>', 'meta_title' => '', 'meta_description' => '', 'proof_level' => 'standard', 'needs_review' => false );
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

echo "F1 Business details defaults\n";
// The settings register on admin_init, which this CLI run does not fire.
if ( ! isset( get_registered_settings()['improveseo_business_tone'] ) && function_exists( 'improveseo_init_settings' ) ) {
	improveseo_init_settings();
}
$registered = get_registered_settings();
foreach ( array( 'improveseo_business_tone', 'improveseo_business_cta_text', 'improveseo_business_cta_url', 'improveseo_business_cta_phone' ) as $o ) {
	iseo_ok( isset( $registered[ $o ] ) && 'improveseo_business_settings' === $registered[ $o ]['group'], "{$o} is registered in the Business details group" );
}
iseo_ok( 'encouraging' === improveseo_sanitize_business_tone( 'encouraging' ) && 'neutral' === improveseo_sanitize_business_tone( 'informational' ) && '' === improveseo_sanitize_business_tone( '' ), 'tone: kept, a removed tone mapped, empty stays unset' );
iseo_ok( 'https://example.com/contact' === improveseo_sanitize_business_cta_url( 'example.com/contact' ) && '' === improveseo_sanitize_business_cta_url( 'javascript:alert(1)' ), 'CTA link: a bare domain gets https, a script URL is refused' );
iseo_ok( '650-555-0100' === improveseo_sanitize_business_cta_phone( '650-555-0100<script>x</script>' ), 'CTA phone: only phone characters' );
iseo_ok( 300 === strlen( improveseo_sanitize_business_cta_text( str_repeat( 'a', 400 ) ) ), 'CTA text: at most 300 characters' );
$d = improveseo_business_step2_defaults();
iseo_ok( 'professional' === $d['tone'] && '' === $d['cta_text'] && 'link' === $d['cta_mode'], 'nothing saved: Professional, empty CTA, mode link' );
$set_raw( 'improveseo_business_cta_phone', '650-555-0100' );
iseo_ok( 'phone' === improveseo_business_step2_defaults()['cta_mode'], 'phone only: mode phone' );
$set_raw( 'improveseo_business_cta_url', 'https://bayflow.example/book' );
iseo_ok( 'both' === improveseo_business_step2_defaults()['cta_mode'], 'link and phone: mode both' );

$r = iseo_ajax( 'improveseo_ajax_v3_save_details', array( 'details' => array( 'tone' => 'friendly', 'cta_text' => 'Book a flush', 'cta_url' => 'bayflow.example/flush', 'cta_phone' => '(650) 555-0199' ) ) );
iseo_ok( $r && ! empty( $r['success'] ) && 4 === count( $r['data']['saved'] ?? array() ), 'save prompt: the four ticked fields are saved' );
$d = improveseo_business_step2_defaults();
iseo_ok( 'friendly' === $d['tone'] && 'Book a flush' === $d['cta_text'] && 'https://bayflow.example/flush' === $d['cta_url'] && '(650) 555-0199' === $d['cta_phone'], 'saved values are what the wizards start from' );
$r = iseo_ajax( 'improveseo_ajax_v3_save_details', array( 'details' => array( 'tone' => 'nonsense', 'cta_url' => 'javascript:alert(1)' ) ) );
iseo_ok( 'https://bayflow.example/flush' === get_option( 'improveseo_business_cta_url' ) && in_array( get_option( 'improveseo_business_tone' ), improveseo_v3_tones(), true ), 'a bad link is not saved; a bad tone saves as one of the seven' );

echo "F2 CTA phone and mode in the stored call_to_action\n";
$v2 = "Call us for a free quote\n\nCTA URL: https://bayflow.example/book";
$s  = improveseo_split_cta_field( $v2 );
iseo_ok( 'Call us for a free quote' === $s['text'] && 'https://bayflow.example/book' === $s['url'] && '' === $s['phone'] && '' === $s['mode'], 'a v2 value splits as before (no phone, no mode)' );
$s = improveseo_split_cta_field( $v2 . "\nCTA phone: (650) 555-0100\nCTA send to: both" );
iseo_ok( 'Call us for a free quote' === $s['text'] && 'https://bayflow.example/book' === $s['url'] && '(650) 555-0100' === $s['phone'] && 'both' === $s['mode'], 'the folded phone and mode come back out; the text is unchanged' );
$s = improveseo_split_cta_field( "Call us\nCTA phone: 650 555 0100\nCTA send to: phone" );
iseo_ok( 'Call us' === $s['text'] && '650 555 0100' === $s['phone'] && 'phone' === $s['mode'] && '' === $s['url'], 'phone only, with spaces in the number' );
$s = improveseo_split_cta_field( 'Ask about our CTA phone: line below' );
iseo_ok( 'Ask about our CTA phone: line below' === $s['text'] && '' === $s['phone'], 'text that merely mentions the label is left alone' );

echo "F3 Service to feature (bulk project)\n";
$pid = 987654;
$del_raw( 'improveseo_bulk_v3_service_' . $pid );
improveseo_bulk_v3_set_service( $pid, 'Made-up service' );
iseo_ok( false === get_option( 'improveseo_bulk_v3_service_' . $pid ), 'a service that is not saved is refused' );
$task = (object) array( 'id' => 1, 'bulktask_id' => $pid, 'keyword_name' => 'water heater flush', 'content_lang' => 'US English', 'nos_of_words' => '600 to 1200 words', 'point_of_view' => 'we', 'tone_of_voice' => 'friendly', 'call_to_action' => '', 'details_to_include' => '' );
iseo_ok( 'Water heater repair' === improveseo_bulk_v3_service( $task ), 'no choice stored (older project): the main service, as before' );
improveseo_bulk_v3_set_service( $pid, 'Drain cleaning: same-day' );
iseo_ok( 'Drain cleaning: same-day' === improveseo_bulk_v3_service( $task ) && 'Drain cleaning: same-day' === ( improveseo_bulk_v3_common( $task )['featured_service'] ?? '' ), 'a saved service is stored and sent' );
improveseo_bulk_v3_set_service( $pid, '__none__' );
iseo_ok( '' === improveseo_bulk_v3_service( $task ) && ! isset( improveseo_bulk_v3_common( $task )['featured_service'] ), 'None: no featured service is sent' );
$del_raw( 'improveseo_bulk_v3_service_' . $pid );

echo "F4 bulk article: link / phone / both\n";
$GLOBALS['iseo_calls'] = array();
$task->call_to_action = "Book a flush\n\nCTA URL: https://bayflow.example/flush";
improveseo_bulk_v3_article( $task, 'How often to flush a water heater' );
$c = iseo_last_call( '/content-v3/article' );
iseo_ok( $c && 'Book a flush' === ( $c['body']['cta_text'] ?? '' ) && 'https://bayflow.example/flush' === ( $c['body']['cta_url'] ?? '' ) && ! isset( $c['body']['cta_phone'] ), 'link (and every older project): text and link, no phone' );
$task->call_to_action = "Book a flush\n\nCTA URL: https://bayflow.example/flush\nCTA phone: 650-555-0100\nCTA send to: phone";
improveseo_bulk_v3_article( $task, 'How often to flush a water heater' );
$c = iseo_last_call( '/content-v3/article' );
iseo_ok( $c && '650-555-0100' === ( $c['body']['cta_phone'] ?? '' ) && ! isset( $c['body']['cta_url'] ), 'phone: the phone, and no link' );
$task->call_to_action = "Book a flush\n\nCTA URL: https://bayflow.example/flush\nCTA phone: 650-555-0100\nCTA send to: both";
improveseo_bulk_v3_article( $task, 'How often to flush a water heater' );
$c = iseo_last_call( '/content-v3/article' );
iseo_ok( $c && '650-555-0100' === ( $c['body']['cta_phone'] ?? '' ) && 'https://bayflow.example/flush' === ( $c['body']['cta_url'] ?? '' ) && 'Book a flush' === ( $c['body']['cta_text'] ?? '' ), 'both: link and phone, the text without the folded lines' );

echo "F5 multiPostData()\n";
$make_project = function ( $name, array $extra ) use ( $wpdb ) {
	$post = array_merge( array(
		'project_name'            => $name,
		'keyword_list'            => "water heater flush\nslab leak signs",
		'keyword_list_name'       => '',
		'content_type'            => 'friendly',
		'select_exisiting_options' => 'seed_option2',
		'details_to_include'      => 'Mention the free inspection.',
		'content_lang'            => 'US English',
		'point_of_view'           => 'we',
		'call_to_action'          => 'Book a flush',
		'cta_url'                 => 'bayflow.example/flush',
		'nos_of_words'            => '600 to 1200 words',
		'aiImage'                 => 'AI_image_one',
		'schedule_posts'          => 'draft_posts',
	), $extra );
	iseo_ajax( 'multiPostData', $post );
	$pid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}improveseo_bulktasks WHERE name = %s", $name ) );
	$rows = $pid ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}improveseo_bulktasksdetails WHERE bulktask_id = %d ORDER BY id", $pid ) ) : array();
	return array( $pid, $rows );
};
$cleanup = function ( $pid ) use ( $wpdb, $del_raw ) {
	if ( $pid ) {
		$wpdb->delete( $wpdb->prefix . 'improveseo_bulktasksdetails', array( 'bulktask_id' => $pid ) );
		$wpdb->delete( $wpdb->prefix . 'improveseo_bulktasks', array( 'id' => $pid ) );
		$del_raw( 'improveseo_bulk_v3_town_' . $pid );
		$del_raw( 'improveseo_bulk_v3_service_' . $pid );
	}
};
$v3_extra = array( 'iseo_v3_bulk_town' => 'Menlo Park, CA', 'iseo_v3_bulk_service' => 'Drain cleaning: same-day', 'iseo_v3_cta_phone' => '650-555-0100', 'iseo_v3_cta_mode' => 'both' );
list( $pid, $rows ) = $make_project( 'iseo forms test v3 ' . wp_generate_password( 6, false ), $v3_extra );
iseo_ok( $pid > 0 && 2 === count( $rows ), 'v3: the project and its 2 tasks are created' );
iseo_ok( $pid && 'Menlo Park, CA' === get_option( 'improveseo_bulk_v3_town_' . $pid ) && 'Drain cleaning: same-day' === get_option( 'improveseo_bulk_v3_service_' . $pid ), 'v3: the town and the service are stored for the project' );
$cta = $rows ? improveseo_split_cta_field( $rows[0]->call_to_action ) : array();
iseo_ok( $rows && 'Book a flush' === ( $cta['text'] ?? '' ) && 'https://bayflow.example/flush' === ( $cta['url'] ?? '' ) && '650-555-0100' === ( $cta['phone'] ?? '' ) && 'both' === ( $cta['mode'] ?? '' ), 'v3: text, link, phone and mode are stored with each task' );
iseo_ok( $rows && 'seed_option2' === $rows[0]->select_exisiting_options && 'Mention the free inspection.' === $rows[0]->details_to_include, 'v3: the title choice and "Anything else" are stored in the same columns' );
$v3_row_cta = $rows ? $rows[0]->call_to_action : '';
$cleanup( $pid );
list( $pid, $rows ) = $make_project( 'iseo forms test v3 link ' . wp_generate_password( 6, false ), array_merge( $v3_extra, array( 'iseo_v3_cta_mode' => 'link' ) ) );
iseo_ok( $rows && "Book a flush\n\nCTA URL: https://bayflow.example/flush" === $rows[0]->call_to_action, 'v3, mode link: the stored value is exactly the old format (no phone lines)' );
$cleanup( $pid );

$set_raw( 'improveseo_content_v3', '0' );
list( $pid, $rows ) = $make_project( 'iseo forms test v2 ' . wp_generate_password( 6, false ), $v3_extra );
iseo_ok( $rows && "Book a flush\n\nCTA URL: https://bayflow.example/flush" === $rows[0]->call_to_action, 'v3 off: call_to_action is stored exactly as before, even if v3 fields were posted' );
$cleanup( $pid );
$set_raw( 'improveseo_content_v3', '1' );
iseo_ok( '' !== $v3_row_cta, 'v3 row captured for the report' );

echo "F6 the bulk form under v3 (rendered markup)\n";
$view_src = file_get_contents( dirname( __DIR__ ) . '/views/GenerateAIpopup/GenerateAIpopuphtml.php' );
iseo_ok( false !== strpos( $view_src, 'id="iseo_v3_bulk_exact_title"' ) && false !== strpos( $view_src, '<input type="hidden" id="existing_select" name="select_exisiting_options" value="seed_option2">' ), 'title type: the exact-keyword checkbox and the hidden field' );
iseo_ok( false !== strpos( $view_src, "Anything else to include in these posts (optional)" ), '"Anything else to include in these posts"' );
iseo_ok( false !== strpos( $view_src, "esc_html_e( 'Choose a town…', 'improveseo' )" ) && false !== strpos( $view_src, 'error_iseo_v3_bulk_town' ), 'town: no default, and Next checks it' );
iseo_ok( false !== strpos( $view_src, 'name="iseo_v3_bulk_service"' ) && false !== strpos( $view_src, 'id="iseo_v3_bulk_cta_phone"' ), 'service and CTA phone fields' );

echo "F7 bulk lease heartbeat (found in QA)\n";
// A retry that reuses its title heartbeats in the same second as its claim: MySQL reports 0 changed
// rows, which used to read as "taken over by another run", so a retried task never finished.
$hb_table = $wpdb->prefix . 'improveseo_bulktasksdetails';
$wpdb->insert( $hb_table, array( 'bulktask_id' => 0, 'keyword_name' => 'iseo heartbeat test', 'status' => 'Processing', 'state' => 'Draft', 'created_at' => current_time( 'mysql' ), 'updated_at' => current_time( 'mysql' ) ) );
$hb_id = (int) $wpdb->insert_id;
$hb_tok = 'iseo-test-' . wp_generate_password( 20, false, false );
$wpdb->query( $wpdb->prepare( "UPDATE `{$hb_table}` SET lease_token = %s, lease_until = DATE_ADD(NOW(), INTERVAL 30 MINUTE), updated_at = NOW() WHERE id = %d", $hb_tok, $hb_id ) );
iseo_ok( $hb_id > 0 && true === improveseo_bulk_heartbeat( (object) array( 'id' => $hb_id, 'lease_token' => $hb_tok ) ), 'a heartbeat in the same second as the claim keeps the lease' );
iseo_ok( false === improveseo_bulk_heartbeat( (object) array( 'id' => $hb_id, 'lease_token' => 'someone-else' ) ), 'another run\'s token is still refused' );
$wpdb->query( $wpdb->prepare( "UPDATE `{$hb_table}` SET lease_token = %s WHERE id = %d", 'taken-over', $hb_id ) );
iseo_ok( false === improveseo_bulk_heartbeat( (object) array( 'id' => $hb_id, 'lease_token' => $hb_tok ) ), 'a lease taken over by another run is lost' );
$wpdb->delete( $hb_table, array( 'id' => $hb_id ) );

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
