<?php
/**
 * Keyword plan: the pages worth writing for one service, grouped and checked against page one of
 * Google (server: /api/v1/keyword-finder/site/plans).
 *
 * Flow: "Make a plan" → admin-ajax `improveseo_keyword_plan_start` → the server answers at once with
 * a plan id and builds it in the background (service pages first, then articles) → the page polls
 * `improveseo_keyword_plan_get` until it is ready.
 *
 * "Write this page" opens the single wizard with &kw_plan_item=<id>; the wizard sends it with the
 * article request, so the server links the article to the page. When that post is published, the
 * plugin reports its address once and the server starts watching its ranking where the business is.
 *
 * Like the Finder, the user sees no figures: page type, searches, a demand label, an outline, local
 * details and the firms in Google's map. improveseo_keyword_plan_view_payload() passes on only those.
 *
 * @package ImproveSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A request to the plan routes. Unlike improveseo_keyword_data_request() it can GET, and it takes
 * any 2xx (starting a plan answers 202).
 *
 * @param string     $method           GET or POST.
 * @param string     $path             Path under the server.
 * @param array|null $body             JSON body for POST.
 * @param string     $error            Out: a message for the user.
 * @param bool       $is_not_connected Out: the server rejected the site's key or code.
 * @param int        $timeout          Seconds.
 * @param string     $code             Out: the server's error code.
 * @return array|null The server's `data`, or null on failure.
 */
function improveseo_keyword_plan_request( $method, $path, $body, &$error = null, &$is_not_connected = null, $timeout = 30, &$code = null ) {
	$error            = '';
	$is_not_connected = false;
	$code             = '';

	$api_key   = get_option( 'improveseo_api_key' );
	$site_code = get_option( 'improveseo_site_code' );
	if ( empty( $api_key ) || empty( $site_code ) || ! function_exists( 'improveseo_keyword_data_server_url' ) ) {
		$error = __( 'Your ImproveSEO API Key or Site Code is not saved on this site.', 'improveseo' );
		return null;
	}

	$headers = array(
		'Accept'      => 'application/json',
		'X-API-Key'   => $api_key,
		'X-Site-Code' => $site_code,
	);
	if ( function_exists( 'improveseo_connection_domain_header' ) ) {
		$headers['X-Site-Domain'] = improveseo_connection_domain_header();
	}
	$args = array( 'headers' => $headers, 'timeout' => (int) $timeout );
	$url  = improveseo_keyword_data_server_url() . $path;
	if ( 'POST' === $method ) {
		$args['headers']['Content-Type'] = 'application/json';
		$args['body']                    = wp_json_encode( is_array( $body ) ? $body : array() );
		$response                        = wp_remote_post( $url, $args );
	} elseif ( 'DELETE' === $method ) {
		$args['method'] = 'DELETE';
		$response       = wp_remote_request( $url, $args );
	} else {
		$response = wp_remote_get( $url, $args );
	}

	if ( is_wp_error( $response ) ) {
		error_log( 'improveseo_keyword_plan_request: HTTP error for ' . $path . ' — ' . $response->get_error_message() );
		// Usually a timeout: the server may be waking up, or still answering. The browser tries again.
		$code  = 'UNREACHABLE';
		$error = __( 'The ImproveSEO server is slow to answer. Please wait a moment.', 'improveseo' );
		return null;
	}

	$status = (int) wp_remote_retrieve_response_code( $response );
	$data   = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( $status < 200 || $status > 299 || ! is_array( $data ) || empty( $data['success'] ) ) {
		$code = is_array( $data ) && isset( $data['code'] ) ? (string) $data['code'] : '';
		$msg  = is_array( $data ) && isset( $data['error'] ) && is_string( $data['error'] ) ? $data['error'] : '';
		error_log( 'improveseo_keyword_plan_request: failure path=' . $path . ' | status=' . $status . ' | code=' . $code . ' | error=' . ( $msg ? $msg : 'unknown' ) );
		if ( 401 === $status || 403 === $status ) {
			$is_not_connected = true;
		}
		if ( '' === $code && ( 429 === $status || $status >= 500 || 0 === $status ) ) {
			$code = 'SERVER_' . $status; // Passing trouble on the server: the browser tries again.
		}
		if ( 404 === $status ) {
			$error = $msg ? $msg : __( 'That plan was not found.', 'improveseo' );
		} elseif ( 402 === $status || 'INSUFFICIENT_CREDITS' === $code ) {
			$code  = 'INSUFFICIENT_CREDITS';
			$error = $msg ? $msg : __( 'You do not have enough credits for a keyword plan.', 'improveseo' );
		} else {
			$error = function_exists( 'improveseo_keyword_data_error_message' ) ? improveseo_keyword_data_error_message( $status, $code, $msg ) : ( $msg ? $msg : __( 'The request failed. Please try again.', 'improveseo' ) );
		}
		return null;
	}
	return isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
}

/**
 * The plan as the user sees it: only these fields, each cleaned.
 *
 * @param array $data The server's plan view.
 * @return array
 */
function improveseo_keyword_plan_view_payload( array $data ) {
	$strings = function ( $list, $max ) {
		return array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', array_slice( (array) $list, 0, $max ) ) ) ) );
	};
	$types    = array( 'service', 'local_article', 'wider_article' );
	$statuses = array( 'suggested', 'dismissed', 'written', 'published' );
	$items    = array();
	// What is already written for each page: one post lookup for the whole plan.
	$all_articles = array();
	foreach ( (array) ( isset( $data['items'] ) ? $data['items'] : array() ) as $item ) {
		if ( is_array( $item ) && ! empty( $item['articles'] ) && is_array( $item['articles'] ) ) {
			$all_articles = array_merge( $all_articles, $item['articles'] );
		}
	}
	$posts = improveseo_keyword_plan_posts_for( $all_articles );
	foreach ( (array) ( isset( $data['items'] ) ? $data['items'] : array() ) as $item ) {
		if ( ! is_array( $item ) || empty( $item['id'] ) || empty( $item['main_keyword'] ) ) {
			continue;
		}
		$firms = array();
		foreach ( array_slice( (array) ( isset( $item['map_firms'] ) ? $item['map_firms'] : array() ), 0, 5 ) as $firm ) {
			if ( is_array( $firm ) && ! empty( $firm['name'] ) ) {
				$firms[] = array(
					'name'    => sanitize_text_field( (string) $firm['name'] ),
					'rating'  => isset( $firm['rating'] ) && is_numeric( $firm['rating'] ) ? round( (float) $firm['rating'], 1 ) : null,
					'reviews' => isset( $firm['reviews'] ) && is_numeric( $firm['reviews'] ) ? (int) $firm['reviews'] : null,
				);
			}
		}
		$items[] = array(
			'id'            => absint( $item['id'] ),
			'page_type'     => isset( $item['page_type'] ) && in_array( $item['page_type'], $types, true ) ? $item['page_type'] : 'wider_article',
			'page_label'    => sanitize_text_field( (string) ( isset( $item['page_label'] ) ? $item['page_label'] : '' ) ),
			'main_keyword'  => sanitize_text_field( (string) $item['main_keyword'] ),
			'supporting'    => $strings( isset( $item['supporting'] ) ? $item['supporting'] : array(), 12 ),
			'demand_label'  => sanitize_text_field( (string) ( isset( $item['demand_label'] ) ? $item['demand_label'] : '' ) ),
			'outline'       => $strings( isset( $item['outline'] ) ? $item['outline'] : array(), 8 ),
			'local_details' => $strings( isset( $item['local_details'] ) ? $item['local_details'] : array(), 8 ),
			'map_firms'     => $firms,
			'status'        => isset( $item['status'] ) && in_array( $item['status'], $statuses, true ) ? $item['status'] : 'suggested',
			'written'       => ! empty( $item['written'] ),
			'published_url' => isset( $item['published_url'] ) && is_string( $item['published_url'] ) ? esc_url_raw( $item['published_url'] ) : '',
			'can_write'     => ! empty( $item['can_write'] ),
			// 1–5: the page's place in "Start here" (the first pages to write); 0 when not in it.
			'start_here'    => isset( $item['start_here'] ) && is_numeric( $item['start_here'] ) ? min( 5, absint( $item['start_here'] ) ) : 0,
			// "Write this page": the Target town the wizard preselects ('' = none), or "Not about a specific location".
			'post_town'     => isset( $item['post_town'] ) && is_string( $item['post_town'] ) ? sanitize_text_field( $item['post_town'] ) : '',
			'post_no_town'  => ! empty( $item['post_not_about_location'] ),
			'articles'      => improveseo_keyword_plan_articles_out( isset( $item['articles'] ) ? $item['articles'] : array(), $posts ),
		);
	}
	$status = isset( $data['status'] ) && in_array( $data['status'], array( 'running', 'ready', 'failed' ), true ) ? $data['status'] : 'failed';
	return array(
		'id'          => absint( isset( $data['id'] ) ? $data['id'] : 0 ),
		'created_at'  => sanitize_text_field( (string) ( isset( $data['created_at'] ) ? $data['created_at'] : '' ) ),
		'status'      => $status,
		'stage_label' => isset( $data['stage_label'] ) && is_string( $data['stage_label'] ) ? sanitize_text_field( $data['stage_label'] ) : '',
		'seed'        => sanitize_text_field( (string) ( isset( $data['seed'] ) ? $data['seed'] : '' ) ),
		'area_label'  => sanitize_text_field( (string) ( isset( $data['area_label'] ) ? $data['area_label'] : '' ) ),
		'error'       => isset( $data['error'] ) && is_string( $data['error'] ) ? sanitize_text_field( $data['error'] ) : '',
		'error_code'  => isset( $data['error_code'] ) && 'BUSINESS_MISMATCH' === $data['error_code'] ? 'BUSINESS_MISMATCH' : '',
		// How the plan was found, in plain words (the search was widened, or data is thin). Optional.
		'note'        => isset( $data['note'] ) && is_string( $data['note'] ) ? sanitize_text_field( $data['note'] ) : '',
		'items'       => $items,
	);
}

/**
 * The WordPress posts behind the server's articles (bulk and single v3 posts carry
 * _iseo_v3_generation_id): generation id => title, status, edit and view links.
 *
 * @param array $articles The server's articles (each with generation_id).
 * @return array<int, array>
 */
function improveseo_keyword_plan_posts_for( array $articles ) {
	$ids = array();
	foreach ( $articles as $a ) {
		if ( is_array( $a ) && ! empty( $a['generation_id'] ) ) {
			$ids[] = absint( $a['generation_id'] );
		}
	}
	$ids = array_slice( array_values( array_unique( array_filter( $ids ) ) ), 0, 500 );
	if ( ! $ids ) {
		return array();
	}
	$found = get_posts(
		array(
			'post_type'      => 'any',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => count( $ids ),
			'no_found_rows'  => true,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one lookup per plan view, bounded by the ids.
				array( 'key' => '_iseo_v3_generation_id', 'value' => $ids, 'compare' => 'IN' ),
			),
		)
	);
	$statuses = array(
		'publish' => __( 'Published', 'improveseo' ),
		'draft'   => __( 'Draft', 'improveseo' ),
		'pending' => __( 'Pending review', 'improveseo' ),
		'future'  => __( 'Scheduled', 'improveseo' ),
		'private' => __( 'Private', 'improveseo' ),
	);
	$out = array();
	foreach ( $found as $post ) {
		$gen = absint( get_post_meta( $post->ID, '_iseo_v3_generation_id', true ) );
		if ( ! $gen || isset( $out[ $gen ] ) ) {
			continue;
		}
		$out[ $gen ] = array(
			'title'  => wp_strip_all_tags( get_the_title( $post ) ),
			'status' => isset( $statuses[ $post->post_status ] ) ? $statuses[ $post->post_status ] : $post->post_status,
			'edit'   => current_user_can( 'edit_post', $post->ID ) ? esc_url_raw( (string) get_edit_post_link( $post->ID, 'raw' ) ) : '',
			'view'   => 'publish' === $post->post_status ? esc_url_raw( (string) get_permalink( $post ) ) : '',
		);
	}
	return $out;
}

/**
 * The server's articles for one page or keyword, cleaned, each with its post on this site (or null:
 * written but never saved here, or deleted).
 *
 * @param mixed $list  The server's articles.
 * @param array $posts improveseo_keyword_plan_posts_for().
 * @return array
 */
function improveseo_keyword_plan_articles_out( $list, array $posts ) {
	$out = array();
	foreach ( array_slice( (array) $list, 0, 5 ) as $a ) {
		if ( ! is_array( $a ) || empty( $a['generation_id'] ) ) {
			continue;
		}
		$gen   = absint( $a['generation_id'] );
		$time  = isset( $a['created_at'] ) ? strtotime( (string) $a['created_at'] ) : false;
		$out[] = array(
			'title'    => sanitize_text_field( (string) ( isset( $a['title'] ) ? $a['title'] : '' ) ),
			'date'     => $time ? wp_date( get_option( 'date_format' ), $time ) : '',
			'for_page' => ! empty( $a['for_page'] ),
			'post'     => isset( $posts[ $gen ] ) ? $posts[ $gen ] : null,
		);
	}
	return $out;
}

/**
 * Shared checks for every plan AJAX action.
 */
function improveseo_keyword_plan_ajax_guard() {
	check_ajax_referer( 'improveseo_ajax', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'improveseo' ) ), 403 );
	}
	if ( ! function_exists( 'improveseo_keyword_finder_enabled' ) || ! improveseo_keyword_finder_enabled() ) {
		wp_send_json_error( array( 'message' => __( 'The Keyword Finder is not enabled on this site.', 'improveseo' ) ), 400 );
	}
}

/**
 * Send a failed request back in the shape keyword-plan.js reads.
 *
 * @param string $error            Message.
 * @param bool   $is_not_connected Key or code rejected.
 * @param string $code             Server code.
 */
function improveseo_keyword_plan_send_error( $error, $is_not_connected, $code ) {
	wp_send_json_error(
		array(
			'message'       => $error,
			'not_connected' => (bool) $is_not_connected,
			'limit_reached' => defined( 'IMPROVESEO_KEYWORD_FINDER_LIMIT_CODE' ) && IMPROVESEO_KEYWORD_FINDER_LIMIT_CODE === $code,
			'no_credits'    => 'INSUFFICIENT_CREDITS' === $code,
			// A slow or briefly failing server, not a refusal: worth asking again.
			'retry'         => 'UNREACHABLE' === $code || 0 === strpos( (string) $code, 'SERVER_' ),
		)
	);
}

add_action( 'wp_ajax_improveseo_keyword_plan_start', 'improveseo_ajax_keyword_plan_start' );
/**
 * AJAX: start a plan. POST: nonce, seed, nationwide ('1').
 */
function improveseo_ajax_keyword_plan_start() {
	improveseo_keyword_plan_ajax_guard();
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 90 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- some hosts forbid it; the 60 s request below still applies.
	}
	$seed = isset( $_POST['seed'] ) ? sanitize_text_field( wp_unslash( $_POST['seed'] ) ) : '';
	$seed = trim( function_exists( 'mb_substr' ) ? mb_substr( $seed, 0, 200 ) : substr( $seed, 0, 200 ) );
	if ( '' === $seed ) {
		wp_send_json_error( array( 'message' => __( 'Please enter your main service to plan for.', 'improveseo' ) ), 400 );
	}
	$nationwide = isset( $_POST['nationwide'] ) && '1' === $_POST['nationwide']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared to a literal.
	$area       = improveseo_keyword_finder_area( $nationwide );

	// The same body as a Finder search: the server runs the search, then builds the plan from it.
	$body = array( 'seed' => $seed, 'service_area' => $area );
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
	// Business details "Proof": a town it names counts as local proof, so the plan may suggest a page for that town.
	$proof = function_exists( 'improveseo_business_proof' ) ? improveseo_business_proof() : '';
	if ( '' !== $proof ) {
		$body['proof'] = function_exists( 'mb_substr' ) ? mb_substr( $proof, 0, 1500 ) : substr( $proof, 0, 1500 );
	}

	$error = '';
	$nc    = false;
	$code  = '';
	// 60 s: a server that was asleep can take most of a minute to answer the first request.
	$data  = improveseo_keyword_plan_request( 'POST', '/api/v1/keyword-finder/site/plans', $body, $error, $nc, 60, $code );
	if ( null === $data || empty( $data['plan_id'] ) ) {
		improveseo_keyword_plan_send_error( $error ? $error : __( 'The plan could not be started. Please try again.', 'improveseo' ), $nc, $code );
	}
	wp_send_json_success( array( 'plan_id' => absint( $data['plan_id'] ) ) );
}

add_action( 'wp_ajax_improveseo_keyword_plan_get', 'improveseo_ajax_keyword_plan_get' );
/**
 * AJAX: one plan (polled while it is being built). POST: nonce, id.
 */
function improveseo_ajax_keyword_plan_get() {
	improveseo_keyword_plan_ajax_guard();
	$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
	if ( ! $id ) {
		wp_send_json_error( array( 'message' => __( 'That plan was not found.', 'improveseo' ) ), 400 );
	}
	$error = '';
	$nc    = false;
	$code  = '';
	$data  = improveseo_keyword_plan_request( 'GET', '/api/v1/keyword-finder/site/plans/' . $id, null, $error, $nc, 30, $code );
	if ( null === $data ) {
		improveseo_keyword_plan_send_error( $error, $nc, $code );
	}
	wp_send_json_success( improveseo_keyword_plan_view_payload( $data ) );
}

add_action( 'wp_ajax_improveseo_keyword_plan_list', 'improveseo_ajax_keyword_plan_list' );
/**
 * AJAX: this site's saved plans, newest first.
 */
function improveseo_ajax_keyword_plan_list() {
	improveseo_keyword_plan_ajax_guard();
	$error = '';
	$nc    = false;
	$code  = '';
	$data  = improveseo_keyword_plan_request( 'GET', '/api/v1/keyword-finder/site/plans', null, $error, $nc, 30, $code );
	if ( null === $data ) {
		improveseo_keyword_plan_send_error( $error, $nc, $code );
	}
	$plans = array();
	foreach ( array_slice( $data, 0, 100 ) as $p ) {
		if ( ! is_array( $p ) || empty( $p['id'] ) ) {
			continue;
		}
		$plans[] = array(
			'id'         => absint( $p['id'] ),
			'created_at' => sanitize_text_field( (string) ( isset( $p['created_at'] ) ? $p['created_at'] : '' ) ),
			'status'     => isset( $p['status'] ) && in_array( $p['status'], array( 'running', 'ready', 'failed' ), true ) ? $p['status'] : 'failed',
			'seed'       => sanitize_text_field( (string) ( isset( $p['seed'] ) ? $p['seed'] : '' ) ),
			'area_label' => sanitize_text_field( (string) ( isset( $p['area_label'] ) ? $p['area_label'] : '' ) ),
			'pages'      => isset( $p['pages'] ) ? absint( $p['pages'] ) : 0,
			'written'    => isset( $p['written'] ) ? absint( $p['written'] ) : 0,
			'published'  => isset( $p['published'] ) ? absint( $p['published'] ) : 0,
		);
	}
	wp_send_json_success( array( 'plans' => $plans ) );
}

add_action( 'wp_ajax_improveseo_keyword_plan_delete', 'improveseo_ajax_keyword_plan_delete' );
/**
 * AJAX: delete a saved plan. POST: nonce, id. Its posts stay; the plan is no longer listed.
 */
function improveseo_ajax_keyword_plan_delete() {
	improveseo_keyword_plan_ajax_guard();
	$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
	if ( ! $id ) {
		wp_send_json_error( array( 'message' => __( 'That plan was not found.', 'improveseo' ) ), 400 );
	}
	$error = '';
	$nc    = false;
	$code  = '';
	$data  = improveseo_keyword_plan_request( 'DELETE', '/api/v1/keyword-finder/site/plans/' . $id, null, $error, $nc, 30, $code );
	if ( null === $data ) {
		improveseo_keyword_plan_send_error( $error ? $error : __( 'The plan could not be deleted. Please try again.', 'improveseo' ), $nc, $code );
	}
	wp_send_json_success( array( 'deleted' => $id ) );
}

add_action( 'wp_ajax_improveseo_keyword_plan_articles', 'improveseo_ajax_keyword_plan_articles' );
/**
 * AJAX: what is already written for these keywords (a saved keyword list in the bulk wizard).
 * POST: nonce, keywords (one per line). Answers articles[] in the same order.
 */
function improveseo_ajax_keyword_plan_articles() {
	improveseo_keyword_plan_ajax_guard();
	$raw      = isset( $_POST['keywords'] ) ? sanitize_textarea_field( wp_unslash( $_POST['keywords'] ) ) : '';
	$keywords = array_slice( array_values( array_filter( array_map( 'trim', explode( "\n", $raw ) ), 'strlen' ) ), 0, 500 );
	if ( ! $keywords ) {
		wp_send_json_success( array( 'articles' => array() ) );
	}
	$error = '';
	$nc    = false;
	$code  = '';
	$data  = improveseo_keyword_plan_request( 'POST', '/api/v1/keyword-finder/site/plans/articles', array( 'keywords' => $keywords ), $error, $nc, 20, $code );
	if ( null === $data ) {
		improveseo_keyword_plan_send_error( $error, $nc, $code );
	}
	$lists = isset( $data['articles'] ) && is_array( $data['articles'] ) ? $data['articles'] : array();
	$all   = array();
	foreach ( $lists as $l ) {
		$all = array_merge( $all, (array) $l );
	}
	$posts = improveseo_keyword_plan_posts_for( $all );
	$out   = array();
	foreach ( $keywords as $i => $k ) {
		$out[] = improveseo_keyword_plan_articles_out( isset( $lists[ $i ] ) ? $lists[ $i ] : array(), $posts );
	}
	wp_send_json_success( array( 'articles' => $out ) );
}

add_action( 'wp_ajax_improveseo_keyword_plan_item_status', 'improveseo_ajax_keyword_plan_item_status' );
/**
 * AJAX: dismiss a page, or bring it back. POST: nonce, item, status (dismissed|suggested).
 */
function improveseo_ajax_keyword_plan_item_status() {
	improveseo_keyword_plan_ajax_guard();
	$item   = isset( $_POST['item'] ) ? absint( wp_unslash( $_POST['item'] ) ) : 0;
	$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
	if ( ! $item || ! in_array( $status, array( 'dismissed', 'suggested' ), true ) ) {
		wp_send_json_error( array( 'message' => __( 'That page could not be changed.', 'improveseo' ) ), 400 );
	}
	$error = '';
	$nc    = false;
	$code  = '';
	$data  = improveseo_keyword_plan_request( 'POST', '/api/v1/keyword-finder/site/plans/items/' . $item . '/status', array( 'status' => $status ), $error, $nc, 20, $code );
	if ( null === $data ) {
		improveseo_keyword_plan_send_error( $error, $nc, $code );
	}
	wp_send_json_success( array( 'status' => $status ) );
}

/**
 * The plan page id the wizard was opened for (&kw_plan_item=<id>), or 0.
 *
 * @return int
 */
function improveseo_keyword_plan_item_from_request() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- pre-fills a hidden field; changes nothing.
	return isset( $_GET['kw_plan_item'] ) ? absint( wp_unslash( $_GET['kw_plan_item'] ) ) : 0;
}

/**
 * The Target town the plan suggests for the page the wizard was opened for (&kw_town=): one of the
 * given towns (the wizard's own list), '__none' for "Not about a specific location", or ''.
 * Only a preselection: the user can still choose another.
 *
 * @param string[] $towns The towns the wizard offers.
 * @return string
 */
function improveseo_keyword_plan_town_from_request( $towns ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- preselects a field; changes nothing.
	$want = isset( $_GET['kw_town'] ) ? sanitize_text_field( wp_unslash( $_GET['kw_town'] ) ) : '';
	if ( '' === $want || ! improveseo_keyword_plan_item_from_request() ) {
		return '';
	}
	if ( '__none' === $want ) {
		return '__none';
	}
	foreach ( (array) $towns as $town ) {
		if ( 0 === strcasecmp( trim( (string) $town ), $want ) ) {
			return (string) $town;
		}
	}
	return '';
}

add_action( 'transition_post_status', 'improveseo_keyword_plan_on_publish', 10, 3 );
/**
 * A Content v3 post went live: report its address once, in the background, so the server can mark
 * the plan page published and watch its ranking. A post that came from no plan is ignored there.
 *
 * @param string  $new_status New status.
 * @param string  $old_status Old status.
 * @param WP_Post $post       The post.
 */
function improveseo_keyword_plan_on_publish( $new_status, $old_status, $post ) {
	if ( 'publish' !== $new_status || 'publish' === $old_status || ! $post instanceof WP_Post ) {
		return;
	}
	if ( ! get_post_meta( $post->ID, '_iseo_v3_generation_id', true ) || get_post_meta( $post->ID, '_iseo_plan_reported', true ) ) {
		return;
	}
	if ( ! wp_next_scheduled( 'improveseo_keyword_plan_report_published', array( (int) $post->ID ) ) ) {
		wp_schedule_single_event( time(), 'improveseo_keyword_plan_report_published', array( (int) $post->ID ) );
	}
}

add_action( 'improveseo_keyword_plan_report_published', 'improveseo_keyword_plan_report_published' );
/**
 * Report one published post (WP-Cron, so publishing is never slowed by the server).
 *
 * @param int $post_id Post id.
 */
function improveseo_keyword_plan_report_published( $post_id ) {
	$post_id       = (int) $post_id;
	$generation_id = absint( get_post_meta( $post_id, '_iseo_v3_generation_id', true ) );
	if ( ! $generation_id || 'publish' !== get_post_status( $post_id ) || get_post_meta( $post_id, '_iseo_plan_reported', true ) ) {
		return;
	}
	$url = get_permalink( $post_id );
	if ( ! $url ) {
		return;
	}
	$error = '';
	$nc    = false;
	$code  = '';
	$data  = improveseo_keyword_plan_request( 'POST', '/api/v1/keyword-finder/site/plans/published', array( 'generation_id' => $generation_id, 'url' => $url ), $error, $nc, 20, $code );
	// Reported (or the server has no such page): never again.
	if ( null !== $data ) {
		update_post_meta( $post_id, '_iseo_plan_reported', 1 );
		return;
	}
	// The server could not be reached or refused: try again in an hour, five times at most.
	$tries = absint( get_post_meta( $post_id, '_iseo_plan_report_tries', true ) ) + 1;
	update_post_meta( $post_id, '_iseo_plan_report_tries', $tries );
	if ( $tries < 5 ) {
		wp_schedule_single_event( time() + HOUR_IN_SECONDS, 'improveseo_keyword_plan_report_published', array( $post_id ) );
	}
}

add_action( 'admin_enqueue_scripts', 'improveseo_keyword_plan_assets', 21 );
/**
 * Keyword Generator page only, next to the Finder.
 */
function improveseo_keyword_plan_assets() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading the current admin screen, not acting on input.
	if ( ! isset( $_GET['page'] ) || 'improveseo_keyword_generator' !== sanitize_key( wp_unslash( $_GET['page'] ) ) || ! function_exists( 'improveseo_keyword_finder_enabled' ) || ! improveseo_keyword_finder_enabled() ) {
		return;
	}
	wp_enqueue_style( 'improveseo-keyword-plan', IMPROVESEO_DIR . '/assets/css/keyword-plan.css', array(), improveseo_asset_ver( 'assets/css/keyword-plan.css' ) );
	wp_enqueue_style( 'improveseo-keyword-plan-picker', IMPROVESEO_DIR . '/assets/css/keyword-plan-picker.css', array(), improveseo_asset_ver( 'assets/css/keyword-plan-picker.css' ) );
	wp_enqueue_script( 'improveseo-keyword-plan', IMPROVESEO_DIR . '/assets/js/keyword-plan.js', array( 'jquery' ), improveseo_asset_ver( 'assets/js/keyword-plan.js' ), true );
	wp_localize_script(
		'improveseo-keyword-plan',
		'improveseoKeywordPlan',
		array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'improveseo_ajax' ),
			'writePostUrl' => esc_url_raw( admin_url( 'admin.php?page=improveseo_posting&action=create_post_single' ) ),
			'bulkUrl'      => esc_url_raw( admin_url( 'admin.php?page=improveseo_posting&action=create_post_bulk' ) ),
			'settingsUrl'  => admin_url( 'admin.php?page=improveseo_settings' ) . '#iseo-business-details',
			'pollMs'       => 4000,
			'i18n'         => array(
				'seedRequired' => __( 'Please enter your main service to plan for.', 'improveseo' ),
				'starting'     => __( 'Starting your plan…', 'improveseo' ),
				'failed'       => __( 'The plan could not be loaded. Please try again.', 'improveseo' ),
				'noCredits'    => __( 'Not enough credits', 'improveseo' ),
				'limitTitle'   => __( 'Daily limit reached', 'improveseo' ),
				/* translators: 1: the service, 2: the area */
				'planFor'      => __( 'Plan for %1$s in %2$s', 'improveseo' ),
				/* translators: %s: the service */
				'planForNation' => __( 'Plan for %s', 'improveseo' ),
				'stillWorking' => __( 'More pages are on the way. You can start writing the ones below.', 'improveseo' ),
				'startHere'    => __( 'Start here', 'improveseo' ),
				'startHereHint' => __( 'Write these pages first: the people searching them are closest to hiring, and page one of Google looks open to a new page.', 'improveseo' ),
				/* translators: %d: place in the Start here list */
				'startBadge'   => __( 'Start here #%d', 'improveseo' ),
				'keywords'     => __( 'Also covers', 'improveseo' ),
				'outline'      => __( 'Questions to answer', 'improveseo' ),
				'local'        => __( 'Local details to mention', 'improveseo' ),
				'mapFirms'     => __( 'Google Maps shows these firms for this search. Keep your Google Business Profile complete so you appear here too:', 'improveseo' ),
				/* translators: 1: rating, 2: reviews */
				'rating'       => __( '%1$s stars, %2$s reviews', 'improveseo' ),
				'writePage'    => __( 'Write this page', 'improveseo' ),
				'writeAgain'   => __( 'Write again', 'improveseo' ),
				'dismiss'      => __( 'Not for me', 'improveseo' ),
				'restore'      => __( 'Bring back', 'improveseo' ),
				'written'      => __( 'Written', 'improveseo' ),
				'published'    => __( 'Published', 'improveseo' ),
				'dismissed'    => __( 'Dismissed', 'improveseo' ),
				'view'         => __( 'View', 'improveseo' ),
				'savedPlans'   => __( 'Your saved plans', 'improveseo' ),
				'noPlans'      => __( 'No plans yet.', 'improveseo' ),
				'open'         => __( 'Open', 'improveseo' ),
				'building'     => __( 'Being built', 'improveseo' ),
				'failedShort'  => __( 'Not finished', 'improveseo' ),
				/* translators: 1: pages, 2: written, 3: published */
				'planCounts'   => __( '%1$d pages · %2$d written · %3$d published', 'improveseo' ),
				'alreadyWritten' => __( 'Already written for this keyword', 'improveseo' ),
				'notOnSite'    => __( 'not saved as a post on this site', 'improveseo' ),
				'edit'         => __( 'Edit', 'improveseo' ),
				'writeBulk'    => __( 'Write several pages in bulk', 'improveseo' ),
				'againTitle'   => __( 'This keyword already has an article', 'improveseo' ),
				'againMessage' => __( 'Writing it again makes a second post for the same search, and the two can compete in Google. Write it anyway?', 'improveseo' ),
				'againYes'     => __( 'Write it anyway', 'improveseo' ),
				'delete'       => __( 'Delete', 'improveseo' ),
				'deleteTitle'  => __( 'Delete this plan?', 'improveseo' ),
				'deleteMessage' => __( 'The plan and its list of pages are removed from this site. Posts you already wrote stay as they are.', 'improveseo' ),
				'deleted'      => __( 'Plan deleted.', 'improveseo' ),
				'mismatchTitle' => __( 'Your Business details do not match this service', 'improveseo' ),
				'openSettings' => __( 'Open Business details', 'improveseo' ),
				'close'        => __( 'Close', 'improveseo' ),
				'slow'         => __( 'The server is slow to answer. Your plan keeps running; this page keeps checking.', 'improveseo' ),
				'gaveUp'       => __( 'The server did not answer. Your plan may still finish: open it from Your saved plans later.', 'improveseo' ),
				'checkingStart' => __( 'The server was slow to answer. Checking whether your plan started…', 'improveseo' ),
				'startFailed'  => __( 'Your plan did not start. Please try again.', 'improveseo' ),
			),
		)
	);
}

add_action( 'admin_enqueue_scripts', 'improveseo_keyword_plan_picker_assets', 22 );
/**
 * The plan picker on the post wizards (assets/js/keyword-plan-picker.js): "Pick from a keyword plan"
 * on the single wizard, plans and a sortable checkbox table in the bulk wizard.
 */
function improveseo_keyword_plan_picker_assets() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- reading the current admin screen, not acting on input.
	if ( ! isset( $_GET['page'] ) || 'improveseo_posting' !== sanitize_key( wp_unslash( $_GET['page'] ) ) || ! function_exists( 'improveseo_keyword_finder_enabled' ) || ! improveseo_keyword_finder_enabled() ) {
		return;
	}
	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	$plan   = isset( $_GET['kw_plan'] ) ? absint( wp_unslash( $_GET['kw_plan'] ) ) : 0;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	$single = 'create_post_single' === $action;
	$bulk   = 'create_post_bulk' === $action;
	if ( ! $single && ! $bulk ) {
		return;
	}
	wp_enqueue_style( 'improveseo-keyword-plan-picker', IMPROVESEO_DIR . '/assets/css/keyword-plan-picker.css', array(), improveseo_asset_ver( 'assets/css/keyword-plan-picker.css' ) );
	wp_enqueue_script( 'improveseo-keyword-plan-picker', IMPROVESEO_DIR . '/assets/js/keyword-plan-picker.js', array( 'jquery' ), improveseo_asset_ver( 'assets/js/keyword-plan-picker.js' ), true );
	wp_localize_script(
		'improveseo-keyword-plan-picker',
		'improveseoPlanPicker',
		array(
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'nonce'         => wp_create_nonce( 'improveseo_ajax' ),
			'single'        => $single ? '1' : '',
			'bulk'          => $bulk ? '1' : '',
			'preselectPlan' => $bulk ? $plan : 0,
			'i18n'          => array(
				'unknownWritten' => __( 'Could not check which keywords already have an article (the server was slow). Look before you write them again.', 'improveseo' ),
				/* translators: 1: the service, 2: the area */
				'planFor'        => __( 'Plan for %1$s in %2$s', 'improveseo' ),
				/* translators: %s: the service */
				'planForNation'  => __( 'Plan for %s', 'improveseo' ),
				'pickFromPlan'   => __( 'Pick from a keyword plan', 'improveseo' ),
				'pickTitle'      => __( 'Pick a keyword from a plan', 'improveseo' ),
				'choosePlan'     => __( 'Keyword plan', 'improveseo' ),
				'useKeyword'     => __( 'Use this keyword', 'improveseo' ),
				'cancel'         => __( 'Cancel', 'improveseo' ),
				'loading'        => __( 'Loading…', 'improveseo' ),
				'failed'         => __( 'The plan could not be loaded. Please try again.', 'improveseo' ),
				'noPlans'        => __( 'You have no finished keyword plans yet. Make one on the Keyword Generator page.', 'improveseo' ),
				'emptyPlan'      => __( 'This plan has no pages to write.', 'improveseo' ),
				'plansGroup'     => __( 'Keyword plans', 'improveseo' ),
				'sortBy'         => __( 'Sort by', 'improveseo' ),
				'sortPlan'       => __( 'Plan order (best first)', 'improveseo' ),
				'sortList'       => __( 'List order', 'improveseo' ),
				'sortStart'      => __( 'Start here first', 'improveseo' ),
				'sortUnwritten'  => __( 'Not written first', 'improveseo' ),
				'sortService'    => __( 'Service pages first', 'improveseo' ),
				'sortAz'         => __( 'A to Z', 'improveseo' ),
				'selectFirst'    => __( 'Select the first', 'improveseo' ),
				'selectFirstGo'  => __( 'not yet written', 'improveseo' ),
				'selectAll'      => __( 'All not written', 'improveseo' ),
				'clear'          => __( 'Clear', 'improveseo' ),
				/* translators: %d: number of keywords */
				'selectedCount'  => __( '%d selected', 'improveseo' ),
				'multiHint'      => __( 'Tick the keywords to write. Shift+click ticks a range. Posts are written in the order shown.', 'improveseo' ),
				/* translators: %d: place in the Start here list */
				'startBadge'     => __( 'Start here #%d', 'improveseo' ),
				'writtenOne'     => __( 'Already written:', 'improveseo' ),
				/* translators: %d: number of articles */
				'writtenMany'    => __( '%d articles already written. Latest:', 'improveseo' ),
				'notOnSite'      => __( 'not saved as a post on this site', 'improveseo' ),
				'edit'           => __( 'Edit', 'improveseo' ),
				'view'           => __( 'View', 'improveseo' ),
				'againTitle'     => __( 'This keyword already has an article', 'improveseo' ),
				'againMessage'   => __( 'Writing it again makes a second post for the same search, and the two can compete in Google. Write it anyway?', 'improveseo' ),
				'againYes'       => __( 'Write it anyway', 'improveseo' ),
				'bulkTownHint'   => __( 'Pages from a keyword plan use their own town; this choice applies to the rest.', 'improveseo' ),
			),
		)
	);
}
