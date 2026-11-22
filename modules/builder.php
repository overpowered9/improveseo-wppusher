<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}






use ImproveSEO\View;


use ImproveSEO\Spintax;


use ImproveSEO\Storage;


use ImproveSEO\LiteSpintax;


use ImproveSEO\Models\Task;


use ImproveSEO\Models\Lists;


use ImproveSEO\ChannelManager;


use ImproveSEO\Models\Shortcode;












/**
 * Flag that WordPress' rewrite rules need rebuilding after this build.
 *
 * The flag is consumed on the very next request (improveseo_create_posttypes on
 * 'init'), where flush_rules() regenerates every rule and rewrites the
 * rewrite_rules option. For a preview that next request is the preview page the
 * user is waiting on, and the flush buys nothing: preview drafts are viewed
 * through the query-string preview link, not a pretty permalink. So skip it for
 * previews and keep it for real builds.
 *
 * @param object $project
 * @return void
 */
function improveseo_mark_rewrite_flush($project)
{
	if (isset($project->state) && $project->state === 'Preview') {
		return;
	}

	$storage = new Storage('improveseo');

	$storage->flush_rules = true;
}


/**


 * improveseo_builder


 *


 * @return void


 */


function improveseo_builder()


{
	check_ajax_referer( 'improveseo_ajax', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
	}



	global $wpdb;


	global $wp_rewrite;


	// die('aa');


	$ajax = $_GET['ajax'];


	$page = $_GET['page'];


	if (!$page) {


		$page = 100;


	}


	// remove_all_actions('wp_head');


	// remove_all_actions('wp_footer');





	ob_start();


	ignore_user_abort(true);


	@set_time_limit(0);


	session_write_close();





	improveseo_debug_start();





	ini_set("pcre.backtrack_limit", "23001337");


	ini_set("pcre.recursion_limit", "23001337");





	$id = $_GET['id'];





	if (!$id) {


		if ($ajax != 1) {


			echo 'error';


		} else {


			echo '<h3>Please, build posts/pages from <a href="' . esc_url( admin_url('admin.php?page=improveseo_projects') ) . '">projects list.</a></h3>';


		}


		return;


	}





	$model = new Task();


	$model->update(array(


		'deleted_at' => '0000-00-00 00:00:00'


	), $id);





	$project = $model->find($id);





	$options = $project->options;


	$categories = $project->cats;





	$posts = 1;


	$geo = isset($options['local_geo_country']);


	if ($geo) {


		$geoIterations = sizeof($options['local_geo_locations']);


	}





	$post_date = gmdate('Y-m-d H:i:s');





	// Use Dripfeed


	if (isset($options['dripfeed_type'])) {


		switch ($options['dripfeed_type']) {


			case 'per-day':


				$per_day = $options['dripfeed_x'];


				break;


			case 'over-days':


				$per_day = ceil($project->max_iterations / $options['dripfeed_x']);


				break;


		}


	} else {


		$per_day = $project->max_iterations;


	}





	$data = $project->content;





	$title = $data['title'];


	$content = $data['content'];


	$post_type = $data['post_type'];


	$titleSpintax = Spintax::parse($data['title']);


	$titleMax = Spintax::count($titleSpintax);





	// $contentSpintax = Spintax::parse($content);


	// $contentMax = Spintax::count($contentSpintax);





	$posts = $project->max_iterations;





	if (isset($options['exif_locations'])) {


		$options['exif_locations'] = str_replace('\"', '"', $options['exif_locations']);





		$exifLocations = json_decode($options['exif_locations']);


	}





	$start_date = new DateTime();


	$current_per_day = 0;





	$step = 100;


	$current_post = 0;





	$storage = new Storage('improveseo');





	// Authors


	if ($options['distribute']) {


		$_authors = $wpdb->get_results("SELECT user_id FROM {$wpdb->prefix}usermeta WHERE meta_key = 'improveseo_user' ORDER BY RAND() LIMIT 500"); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- fixed query text; the only interpolation is the table name, which cannot be bound


		foreach ($_authors as $a) {


			$authors[] = $a->user_id;


		}


		if (!empty($authors)) {


			shuffle($authors);


		} else {


			$authors[] = get_current_user_id();


		}


	}





	// Permalink prefix


	if (isset($options['permalink_prefix'])) {


		$prefixes = $storage->permalink_prefixes;





		if (!isset($prefixes[$options['permalink_prefix']]))


			$prefixes[$options['permalink_prefix']] = [];





		$storage->permalink_prefixes = $prefixes;





		register_post_type($options['permalink_prefix'], array(


			'labels' => array(


				'name' => ucfirst($options['permalink_prefix']),


				'singular_name' => ucfirst($options['permalink_prefix'])


			),


			'public' => true,


			'publicly_queryable' => true,


			'has_archive' => true,


			'rewrite' => array(


				'slug' => $options['permalink_prefix'] . '/%category%',


				'with_front' => false


			),


			'capability_type' => 'post',


			'show_ui' => true,


			'query_var' => true,


			'hierarchical' => false,


			'taxonomies' => array(


				'post_tag',


				'category'


			)


		));





		improveseo_debug_message('New post type created ' . $options['permalink_prefix']);





		// Two full rewrite-rule rebuilds — one here, one on the next request — on every
		// build that uses a permalink prefix. The prefix is persisted above either way,
		// so the post type is still registered on later requests; a preview draft is
		// viewed through the query-string preview link and needs neither rebuild.
		if (!isset($project->state) || $project->state !== 'Preview') {

			$wp_rewrite->flush_rules(false);

			$storage->flush_rules = true;

		}


	}





	$wpdb->query('SET autocommit = 0;'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- transaction control statement; it takes no parameters





	$lite = new LiteSpintax();


	$channel_cache = array(


		'state' => array(


			null,


			null


		),


		'city' => array(


			null,


			null


		)


	);





	$google_api_key = get_option("improveseo_google_api_key");





	// Load shortcodes


	$shortModel = new Shortcode();


	$shorts = array();





	preg_match_all("/\[([^\]]+)\]/ms", $content, $shortcodes);


	if (isset($shortcodes[1])) {


		foreach ($shortcodes[1] as $shortcode) {


			$short = $shortModel->getByShortcode($shortcode);


			if ($short && $short->content && strpos($short->content, '[{') == 0) {


				$media = json_decode($short->content, true);





				$shorts[$shortcode] = sizeof($media) - 1;


			}


		}


	}





	// Load lists


	$listModel = new Lists();


	$lists = improveseo_get_lists_from_text(array(


		'title' => $data['title'],


		'content' => $data['content'],


		'custom_title' => $options['custom_title'],


		'custom_description' => $options['custom_description'],


		'custom_keywords' => $options['custom_keywords'],


		'permalink' => $options['permalink'],


		'tags' => $options['tags']


	));





	improveseo_debug_message('Ready for building.. (time ' . improveseo_debug_time() . ' ms)<br>--------------------------<br>');





	for ($i = 1; $i <= $page; $i++) {


		$project->iteration++;


		$current_per_day++;


		$current_post++;





		if ($project->iteration == $project->max_iterations + 1) {


			$project->iteration = $project->max_iterations;


			break;


		}





		improveseo_debug_message('Post #' . $project->iteration);





		if (isset($options['permalink_prefix'])) {


			$data['post_type'] = $options['permalink_prefix'];


		}





		if ($geo) {


			$geoIteration = improveseo_get_current_subiteration($project->iteration, $geoIterations);


			$geoData = improveseo_get_geodata($options['local_geo_country'], $options['local_geo_locations'][$geoIteration - 1]);





			improveseo_debug_message('Received geodata (time ' . improveseo_debug_time() . ' ms)');





			// Channel pages


			if ($geoData['city'] && isset($data['state_channel_page'])) {


				ChannelManager::create($project->id, $data, $geoData, 'state');





				improveseo_debug_message('State channel created (time ' . improveseo_debug_time() . ' ms)');


			}





			if ($geoData['zip'] && isset($data['city_channel_page'])) {


				ChannelManager::create($project->id, $data, $geoData, 'city');





				improveseo_debug_message('City channel created (time ' . improveseo_debug_time() . ' ms)');


			}





			// Save permalink structure for channels


			if (isset($options['permalink_prefix'])) {


				$storage = new Storage('improveseo');





				$prefixes = $storage->permalink_prefixes;


				if (!sizeof($prefixes[$options['permalink_prefix']])) {


					$prefixes[$options['permalink_prefix']] = ChannelManager::getPermalinkStructure($project->id);





					$storage->permalink_prefixes = $prefixes;





					improveseo_debug_message('Permalink structure saved (time ' . improveseo_debug_time() . ' ms)');


				}


			}


		}





		// Get current spintax iteration


		$spintaxIteration = improveseo_get_current_subiteration($project->iteration, $project->spintax_iterations);





		// Get current iteration for each field


		$titleIteration = improveseo_get_spintax_subiteration($titleMax, $project, $spintaxIteration);


		// $contentIteration = improveseo_get_spintax_subiteration($contentMax, $project, $spintaxIteration);





		$titleText = Spintax::make($title, $titleIteration, $titleSpintax, false);


		if ($geo)


			$titleText = Spintax::geo($titleText, $geoData);





		$contentText = $lite->process($content);

		// A draft saved before this fix can still carry a <style>/<script> block
		// the generator used to append directly to content — strip it (tag AND
		// contents) so it can never reach a published post as visible text. See
		// improveseo_strip_style_script_tags() in single_and_bulk_AI_post_function.php.
		if (function_exists('improveseo_strip_style_script_tags')) {
			$contentText = improveseo_strip_style_script_tags($contentText);
		}



		if ($geo)


			$contentText = Spintax::geo($contentText, $geoData);





		// Images EXIF


		if (isset($options['exif_locations']) && !(isset($project->state) && $project->state === 'Preview')) { // skip EXIF baking for throwaway previews


			if (isset($options['use_post_location'])) {


				$address = urlencode($geoData['country'] . ', ' . $geoData['state'] . ', ' . $geoData['city'] . ', ' . $geoData['zip']);


			} else {


				$locationIteration = improveseo_get_current_subiteration($project->iteration, sizeof($exifLocations)) - 1;


				$address = $exifLocations[$locationIteration]->address;


			}





			if (!isset($options['exif_cache']))


				$options['exif_cache'] = [];


			if (!isset($options['exif_cache'][$address]))


				$options['exif_cache'][$address] = [];





			preg_match_all('/src=\\\"([^"]*)\\\" alt=\\\"([^"]*)\\\" width/ui', $contentText, $exif);





			if (isset($exif[1])) {


				foreach ($exif[1] as $idx => $image) {


					if (!isset($options['exif_cache'][$address][$image])) {


						$image = str_replace(':8000', '', $image); // Fix only for local dev


						$filename = sha1($address . '-' . $image . '-exif') . '.jpg';





						$exploded = explode('.', $image);


						$ext = $exploded[count($exploded) - 1];





						if (preg_match('/jpg|jpeg/i', $ext))


							$imageSrc = imagecreatefromjpeg($image);


						else if (preg_match('/png/i', $ext))


							$imageSrc = imagecreatefrompng($image);


						else if (preg_match('/gif/i', $ext))


							$imageSrc = imagecreatefromgif($image);


						else if (preg_match('/bmp/i', $ext))


							$imageSrc = imagecreatefromwbmp($image);





						$imagedir = 'uploads/' . gmdate('Y') . '/' . gmdate('m') . '/' . $filename;


						improveseo_check_dir($imagedir);





						// Location coordinates


						if (isset($options['use_post_location'])) {


							$response = json_decode(file_get_contents("https://maps.googleapis.com/maps/api/geocode/json?address=$address&key=$google_api_key"));





							if ($response->status == 'OK') {


								$location = $response->results[0]->geometry->location;


							}


						} else {


							$location = $exifLocations[$locationIteration]->location;


						}





						if ($location) {


							addGpsInfo($imageSrc, WP_CONTENT_DIR . '/' . $imagedir, $exif[2][$idx], $location->lng, $location->lat, 0, gmdate('Y-m-d H:i:s'));


						}





						$savedir = "/wp-content/$imagedir";





						// local dev fix


						$image = str_replace('.app', '.app:8000', $image);





						$options['exif_cache'][$address][$image] = $savedir;


					} else {


						$savedir = $options['exif_cache'][$address][$image];


					}





					$contentText = str_replace($image, $savedir, $contentText);


				}


			}


		}





		// Check if project still exists


		$test = $model->find($id);


		if (!$test || ($test && !$test->id)) {


			echo '<h3>Project stopped by user.</h3>';


			return;


		}


		if ($test && $test->deleted_at == '1970-01-01 11:11:11') {


			echo '<h3>Project stopped by user.</h3>';


			break;


		}





		// Permalink


		$postName = $titleText;





		if (isset($options['permalink']) && $options['permalink']) {


			$postName = Spintax::geo($options['permalink'], $geoData);


			$postName = str_replace('@title', $titleText, $postName);


		}





		// Distribute


		$author_id = 1;





		if (isset($options['distribute'])) {


			$author_id = $authors[wp_rand(0, sizeof($authors) - 1)];


		}





		if (isset($options['dripfeed_type'])) {


			if ($options['dripfeed_type'] == "per-day") {


				$days = ceil($project->iteration / $options['dripfeed_x']);


				$start_date = new DateTime();


				$start_date->add(new DateInterval('P' . $days . 'D'));


				$date_start = strtotime($start_date->format('Y-m-d') . ' 00:00:00');


				// $date_start = time(); 


				$date_end = strtotime($start_date->format('Y-m-d') . ' 23:59:59');





				$post_date = gmdate('Y-m-d H:i:s', wp_rand($date_start, $date_end));


				// $post_date = date('Y-m-d H:i:s',strtotime('+1 Day'));


			} else {


				$date_start1 = new DateTime();


				$date_start = strtotime($date_start1->format('Y-m-d') . ' 00:00:00');


				// $date_start = time(); 


				$date_end1 = $date_start1->add(new DateInterval('P' . $options['dripfeed_x'] . 'D'));


				$date_end = strtotime($date_end1->format('Y-m-d') . ' 23:59:59');


				$post_date = gmdate('Y-m-d H:i:s', wp_rand($date_start, $date_end));


				///echo $post_date."<br>";


			}


		}





		if (isset($options['categorization'])) {


			$last = end($options['categorization']);





			$postName = $geoData[$last];


		}





		// Randomize shortcodes


		foreach ($shorts as $short => $max) {


			$contentText = str_replace("[$short]", '[' . $short . ' key="' . wp_rand(0, $max) . '"]', $contentText);


		}





		// Render improveseo lists


		$titleText = improveseo_set_list_item($titleText, $lists, $project->iteration);


		$contentText = improveseo_set_list_item($contentText, $lists, $project->iteration);


		$postName = improveseo_set_list_item($postName, $lists, $project->iteration);








		error_log( 'improveseo_builder: pre-insert check | exists=' . ( improveseo_wp_exist_post_by_title( $titleText ) ? '1' : '0' ) . ' | title="' . substr( (string) $titleText, 0, 80 ) . '"' );

		// Preview drafts must always be generated, even when a published post
		// with the same title already exists (e.g. previewing edits to a live
		// post). Real builds keep skipping duplicate titles as before.
		$is_preview_build = isset($project->state) && $project->state === 'Preview';

		if ($is_preview_build || !improveseo_wp_exist_post_by_title($titleText)) {








			$postdate_gmt = gmdate('Y-m-d H:i:s', strtotime($post_date));





			/* $wpdb->query ( $wpdb->prepare ( "INSERT IGNORE INTO `" . $wpdb->prefix . "posts`


			(post_author, post_content, post_title, comment_status, ping_status, post_name, post_type,


			 post_date, post_date_gmt, post_status)


			VALUES (%s, %s, %s, 'closed', 'closed', %s, %s, %s, %s, %s)", $author_id, $contentText, $titleText, sanitize_title ( $postName ), $data ['post_type'], $post_date, $post_date, strtotime ( $post_date ) <= time () ? 'publish' : 'future' ) ); */





			$post_array = array(


				'post_author' => $author_id,


				'post_content' => $contentText,


				'post_title' => $titleText,


				'comment_status' => 'closed',


				'ping_status' => 'closed',


				'post_type' => $data['post_type'],


				'post_date' => $post_date,


				// Preview builds must never go public: force draft so the post is
				// only viewable through WordPress' nonce'd preview link.
				// Content v3 single wizard (RO9, 23 Nov 2026): Submit saves a DRAFT post, which then
				// opens in the editor (improveseo_v3_open_built_post()). v2 posts are unchanged.
				'post_status' => ( (isset($project->state) && $project->state === 'Preview') || ( function_exists( 'improveseo_v3_is_single_project' ) && improveseo_v3_is_single_project( $options ) ) )
					? 'draft'
					: (strtotime($post_date) <= time() ? 'publish' : 'future')


			);


			$post_id = wp_insert_post($post_array);

			error_log( sprintf(
				'improveseo_builder: wp_insert_post result | project_id=%s | iteration=%s | title="%s" | post_id=%s%s',
				isset( $project->id ) ? $project->id : 'n/a',
				isset( $project->iteration ) ? $project->iteration : 'n/a',
				substr( (string) $titleText, 0, 80 ),
				is_wp_error( $post_id ) ? '0' : $post_id,
				is_wp_error( $post_id ) ? ' | error=' . $post_id->get_error_message() : ''
			) );


			//$post_id = $wpdb->insert_id;





			if ($data['post_type'] == "post") {


				wp_set_post_categories($post_id, json_decode($categories, true), false);





				// create improveseo category and assign all posts to it


				// $improveseo_category_id = wp_create_category ( 'Improve SEO', 0);


				// wp_set_post_categories ( $post_id, array (


				// 	$improveseo_category_id


				// ), true );


			}





			// -- Featured image (single post) -----------------------------------------------
			try {
				if (
					$post_id && ! is_wp_error( $post_id ) &&
					! ( isset( $project->state ) && $project->state === 'Preview' ) && // skip for throwaway previews
					improveseo_featured_images_enabled_for( 'single' ) &&
					preg_match( '/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $contentText, $img_match )
				) {
					improveseo_set_featured_image_from_url( $post_id, $img_match[1], $titleText );
				}
			} catch ( \Throwable $e ) {
				error_log( 'improveseo featured-image (single) failed: ' . $e->getMessage() );
			}
			// ---------------------------------------------------------------------------------




			improveseo_debug_message('Post created (time ' . improveseo_debug_time() . ' ms)');





			// Categorization


			if (isset($options['categorization'])) {


				$tags = $options['categorization'];


				$category = null;





				foreach ($tags as $tag) {


					if ($tag == $last)


						continue;





					$category = wp_create_category($geoData[$tag], $category);


				}





				wp_set_post_categories($post_id, array(


					$category


				), true);





				improveseo_debug_message('All categories created (time ' . improveseo_debug_time() . ' ms)');


			}





			add_post_meta($post_id, 'improveseo_project_id', $project->id);
			// Seed keyword + the search data the user saw for it (modules/keyword-data.php).
			// $options is the project's options array (ai_seed_keyword from the single wizard;
			// ai_keyword_data when the wizard had metrics). Nothing is written without a seed.
			if ( function_exists( 'improveseo_save_keyword_meta' ) && is_array( $options ) && ! empty( $options['ai_seed_keyword'] ) ) {
				$iseo_kw_item = ! empty( $options['ai_keyword_data'] ) ? json_decode( (string) $options['ai_keyword_data'], true ) : null;
				improveseo_save_keyword_meta( $post_id, $options['ai_seed_keyword'], is_array( $iseo_kw_item ) ? $iseo_kw_item : null );
			}
			if ( function_exists( 'improveseo_save_v3_post_meta' ) ) {
				improveseo_save_v3_post_meta( $post_id, $options );
			}

			// Flag preview-generated posts so the cron sweep can target them
			// precisely and never touch a real draft.
			if (isset($project->state) && $project->state === 'Preview') {
				add_post_meta($post_id, '_improveseo_preview', '1');
			}





			// On-Page SEO Section


			if (isset($options['custom_title'])) {


				$customTitleText = improveseo_spintax_the_field($options['custom_title'], $project, $spintaxIteration, $geo, $geoData, $lists);





				// Write the meta title onto the post: plugin's own improveseo_custom_title
				// plus the active SEO plugin (Yoast/RankMath/SEOPress), mirroring bulk.
				// update_post_meta (inside the helper) is idempotent — no duplicate rows
				// on regeneration, unlike the previous add_post_meta.
				improveseo_write_seo_meta($post_id, $customTitleText, '');


			}


			if (isset($options['custom_description'])) {


				$customDescriptionText = improveseo_spintax_the_field($options['custom_description'], $project, $spintaxIteration, $geo, $geoData, $lists);





				// Write the meta description onto the post: plugin's own
				// improveseo_custom_description plus the active SEO plugin, mirroring bulk.
				improveseo_write_seo_meta($post_id, '', $customDescriptionText);


			}


			if (isset($options['custom_keywords'])) {


				$customKeywordsText = improveseo_spintax_the_field($options['custom_keywords'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_custom_keywords', $customKeywordsText);


			}





			// Schema Section


			if (isset($options['schema_business'])) {


				$schemaBusinessText = improveseo_spintax_the_field($options['schema_business'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_business', $schemaBusinessText);


			}


			if (isset($options['schema_description'])) {


				$schemaDescriptionText = improveseo_spintax_the_field($options['schema_description'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_description', $schemaDescriptionText);


			}


			if (isset($options['schema_email'])) {


				$schemaEmailText = improveseo_spintax_the_field($options['schema_email'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_email', $schemaEmailText);


			}


			if (isset($options['schema_telephone'])) {


				add_post_meta($post_id, 'improveseo_schema_telephone', $options['schema_telephone']);


			}


			if (isset($options['schema_social'])) {


				$schemaSocialText = improveseo_spintax_the_field($options['schema_social'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_social', $schemaSocialText);


			}


			if (isset($options['schema_rating_object'])) {


				$schemaRatingObjectText = improveseo_spintax_the_field($options['schema_rating_object'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_rating_object', $schemaRatingObjectText);


			}


			if (isset($options['schema_rating'])) {


				$schemaRating = improveseo_spintax_the_field($options['schema_rating'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_rating', $schemaRating);


			}


			if (isset($options['schema_rating_count'])) {


				$schemaRatingCount = improveseo_spintax_the_field($options['schema_rating_count'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_rating_count', $schemaRatingCount);


			}


			if (isset($options['schema_address'])) {


				$schemaAddressText = improveseo_spintax_the_field($options['schema_address'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_address', $schemaAddressText);


			}


			if (isset($options['hide_schema'])) {


				add_post_meta($post_id, 'improveseo_hide_schema', 1);


			}





			improveseo_debug_message('Post meta created (time ' . improveseo_debug_time() . ' ms)');





			// Tags


			if (isset($options['tags']) && $options['tags']) {


				$tags = Spintax::geo($options['tags'], $geoData);


				$tags = improveseo_set_list_item($tags, $lists, $project->iteration);





				wp_set_post_tags($post_id, $tags, true);





				// Add noindex meta tag to tag page


				if (isset($options['noindex_tags'])) {


					$tags = explode(',', $tags);





					foreach ($tags as $tag) {


						$term = get_term_by('name', $tag, 'post_tag');





						add_term_meta($term->term_id, 'improveseo_noindex_tag', 1, true);


					}


				}


			}





			// Channel page link


			ChannelManager::addLink($post_id, $geoData);





			improveseo_debug_message('Channel link saved (time ' . improveseo_debug_time() . ' ms)');





			// Pre-Safe project


			$update = array(


				'iteration' => $project->iteration


			);


			if (isset($options['exif_cache'])) {


				$update['options'] = base64_encode(json_encode($options));


			}





			$model->update($update, $project->id);





			// Commit


			if ($current_post == $step) {


				ChannelManager::save();





				$wpdb->query('COMMIT;'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- transaction control statement; it takes no parameters


				$current_post = 0;





				improveseo_mark_rewrite_flush($project);


			}





			if ($current_per_day == $per_day) {


				$start_date->add(new DateInterval('P1D'));


				$current_per_day = 0;


			} else {


				// $start_date = rand(time() - 43200, time() + 43200);


			}





			// Each 500 iteration, change author list


			if ($project->iteration % 500 == 0) {


				$authors = array();


				$_authors = $wpdb->get_results("SELECT user_id FROM {$wpdb->prefix}usermeta WHERE meta_key = 'improveseo_user' ORDER BY RAND() LIMIT 500"); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- fixed query text; the only interpolation is the table name, which cannot be bound


				foreach ($_authors as $a) {


					$authors[] = $a->user_id;


				}


				if (!empty($authors)) {


					shuffle($authors);


				} else {


					$authors[] = get_current_user_id();


				}


			}





			flush();


		} else {


			improveseo_debug_message('<span color="red">Post was skiped due to duplicate post (time ' . improveseo_debug_time() . ' ms)</span>');


		}


	}





	$wpdb->query('COMMIT;'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- transaction control statement; it takes no parameters





	$wpdb->query("SET autocommit = 1;"); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- transaction control statement; it takes no parameters





	ChannelManager::save();





	improveseo_mark_rewrite_flush($project);





	// Save project changes


	$update = array(


		'iteration' => $project->iteration


	);





	if ($project->iteration == $project->max_iterations) {


		$update['finished_at'] = gmdate('Y-m-d H:i:s');


	}





	if (isset($options['exif_cache'])) {


		$update['options'] = base64_encode(json_encode($options));


	}





	$model->update($update, $project->id);


	if ($ajax == 1) {


		echo (int) $project->iteration;


		die();


	} else {


		View::render('builder.index');


	}


	return;


}








/**


 * Function to delete the project created for previewing through ajax


 *


 * @return void


 */


function preview_delete_ajax()


{
	check_ajax_referer( 'improveseo_ajax', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
	}






	global $wpdb;





	$model = new Task();





	$prev_id = $_GET['prev_id'];


	$id = $prev_id;


	$task = $model->find($id);





	// Delete all posts from this project


	$wpdb->query($wpdb->prepare("DELETE FROM " . $wpdb->prefix . "posts WHERE ID IN (SELECT post_id FROM {$wpdb->prefix}postmeta WHERE meta_key = 'improveseo_project_id' AND meta_value = %s)", $id));


	$wpdb->query($wpdb->prepare("DELETE FROM " . $wpdb->prefix . "postmeta WHERE meta_key = 'improveseo_project_id' AND meta_value = %s", $id));





	$model->delete($id);


	die;


}





/**


 * improveseo_builder_update


 *


 * @return void


 */


function improveseo_builder_update()


{
	check_ajax_referer( 'improveseo_ajax', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
	}



	global $wpdb;


	global $wp_rewrite;


	// die('aa');


	$ajax = $_GET['ajax'];


	$page = $_GET['page'];


	if (!$page) {


		$page = 100;


	}


	// remove_all_actions('wp_head');


	// remove_all_actions('wp_footer');





	ob_start();


	ignore_user_abort(true);


	@set_time_limit(0);


	session_write_close();





	improveseo_debug_start();





	ini_set("pcre.backtrack_limit", "23001337");


	ini_set("pcre.recursion_limit", "23001337");





	$id = $_GET['id'];





	if (!$id) {


		if ($ajax != 1) {


			echo 'error';


		} else {


			echo '<h3>Please, build posts/pages from <a href="' . esc_url( admin_url('admin.php?page=improveseo_projects') ) . '">projects list.</a></h3>';


		}


		return;


	}





	$model = new Task();


	$model->update(array(


		'deleted_at' => '0000-00-00 00:00:00'


	), $id);





	$project = $model->find($id);





	if ($project->state == "Update_started") {





		// Delete all previous posts from this project





		$wpdb->query($wpdb->prepare("DELETE FROM " . $wpdb->prefix . "postmeta WHERE post_id IN (SELECT post_id FROM {$wpdb->prefix}postmeta WHERE meta_key = 'improveseo_project_id' AND meta_value = %s) AND meta_key = 'improveseo_channel'", $id));


		$wpdb->query($wpdb->prepare("DELETE FROM " . $wpdb->prefix . "posts WHERE ID IN (SELECT post_id FROM {$wpdb->prefix}postmeta WHERE meta_key = 'improveseo_project_id' AND meta_value = %s)", $id));


		$wpdb->query($wpdb->prepare("DELETE FROM " . $wpdb->prefix . "postmeta WHERE meta_key = 'improveseo_project_id' AND meta_value = %s", $id));





		$model->update(array('iteration' => 0, 'state' => 'Update_pending'), $id);


	}














	// Build a set of new updated posts


	//$project = $model->find ( $id );





	$options = $project->options;


	$categories = $project->cats;





	$posts = 1;


	$geo = isset($options['local_geo_country']);


	if ($geo) {


		$geoIterations = sizeof($options['local_geo_locations']);


	}





	$post_date = gmdate('Y-m-d H:i:s');





	// Use Dripfeed


	if (isset($options['dripfeed_type'])) {


		switch ($options['dripfeed_type']) {


			case 'per-day':


				$per_day = $options['dripfeed_x'];


				break;


			case 'over-days':


				$per_day = ceil($project->max_iterations / $options['dripfeed_x']);


				break;


		}


	} else {


		$per_day = $project->max_iterations;


	}





	$data = $project->content;





	$title = $data['title'];


	$content = $data['content'];





	$titleSpintax = Spintax::parse($data['title']);


	$titleMax = Spintax::count($titleSpintax);





	// $contentSpintax = Spintax::parse($content);


	// $contentMax = Spintax::count($contentSpintax);





	$posts = $project->max_iterations;





	if (isset($options['exif_locations'])) {


		$options['exif_locations'] = str_replace('\"', '"', $options['exif_locations']);





		$exifLocations = json_decode($options['exif_locations']);


	}





	$start_date = new DateTime();


	$current_per_day = 0;





	$step = 100;


	$current_post = 0;





	$storage = new Storage('improveseo');





	// Authors


	if ($options['distribute']) {


		$_authors = $wpdb->get_results("SELECT user_id FROM {$wpdb->prefix}usermeta WHERE meta_key = 'improveseo_user' ORDER BY RAND() LIMIT 500"); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- fixed query text; the only interpolation is the table name, which cannot be bound


		foreach ($_authors as $a) {


			$authors[] = $a->user_id;


		}


		if (!empty($authors)) {


			shuffle($authors);


		} else {


			$authors[] = get_current_user_id();


		}


	}





	// Permalink prefix


	if (isset($options['permalink_prefix'])) {


		$prefixes = $storage->permalink_prefixes;





		if (!isset($prefixes[$options['permalink_prefix']]))


			$prefixes[$options['permalink_prefix']] = [];





		$storage->permalink_prefixes = $prefixes;





		register_post_type($options['permalink_prefix'], array(


			'labels' => array(


				'name' => ucfirst($options['permalink_prefix']),


				'singular_name' => ucfirst($options['permalink_prefix'])


			),


			'public' => true,


			'publicly_queryable' => true,


			'has_archive' => true,


			'rewrite' => array(


				'slug' => $options['permalink_prefix'] . '/%category%',


				'with_front' => false


			),


			'capability_type' => 'post',


			'show_ui' => true,


			'query_var' => true,


			'hierarchical' => false,


			'taxonomies' => array(


				'post_tag',


				'category'


			)


		));





		improveseo_debug_message('New post type created ' . $options['permalink_prefix']);





		// Two full rewrite-rule rebuilds — one here, one on the next request — on every
		// build that uses a permalink prefix. The prefix is persisted above either way,
		// so the post type is still registered on later requests; a preview draft is
		// viewed through the query-string preview link and needs neither rebuild.
		if (!isset($project->state) || $project->state !== 'Preview') {

			$wp_rewrite->flush_rules(false);

			$storage->flush_rules = true;

		}


	}





	$wpdb->query('SET autocommit = 0;'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- transaction control statement; it takes no parameters





	$lite = new LiteSpintax();


	$channel_cache = array(


		'state' => array(


			null,


			null


		),


		'city' => array(


			null,


			null


		)


	);





	$google_api_key = get_option("improveseo_google_api_key");





	// Load shortcodes


	$shortModel = new Shortcode();


	$shorts = array();





	preg_match_all("/\[([^\]]+)\]/ms", $content, $shortcodes);


	if (isset($shortcodes[1])) {


		foreach ($shortcodes[1] as $shortcode) {


			$short = $shortModel->getByShortcode($shortcode);


			if ($short && $short->content && strpos($short->content, '[{') == 0) {


				$media = json_decode($short->content, true);





				$shorts[$shortcode] = sizeof($media) - 1;


			}


		}


	}





	// Load lists


	$listModel = new Lists();


	$lists = improveseo_get_lists_from_text(array(


		'title' => $data['title'],


		'content' => $data['content'],


		'custom_title' => $options['custom_title'],


		'custom_description' => $options['custom_description'],


		'custom_keywords' => $options['custom_keywords'],


		'permalink' => $options['permalink'],


		'tags' => $options['tags']


	));





	improveseo_debug_message('Ready for building.. (time ' . improveseo_debug_time() . ' ms)<br>--------------------------<br>');





	for ($i = 1; $i <= $page; $i++) {


		$project->iteration++;


		$current_per_day++;


		$current_post++;





		if ($project->iteration == $project->max_iterations + 1) {


			$project->iteration = $project->max_iterations;


			break;


		}





		improveseo_debug_message('Post #' . $project->iteration);





		if (isset($options['permalink_prefix'])) {


			$data['post_type'] = $options['permalink_prefix'];


		}





		if ($geo) {


			$geoIteration = improveseo_get_current_subiteration($project->iteration, $geoIterations);


			$geoData = improveseo_get_geodata($options['local_geo_country'], $options['local_geo_locations'][$geoIteration - 1]);





			improveseo_debug_message('Received geodata (time ' . improveseo_debug_time() . ' ms)');





			// Channel pages


			if ($geoData['city'] && isset($data['state_channel_page'])) {


				ChannelManager::create($project->id, $data, $geoData, 'state');





				improveseo_debug_message('State channel created (time ' . improveseo_debug_time() . ' ms)');


			}





			if ($geoData['zip'] && isset($data['city_channel_page'])) {


				ChannelManager::create($project->id, $data, $geoData, 'city');





				improveseo_debug_message('City channel created (time ' . improveseo_debug_time() . ' ms)');


			}





			// Save permalink structure for channels


			if (isset($options['permalink_prefix'])) {


				$storage = new Storage('improveseo');





				$prefixes = $storage->permalink_prefixes;


				if (!sizeof($prefixes[$options['permalink_prefix']])) {


					$prefixes[$options['permalink_prefix']] = ChannelManager::getPermalinkStructure($project->id);





					$storage->permalink_prefixes = $prefixes;





					improveseo_debug_message('Permalink structure saved (time ' . improveseo_debug_time() . ' ms)');


				}


			}


		}





		// Get current spintax iteration


		$spintaxIteration = improveseo_get_current_subiteration($project->iteration, $project->spintax_iterations);





		// Get current iteration for each field


		$titleIteration = improveseo_get_spintax_subiteration($titleMax, $project, $spintaxIteration);


		// $contentIteration = improveseo_get_spintax_subiteration($contentMax, $project, $spintaxIteration);





		$titleText = Spintax::make($title, $titleIteration, $titleSpintax, false);


		if ($geo)


			$titleText = Spintax::geo($titleText, $geoData);





		$contentText = $lite->process($content);

		// A draft saved before this fix can still carry a <style>/<script> block
		// the generator used to append directly to content — strip it (tag AND
		// contents) so it can never reach a published post as visible text. See
		// improveseo_strip_style_script_tags() in single_and_bulk_AI_post_function.php.
		if (function_exists('improveseo_strip_style_script_tags')) {
			$contentText = improveseo_strip_style_script_tags($contentText);
		}



		if ($geo)


			$contentText = Spintax::geo($contentText, $geoData);





		// Images EXIF


		if (isset($options['exif_locations']) && !(isset($project->state) && $project->state === 'Preview')) { // skip EXIF baking for throwaway previews


			if (isset($options['use_post_location'])) {


				$address = urlencode($geoData['country'] . ', ' . $geoData['state'] . ', ' . $geoData['city'] . ', ' . $geoData['zip']);


			} else {


				$locationIteration = improveseo_get_current_subiteration($project->iteration, sizeof($exifLocations)) - 1;


				$address = $exifLocations[$locationIteration]->address;


			}





			if (!isset($options['exif_cache']))


				$options['exif_cache'] = [];


			if (!isset($options['exif_cache'][$address]))


				$options['exif_cache'][$address] = [];





			preg_match_all('/src=\\\"([^"]*)\\\" alt=\\\"([^"]*)\\\" width/ui', $contentText, $exif);





			if (isset($exif[1])) {


				foreach ($exif[1] as $idx => $image) {


					if (!isset($options['exif_cache'][$address][$image])) {


						$image = str_replace(':8000', '', $image); // Fix only for local dev


						$filename = sha1($address . '-' . $image . '-exif') . '.jpg';





						$exploded = explode('.', $image);


						$ext = $exploded[count($exploded) - 1];





						if (preg_match('/jpg|jpeg/i', $ext))


							$imageSrc = imagecreatefromjpeg($image);


						else if (preg_match('/png/i', $ext))


							$imageSrc = imagecreatefrompng($image);


						else if (preg_match('/gif/i', $ext))


							$imageSrc = imagecreatefromgif($image);


						else if (preg_match('/bmp/i', $ext))


							$imageSrc = imagecreatefromwbmp($image);





						$imagedir = 'uploads/' . gmdate('Y') . '/' . gmdate('m') . '/' . $filename;


						improveseo_check_dir($imagedir);





						// Location coordinates


						if (isset($options['use_post_location'])) {


							$response = json_decode(file_get_contents("https://maps.googleapis.com/maps/api/geocode/json?address=$address&key=$google_api_key"));





							if ($response->status == 'OK') {


								$location = $response->results[0]->geometry->location;


							}


						} else {


							$location = $exifLocations[$locationIteration]->location;


						}





						if ($location) {


							addGpsInfo($imageSrc, WP_CONTENT_DIR . '/' . $imagedir, $exif[2][$idx], $location->lng, $location->lat, 0, gmdate('Y-m-d H:i:s'));


						}





						$savedir = "/wp-content/$imagedir";





						// local dev fix


						$image = str_replace('.app', '.app:8000', $image);





						$options['exif_cache'][$address][$image] = $savedir;


					} else {


						$savedir = $options['exif_cache'][$address][$image];


					}





					$contentText = str_replace($image, $savedir, $contentText);


				}


			}


		}





		// Check if project still exists


		$test = $model->find($id);


		if (!$test || ($test && !$test->id)) {


			echo '<h3>Project stopped by user.</h3>';


			return;


		}


		if ($test && $test->deleted_at == '1970-01-01 11:11:11') {


			echo '<h3>Project stopped by user.</h3>';


			break;


		}





		// Permalink


		$postName = $titleText;





		if (isset($options['permalink']) && $options['permalink']) {


			$postName = Spintax::geo($options['permalink'], $geoData);


			$postName = str_replace('@title', $titleText, $postName);


		}





		// Distribute


		$author_id = 1;





		if (isset($options['distribute'])) {


			$author_id = $authors[wp_rand(0, sizeof($authors) - 1)];


		}





		if (isset($options['dripfeed_type'])) {


			if ($options['dripfeed_type'] == "per-day") {


				$days = ceil($project->iteration / $options['dripfeed_x']);


				$start_date = new DateTime();


				$start_date->add(new DateInterval('P' . $days . 'D'));


				$date_start = strtotime($start_date->format('Y-m-d') . ' 00:00:00');


				// $date_start = time();


				$date_end = strtotime($start_date->format('Y-m-d') . ' 23:59:59');





				$post_date = gmdate('Y-m-d H:i:s', wp_rand($date_start, $date_end));


				// $post_date = date('Y-m-d H:i:s',strtotime('+1 Day'));


			} else {


				$date_start1 = new DateTime();


				$date_start = strtotime($date_start1->format('Y-m-d') . ' 00:00:00');


				// $date_start = time();


				$date_end1 = $date_start1->add(new DateInterval('P' . $options['dripfeed_x'] . 'D'));


				$date_end = strtotime($date_end1->format('Y-m-d') . ' 23:59:59');


				$post_date = gmdate('Y-m-d H:i:s', wp_rand($date_start, $date_end));


				///echo $post_date."<br>";


			}


		}





		if (isset($options['categorization'])) {


			$last = end($options['categorization']);





			$postName = $geoData[$last];


		}





		// Randomize shortcodes


		foreach ($shorts as $short => $max) {


			$contentText = str_replace("[$short]", '[' . $short . ' key="' . wp_rand(0, $max) . '"]', $contentText);


		}





		// Render improveseo lists


		$titleText = improveseo_set_list_item($titleText, $lists, $project->iteration);


		$contentText = improveseo_set_list_item($contentText, $lists, $project->iteration);


		$postName = improveseo_set_list_item($postName, $lists, $project->iteration);








		error_log( 'improveseo_builder: pre-insert check | exists=' . ( improveseo_wp_exist_post_by_title( $titleText ) ? '1' : '0' ) . ' | title="' . substr( (string) $titleText, 0, 80 ) . '"' );

		// Preview drafts must always be generated, even when a published post
		// with the same title already exists (e.g. previewing edits to a live
		// post). Real builds keep skipping duplicate titles as before.
		$is_preview_build = isset($project->state) && $project->state === 'Preview';

		if ($is_preview_build || !improveseo_wp_exist_post_by_title($titleText)) {








			$postdate_gmt = gmdate('Y-m-d H:i:s', strtotime($post_date));





			/* $wpdb->query ( $wpdb->prepare ( "INSERT IGNORE INTO `" . $wpdb->prefix . "posts`


			(post_author, post_content, post_title, comment_status, ping_status, post_name, post_type,


			 post_date, post_date_gmt, post_status)


			VALUES (%s, %s, %s, 'closed', 'closed', %s, %s, %s, %s, %s)", $author_id, $contentText, $titleText, sanitize_title ( $postName ), $data ['post_type'], $post_date, $post_date, strtotime ( $post_date ) <= time () ? 'publish' : 'future' ) ); */





			$post_array = array(


				'post_author' => $author_id,


				'post_content' => $contentText,


				'post_title' => $titleText,


				'comment_status' => 'closed',


				'ping_status' => 'closed',


				'post_type' => $data['post_type'],


				'post_date' => $post_date,


				// Preview builds must never go public: force draft so the post is
				// only viewable through WordPress' nonce'd preview link.
				// Content v3 single wizard (RO9, 23 Nov 2026): Submit saves a DRAFT post, which then
				// opens in the editor (improveseo_v3_open_built_post()). v2 posts are unchanged.
				'post_status' => ( (isset($project->state) && $project->state === 'Preview') || ( function_exists( 'improveseo_v3_is_single_project' ) && improveseo_v3_is_single_project( $options ) ) )
					? 'draft'
					: (strtotime($post_date) <= time() ? 'publish' : 'future')


			);


			$post_id = wp_insert_post($post_array);

			error_log( sprintf(
				'improveseo_builder: wp_insert_post result | project_id=%s | iteration=%s | title="%s" | post_id=%s%s',
				isset( $project->id ) ? $project->id : 'n/a',
				isset( $project->iteration ) ? $project->iteration : 'n/a',
				substr( (string) $titleText, 0, 80 ),
				is_wp_error( $post_id ) ? '0' : $post_id,
				is_wp_error( $post_id ) ? ' | error=' . $post_id->get_error_message() : ''
			) );




			//$post_id = $wpdb->insert_id;


			if ($data['post_type'] == 'post') {


				$res = wp_set_post_categories($post_id, json_decode($categories, true), false);





				// create improveseo category and assign all posts to it


				// $improveseo_category_id = wp_create_category ( 'Improve SEO', 0);


				// wp_set_post_categories ( $post_id, array (


				// 	$improveseo_category_id


				// ), true );


			}





			// -- Featured image (single post) -----------------------------------------------
			try {
				if (
					$post_id && ! is_wp_error( $post_id ) &&
					! ( isset( $project->state ) && $project->state === 'Preview' ) && // skip for throwaway previews
					improveseo_featured_images_enabled_for( 'single' ) &&
					preg_match( '/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $contentText, $img_match )
				) {
					improveseo_set_featured_image_from_url( $post_id, $img_match[1], $titleText );
				}
			} catch ( \Throwable $e ) {
				error_log( 'improveseo featured-image (single) failed: ' . $e->getMessage() );
			}
			// ---------------------------------------------------------------------------------




			improveseo_debug_message('Post created (time ' . improveseo_debug_time() . ' ms)');





			// Categorization


			if (isset($options['categorization'])) {


				$tags = $options['categorization'];


				$category = null;





				foreach ($tags as $tag) {


					if ($tag == $last)


						continue;





					$category = wp_create_category($geoData[$tag], $category);


				}





				wp_set_post_categories($post_id, array(


					$category


				), true);





				improveseo_debug_message('All categories created (time ' . improveseo_debug_time() . ' ms)');


			}





			add_post_meta($post_id, 'improveseo_project_id', $project->id);
			// Seed keyword + search data meta, as in improveseo_builder() above (modules/keyword-data.php).
			if ( function_exists( 'improveseo_save_keyword_meta' ) && is_array( $options ) && ! empty( $options['ai_seed_keyword'] ) ) {
				$iseo_kw_item = ! empty( $options['ai_keyword_data'] ) ? json_decode( (string) $options['ai_keyword_data'], true ) : null;
				improveseo_save_keyword_meta( $post_id, $options['ai_seed_keyword'], is_array( $iseo_kw_item ) ? $iseo_kw_item : null );
			}
			if ( function_exists( 'improveseo_save_v3_post_meta' ) ) {
				improveseo_save_v3_post_meta( $post_id, $options );
			}

			// Flag preview-generated posts so the cron sweep can target them
			// precisely and never touch a real draft.
			if (isset($project->state) && $project->state === 'Preview') {
				add_post_meta($post_id, '_improveseo_preview', '1');
			}





			// On-Page SEO Section


			if (isset($options['custom_title'])) {


				$customTitleText = improveseo_spintax_the_field($options['custom_title'], $project, $spintaxIteration, $geo, $geoData, $lists);





				// Write the meta title onto the post: plugin's own improveseo_custom_title
				// plus the active SEO plugin (Yoast/RankMath/SEOPress), mirroring bulk.
				// update_post_meta (inside the helper) is idempotent — no duplicate rows
				// on regeneration, unlike the previous add_post_meta.
				improveseo_write_seo_meta($post_id, $customTitleText, '');


			}


			if (isset($options['custom_description'])) {


				$customDescriptionText = improveseo_spintax_the_field($options['custom_description'], $project, $spintaxIteration, $geo, $geoData, $lists);





				// Write the meta description onto the post: plugin's own
				// improveseo_custom_description plus the active SEO plugin, mirroring bulk.
				improveseo_write_seo_meta($post_id, '', $customDescriptionText);


			}


			if (isset($options['custom_keywords'])) {


				$customKeywordsText = improveseo_spintax_the_field($options['custom_keywords'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_custom_keywords', $customKeywordsText);


			}





			// Schema Section


			if (isset($options['schema_business'])) {


				$schemaBusinessText = improveseo_spintax_the_field($options['schema_business'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_business', $schemaBusinessText);


			}


			if (isset($options['schema_description'])) {


				$schemaDescriptionText = improveseo_spintax_the_field($options['schema_description'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_description', $schemaDescriptionText);


			}


			if (isset($options['schema_email'])) {


				$schemaEmailText = improveseo_spintax_the_field($options['schema_email'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_email', $schemaEmailText);


			}


			if (isset($options['schema_telephone'])) {


				add_post_meta($post_id, 'improveseo_schema_telephone', $options['schema_telephone']);


			}


			if (isset($options['schema_social'])) {


				$schemaSocialText = improveseo_spintax_the_field($options['schema_social'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_social', $schemaSocialText);


			}


			if (isset($options['schema_rating_object'])) {


				$schemaRatingObjectText = improveseo_spintax_the_field($options['schema_rating_object'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_rating_object', $schemaRatingObjectText);


			}


			if (isset($options['schema_rating'])) {


				$schemaRating = improveseo_spintax_the_field($options['schema_rating'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_rating', $schemaRating);


			}


			if (isset($options['schema_rating_count'])) {


				$schemaRatingCount = improveseo_spintax_the_field($options['schema_rating_count'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_rating_count', $schemaRatingCount);


			}


			if (isset($options['schema_address'])) {


				$schemaAddressText = improveseo_spintax_the_field($options['schema_address'], $project, $spintaxIteration, $geo, $geoData, $lists);





				add_post_meta($post_id, 'improveseo_schema_address', $schemaAddressText);


			}


			if (isset($options['hide_schema'])) {


				add_post_meta($post_id, 'improveseo_hide_schema', 1);


			}





			improveseo_debug_message('Post meta created (time ' . improveseo_debug_time() . ' ms)');





			// Tags


			if (isset($options['tags']) && $options['tags']) {


				$tags = Spintax::geo($options['tags'], $geoData);


				$tags = improveseo_set_list_item($tags, $lists, $project->iteration);





				wp_set_post_tags($post_id, $tags, true);





				// Add noindex meta tag to tag page


				if (isset($options['noindex_tags'])) {


					$tags = explode(',', $tags);





					foreach ($tags as $tag) {


						$term = get_term_by('name', $tag, 'post_tag');





						add_term_meta($term->term_id, 'improveseo_noindex_tag', 1, true);


					}


				}


			}





			// Channel page link


			ChannelManager::addLink($post_id, $geoData);





			improveseo_debug_message('Channel link saved (time ' . improveseo_debug_time() . ' ms)');





			// Pre-Safe project


			$update = array(


				'iteration' => $project->iteration


			);


			if (isset($options['exif_cache'])) {


				$update['options'] = base64_encode(json_encode($options));


			}





			$model->update($update, $project->id);





			// Commit


			if ($current_post == $step) {


				ChannelManager::save();





				$wpdb->query('COMMIT;'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- transaction control statement; it takes no parameters


				$current_post = 0;





				improveseo_mark_rewrite_flush($project);


			}





			if ($current_per_day == $per_day) {


				$start_date->add(new DateInterval('P1D'));


				$current_per_day = 0;


			} else {


				// $start_date = rand(time() - 43200, time() + 43200);


			}





			// Each 500 iteration, change author list


			if ($project->iteration % 500 == 0) {


				$authors = array();


				$_authors = $wpdb->get_results("SELECT user_id FROM {$wpdb->prefix}usermeta WHERE meta_key = 'improveseo_user' ORDER BY RAND() LIMIT 500"); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- fixed query text; the only interpolation is the table name, which cannot be bound


				foreach ($_authors as $a) {


					$authors[] = $a->user_id;


				}


				if (!empty($authors)) {


					shuffle($authors);


				} else {


					$authors[] = get_current_user_id();


				}


			}





			flush();


		} else {


			improveseo_debug_message('<span color="red">Post was skiped due to duplicate post (time ' . improveseo_debug_time() . ' ms)</span>');


		}


	}








	$wpdb->query('COMMIT;'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- transaction control statement; it takes no parameters





	$wpdb->query("SET autocommit = 1;"); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- transaction control statement; it takes no parameters





	ChannelManager::save();





	improveseo_mark_rewrite_flush($project);





	// Save project changes


	$update = array(


		'iteration' => $project->iteration


	);





	if ($project->iteration == $project->max_iterations) {


		$update['state'] = 'Updated';


		$update['finished_at'] = gmdate('Y-m-d H:i:s');


	}





	if (isset($options['exif_cache'])) {


		$update['options'] = base64_encode(json_encode($options));


	}





	$model->update($update, $project->id);


	if ($ajax == 1) {


		echo (int) $project->iteration;


		die();


	} else {


		View::render('builder.index');


	}


	return;


}








/**


 * improveseo_wp_exist_post_by_title


 *


 * @param  mixed $title


 * @return void


 */


function improveseo_wp_exist_post_by_title($title)


{


	global $wpdb;


	$return = $wpdb->get_row($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_status = 'publish' AND post_type = 'post'", $title), 'ARRAY_N'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name is an identifier and cannot be bound as a placeholder


	


	if (empty($return)) {


		return false;


	} else {


		return true;


	}


}


