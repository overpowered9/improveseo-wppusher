<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}



/* This file will handle all ajax requests from plugin */

// Auto-save the featured-image feature toggles (settings card has no Save button).
// Whitelisted to exactly these three options; unchecked saves persist '0' so
// improveseo_featured_images_enabled_for() only defaults to '1' when never touched.
add_action('wp_ajax_improveseo_save_feature_toggles', 'improveseo_save_feature_toggles');

function improveseo_save_feature_toggles() {
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'improveseo_feature_toggles_nonce')) {
        wp_send_json_error(array('error' => 'Security check failed'));
    }

    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('error' => 'You are not allowed to change these settings'));
    }

    $map = array(
        'enabled' => 'improveseo_featured_images_enabled',
        'bulk'    => 'improveseo_featured_images_bulk',
        'single'  => 'improveseo_featured_images_single',
        // "Use keyword data in Content v3 (beta)" — same card, same auto-save.
        'v3_keyword_data' => 'improveseo_v3_keyword_data',
        // "Use Content v3" — same card, same auto-save. Takes effect only while the server's
        // CONTENT_V3_ENABLED is on too (modules/content-v3.php, improveseo_content_v3_active()).
        'content_v3'      => 'improveseo_content_v3',
    );

    $saved = array();
    foreach ($map as $field => $option) {
        if (isset($_POST[$field])) {
            $value = ($_POST[$field] === '1') ? '1' : '0';
            update_option($option, $value);
            $saved[$option] = $value;
            if ('improveseo_content_v3' === $option && function_exists('improveseo_content_v3_forget_server_status')) {
                // Re-ask the server on the next wizard load instead of trusting a cached answer.
                improveseo_content_v3_forget_server_status();
            }
        }
    }
    // 6.1 (23 Nov 2026): "Table of contents" for Content v3 posts — same card, same auto-save.
    if (isset($_POST['v3_toc']) && function_exists('improveseo_sanitize_v3_blueprint_prefs')) {
        $prefs = improveseo_sanitize_v3_blueprint_prefs(array('toc' => sanitize_key(wp_unslash($_POST['v3_toc']))));
        update_option('improveseo_content_v3_site_blueprint_prefs', $prefs);
        $saved['improveseo_content_v3_site_blueprint_prefs'] = $prefs;
    }

    wp_send_json_success($saved);
}

// Test ImproveSEO server connection
add_action('wp_ajax_test_improveseo_connection', 'test_improveseo_connection');

function test_improveseo_connection() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
	}

    // Verify nonce for security
    if (!wp_verify_nonce($_POST['nonce'], 'test_connection_nonce')) {
        wp_die('Security check failed');
    }
    
    $api_key = sanitize_text_field($_POST['api_key']);
    $site_code = sanitize_text_field($_POST['site_code']);

    // Shared with the Settings save gate (includes/settings.php) — one definition
    // of "connected", including the live domain check the server now enforces.
    //
    // IMPROVESEO_CONNECTION_TIMEOUT (30s), not the 10s this used to pass. The admin server
    // cold-starts on Render and that routinely takes longer than 10 seconds — the constant
    // exists for exactly this reason. 10s mattered little when this only backed the
    // "Confirm website connection" button, but the Save Changes gate now blocks on the same
    // call, so giving up early would refuse to save perfectly valid credentials whenever the
    // server happened to be asleep.
    $check = improveseo_verify_connection($api_key, $site_code, IMPROVESEO_CONNECTION_TIMEOUT);

    if (!$check['connected']) {
        wp_send_json_error(array(
            'error'  => $check['error'],
            'status' => $check['status'],
        ));
        return;
    }

    $result = $check['data'];

    // Feeds the site-wide low-credits/expiring-soon notice (includes/connection-status.php)
    // with fresh data right away, rather than leaving it to wait for the next heartbeat.
    improveseo_store_credit_snapshot($result);

    // The balance, read the same way the settings panel reads it.
    $credits_total = null;
    if (isset($result['credits_total'])) {
        $credits_total = $result['credits_total'];
    } elseif (isset($result['credit_details']['content']['total'])) {
        $credits_total = $result['credit_details']['content']['total'];
    } elseif (isset($result['credits']['content'])) {
        $credits_total = $result['credits']['content'];
    }

    wp_send_json_success(array(
        'server'         => 'Connected successfully',
        'user'           => isset($result['user']) ? $result['user'] : 'Authenticated',
        'email'          => isset($result['email']) ? $result['email'] : null,
        'credits'        => isset($result['credits']) ? $result['credits'] : null,
        // Richer plan/trial/credit context (added server-side) so the settings panel can
        // explain the account state. Null-safe: older servers simply omit these.
        'credit_details' => isset($result['credit_details']) ? $result['credit_details'] : null,
        'plan'           => isset($result['plan']) ? $result['plan'] : null,
        'trial'          => isset($result['trial']) ? $result['trial'] : null,
        // The subscription block carries plan.slug and plan.id. Those are stable
        // identifiers; plan.name is a display string the server has already rebranded
        // once (a Scale account still answers "Pro"), so the badge resolves from the
        // slug first and only falls back to the name. Dropping this field here was
        // why Settings could not tell Scale from Optimize.
        'subscription'   => isset($result['subscription']) ? $result['subscription'] : null,
        // Same per-batch expiry data the CMS's credits page reads from
        // /credits/:user_id — 'balance' is the single next-expiry summary,
        // 'lots' is every batch with its own date. Without these the
        // credits card's breakdown had no expiry to show at all. Null-safe:
        // an un-redeployed server simply omits them.
        'balance'        => isset($result['balance']) ? $result['balance'] : null,
        'lots'           => isset($result['lots']) ? $result['lots'] : null,
        // Unit prices for the pooled credit balance, so the credits card can say what
        // the remaining balance actually buys using the SAME numbers the bulk gate
        // prices against (see check_bulk_credits in single_and_bulk_AI_post_function.php).
        'pricing'        => isset($result['pricing']) ? $result['pricing'] : null,
        // "This equals approximately N pieces" — the server's figure, from the same
        // endpoint the CMS uses, so one balance reads the same in both. Null when
        // the server could not answer; the panel then omits the line.
        'pieces'         => $credits_total !== null ? improveseo_estimate_pieces($credits_total) : null,
    ));
}

/**
 * How many pieces of content a number of credits buys, from the admin server.
 *
 * GET /api/v1/credits/estimate is the ONE place this is calculated. The plugin used
 * to divide the balance itself (by article + image, rounded), so 100 credits read as
 * 7 pieces here and 5 in the CMS.
 *
 * The answer is kept (improveseo_cached_pieces()) for the balance it was asked about, so
 * a page load whose balance has not changed skips this second round trip to the server,
 * and the Dashboard can print the line with the page instead of waiting on the live check.
 *
 * @return int|null  null when the server did not answer — never a local guess.
 */
function improveseo_estimate_pieces($credits) {
    $credits = (int) $credits;
    if ($credits < 0) {
        return null;
    }

    // Credits per piece change only with pricing, so a 12-hour-old answer for the
    // same balance is still the server's answer.
    $cached = improveseo_cached_pieces($credits, 12 * HOUR_IN_SECONDS);
    if ($cached !== null) {
        return $cached;
    }

    $response = wp_remote_get(
        add_query_arg('credits', $credits, IMPROVESEO_CONNECTION_SERVER . '/api/v1/credits/estimate'),
        array('timeout' => 15)
    );
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return null;
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    if (!isset($body['data']['estimates'][0]['pieces'])) {
        return null;
    }
    $pieces = (int) $body['data']['estimates'][0]['pieces'];

    // autoload=false: read only by the Dashboard and this function.
    update_option(
        'improveseo_pieces_estimate',
        array('credits' => $credits, 'pieces' => $pieces, 'at' => time()),
        false
    );
    return $pieces;
}

/**
 * The server's last pieces estimate, if it was for this exact balance. No network call.
 *
 * @param int $credits  The balance the estimate must be for.
 * @param int $max_age  Seconds; 0 accepts any age (fine for a first paint the live check refreshes).
 * @return int|null
 */
function improveseo_cached_pieces($credits, $max_age = 0) {
    $saved = get_option('improveseo_pieces_estimate');
    if (!is_array($saved) || !isset($saved['credits'], $saved['pieces'], $saved['at'])) {
        return null;
    }
    if ((int) $saved['credits'] !== (int) $credits) {
        return null;
    }
    if ($max_age > 0 && (time() - (int) $saved['at']) > $max_age) {
        return null;
    }
    return (int) $saved['pieces'];
}


// Return the ImproveSEO account email the bulk-completion notification is sent to.
// Fetched live from the admin server (via the stored API key + site code) so the
// wizard never shows a stale/hardcoded address. Called client-side so a slow/cold
// server can't block page render and the value can't be frozen into cached HTML.
add_action('wp_ajax_improveseo_get_notification_email', 'improveseo_ajax_get_notification_email');

function improveseo_ajax_get_notification_email() {
    if ( ! current_user_can('manage_options') ) {
        wp_send_json_error(array('email' => ''), 403);
    }
    if ( ! isset($_POST['nonce']) || ! wp_verify_nonce( sanitize_text_field(wp_unslash($_POST['nonce'])), 'improveseo_notif_email_nonce' ) ) {
        wp_send_json_error(array('email' => ''), 403);
    }

    // Longer timeout than the render path — this runs async, so it can ride out a cold start.
    $email = function_exists('improveseo_get_account_email')
        ? improveseo_get_account_email(true, 30)
        : (string) get_option('improveseo_account_email', '');

    wp_send_json_success(array('email' => is_email($email) ? $email : ''));
}


add_action('wp_ajax_improveseo_get_shortcodes', 'improveseo_get_shortcodes');


function improveseo_get_shortcodes(){
	check_ajax_referer( 'improveseo_ajax', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
	}



    $improveseo_shortcode_type = sanitize_text_field($_POST['improveseo_shortcode_type']);


    $saved_rnos =  get_option('get_saved_random_numbers');


    $allowed_shortcode_types = array('testimonial', 'googlemap', 'button', 'video', 'list');


    $shortcode_html = '';





    if(in_array($improveseo_shortcode_type, $allowed_shortcode_types)){


        switch($improveseo_shortcode_type){


            case 'testimonial':


                foreach($saved_rnos as $id){


                    $testimonial = get_option('get_testimonials_'.$id);


                    if(!empty($testimonial)){


                        $display_name = 'Testimonial - '.$id;


				        $data_name = '';


                        if(isset($testimonial['tw_testi_shortcode_name'])){


                            if($testimonial['tw_testi_shortcode_name']!=""){


                                $data_name = $display_name = $testimonial['tw_testi_shortcode_name'];


                            }


                        }


                        $shortcode_html .= '<option value="'.$id.'" data-name="'.$data_name.'">'.$display_name.'</option>';


                    }


                }


            break;


            case 'button':


                foreach($saved_rnos as $id){


                    $button = get_option('get_buttons_'.$id);


                    $display_name = 'Button - '.$id;


                    $data_name = '';


                    if(isset($button['tw_button_shortcode_name'])){


                        if($button['tw_button_shortcode_name']!=""){


                            $data_name = $display_name = $button['tw_button_shortcode_name'];


                        }


                    }


                    if(!empty($button)){


                        $shortcode_html .= '<option value="'.$id.'" data-name="'.$data_name.'">'.$display_name.'</option>';


                    }


                }


            break;


            case 'googlemap':


                foreach($saved_rnos as $id){


                    $googlemap = get_option('get_googlemaps_'.$id);


                    if(!empty($googlemap)){


                        $display_name = 'GoogleMap - '.$id;


                        $data_name = '';


                        if(isset($googlemap['tw_maps_shortcode_name'])){


                            if($googlemap['tw_maps_shortcode_name']!=""){


                                $data_name = $display_name = $googlemap['tw_maps_shortcode_name'];


                            }


                        }


                        $shortcode_html .= '<option value="'.$id.'" data-name="'.$data_name.'">'.$display_name.'</option>';


                    }


                }


            break;


            case 'video':


                foreach($saved_rnos as $id){


                    $videos = get_option('get_videos_'.$id);


                    $display_name = 'Video - '.$id;


                    $data_name = '';


                    if(isset($videos['video_shortcode_name'])){


                        if($videos['video_shortcode_name']!=""){


                            $data_name = $display_name = $videos['video_shortcode_name'];


                        }


                    }


                    if(!empty($videos)){


                        $shortcode_html .= '<option value="'.$id.'" data-name="'.$data_name.'">'.$display_name.'</option>';


                    }


                }


            break;


            case 'list':


                $seo_list = improve_seo_lits();


                if(!empty($seo_list)){


                    foreach($seo_list as $list){


                        $shortcode_html .= '<option value="'.$list.'">@list: '.$list.'</option>';


                    }


                }


            break;





        }


    }else{


        echo json_encode(array('status' => 'empty array', 'data' => $improveseo_shortcode_type));


    }


    if($shortcode_html!=""){


        echo json_encode(array('status' => 'success', 'shortcode_html' => $shortcode_html));


    }else{


        echo json_encode(array('status' => 'failed'));


    }


    die;


}















/**
 * Report whether this site currently has ImproveSEO credentials stored.
 *
 * Exists because iseo_connected is a PAGE-LOAD SNAPSHOT. It is computed in PHP when the admin
 * page renders and localized into main_ajax_vars, so a tab opened BEFORE the credentials were
 * saved keeps answering "not connected" for as long as it stays open.
 *
 * That is what broke the documented recovery flow. The guard modal sends the user to Settings
 * in a second tab; they paste the key, Save Changes, and come back — but the first tab is still
 * holding the stale '0', so closing the modal with the X and pressing Generate simply raised the
 * modal again. The settings had saved correctly the whole time; the page just never re-read them.
 *
 * Deliberately a LOCAL check, matching exactly what iseo_connected means: are both options
 * non-empty. It does not call the admin server, because this runs on tab focus and must stay
 * instant — and because "are the credentials correct" is a different question, already answered
 * further down the line by the 401 path, which reports the real reason.
 *
 * @return void Sends JSON { connected: '1'|'0' }.
 */
add_action( 'wp_ajax_improveseo_connection_state', 'improveseo_ajax_connection_state' );

function improveseo_ajax_connection_state() {
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'improveseo_connection_state_nonce' ) ) {
		wp_send_json_error( array( 'connected' => '0' ), 403 );
	}

	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'connected' => '0' ), 403 );
	}

	$connected = ( ! empty( get_option( 'improveseo_api_key', '' ) ) && ! empty( get_option( 'improveseo_site_code', '' ) ) ) ? '1' : '0';

	wp_send_json_success( array( 'connected' => $connected ) );
}
