<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}


if (file_exists(dirname(__FILE__) . '/single_and_bulk_AI_post_function.php'))

include_once dirname(__FILE__) . '/single_and_bulk_AI_post_function.php';
include_once dirname(__FILE__) . '/GenerateAIpopup.php';

add_action('cronjob_request_event', 'CronjobRequest');

// TOC Helper Functions
if (!function_exists('verifyAndFixTOCLinks')) {
    /**
     * Function to verify and fix Table of Contents links
     * This function ensures that TOC links properly connect to their corresponding headings
     */
    function verifyAndFixTOCLinks($content) {
        // Parse the content to extract TOC links and headings
        $toc_links = [];
        $headings = [];
        
        // Extract TOC links using regex
        preg_match_all('/<a href="#([^"]+)">([^<]+)<\/a>/', $content, $toc_matches);
        if (!empty($toc_matches[1])) {
            foreach ($toc_matches[1] as $index => $anchor) {
                $toc_links[$anchor] = $toc_matches[2][$index];
            }
        }
        
        // Extract headings with IDs using regex
        preg_match_all('/<h([2-6])(?:\s+id="([^"]+)")?>([^<]+)<\/h[2-6]>/', $content, $heading_matches);
        if (!empty($heading_matches[2])) {
            foreach ($heading_matches[2] as $index => $id) {
                if (!empty($id)) {
                    $headings[$id] = $heading_matches[3][$index];
                }
            }
        }
        
        // Check for missing IDs and fix them
        $updated_content = $content;
        
        foreach ($toc_links as $anchor => $title) {
            if (!isset($headings[$anchor])) {
                // Find the heading with matching title and add ID
                $heading_pattern = '/<h([2-6])(?:\s+[^>]*)?>(' . preg_quote(trim($title), '/') . ')<\/h[2-6]>/i';
                $replacement = '<h$1 id="' . $anchor . '">$2</h$1>';
                $updated_content = preg_replace($heading_pattern, $replacement, $updated_content, 1);
            }
        }
        
        // Generate missing TOC links for headings without them
        foreach ($headings as $id => $title) {
            if (!isset($toc_links[$id])) {
                // Log missing TOC link (for debugging)
                error_log("Missing TOC link for heading: " . $title . " (ID: " . $id . ")");
            }
        }
        
        return $updated_content;
    }
}

if (!function_exists('generateAnchorId')) {
    /**
     * Function to generate URL-friendly anchor IDs from heading text
     */
    function generateAnchorId($text) {
        // Remove HTML tags, convert to lowercase, replace spaces and special chars with hyphens
        $id = strtolower(wp_strip_all_tags($text));
        $id = preg_replace('/[^a-z0-9\s-]/', '', $id);
        $id = preg_replace('/[\s-]+/', '-', $id);
        $id = trim($id, '-');
        return $id;
    }
}

if (!function_exists('generateTOCFromContent')) {
    /**
     * Function to automatically generate TOC from content headings
     */
    function generateTOCFromContent($content) {
        preg_match_all('/<h([2-6])(?:\s+id="([^"]+)")?>([^<]+)<\/h[2-6]>/', $content, $matches);
        
        if (empty($matches[0])) {
            return '<h2 id="table-of-contents">Table of Contents</h2><p>No headings found.</p>';
        }
        
        $toc = '<h2 id="table-of-contents">Table of Contents</h2><ul>';
        
        foreach ($matches[0] as $index => $match) {
            $level = $matches[1][$index];
            $id = !empty($matches[2][$index]) ? $matches[2][$index] : generateAnchorId($matches[3][$index]);
            $title = trim($matches[3][$index]);
            
            // Only include H2 and H3 in TOC for better readability
            if ($level <= 3) {
                $indent = $level == 3 ? 'style="margin-left: 20px;"' : '';
                $toc .= '<li ' . $indent . '><a href="#' . $id . '">' . $title . '</a></li>';
            }
        }
        
        $toc .= '</ul>';
        return $toc;
    }
}

if (!function_exists('enhanceContentWithTOC')) {
    /**
     * Function to enhance content with proper TOC formatting
     * This is a comprehensive function that applies all TOC enhancements
     */
    function enhanceContentWithTOC($content) {
        // First verify and fix existing TOC links
        $enhanced_content = verifyAndFixTOCLinks($content);
        
        // Additional enhancements can be added here in the future
        // - Smooth scrolling JavaScript
        // - Back to top links
        // - Section numbering
        
        return $enhanced_content;
    }
}

if (!function_exists('removeConsecutiveSpecialCharacters')) {
    /**
     * Remove runs of 2+ special characters from visible text, preserving single occurrences.
     * Does not alter HTML tags or attributes.
     */
    function removeConsecutiveSpecialCharacters($content) {
        $parts = preg_split('/(<[^>]+>)/', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $content;
        }
        foreach ($parts as $i => $part) {
            // Skip HTML tags
            if ($part !== '' && $part[0] === '<') {
                continue;
            }
            // Remove any sequence of 2+ non-letter/number/space chars (e.g., ###, ***, ----, !!!, ???)
            $parts[$i] = preg_replace('/([^\p{L}\p{N}\s]){2,}/u', '', $part);
        }
        return implode('', $parts);
    }
}

if (!function_exists('improveseo_split_cta_field')) {
    /**
     * Split a stored call_to_action back into (text, url).
     *
     * Since bb573ab the create form folds the CTA URL into the call_to_action
     * text as a "CTA URL: <url>" line (no separate column). But the generator
     * call site then passed '' for the structured cta_url param, so the content
     * server never received the URL as a field — whether the link appeared in
     * the article depended on the model noticing the text hint, which is
     * nondeterministic per post. This helper recovers the URL so it can be
     * passed as the structured param again, and returns the CTA text without
     * the folded line (restoring the original pre-fold contract).
     *
     * Content v3 bulk projects may also fold "CTA phone: <phone>" and "CTA send to: link|phone|both"
     * lines (multiPostData()); they are taken out the same way, so the text is unchanged.
     *
     * @param string $call_to_action Stored column value (may contain the folded lines).
     * @return array{text: string, url: string, phone: string, mode: string} url and phone are '' when
     *         none was folded; mode is '' unless a v3 project chose phone or both.
     */
    function improveseo_split_cta_field($call_to_action) {
        $call_to_action = (string) $call_to_action;
        $url = '';
        if (preg_match('~^\s*CTA URL:\s*(\S+)\s*$~mi', $call_to_action, $m)) {
            $url = function_exists('improveseo_normalize_cta_url')
                ? improveseo_normalize_cta_url($m[1])
                : $m[1];
            $call_to_action = preg_replace('~^\s*CTA URL:\s*\S+\s*$~mi', '', $call_to_action);
        }
        $phone = '';
        if (preg_match('~^[ \t]*CTA phone:[ \t]*([0-9+()\-. \t]{1,40}?)[ \t]*$~mi', $call_to_action, $m)) {
            $phone = trim($m[1]);
            $call_to_action = preg_replace('~^[ \t]*CTA phone:[^\n]*$~mi', '', $call_to_action);
        }
        $mode = '';
        if (preg_match('~^[ \t]*CTA send to:[ \t]*(link|phone|both)[ \t]*$~mi', $call_to_action, $m)) {
            $mode = strtolower($m[1]);
            $call_to_action = preg_replace('~^[ \t]*CTA send to:[^\n]*$~mi', '', $call_to_action);
        }
        return array('text' => trim($call_to_action), 'url' => $url, 'phone' => $phone, 'mode' => $mode);
    }
}

if (!function_exists('improveseo_bulk_guard_cta_links')) {
    /**
     * Guard the CTA in generated content. Runs in the SHARED build path, so the
     * preview and the published post are always identical.
     *
     * Three outcomes, none of which can ever emit a broken link:
     *   1. Anchor has a usable href            → left exactly as-is.
     *   2. Anchor has an empty/placeholder href → repaired with the task's real
     *      CTA URL when we know it, otherwise UNWRAPPED to its plain text, so no
     *      empty <a>, no href="", no dangling button is ever rendered.
     *   3. No CTA configured                    → nothing is invented; only
     *      already-broken anchors are unwrapped (no false trigger).
     *
     * Also removes a literal "CTA URL: <url>" line if the model echoed the prompt
     * hint into the article body instead of turning it into a link.
     *
     * @param string $html    Built post body.
     * @param string $cta_url The task's intended CTA URL ('' when none).
     * @param int    $task_id Bulk task id, for logging.
     * @return string
     */
    function improveseo_bulk_guard_cta_links($html, $cta_url, $task_id = 0) {
        if ($html === '' || $html === null) {
            return (string) $html;
        }

        // A model that ignored the structured field sometimes prints the raw hint.
        $html = preg_replace('~<p>\s*CTA URL:\s*\S+\s*</p>~i', '', $html);
        $html = preg_replace('~^\s*CTA URL:\s*\S+\s*$~mi', '', $html);

        $cta_url    = (string) $cta_url;
        $has_target = ($cta_url !== '' && filter_var($cta_url, FILTER_VALIDATE_URL) !== false);
        $repaired   = 0;
        $unwrapped  = 0;

        $html = preg_replace_callback(
            '~<a\b([^>]*)>(.*?)</a>~is',
            function ($m) use ($cta_url, $has_target, &$repaired, &$unwrapped) {
                $attrs = $m[1];
                $inner = $m[2];

                $href = '';
                if (preg_match('~\bhref\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $attrs, $h)) {
                    $href = trim($h[2] !== '' ? $h[2] : ($h[3] !== '' ? $h[3] : $h[4]));
                }

                // Placeholders the generator leaves behind when it has no real URL.
                $placeholders = array('', '#', 'cta url', '[cta url]', '[cta_url]', '{{cta_url}}',
                                      '{cta_url}', 'url', 'your-url', 'javascript:void(0)', 'javascript:;');
                $is_broken = in_array(strtolower($href), $placeholders, true);

                if (!$is_broken) {
                    return $m[0]; // Case 1: a real link — leave it untouched.
                }

                if ($has_target) {
                    // Case 2a: we know the intended destination — repair it.
                    $repaired++;
                    $clean = preg_replace('~\shref\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $attrs);
                    return '<a href="' . esc_url($cta_url) . '"' . $clean . '>' . $inner . '</a>';
                }

                // Case 2b: no destination — unwrap to plain text, never a dead link.
                $unwrapped++;
                return $inner;
            },
            $html
        );

        if (($repaired || $unwrapped) && function_exists('my_plugin_log')) {
            my_plugin_log(sprintf(
                'improveseo_bulk_guard_cta_links: task %d | repaired %d empty CTA link(s) with %s | unwrapped %d link(s) with no URL',
                (int) $task_id,
                $repaired,
                $has_target ? $cta_url : 'n/a',
                $unwrapped
            ));
        }

        return $html;
    }
}

if (!function_exists('improveseo_bulk_strip_content_h1')) {
    /**
     * Remove the generated in-content <h1> so the title renders exactly once.
     *
     * The canonical title is ai_title — it becomes post_title on publish (the
     * theme renders it as the page heading) and the preview header renders it
     * the same way. The generator ALSO emits that title as an <h1> at the top
     * of the article body, which double-renders it everywhere. Only the first
     * <h1> is removed, and only when nothing but whitespace / an opening
     * wrapper <div> precedes it, so a deliberate mid-article h1 is untouched.
     */
    function improveseo_bulk_strip_content_h1($html) {
        if (empty($html)) {
            return $html;
        }
        return preg_replace(
            '~^((?:\s*<div\b[^>]*>)*\s*)<h1\b[^>]*>.*?</h1>\s*~is',
            '$1',
            $html,
            1
        );
    }
}

if (!function_exists('improveseo_bulk_build_post_content')) {
    /**
     * THE single renderer for a bulk task's post body.
     *
     * Used by every path that turns a task row into post_content — cron post
     * creation (saveContentInTaskList), the manual Publish action AND the
     * admin "View AI content" preview — so what you preview is byte-for-byte
     * what gets published.
     *
     * @param object $task Row from improveseo_bulktasksdetails.
     * @return array{html: string, image: string} 'html' is the full post body
     *         (hero image + h1-deduped article + shortcode blocks); 'image' is
     *         the decoded hero image URL, '' when absent or invalid.
     */
    function improveseo_bulk_build_post_content($task) {
        $image_html    = '';
        $decoded_image = '';
        if (!empty($task->ai_image)) {
            $decoded_image = base64_decode($task->ai_image);
            if (filter_var($decoded_image, FILTER_VALIDATE_URL)) {
                // margin-bottom was 100px, which left a chasm between the hero
                // image and the opening paragraph in both the preview and the
                // published post. 28px matches the article's own paragraph
                // rhythm. Kept INLINE so preview and published stay identical.
                $image_html = "<img src='" . esc_url($decoded_image) . "' style='width:100%; margin-bottom: 28px;' alt='" . esc_attr($task->ai_title) . "'>";
            } else {
                $decoded_image = '';
            }
        }

        $body = base64_decode($task->ai_content);
        // Must run before any wp_kses_post() the caller applies to the returned
        // 'html': kses strips a <style>/<script> tag but deliberately leaves its
        // text content behind, which is how a stray style block ends up as raw
        // CSS/JS visible as text instead of just disappearing. See
        // improveseo_strip_style_script_tags() in single_and_bulk_AI_post_function.php.
        if (function_exists('improveseo_strip_style_script_tags')) {
            $body = improveseo_strip_style_script_tags($body);
        }
        $body = improveseo_bulk_strip_content_h1($body);

        // Tasks generated before the FAQ fix still carry the whole FAQ merged into a single
        // <p>. Normalising here — in THE single renderer both the preview and the publish path
        // go through — is what keeps those two identical for legacy rows. A no-op for tasks
        // whose content was already normalised at generation.
        if (function_exists('improveseo_normalize_faq_markup')) {
            $body = improveseo_normalize_faq_markup($body);
        }

        // CTA guard — runs here so the preview and the published post can never
        // disagree: a CTA with no usable URL is skipped cleanly instead of
        // rendering an empty <a>/href=""/dangling button.
        $cta = improveseo_split_cta_field(isset($task->call_to_action) ? $task->call_to_action : '');
        $body = improveseo_bulk_guard_cta_links($body, $cta['url'], isset($task->id) ? (int) $task->id : 0);

        $extras = '';
        if (!empty($task->testimonial)) {
            $testimonial_ids = '';
            foreach (explode('||', $task->testimonial) as $tid) {
                if (!empty($tid)) {
                    $testimonial_ids = $tid . ',' . $testimonial_ids;
                }
            }
            $extras .= '<p>[improveseo_testimonial id="' . $testimonial_ids . '"]</p>';
        }
        if (!empty($task->Button_SC)) {
            $extras .= '<p>[improveseo_buttons id="' . $task->Button_SC . '"]</p>';
        }
        if (!empty($task->GoogleMap_SC)) {
            $extras .= '<p>[improveseo_googlemaps id="' . $task->GoogleMap_SC . '"]</p>';
        }
        if (!empty($task->Video_SC)) {
            $extras .= '<p style="width:100%">[improveseo_video id="' . $task->Video_SC . '"]</p>';
        }

        return array(
            'html'  => $image_html . $body . $extras,
            'image' => $decoded_image,
        );
    }
}

// Add helpers to handle parentheses around links/CTAs in bulk content
if (!function_exists('stripParenthesesWrappingContactTokens')) {
    // Strip parentheses that wrap raw URLs or emails in plain text.
    // Examples:
    //  - (https://example.com) => https://example.com
    //  - (www.example.com/path) => www.example.com/path
    //  - (user@example.com) => user@example.com
    function stripParenthesesWrappingContactTokens($content) {
        // URLs wrapped in parentheses
        $content = preg_replace('/\(\s*((?:https?:\/\/|www\.)[^\s)]+)\s*\)/i', '$1', $content);
        // Emails wrapped in parentheses
        $content = preg_replace('/\(\s*([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[A-Za-z]{2,})\s*\)/', '$1', $content);
        return $content;
    }
}

if (!function_exists('stripParenthesesAroundAnchorTags')) {
    // Strip parentheses that directly surround an anchor tag.
    // Example: (<a href="...">link</a>) => <a href="...">link</a>
    function stripParenthesesAroundAnchorTags($content) {
        return preg_replace('/\(\s*(<a\b[^>]*>.*?<\/a>)\s*\)/i', '$1', $content);
    }
}

// Keep parent bulk project's number_of_completed_task in sync with details
if (!function_exists('improveseo_sync_bulk_parent_progress')) {
    function improveseo_sync_bulk_parent_progress($bulktask_id) {
        global $wpdb;
        $bulktask_id = (int) $bulktask_id;
        if ($bulktask_id <= 0) {
            return;
        }
        
        
        
        // Count tasks with status='Done' (content generation completed)
        $done = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(1) FROM {$wpdb->prefix}improveseo_bulktasksdetails WHERE bulktask_id = %d AND status = %s",
                $bulktask_id,
                'Done'
            )
        );
        
        // Get count of canceled tasks (status='Stoped')
        $canceled = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(1) FROM {$wpdb->prefix}improveseo_bulktasksdetails WHERE bulktask_id = %d AND status = %s",
                $bulktask_id,
                'Stoped'
            )
        );
        
        // Tasks that gave up after their attempts (phase 10, BULK6): terminal, counted as failed.
        $failed = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(1) FROM {$wpdb->prefix}improveseo_bulktasksdetails WHERE bulktask_id = %d AND status = %s",
                $bulktask_id,
                'Failed'
            )
        );
        
        // Get total number of tasks for this bulk project
        $total = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(1) FROM {$wpdb->prefix}improveseo_bulktasksdetails WHERE bulktask_id = %d",
                $bulktask_id
            )
        );
        
        // Determine parent project state based on content generation status
        // number_of_completed_task tracks successfully generated content (status='Done')
        $update_data = array(
            'number_of_completed_task' => $done,
            'updated_at' => current_time('mysql'),
        );
        
        // Check if all tasks have reached a terminal status (Done or Canceled)
        if ($total > 0 && ($done + $canceled + $failed) >= $total) {
            // If ALL tasks are canceled, mark project as Cancelled
            if ($canceled === $total) {
                $update_data['state'] = 'Cancelled';
            } else {
                // Otherwise, at least some content was generated - mark as Finished
                $update_data['state'] = 'Finished';
            }

            // Notify admin server — bulk task completed
            // Guard: only send when the state is actually TRANSITIONING to terminal.
            // sync() is called from multiple places (generateBulkAiContent, saveContentInTaskList x2,
            // bulkprojects.php) so without this check the user would get duplicate emails.
            if (function_exists('improveseo_notify_bulk_status')) {
                $parent_row = $wpdb->get_row(
                    $wpdb->prepare(
                        "SELECT name, state FROM {$wpdb->prefix}improveseo_bulktasks WHERE id = %d",
                        $bulktask_id
                    )
                );
                // Only notify if parent is NOT already in a terminal state
                if ($parent_row && !in_array($parent_row->state, array('Finished', 'Cancelled'), true)) {
                    improveseo_notify_bulk_status('task_completed', array(
                        'task_name'       => $parent_row->name ?: 'Bulk Project #' . $bulktask_id,
                        'completed_tasks' => $done,
                        'failed_tasks'    => $canceled + $failed,
                        'project_id'      => $bulktask_id,
                    ));
                }
            }
        }
        
        // Update the parent row with the recalculated count and state
        $wpdb->update(
            $wpdb->prefix . 'improveseo_bulktasks',
            $update_data,
            array('id' => $bulktask_id),
            array('%d', '%s', '%s'),
            array('%d')
        );
    }
}

/**
 * Send notification to the admin server for bulk task events.
 * Returns true on success, false on failure. Errors are logged.
 *
 * @param string $event   'task_created' or 'task_completed'
 * @param array  $payload Associative array merged into the request body.
 * @return bool  Whether the notification was sent successfully.
 */
if (!function_exists('improveseo_notify_bulk_status')) {
    function improveseo_notify_bulk_status($event, $payload = array()) {
        $api_key   = get_option('improveseo_api_key');
        $site_code = get_option('improveseo_site_code');

        if (empty($api_key) || empty($site_code)) {
            my_plugin_log('[BulkNotify] Skipped — api_key or site_code empty');
            return false;
        }

        $admin_server_url = 'https://imporve-seo-admin-server-nzbm.onrender.com';
        $endpoint = $admin_server_url . '/api/v1/bulk-notifications/status';

        $body = array_merge(array('event' => $event), $payload);

        my_plugin_log('[BulkNotify] Sending ' . $event . ' to ' . $endpoint);
        my_plugin_log('[BulkNotify] Body: ' . wp_json_encode($body));

        $response = wp_remote_post($endpoint, array(
            'headers'  => array(
                'x-api-key'     => $api_key,
                'x-site-code'   => $site_code,
                'x-site-domain' => improveseo_connection_domain_header(),
                'Content-Type'  => 'application/json',
            ),
            'body'     => wp_json_encode($body),
            'timeout'  => 15,
            'blocking' => true,
        ));

        if (is_wp_error($response)) {
            my_plugin_log('[BulkNotify] WP_Error: ' . $response->get_error_message());
            return false;
        }

        $code = wp_remote_retrieve_response_code($response);
        $resp_body = wp_remote_retrieve_body($response);
        my_plugin_log('[BulkNotify] Response ' . $code . ': ' . $resp_body);

        return ($code >= 200 && $code < 300);
    }
}

/**
 * Remove orphaned preview projects and their draft posts.
 *
 * A preview is normally cleaned up the moment its popup window closes
 * (preview_delete_ajax). This sweep is the safety net for cases where that
 * never ran — popup blocked, tab crashed, build stalled, etc.
 *
 * Deletion is deliberately constrained so it can NEVER touch real content:
 *   - the project must carry the dedicated state 'Preview'
 *     (real projects are Draft / Published / Updated / Building — never that), and
 *   - it must be older than 30 minutes (an actively-open preview is left alone), and
 *   - a post is only removed when it is simultaneously a draft, flagged with
 *     postmeta _improveseo_preview = '1', AND linked to that preview project.
 * No genuine post or project can satisfy that combination.
 */
function improveseo_sweep_preview_orphans()
{
	global $wpdb;

	$tasks_table = $wpdb->prefix . 'improveseo_tasks';

	// created_at is written with NOW() in AbstractModel::create(), so compare
	// against NOW() here too — consistent regardless of the DB server timezone.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $tasks_table is
	// $wpdb->prefix plus a literal; the query takes no user input.
	$preview_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- fixed query text; the only interpolation is the table name, which cannot be bound
		"SELECT id FROM {$tasks_table}
		 WHERE state = 'Preview'
		   AND created_at < (NOW() - INTERVAL 30 MINUTE)"
	);
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	if (empty($preview_ids)) {
		return;
	}

	$removed_posts = 0;

	foreach ($preview_ids as $preview_id) {
		$post_ids = $wpdb->get_col($wpdb->prepare(
			"SELECT p.ID
			 FROM {$wpdb->posts} p
			 INNER JOIN {$wpdb->postmeta} link ON link.post_id = p.ID
				 AND link.meta_key = 'improveseo_project_id' AND link.meta_value = %s
			 INNER JOIN {$wpdb->postmeta} flag ON flag.post_id = p.ID
				 AND flag.meta_key = '_improveseo_preview' AND flag.meta_value = '1'
			 WHERE p.post_status = 'draft'",
			$preview_id
		));

		foreach ($post_ids as $post_id) {
			// force delete: skip trash and clear the post's meta too.
			wp_delete_post($post_id, true);
			$removed_posts++;
		}

		// Only ever delete the row if it is still a Preview project.
		$wpdb->delete($tasks_table, array('id' => $preview_id, 'state' => 'Preview'));
	}

	my_plugin_log(sprintf(
		'IMPROVESEO PREVIEW SWEEP: removed %d orphaned preview project(s) and %d draft post(s).',
		count($preview_ids),
		$removed_posts
	));
}

function CronjobRequest()

{

	my_plugin_log("=== CRON JOB STARTED ===");
	my_plugin_log("cron calling working...");

	global $wpdb;

	my_plugin_log("Calling generateBulkAiContent()...");

	$returndata = generateBulkAiContent();
	
	my_plugin_log("generateBulkAiContent() returned: " . json_encode($returndata));

	// $wpdb->insert($wpdb->prefix . "improveseo_cron_job_status", array(

	// 	'time' => date("Y-m-d H:i:s"),

	// 	'input' => '',

	// 	'content_data' => json_encode($returndata),

	// 	'status' => 1

	// ));
	
	my_plugin_log("Calling saveContentInTaskList()...");

	$publishContent = saveContentInTaskList();
	
	my_plugin_log("saveContentInTaskList() returned: " . json_encode($publishContent));

	// Generate Content



	//$lastid = $wpdb->insert_id;

	//error_log('This is a log message : '.current_time('mysql'));
	
	// Safety-net cleanup for previews whose popup-close handler never fired.
	improveseo_sweep_preview_orphans();

	my_plugin_log("=== CRON JOB COMPLETED ===");

}

function generateBulkAiContent($id = '', $regenerate = '')

{

	global $wpdb;

	if ($id != '') {

		$sql = $wpdb->prepare(
			"SELECT * FROM `" . $wpdb->prefix . "improveseo_bulktasksdetails` WHERE `id` = %d",
			$id
		);
		my_plugin_log('generateBulkAiContent: Querying specific task ID: ' . $id);

	} else {

		// B-7: after a server outage the whole queue waits (growing pause) instead of burning attempts.
		if ( function_exists( 'improveseo_bulk_paused' ) && improveseo_bulk_paused() ) {
			my_plugin_log('generateBulkAiContent: queue paused after a server outage — skipping this tick');
			return true;
		}
		improveseo_ensure_bulk_v3_columns();
		// B-7: a Pending task whose retry time has come, or a Processing task whose lease ran out (its
		// run died). The lease (30 min) outlasts the longest v3 task; the old 10-minute "stuck" rule
		// re-claimed v3 tasks that were still running.
		$sql = $wpdb->prepare(
			"SELECT * FROM `" . $wpdb->prefix . "improveseo_bulktasksdetails`
				WHERE (`status`='Pending' AND (`next_attempt_at` IS NULL OR `next_attempt_at` <= %s))
				   OR (`status`='Processing' AND COALESCE(`lease_until`, DATE_ADD(`updated_at`, INTERVAL 30 MINUTE)) < NOW())
				ORDER BY `id` ASC LIMIT 1",
			gmdate( 'Y-m-d H:i:s' )
		);
		my_plugin_log('generateBulkAiContent: Querying next pending task (including tasks whose lease ran out)');

	}



	$tasks = $wpdb->get_results($sql); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- the query in this variable is prepared where it is built, above

	if (empty($tasks)) {
		my_plugin_log('generateBulkAiContent: No tasks found to process');
		return true;
	}

	my_plugin_log('generateBulkAiContent: Found ' . count($tasks) . ' task(s) to process');



	//seed_option1

	foreach ($tasks as $key => $value) {

		$id = $value->id;
		my_plugin_log('generateBulkAiContent: Processing task ID: ' . $id . ' | Keyword: "' . $value->keyword_name . '" | Bulk Task: ' . $value->bulktask_id);

		// ✅ STEP 1: Lock the task by setting status to 'Processing'
		// This prevents another cron from processing the same task
		if (empty($regenerate)) {
			my_plugin_log('generateBulkAiContent: Attempting to lock task ID ' . $id);
			
			// B-7: claim with a lease token. A task re-claimed after its lease ran out (the run died)
			// counts an attempt, so a task that crashes PHP cannot be retried forever. attempts is
			// assigned before status: MySQL applies SET assignments left to right.
			$iseo_lease = wp_generate_password( 32, false, false );
			$rows_affected = $wpdb->query(
				$wpdb->prepare(
					"UPDATE `{$wpdb->prefix}improveseo_bulktasksdetails`
					 SET attempts = attempts + IF(status = 'Processing', 1, 0), status = %s, updated_at = NOW(),
					     lease_token = %s, lease_until = DATE_ADD(NOW(), INTERVAL %d MINUTE)
					 WHERE id = %d AND ((status = %s AND (next_attempt_at IS NULL OR next_attempt_at <= %s))
					     OR (status = %s AND COALESCE(lease_until, DATE_ADD(updated_at, INTERVAL 30 MINUTE)) < NOW()))",
					'Processing',
					$iseo_lease,
					IMPROVESEO_BULK_LEASE_MINUTES,
					$id,
					'Pending',
					gmdate( 'Y-m-d H:i:s' ),
					'Processing'
				)
			);
			
			if ($rows_affected === 0) {
				my_plugin_log('generateBulkAiContent: Task ID ' . $id . ' already locked by another process or not in Pending/stuck state. Skipping.');
				return false;
			}
			
			my_plugin_log('generateBulkAiContent: Successfully locked task ID ' . $id . ' - status set to Processing');
			$value->lease_token = $iseo_lease;
			$value->attempts    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT attempts FROM `{$wpdb->prefix}improveseo_bulktasksdetails` WHERE id = %d", $id ) );
			if ( $value->attempts >= IMPROVESEO_BULK_MAX_ATTEMPTS ) {
				// Its earlier runs died without an answer as many times as a task may fail.
				improveseo_bulk_task_failed( $value, __( 'This post stopped responding during generation too many times.', 'improveseo' ), array(), true );
				return false;
			}
		} else {
			// Even in regeneration mode, we need locking to prevent duplicate processing
			my_plugin_log('generateBulkAiContent: Regeneration mode - attempting to lock task');
			$rows_affected = $wpdb->query(
				$wpdb->prepare(
					"UPDATE `{$wpdb->prefix}improveseo_bulktasksdetails`
					 SET status = %s, updated_at = NOW(), lease_token = %s, lease_until = DATE_ADD(NOW(), INTERVAL %d MINUTE)
					 WHERE id = %d AND status != %s",
					'Processing',
					( $iseo_lease = wp_generate_password( 32, false, false ) ),
					IMPROVESEO_BULK_LEASE_MINUTES,
					$id,
					'Processing'
				)
			);
			$value->lease_token = $iseo_lease;
			
			if ($rows_affected === 0) {
				my_plugin_log('generateBulkAiContent: Task ID ' . $id . ' already being regenerated by another process. Skipping.');
				return false;
			}
			
			my_plugin_log('generateBulkAiContent: Successfully locked task ID ' . $id . ' for regeneration');
		}

		// ✅ STEP 2: Check if parent bulk task is stopped
		if (isset($value->bulktask_id)) {
			$parent_task = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT state FROM {$wpdb->prefix}improveseo_bulktasks WHERE id = %d",
					$value->bulktask_id
				)
			);
			
			// Check if parent is stopped or inactive
			// Valid active states: 'Processing', 'Finished', 'Unpublished' (initial state)
			// Invalid states: 'Stopped', 'Draft', or any other unknown state
			if ($parent_task && !in_array($parent_task->state, array('Processing', 'Finished', 'Unpublished'))) {
				my_plugin_log('generateBulkAiContent: Parent bulk task ' . $value->bulktask_id . ' is in inactive state: ' . $parent_task->state . '. Marking task ID ' . $id . ' as Stoped.');
				
				// Mark task as canceled
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE `{$wpdb->prefix}improveseo_bulktasksdetails`
						 SET status = %s WHERE id = %d",
						'Stoped',
						$id
					)
				);
				
				echo '<h3>Bulk project is not active.</h3>';
				return false;
			}
			
			// If parent is still 'Unpublished', update it to 'Processing' since we're starting work
			// Use atomic update with WHERE clause to prevent race condition
			if ($parent_task && $parent_task->state == 'Unpublished') {
				my_plugin_log('generateBulkAiContent: Parent bulk task ' . $value->bulktask_id . ' is Unpublished. Attempting atomic update to Processing.');
				$parent_rows = $wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->prefix}improveseo_bulktasks 
						 SET state = %s 
						 WHERE id = %d AND state = %s",
						'Processing',
						$value->bulktask_id,
						'Unpublished'
					)
				);
				
				if ($parent_rows > 0) {
					my_plugin_log('generateBulkAiContent: Parent bulk task ' . $value->bulktask_id . ' updated to Processing');
				} else {
					my_plugin_log('generateBulkAiContent: Parent bulk task ' . $value->bulktask_id . ' already updated by another process');
				}
			}
			
			my_plugin_log('generateBulkAiContent: Parent bulk task ' . $value->bulktask_id . ' state: ' . ($parent_task ? $parent_task->state : 'NOT FOUND'));
		}

		// ── Phase 10 (docs/CONTENT_V3_PROGRESS.md): title → content → image, each reused when an
		// earlier attempt already produced it, so a failure never re-buys paid work (BULK5); every
		// failure counts an attempt and ends in Failed after IMPROVESEO_BULK_MAX_ATTEMPTS instead
		// of Pending forever (BULK6); an error text can never be saved as the article (BULK7).
		improveseo_ensure_bulk_v3_columns();
		$iseo_use_v3 = function_exists( 'improveseo_content_v3_active' ) && improveseo_content_v3_active();
		if ( ! $iseo_use_v3 && function_exists( 'improveseo_bulk_log_v3_keyword_data' ) ) {
			improveseo_bulk_log_v3_keyword_data( $value );
		}

		// A regeneration clears these columns first (re_generate_post), so it always starts fresh.
		$iseo_prev_title   = trim( (string) $value->ai_title );
		$iseo_prev_content = ! empty( $value->ai_content ) ? (string) base64_decode( $value->ai_content ) : '';
		if ( '' !== $iseo_prev_content && improveseo_bulk_content_is_error( $iseo_prev_content ) ) {
			$iseo_prev_content = '';
		}
		$iseo_prev_image = ( $value->aiImage == 'AI_image_one' ) ? (string) $value->ai_image : '';

		// ✅ STEP 3: Title
		$getAudienceData = '';
		if ( '' !== $iseo_prev_title ) {
			$ai_title = $iseo_prev_title;
			my_plugin_log('generateBulkAiContent: Reusing the title from an earlier attempt for task ' . $id);
		} elseif ( $iseo_use_v3 ) {
			$iseo_title_error = '';
			$ai_title = improveseo_bulk_v3_title( $value, $iseo_title_error );
			if ( '' === $ai_title ) {
				improveseo_bulk_v3_failure( $value, $iseo_title_error !== '' ? $iseo_title_error : 'No title was generated.' );
				return false;
			}
		} else {
			$getAudienceData = getAudienceData($value->keyword_name);

			if ($value->select_exisiting_options == 'seed_option1') {
				$ai_title = $value->keyword_name;
			} else if ($value->select_exisiting_options == 'seed_option2') {
				$ai_title = bulkAiTitle($getAudienceData, 'normal', $value->keyword_name, $value->tone_of_voice);
			} else if ($value->select_exisiting_options == 'seed_option3') {
				$ai_title = bulkAiTitle($getAudienceData, 'question', $value->keyword_name, $value->tone_of_voice);
			} else {
				// Unknown option — fall back to keyword so title is never empty
				my_plugin_log('generateBulkAiContent: Unknown select_exisiting_options value "' . $value->select_exisiting_options . '" for task ' . $id . ' — using keyword as title fallback');
				$ai_title = $value->keyword_name;
			}
		}

		$ai_title = str_replace('"', '', $ai_title);
		$ai_title = trim($ai_title, '"');

		// Single choke point for title cleanup: every branch above (including the
		// keyword-as-title ones and every re-generation, which re-enters here)
		// passes through this, so a leading "Title:" label can never reach
		// ai_title / post_title / the permalink.
		$ai_title = improveseo_normalize_generated_title($ai_title);

		// Final safety net: if title is still empty after all attempts, use keyword directly
		if (empty($ai_title)) {
			my_plugin_log('generateBulkAiContent: Title still empty after generation for task ' . $id . ' — forcing keyword as title');
			$ai_title = $value->keyword_name;
		}

		my_plugin_log('generateBulkAiContent: Generated title for task ' . $id . ': "' . $ai_title . '"');
		// M4: a fresh v3 title is saved at once, so a retry after an outage keeps it and a replayed
		// article always matches its title.
		if ( $iseo_use_v3 && '' === $iseo_prev_title ) {
			$wpdb->update( $wpdb->prefix . 'improveseo_bulktasksdetails', array( 'ai_title' => $ai_title ), improveseo_bulk_owner_where( $value ) );
		}
		if ( ! improveseo_bulk_heartbeat( $value ) ) {
			my_plugin_log('generateBulkAiContent: task ' . $id . ' was taken over by another run (lease lost) — stopping');
			return false;
		}

	// ----- v2 fields (one niche for the whole batch, derived from the business setup) -----
	$iseo_bt = strtolower((string) get_option('improveseo_business_type', ''));
	$iseo_niche = 'general_blog';
	foreach (array('hvac','plumbing','electrical','roofing','landscaping','dental','medical','restaurant','fitness','beauty','mortgage','realestate','ecommerce') as $iseo_nk) {
		if ($iseo_bt && strpos($iseo_bt, $iseo_nk) !== false) { $iseo_niche = $iseo_nk; break; }
	}
	$iseo_niche_data = array();
	if (!empty($value->details_to_include)) { $iseo_niche_data['details'] = $value->details_to_include; }
	if (!empty($value->tone_of_voice))      { $iseo_niche_data['preferred_tone'] = $value->tone_of_voice; }
	$iseo_brand_profile = array();
	$iseo_bp_city    = get_option('improveseo_business_city', '');
	$iseo_bp_service = get_option('improveseo_business_service', '');
	if ($iseo_bp_city)    { $iseo_brand_profile['location'] = array('city' => $iseo_bp_city); }
	if ($iseo_bp_service) { $iseo_brand_profile['services'] = array($iseo_bp_service); }

	// ✅ STEP 4: Generate AI Content — before the image, so an image failure can never discard
	// (and re-buy) a finished article.
	$iseo_v3_review = null;
	if ( '' !== $iseo_prev_content ) {
		$AI_Content       = $iseo_prev_content;
		$meta_title       = (string) $value->meta_title;
		$meta_description = (string) $value->meta_description;
		if ( ! empty( $value->v3_review ) ) {
			$iseo_v3_review = json_decode( (string) $value->v3_review, true );
		}
		my_plugin_log('generateBulkAiContent: Reusing the article from an earlier attempt for task ' . $id);
	} else {
		my_plugin_log('generateBulkAiContent: Starting content generation for task ' . $id . ' | Words: ' . $value->nos_of_words . ' | Language: ' . $value->content_lang . ' | Pipeline: ' . ( $iseo_use_v3 ? 'v3' : 'v2' ));

		$keyword_selection = '';

		// The CTA URL is stored folded into call_to_action ("CTA URL: <url>" line) so no
		// schema change was needed — but it must still reach the generator as the STRUCTURED
		// cta_url field. Passing '' here left the URL visible only as prose inside
		// call_to_action, so whether the model turned it into a real link varied per post
		// (siblings in one project could differ). Split it back out and send both.
		$iseo_cta = improveseo_split_cta_field($value->call_to_action);
		if ($iseo_cta['url'] === '' && !empty($value->call_to_action)) {
			my_plugin_log('generateBulkAiContent: Task ' . $id . ' has a CTA text but no CTA URL — article will be generated without a link');
		}

		if ( $iseo_use_v3 ) {
			$generation_result = improveseo_bulk_v3_article( $value, $ai_title );
			if ( isset( $generation_result['v3'] ) && is_array( $generation_result['v3'] ) ) {
				$iseo_v3_review = improveseo_bulk_v3_review( $generation_result['v3'] );
			}
			// M4: the article belongs to the title the server wrote it for.
			if ( ! empty( $generation_result['title'] ) && $generation_result['title'] !== $ai_title ) {
				my_plugin_log('generateBulkAiContent: task ' . $id . ' uses the title its article was written for: "' . $generation_result['title'] . '"');
				$ai_title = improveseo_normalize_generated_title( $generation_result['title'] );
			}
		} else {
			// v2 is called exactly as before Content v3 (no target_key, so v2 bulk billing is unchanged).
			$generation_result = createAIpost2bulk($value->keyword_name, $keyword_selection, $value->select_exisiting_options, $value->nos_of_words, $value->content_lang, $shortcode = '', $is_single_keyword = '', $value->tone_of_voice, function_exists( 'improveseo_v2_point_of_view' ) ? improveseo_v2_point_of_view( $value->point_of_view ) : $value->point_of_view, $ai_title, $iseo_cta['text'], $value->details_to_include, '', $iseo_niche, $iseo_niche_data, $iseo_brand_profile, $iseo_cta['url']);
		}

		// Extract content from the result array
		$AI_Content = $generation_result['content'];
		$meta_title = $generation_result['meta_title'];
		$meta_description = $generation_result['meta_description'];

		my_plugin_log('generateBulkAiContent: Content generation result for task ' . $id . ' | Content length: ' . strlen($AI_Content) . ' characters | Meta title: ' . $meta_title);
	}

	// ✅ STEP 5: Validate content (BULK7). Every generator error starts "Error:", whatever its
	// length; the old under-100-characters test let a longer one (a 402 message) through to be
	// saved Done and published as the post body.
	if ( improveseo_bulk_content_is_error( $AI_Content ) ) {
		my_plugin_log('generateBulkAiContent: ERROR - generator returned an error for task ' . $id . ': ' . substr(wp_strip_all_tags((string) $AI_Content), 0, 160));
		// Retrying cannot help without credits or a working connection: fail now.
		$iseo_final = false !== strpos( (string) $AI_Content, 'status: 402' )
			|| false !== strpos( (string) $AI_Content, 'ISEO_NOT_CONNECTED' )
			|| false !== strpos( (string) $AI_Content, 'Missing API credentials' );
		if ( $iseo_use_v3 ) {
			improveseo_bulk_v3_failure( $value, improveseo_bulk_error_reason( $AI_Content ), array( 'ai_title' => $ai_title ), $iseo_final );
		} elseif ( ( false !== strpos( (string) $AI_Content, 'Failed to connect to content generation server' ) || preg_match( '/error status: 50[234]\b/', (string) $AI_Content ) ) && improveseo_bulk_outage_budget_left( $value ) ) {
			// B-7 / H1: the v2 generator could not reach the server (or a gateway error): pause, don't
			// count, up to the per-task cap; any other error is a counted attempt.
			improveseo_bulk_task_outage( $value, __( 'The ImproveSEO server could not be reached; this post will be retried automatically.', 'improveseo' ) );
		} else {
			improveseo_bulk_task_failed( $value, improveseo_bulk_error_reason( $AI_Content ), array( 'ai_title' => $ai_title ), $iseo_final );
		}
		return false;
	}

	// B-7: the paid article is saved to the task before the image call, so a crash there cannot lose
	// it (the next run reuses it); the request id is released (the article is safe now).
	if ( '' === $iseo_prev_content ) {
		$iseo_saved = array(
			'ai_title'         => $ai_title,
			'ai_content'       => base64_encode( $AI_Content ),
			'meta_title'       => (string) $meta_title,
			'meta_description' => (string) $meta_description,
			'v3_request_id'    => null,
		);
		if ( $iseo_v3_review ) {
			$iseo_saved['v3_review'] = wp_json_encode( $iseo_v3_review );
		}
		$wpdb->update( $wpdb->prefix . 'improveseo_bulktasksdetails', $iseo_saved, improveseo_bulk_owner_where( $value ) );
		improveseo_bulk_unpause();
	}
	if ( ! improveseo_bulk_heartbeat( $value ) ) {
		my_plugin_log('generateBulkAiContent: task ' . $id . ' was taken over by another run (lease lost) — stopping before the image');
		return false;
	}

	// ✅ STEP 6: Image (BULK5: after the content; a failed image keeps the article and retries the
	// image only; out of attempts, the post is saved without a cover image rather than lost).
	$iseo_note = '';
	if ($value->aiImage == 'AI_image_one') {
		if ( '' !== $iseo_prev_image ) {
			$imageURL = $iseo_prev_image;
			my_plugin_log('generateBulkAiContent: Reusing the image from an earlier attempt for task ' . $id);
		} else {
			if ( '' === $getAudienceData ) {
				$getAudienceData = getAudienceData($value->keyword_name);
			}
			my_plugin_log('generateBulkAiContent: Starting image generation for task ' . $id);
			$imageURL = generateBulkAiImage($ai_title, $getAudienceData, $iseo_niche);
			if ($imageURL === false || $imageURL === 'ISEO_NOT_CONNECTED' || $imageURL === '') {
				$iseo_attempt_no = ( isset( $value->attempts ) ? (int) $value->attempts : 0 ) + 1;
				$iseo_keep = array(
					'ai_title'         => $ai_title,
					'ai_content'       => base64_encode($AI_Content),
					'meta_title'       => (string) $meta_title,
					'meta_description' => (string) $meta_description,
				);
				if ( $iseo_v3_review ) {
					$iseo_keep['v3_review'] = wp_json_encode( $iseo_v3_review );
				}
				if ( $iseo_attempt_no < IMPROVESEO_BULK_MAX_ATTEMPTS ) {
					improveseo_bulk_task_failed( $value, $imageURL === 'ISEO_NOT_CONNECTED' ? 'This site is not connected to ImproveSEO; the cover image will be retried.' : 'The cover image could not be generated; it will be retried.', $iseo_keep );
					return false;
				}
				my_plugin_log('generateBulkAiContent: Image failed ' . $iseo_attempt_no . ' times for task ' . $id . ' — saving the post without a cover image');
				$imageURL  = '';
				$iseo_note = 'The cover image could not be generated, so the post was saved without one.';
			} else {
				my_plugin_log('generateBulkAiContent: Image generated successfully for task ' . $id . ' | URL: ' . substr($imageURL, 0, 100) . '...');
				$imageURL = base64_encode($imageURL);
			}
		}
	} else {
		$imageURL = $value->ai_image;
		my_plugin_log('generateBulkAiContent: Using existing image for task ' . $id);
	}

	my_plugin_log('generateBulkAiContent: Content validation passed for task ' . $id);

		$data_array = array('ai_title' => $ai_title, 'imageURL' => $imageURL, 'AI_Content' => $AI_Content);

		$AI_Content = base64_encode($AI_Content);

        // ✅ STEP 6: FINAL PRE-PERSISTENCE VALIDATION
		// CRITICAL: Assert that NO mandatory fields are NULL before database write
		// This is our last line of defense against data corruption
		if (empty($ai_title) || $ai_title === null) {
			my_plugin_log('generateBulkAiContent: FATAL - ai_title is NULL at persistence point for task ' . $id . '. This should NEVER happen. Aborting.');
			return false;
		}
		
		if ($imageURL === null) {
			my_plugin_log('generateBulkAiContent: FATAL - ai_image is NULL at persistence point for task ' . $id . '. This should NEVER happen. Aborting.');
			return false;
		}
		
		if (empty($AI_Content)) {
			my_plugin_log('generateBulkAiContent: FATAL - ai_content is NULL/empty at persistence point for task ' . $id . '. This should NEVER happen. Aborting.');
			return false;
		}
		
		// Log exactly what we're about to save
		my_plugin_log('generateBulkAiContent: Pre-persistence check passed | ai_title: "' . substr($ai_title, 0, 50) . '" | ai_image length: ' . strlen($imageURL) . ' | ai_content length: ' . strlen($AI_Content) . ' bytes');

        // ✅ STEP 7: Persist content as Done + AI payload
		// DO NOT modify state - it represents user's original publishing intent
		// Only update status to 'Done' when content is ready
		my_plugin_log('generateBulkAiContent: Saving generated content for task ' . $id . ' | Setting status to Done');

		// Self-heal: make sure the meta columns exist before writing to them, in
		// case the dbDelta migration didn't add them on this install.
		improveseo_ensure_bulk_meta_columns();

		// G3/B-7: one write — Done, the article, the review note and (for review drafts) the draft flag
		// together, so a post can never be published between two writes; only by the run that holds
		// the lease, which it releases.
		$iseo_extra = array( 'last_error' => '' !== $iseo_note ? $iseo_note : null );
		if ( is_array( $iseo_v3_review ) ) {
			$iseo_extra['v3_review'] = wp_json_encode( $iseo_v3_review );
			if ( ! empty( $iseo_v3_review['draft_reason'] ) ) {
				$iseo_extra['schedule_posts'] = 'draft_posts';
				my_plugin_log('generateBulkAiContent: v3 task ' . $id . ' will be saved as a draft for review (' . $iseo_v3_review['draft_reason'] . ')');
			}
		}
		$update_result = $wpdb->update(
			$wpdb->prefix . 'improveseo_bulktasksdetails',
			array_merge(
				array(
					'status'           => 'Done',
					'ai_title'         => $ai_title,
					'ai_content'       => $AI_Content,
					'ai_image'         => $imageURL,
					'meta_title'       => $meta_title,
					'meta_description' => $meta_description,
					'lease_token'      => null,
					'lease_until'      => null,
					'next_attempt_at'  => null,
					'v3_request_id'    => null,
				),
				$iseo_extra
			),
			improveseo_bulk_owner_where( $value )
		);
		if ( 0 === $update_result && ! empty( $value->lease_token ) ) {
			my_plugin_log('generateBulkAiContent: task ' . $id . ' was taken over by another run (lease lost) — not saving over it');
			return false;
		}
		improveseo_bulk_unpause();
		if ( function_exists( 'improveseo_bulk_outage_forget' ) ) {
			improveseo_bulk_outage_forget( $value );
		}
		
		// ✅ CRITICAL: Verify the update succeeded
		if ($update_result === false) {
			my_plugin_log('generateBulkAiContent: FATAL - Database UPDATE failed for task ' . $id . ' | MySQL Error: ' . $wpdb->last_error);
			return false;
		}
		
		if ($update_result === 0) {
			my_plugin_log('generateBulkAiContent: WARNING - UPDATE affected 0 rows for task ' . $id . '. Task may not exist or values unchanged.');
		}
		
		// ✅ CRITICAL: Verify the data was actually written to database
		$verification = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT ai_title, ai_image, ai_content FROM `{$wpdb->prefix}improveseo_bulktasksdetails` WHERE id = %d",
				$id
			)
		);
		
		if (!$verification) {
			my_plugin_log('generateBulkAiContent: FATAL - Cannot verify saved data for task ' . $id . '. Record not found after UPDATE.');
			return false;
		}
		
		// Assert mandatory fields are NOT NULL in database
		if ($verification->ai_title === null || $verification->ai_title === '') {
			my_plugin_log('generateBulkAiContent: FATAL - ai_title is NULL in database after UPDATE for task ' . $id . '. DATA CORRUPTION DETECTED!');
			return false;
		}
		
		if ($verification->ai_image === null) {
			my_plugin_log('generateBulkAiContent: FATAL - ai_image is NULL in database after UPDATE for task ' . $id . '. DATA CORRUPTION DETECTED!');
			return false;
		}
		
		if ($verification->ai_content === null || $verification->ai_content === '') {
			my_plugin_log('generateBulkAiContent: FATAL - ai_content is NULL in database after UPDATE for task ' . $id . '. DATA CORRUPTION DETECTED!');
			return false;
		}
		
		my_plugin_log('generateBulkAiContent: ✅ Database verification passed | ai_title: "' . substr($verification->ai_title, 0, 50) . '" | ai_image: ' . strlen($verification->ai_image) . ' bytes | ai_content: ' . strlen($verification->ai_content) . ' bytes');

		// Phase 10: clear the failure note (or keep the image note), and for v3 record the proof
		// level / generation id and save Regulated-business and still-failing posts as drafts
		// for review (G3, U3).
		// (The review note and the draft flag were written with Done, above.)

		my_plugin_log('generateBulkAiContent: ✅ SUCCESS - Content generation complete for task ID: ' . $id . ' | Status: Done | State: ' . $value->state);

		// Sync parent bulk project after changing child status
		if (isset($value->bulktask_id)) {
			my_plugin_log('generateBulkAiContent: Syncing parent bulk task progress for bulktask_id: ' . $value->bulktask_id);
			improveseo_sync_bulk_parent_progress((int) $value->bulktask_id);
		}

		// If regenerating and post already exists and is published, update the WordPress post content
		if (!empty($regenerate) && !empty($value->post_id)) {
			$post = get_post($value->post_id);
			if ($post && $post->post_status == 'publish') {
				my_plugin_log('generateBulkAiContent: Regeneration mode - updating existing WordPress post ID: ' . $value->post_id);
				
				$post_update = array(
					'ID' => $value->post_id,
					'post_title' => $ai_title,
					'post_content' => base64_decode($AI_Content),
				);
				wp_update_post($post_update);

				// Refresh the SEO meta too so the regenerated post's title/description
				// stay in sync with the new content (improveseo_custom_* + active SEO plugin).
				improveseo_write_seo_meta($value->post_id, $meta_title, $meta_description);
				if ( function_exists( 'improveseo_save_keyword_meta' ) ) {
					improveseo_save_keyword_meta( $value->post_id, $value->keyword_name, improveseo_bulk_task_keyword_data( $value ) );
				}

				my_plugin_log('generateBulkAiContent: WordPress post updated successfully');
			}
		}
	}

	//$wpdb->query ( "UPDATE `".$wpdb->prefix."improveseo_bulktasksdetails` SET status='Done',`ai_title`=".$ai_title.",`ai_content`='".$AI_Content."',`ai_image`='".$imageURL."', WHERE id=".$id ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- fixed query text; the only interpolation is the table name, which cannot be bound





	//update_option("work_dex_schedule",time());





	return $data_array;

}

function saveContentInTaskList()

{



	global $wpdb;

	my_plugin_log('saveContentInTaskList: === FUNCTION START ===');

	// published_on must hold a full datetime — widen the legacy varchar(12)
	// column before any publish transition writes to it (option-guarded, cheap).
	improveseo_ensure_bulk_published_on_column();

	// ========================================
	// PART 1: PUBLISH SCHEDULED DRAFTS
	// ========================================
	// This runs FIRST and independently - publishes existing drafts whose date has arrived
	
	$today = gmdate('Y-m-d');
	
	my_plugin_log('saveContentInTaskList: === SCHEDULED POST PUBLISHER START ===');
	my_plugin_log('saveContentInTaskList: Looking for scheduled posts to publish | Today: ' . $today);
	
	$sql_scheduled = $wpdb->prepare(
		"SELECT d.* FROM `{$wpdb->prefix}improveseo_bulktasksdetails` d
		 INNER JOIN `{$wpdb->prefix}improveseo_bulktasks` p ON d.bulktask_id = p.id
		 WHERE d.published_on IS NOT NULL
		 AND d.published_on <= %s 
		 AND d.post_id IS NOT NULL 
		 AND d.state = 'Scheduled'
		 AND d.status = 'Done'
		 AND p.state IN ('Processing', 'Finished', 'Unpublished')
		 ORDER BY d.id ASC",
		$today
	);

	$scheduledPosts = $wpdb->get_results($sql_scheduled); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- the query in this variable is prepared where it is built, above

	my_plugin_log('saveContentInTaskList: Found ' . count($scheduledPosts) . ' scheduled posts to publish');

	if (!empty($scheduledPosts)) {
		foreach ($scheduledPosts as $task) {

			// Verify the WordPress post actually exists before trying to publish
			$wp_post = get_post($task->post_id);
			
			if (!$wp_post) {
				my_plugin_log('saveContentInTaskList: ❌ WordPress post not found | Task ID: ' . $task->id . ' | Post ID: ' . $task->post_id . ' | Skipping');
				continue;
			}
			
			// Only publish if post is currently a draft
			if ($wp_post->post_status !== 'draft') {
				my_plugin_log('saveContentInTaskList: ⚠️ Post not in draft status | Task ID: ' . $task->id . ' | Post ID: ' . $task->post_id . ' | Current status: ' . $wp_post->post_status . ' | Skipping');
				continue;
			}

			my_plugin_log('saveContentInTaskList: 📅 Publishing scheduled post | Task ID: ' . $task->id . ' | Post ID: ' . $task->post_id . ' | Keyword: ' . $task->keyword_name . ' | Scheduled: ' . $task->published_on);

			// Change post status from draft to publish
			$post_data = array(
				'ID' => $task->post_id,
				'post_status' => 'publish'
			);

			$update_result = wp_update_post($post_data, true);
			
			if (is_wp_error($update_result)) {
				my_plugin_log('saveContentInTaskList: ❌ Failed to publish post | Task ID: ' . $task->id . ' | Post ID: ' . $task->post_id . ' | Error: ' . $update_result->get_error_message());
				continue;
			}
			
			my_plugin_log('saveContentInTaskList: ✅ Post published successfully | Post ID: ' . $task->post_id . ' | Task ID: ' . $task->id);

			// ── Featured image (bulk, scheduled publish) ────────────────────
			// Posts created while the toggles were off (or edited as drafts) may
			// reach publication without a thumbnail — attach it here so every
			// publish transition honours the toggle state.
			try {
				if (
					improveseo_featured_images_enabled_for( 'bulk' ) &&
					! has_post_thumbnail( $task->post_id ) &&
					! empty( $task->ai_image )
				) {
					improveseo_set_featured_image_from_url( $task->post_id, base64_decode( $task->ai_image ), $task->ai_title );
				}
			} catch ( \Throwable $e ) {
				error_log( 'improveseo featured-image (bulk scheduled publish) failed: ' . $e->getMessage() );
			}
			// ────────────────────────────────────────────────────────────────

			// Add keyword as tag
			if (!empty($task->keyword_name)) {
				$tags = array($task->keyword_name);
				wp_set_post_tags($task->post_id, $tags);
				my_plugin_log('saveContentInTaskList: 🏷️ Added keyword tag | Post ID: ' . $task->post_id . ' | Tag: ' . $task->keyword_name);
			}

			// Update task state to Published
			my_plugin_log('saveContentInTaskList: Preparing to UPDATE database | Task ID: ' . $task->id . ' | Setting state=Published, is_published_by_plugin=1');
			
			// Overwrite the planned (date-only) published_on with the ACTUAL
			// publish moment, in the site's timezone, so the list shows a real time.
			$update_rows = $wpdb->query(
				$wpdb->prepare(
					"UPDATE `{$wpdb->prefix}improveseo_bulktasksdetails`
					 SET `state` = %s, `published_on` = %s, `updated_at` = NOW()
					 WHERE id = %d",
					'Published',
					current_time('mysql'),
					$task->id
				)
			);
			
			// Log MySQL error if any
			if ($wpdb->last_error) {
				my_plugin_log('saveContentInTaskList: ❌ MySQL ERROR during UPDATE | Task ID: ' . $task->id . ' | Error: ' . $wpdb->last_error);
			}
			
			if ($update_rows === false) {
				my_plugin_log('saveContentInTaskList: ❌ Database UPDATE returned FALSE | Task ID: ' . $task->id);
			} elseif ($update_rows === 0) {
				my_plugin_log('saveContentInTaskList: ⚠️ UPDATE affected 0 rows | Task ID: ' . $task->id);
				
				// Verify the task still exists and check its current state
				$verification = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT id, state, is_published_by_plugin FROM `{$wpdb->prefix}improveseo_bulktasksdetails` WHERE id = %d",
						$task->id
					)
				);
				
				if ($verification) {
					my_plugin_log('saveContentInTaskList: Task exists | Current state: ' . $verification->state . ' | is_published_by_plugin: ' . $verification->is_published_by_plugin);
				} else {
					my_plugin_log('saveContentInTaskList: ❌ Task ID ' . $task->id . ' not found in database!');
				}
			} else {
				my_plugin_log('saveContentInTaskList: ✅ Task state updated to Published | Task ID: ' . $task->id . ' | Rows affected: ' . $update_rows);
			}

			// Sync parent bulk project progress
			if (isset($task->bulktask_id)) {
				improveseo_sync_bulk_parent_progress((int) $task->bulktask_id);
				my_plugin_log('saveContentInTaskList: 🔄 Synced parent bulk task progress | Bulktask ID: ' . $task->bulktask_id);
			}
		}
	} else {
		my_plugin_log('saveContentInTaskList: No scheduled posts found needing publication');
	}
	
	my_plugin_log('saveContentInTaskList: === SCHEDULED POST PUBLISHER END ===');
	
	// ========================================
	// PART 2: CREATE WORDPRESS POSTS
	// ========================================
	// This runs SECOND - creates WordPress posts for tasks with generated content
	// Posts are created as 'draft' or 'publish' based on state and published_on date
	
	my_plugin_log('saveContentInTaskList: === WORDPRESS POST CREATION START ===');
	
// Query finds tasks with generated content but no WordPress post created yet:
// 1. state='Scheduled' - posts that should be created as drafts for future publishing
// 2. state='Published' - posts that should be published immediately
// 3. status='Done' - content generation completed
// 4. post_id IS NULL - WordPress post not yet created
	$sql = "SELECT * FROM `" . $wpdb->prefix . "improveseo_bulktasksdetails` 
			WHERE `state` IN('Scheduled','Published') 
			AND `status` = 'Done' 
			AND `post_id` IS NULL 
			ORDER BY `id` ASC LIMIT 1";

	my_plugin_log("saveContentInTaskList: Executing query to find tasks ready to create WordPress posts");
	my_plugin_log("saveContentInTaskList: Query: " . $sql);

	$Bulktasks = $wpdb->get_results($sql); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- the query in this variable is prepared where it is built, above
	
	if (empty($Bulktasks)) {
		my_plugin_log("saveContentInTaskList: No tasks found needing WordPress post creation");
		my_plugin_log('saveContentInTaskList: === WORDPRESS POST CREATION END ===');
		my_plugin_log('saveContentInTaskList: === FUNCTION END ===');
		return true;
	}
	
	my_plugin_log("saveContentInTaskList: Found " . count($Bulktasks) . " task(s) ready for WordPress post creation");
	my_plugin_log("saveContentInTaskList: Task details - ID: " . $Bulktasks[0]->id . " | Bulktask: " . $Bulktasks[0]->bulktask_id . " | Keyword: " . $Bulktasks[0]->keyword_name . " | State: " . $Bulktasks[0]->state);







	$content = '';

	if (!empty($Bulktasks)) {

		foreach ($Bulktasks as $key => $value) {
			
			$task_id = $value->id;
			
			my_plugin_log("saveContentInTaskList: Processing task ID " . $task_id . " for publishing");

			// ✅ STEP 1: Lock the task by setting a temporary status
			// This prevents duplicate post creation if multiple crons run
			my_plugin_log("saveContentInTaskList: Attempting to lock task " . $task_id . " for publishing");
			
			// Accept both Done tasks without post_id AND stuck Publishing tasks (older than 10 min)
			$rows_affected = $wpdb->query(
				$wpdb->prepare(
					"UPDATE `{$wpdb->prefix}improveseo_bulktasksdetails`
					 SET status = %s, updated_at = NOW()
					 WHERE id = %d 
					 AND post_id IS NULL
					 AND (status = %s OR (status = %s AND updated_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)))",
					'Publishing',
					$task_id,
					'Done',
					'Publishing'
				)
			);
			
			if ($rows_affected === 0) {
				my_plugin_log("saveContentInTaskList: Task " . $task_id . " already being published by another process, post already exists, or not in correct state. Skipping.");
				return false;
			}
			
			my_plugin_log("saveContentInTaskList: Successfully locked task " . $task_id . " - status set to Publishing");

			// ✅ STEP 2: Check if parent bulk task is stopped
			if (isset($value->bulktask_id)) {
				$parent_task = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT state FROM {$wpdb->prefix}improveseo_bulktasks WHERE id = %d",
						$value->bulktask_id
					)
				);
				
				// Check if parent is stopped or inactive
				// Valid active states: 'Processing', 'Finished', 'Unpublished' (initial state)
				// Invalid states: 'Stopped', 'Draft', or any other unknown state
				if ($parent_task && !in_array($parent_task->state, array('Processing', 'Finished', 'Unpublished'))) {
					my_plugin_log('saveContentInTaskList: Parent bulk task ' . $value->bulktask_id . ' is in inactive state: ' . $parent_task->state . '. Aborting publish for task ' . $task_id);
					
					// Reset status back to Done so it can be published later if project is reactivated
					$wpdb->query(
						$wpdb->prepare(
							"UPDATE `{$wpdb->prefix}improveseo_bulktasksdetails`
							 SET status = %s WHERE id = %d",
							'Done',
							$task_id
						)
					);
					
					echo '<h3>Bulk project is not active.</h3>';
					return false;
				}
				
				my_plugin_log('saveContentInTaskList: Parent bulk task ' . $value->bulktask_id . ' state: ' . ($parent_task ? $parent_task->state : 'NOT FOUND'));
			}

			// ✅ STEP 3: CRITICAL PRE-PUBLISH VALIDATION
			// Assert that mandatory fields are NOT NULL before attempting to create WordPress post
			// This prevents publishing incomplete/corrupted data
			if ($value->ai_title === null || $value->ai_title === '') {
				my_plugin_log('saveContentInTaskList: FATAL - ai_title is NULL for task ' . $task_id . '. Cannot create post with empty title. Resetting to Pending.');
				
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE `{$wpdb->prefix}improveseo_bulktasksdetails`
						 SET status = %s WHERE id = %d",
						'Pending',
						$task_id
					)
				);
				
				return false;
			}
			
			if ($value->ai_content === null || $value->ai_content === '') {
				my_plugin_log('saveContentInTaskList: FATAL - ai_content is NULL for task ' . $task_id . '. Cannot create post with empty content. Resetting to Pending.');
				
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE `{$wpdb->prefix}improveseo_bulktasksdetails`
						 SET status = %s WHERE id = %d",
						'Pending',
						$task_id
					)
				);
				
				return false;
			}
			
			// Note: ai_image CAN be empty if user chose not to use images, so we only log a warning
			if ($value->ai_image === null || $value->ai_image === '') {
				my_plugin_log('saveContentInTaskList: WARNING - ai_image is NULL/empty for task ' . $task_id . '. Post will be created without featured image.');
			}
			
			my_plugin_log('saveContentInTaskList: Pre-publish validation passed for task ' . $task_id . ' | Title: "' . substr($value->ai_title, 0, 50) . '..." | Content length: ' . strlen($value->ai_content) . ' bytes');

			$catids = [];

			if (!empty($value->cats)) {

				$categories = explode("||", $value->cats);

				foreach ($categories as $ckey => $cvalue) {

					if (!empty($cvalue)) {

						array_push($catids, $cvalue);

						//$catids = $value1.','.$cvalue;

					}

				}

			} else {

				$categories = '';

			}

		$tags = array();

		// Assemble the post body through the shared bulk renderer (hero image +
		// h1-deduped article + shortcode blocks) — same output the preview shows.
		$built = improveseo_bulk_build_post_content($value);
		$fullcontent = $built['html'];
		$decoded_image = $built['image'];
		if ($decoded_image === '') {
			error_log("saveContentInTaskList: Invalid or missing image URL for task " . $value->id . ", post created without hero image");
		}
	
	// Sanitize title: remove all double quotes and trim any quotes from start/end
	$post_title = str_replace('"', '', $value->ai_title);
	$post_title = trim($post_title, '"');
	// Second pass for rows generated BEFORE the normalizer existed: their stored
	// ai_title still carries the leading "Title:" label, and post_title is what
	// the permalink slug is derived from.
	$post_title = improveseo_normalize_generated_title($post_title);
	if ($post_title === '') {
		$post_title = $value->keyword_name;
	}
		
		// Determine WordPress post_status (lowercase for WordPress)
		$post_status = 'publish';  // Default: publish immediately
		// Determine internal state value (Capital for tracking)
		$internal_state = 'Published';  // Will be 'Published' after creating live post

		if ($value->schedule_posts == 'draft_posts') {
			$post_status = 'draft';  // WordPress uses lowercase
			$internal_state = 'Draft';  // Internal tracking uses Capital
		} elseif ($value->schedule_posts == 'schedule_posts_input_wise') {
			$post_status = 'draft';  // Create as draft, will be published on scheduled date
			$internal_state = 'Scheduled';  // Keep scheduling intent until published
			$tags = array('This post will published on ' . $value->published_on . ' automatically.');
		}









			if ($value->assigning_authors == 'assigning_authors') {

				$post_author = $value->assigning_authors_value;

			}



			if ($value->assigning_authors == 'assigning_multi_authors') {
				$first_names = array(
					'John',
					'Jane',
					'Michael',
					'Emily',
					'David',
					'Sarah',
					'James',
					'Linda',
					'Robert',
					'Jessica',
					'Daniel',
					'Laura',
					'Chris',
					'Amy',
					'Mark',
					'Angela',
					'Steven',
					'Megan',
					'Paul',
					'Rachel',
					'Peter',
					'Hannah',
					'Kevin',
					'Sophia',
					'Edward',
					'Emma',
					'Jason',
					'Grace',
					'Tom',
					'Alice'
					// Add more names as needed to increase uniqueness

				);



				$last_names = array(
					'Smith',
					'Johnson',
					'Brown',
					'Williams',
					'Jones',
					'Miller',
					'Davis',
					'Garcia',
					'Martinez',
					'Taylor',
					'Wilson',
					'Moore',
					'Anderson',
					'Thomas',
					'Jackson',
					'White',
					'Harris',
					'Martin',
					'Thompson',
					'Lopez',
					'Gonzalez',
					'Clark',
					'Lewis',
					'Walker',
					'Hall',
					'Allen',
					'Young',
					'King',
					'Wright',
					'Scott'
					// Add more names as needed
				);



				// Pick a random first and last name with retry logic for username collision

				$max_attempts = 50;
				$attempt = 0;
				$post_author = null;
				$username = '';
				
				while ($attempt < $max_attempts && !$post_author) {
					$attempt++;
					
					$first_name = $first_names[array_rand($first_names)];
					$last_name = $last_names[array_rand($last_names)];
					
					// Add counter/timestamp to username after first 10 attempts
					if ($attempt <= 10) {
						$username = str_replace(" ", "", $first_name . $last_name);
					} elseif ($attempt <= 30) {
						$username = str_replace(" ", "", $first_name . $last_name) . $attempt;
					} else {
						$username = str_replace(" ", "", $first_name . $last_name) . time();
					}

					// Check if the username already exists
					if (username_exists($username)) {
						my_plugin_log('saveContentInTaskList: Username collision, retrying | Username: ' . $username . ' | Attempt: ' . $attempt);
						$post_author = username_exists($username);
						break; // Use existing author
					} else {
						// Define user information
						$user_data = array(
							'user_login' => $username,
							'user_pass' => wp_generate_password(12, true, true),
							'user_email' => strtolower($first_name) . time() . '@example.com',
							'first_name' => $first_name,
							'last_name' => $last_name,
							'role' => 'author',
						);

						my_plugin_log('saveContentInTaskList: Creating new author | Username: ' . $username . ' | Attempt: ' . $attempt);

						// Create the user
						$post_author = wp_insert_user($user_data);
						
						if (is_wp_error($post_author)) {
							my_plugin_log('saveContentInTaskList: Failed to create author | Username: ' . $username . ' | Error: ' . $post_author->get_error_message());
							$post_author = null; // Retry
						} else {
							my_plugin_log('saveContentInTaskList: Author created successfully | Username: ' . $username . ' | Author ID: ' . $post_author);
							break; // Success
						}
					}
				}
				
				// Fallback if all attempts failed
				if (!$post_author || is_wp_error($post_author)) {
					my_plugin_log('saveContentInTaskList: Failed to create/find author after ' . $max_attempts . ' attempts, using default author');
					$post_author = 1; // Fallback to admin
				}



				





			}



			my_plugin_log('saveContentInTaskList: Author assigned for post | Author ID: ' . $post_author . ' | Task ID: ' . $task_id);

			$post_array = array(

				'post_author' => $post_author,

				'post_content' => $fullcontent,

			'post_title' => $post_title,

				'post_type' => "post",

				// Site-local creation time; $post_date was never defined in this
				// function (undefined-variable warning, WP silently fell back to now).
				'post_date' => current_time('mysql'),

				'post_status' => $post_status

			);







			my_plugin_log('saveContentInTaskList: Creating WordPress post for task ' . $task_id . ' | Title: "' . $value->ai_title . '" | Post Status: ' . $post_status);

			$post_id = wp_insert_post($post_array, true); // 'true' enables WP_Error return

			if (is_wp_error($post_id)) {
				$error_message = $post_id->get_error_message();
				my_plugin_log('saveContentInTaskList: ❌ ERROR - Failed to create WordPress post for task ' . $task_id . ': ' . $error_message);
				
				// Reset status back to Done so it can be retried
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE `{$wpdb->prefix}improveseo_bulktasksdetails`
						 SET status = %s WHERE id = %d",
						'Done',
						$task_id
					)
				);
				
				return false;
			} else {
				my_plugin_log('saveContentInTaskList: ✅ WordPress post created successfully | Post ID: ' . $post_id . ' | Task ID: ' . $task_id);
				// Seed keyword + the search data saved with the project's keyword list
				// (modules/keyword-data.php). Skipped silently when the list has none.
				if ( function_exists( 'improveseo_save_keyword_meta' ) ) {
					improveseo_save_keyword_meta( $post_id, $value->keyword_name, improveseo_bulk_task_keyword_data( $value ) );
				}
				if ( function_exists( 'improveseo_bulk_v3_post_meta' ) ) {
					improveseo_bulk_v3_post_meta( $post_id, $value );
				}

				// ── Featured image (bulk) ───────────────────────────────────────
				try {
					if (
						improveseo_featured_images_enabled_for( 'bulk' ) &&
						! empty( $decoded_image )
					) {
						$att_id = improveseo_set_featured_image_from_url( $post_id, $decoded_image, $post_title );
						if ( $att_id ) {
							my_plugin_log( 'saveContentInTaskList: ✅ Featured image set | Post ID: ' . $post_id . ' | Attachment ID: ' . $att_id );
						} else {
							my_plugin_log( 'saveContentInTaskList: ⚠️ Featured image failed | Post ID: ' . $post_id . ' | Image URL: ' . $decoded_image );
						}
					}
				} catch ( \Throwable $e ) {
					error_log( 'improveseo featured-image (bulk) failed: ' . $e->getMessage() );
				}
				// ───────────────────────────────────────────────────────────────
			}


			// Write the AI-generated SEO meta onto the post: the plugin's own
			// improveseo_custom_* keys (shown on the post details page) plus the
			// active SEO plugin's fields so the live post carries real static meta.
			// Older tasks (pre-migration) have NULL/absent meta and are safely skipped.
			$new_meta_title = isset($value->meta_title) ? $value->meta_title : '';
			$new_meta_desc  = isset($value->meta_description) ? $value->meta_description : '';
			improveseo_write_seo_meta($post_id, $new_meta_title, $new_meta_desc);
			my_plugin_log('saveContentInTaskList: Wrote SEO meta to post ' . $post_id . ' | Meta title: ' . $new_meta_title);

			// Replace with your desired tags

			if (!empty($tags)) {

				wp_set_post_tags($post_id, $tags);
				my_plugin_log('saveContentInTaskList: Added tags to post ' . $post_id);

			}



			//$post_id = $wpdb->insert_id;



			if ((!empty($catids))) {

				wp_set_post_categories($post_id, $catids, false);
				my_plugin_log('saveContentInTaskList: Added ' . count($catids) . ' categories to post ' . $post_id);

			}



			my_plugin_log('saveContentInTaskList: Updating task ' . $task_id . ' | Setting post_id: ' . $post_id . ' | Setting state: ' . $internal_state . ' | Setting status: Done');

			if ($internal_state === 'Published') {
				// Direct publish: record the actual publish datetime (site timezone),
				// not just the date-only value written at project creation.
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE `" . $wpdb->prefix . "improveseo_bulktasksdetails`
							SET state = %s, status = %s, post_id = %d, published_on = %s WHERE id = %d",
						$internal_state,
						'Done',  // Set status back to Done now that post is created
						$post_id,
						current_time('mysql'),
						$value->id
					)
				);
			} else {
				// Draft/Scheduled: keep published_on as the planned date (or empty for
				// drafts) — it is filled with the real datetime when publishing happens.
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE `" . $wpdb->prefix . "improveseo_bulktasksdetails`
							SET state = %s, status = %s, post_id = %d WHERE id = %d",
						$internal_state,
						'Done',  // Set status back to Done now that post is created
						$post_id,
						$value->id
					)
				);
			}

			my_plugin_log('saveContentInTaskList: ✅ SUCCESS - Publishing complete for task ' . $task_id . ' | Post ID: ' . $post_id . ' | WP Status: ' . $post_status . ' | Internal State: ' . $internal_state);

            // Also refresh parent progress (keeps updated_at fresh in UI)
            if (isset($value->bulktask_id)) {
				my_plugin_log('saveContentInTaskList: Syncing parent bulk task progress for bulktask_id: ' . $value->bulktask_id);
                improveseo_sync_bulk_parent_progress((int) $value->bulktask_id);
            }

			my_plugin_log('This is a log message : ' . $value->id);

			//wp_send_json_success(array('status' => 'false',"message"=>'here 1 : '. $wpdb->last_error  ));

		}
	}







}

// End of saveContentInTaskList function

function getAudienceData($seed_keyword)
{
	$text = improveseo_call_auxiliary_api( 'audience_data', array(
		'seed_keyword' => (string) $seed_keyword,
	) );

	// Preserve historical contract: empty -> 0 (some callers check loosely).
	return $text !== '' ? $text : 0;
}

function bulkAiTitle($getAudienceData, $question, $keyword_name, $tone_of_voice)
{
	// Route through the admin server's /auxiliary endpoint, exactly like the
	// single-post generateTitle() path. The old implementation called OpenAI
	// directly with the legacy improveseo_chatgpt_api_key (hidden in settings,
	// unset on new installs) — the request failed, returned null, and the
	// caller's safety net silently replaced the title with the raw keyword.
	// 'question' asks for the title phrased as a question (seed_option3).
	$title_type = ($question === 'question') ? 'question' : 'normal';

	$content = improveseo_call_auxiliary_api('title', array(
		'seed_keyword'  => (string) $keyword_name,
		'audience_data' => (string) $getAudienceData,
		'title_type'    => $title_type,
	));

	// Strip surrounding quotes AND any leading "Title:"-style label the model
	// prepended (it otherwise ends up in ai_title, post_title and the
	// permalink). Returns '' on failure so the caller's keyword fallback still
	// applies as a last resort.
	$content = improveseo_normalize_generated_title($content);

	if ($content === '') {
		my_plugin_log('bulkAiTitle: auxiliary title generation failed for keyword "' . $keyword_name . '" (type: ' . $title_type . ') — caller will fall back to the keyword');
	}

	return $content;
}

function generateBulkAiImage($title, $AudienceData, $niche = 'general_blog')
{
    // Get API credentials from WordPress options
    $api_key = get_option('improveseo_api_key');
    $site_code = get_option('improveseo_site_code');

    // Validate credentials
    if (empty($api_key) || empty($site_code)) {
        error_log("generateBulkAiImage Error: Missing API credentials");
        return false; // ✅ Return false instead of error string
    }

    // Admin server configuration — v2 OpenAI image route
    $admin_server_url = 'https://imporve-seo-admin-server-nzbm.onrender.com';
    $api_endpoint = $admin_server_url . '/api/v1/content-v2/image';

    $seed_title = 'ai_image_' . gmdate('YmdHis');

    // Prepare request payload for the v2 image route (documentary niche templates)
    $payload = array(
        'niche'   => $niche ?: 'general_blog',
        'title'   => $title,
        'size'    => '1536x1024',
        'quality' => 'medium',
    );
    $bp_city = get_option('improveseo_business_city', '');
    if ($bp_city) { $payload['city'] = $bp_city; }
    
    error_log("generateBulkAiImage: Calling API for title: " . $title);
    
    // Set up cURL for HTTP request to admin server
    // wp_remote_post() rather than cURL. The 120s timeout is carried over from
    // CURLOPT_TIMEOUT and is load-bearing: WordPress defaults to 5 seconds, which would
    // abort every image generation.
    $response_obj = wp_remote_post( $api_endpoint, array(
        'method'  => 'POST',
        'timeout' => 120,
        'headers' => array(
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
            'X-API-Key'     => $api_key,
            'X-Site-Code'   => $site_code,
            'X-Site-Domain' => improveseo_connection_domain_header(),
        ),
        'body'    => wp_json_encode( $payload ),
    ) );

    if ( is_wp_error( $response_obj ) ) {
        my_plugin_log("Image generation HTTP error: " . $response_obj->get_error_message());
        return false;
    }

    $response    = wp_remote_retrieve_body( $response_obj );
    $http_status = (int) wp_remote_retrieve_response_code( $response_obj );
    
    error_log("generateBulkAiImage: HTTP Status: " . $http_status);
    error_log("generateBulkAiImage: Response: " . substr($response, 0, 500));
    
    // ✅ CRITICAL FIX: Check HTTP status FIRST - do NOT use response if status is not 200
    if ($http_status !== 200) {
        error_log("generateBulkAiImage HTTP Error: Status $http_status, Response: " . $response);
        
        // Check for specific error types
        if ($http_status === 402) {
            error_log("generateBulkAiImage: Insufficient credits (HTTP 402)");
        } else if ($http_status === 401 || $http_status === 403) {
            // A rejected pairing — wrong key, wrong account, or (since apiAuth.middleware.ts
            // enforces x-site-domain) a site code that belongs to a different one of the
            // account's websites — used to look identical to any other transient image
            // failure: error_log only, then `false`, which the caller (generateBulkAiContent)
            // treats as "retry later" and resets the task to Pending forever. my_plugin_log is
            // what an operator actually has a chance of seeing (see the other log lines in
            // this file), and the distinct sentinel lets a future caller stop retrying a
            // pairing that will never succeed instead of looping silently.
            my_plugin_log("generateBulkAiImage: ImproveSEO rejected this site's API Key or Site Code (HTTP $http_status). Reconnect in Settings.");
            return 'ISEO_NOT_CONNECTED';
        } else if ($http_status === 400) {
            error_log("generateBulkAiImage: Bad request (HTTP 400)");
        } else if ($http_status >= 500) {
            error_log("generateBulkAiImage: Server error (HTTP " . $http_status . ")");
        }

        return false; // ✅ Return false - do NOT store HTTP status as image URL
    }
    
    // Parse JSON response - only if HTTP status was 200
    $result = json_decode($response, true);
    
    if (!$result || !is_array($result)) {
        error_log("generateBulkAiImage Invalid JSON Response: " . $response);
        return false; // ✅ Return false on invalid JSON
    }
    
    // ✅ Check success field in response
    if (!isset($result['success']) || $result['success'] !== true) {
        $error_msg = isset($result['error']) ? $result['error'] : 'Unknown error';
        error_log("generateBulkAiImage API Error: success=" . ($result['success'] ?? 'not set') . ", error=" . $error_msg);
        return false; // ✅ Return false if success is not true
    }
    
    // v2 returns a hosted image_url only when Supabase hosting is configured; otherwise a base64
    // data_uri. Support both: download a URL, or decode the data URI directly.
    $data = isset($result['data']) ? $result['data'] : array();
    $image_url = isset($data['image_url']) ? $data['image_url'] : '';
    $data_uri  = isset($data['data_uri']) ? $data['data_uri'] : '';

    $upload_dir = wp_upload_dir();
    $image_data = false;

    if (!empty($image_url) && filter_var($image_url, FILTER_VALIDATE_URL)) {
        // wp_remote_get() returns the raw body, which is the image bytes. 60s carried over
        // from CURLOPT_TIMEOUT; redirects are followed by default, matching
        // CURLOPT_FOLLOWLOCATION. TLS verification stays on (the WP HTTP API default) - it
        // was previously disabled here, which let anyone on the path substitute the image.
        $img_response    = wp_remote_get( $image_url, array( 'timeout' => 60 ) );
        $image_data      = is_wp_error( $img_response ) ? false : wp_remote_retrieve_body( $img_response );
        $download_status = is_wp_error( $img_response ) ? 0 : (int) wp_remote_retrieve_response_code( $img_response );
        if (!$image_data || $download_status !== 200) {
            error_log("generateBulkAiImage Error: Failed to download image from URL: " . $image_url . " (HTTP " . $download_status . ")");
            return false;
        }
    } elseif (!empty($data_uri)) {
        $comma = strpos($data_uri, ',');
        $b64 = ($comma !== false) ? substr($data_uri, $comma + 1) : $data_uri;
        $image_data = base64_decode($b64);
    } else {
        error_log("generateBulkAiImage Missing image_url/data_uri in response data");
        return false;
    }

    if (!$image_data) {
        error_log("generateBulkAiImage Error: Failed to obtain image bytes.");
        return false;
    }
    
    error_log("generateBulkAiImage: Image downloaded successfully (" . strlen($image_data) . " bytes)");
    
    // Generate unique filename
    $file_name = wp_unique_filename($upload_dir['path'], str_replace(" ", "_", str_replace(".", "", $seed_title)));
    $file_name = $file_name . '_' . wp_rand();
    $file_path = $upload_dir['path'] . '/' . $file_name;
    
    if (file_put_contents($file_path, $image_data) !== false) {
        error_log("generateBulkAiImage: Image saved to: " . $file_path);
        
        // Convert to WebP if GD is available
        if (extension_loaded('gd')) {
            $original_image = imagecreatefromstring($image_data);
            
            if ($original_image !== false) {
                $webp_file_name = pathinfo($file_name, PATHINFO_FILENAME) . '.webp';
                $webp_file_path = $upload_dir['path'] . '/' . $webp_file_name;
                
                if (imagewebp($original_image, $webp_file_path, 90)) {
                    imagedestroy($original_image);
                    wp_delete_file($file_path);
                    
                    $final_url = $upload_dir['url'] . '/' . $webp_file_name;
                    error_log("generateBulkAiImage: Success! WebP image URL: " . $final_url);
                    return $final_url; // ✅ Return valid URL
                } else {
                    imagedestroy($original_image);
                    error_log("generateBulkAiImage: WebP conversion failed, using original");
                }
            }
        }
        
        $final_url = $upload_dir['url'] . '/' . $file_name;
        error_log("generateBulkAiImage: Success! Image URL: " . $final_url);
        return $final_url; // ✅ Return valid URL
    } else {
        error_log("generateBulkAiImage Error: Failed to save image file to: " . $file_path);
        return false; // ✅ Return false on save failure
    }
}
function createAIpost2bulk($seed_keyword, $keyword_selection, $seed_options, $nos_of_words, $content_lang, $shortcode = '', $is_single_keyword = '', $voice_tone = '', $point_of_view = '', $title = '', $call_to_action = '', $details_to_include = '', $for_testing_only = '', $niche = 'general_blog', $niche_data = array(), $brand_profile = array(), $cta_url = '', $target_key = '')
{
	global $wpdb, $user_ID;

	my_plugin_log("createAIpost2bulk called for keyword: " . $seed_keyword);

	// Get API credentials from WordPress options
	$api_key = get_option('improveseo_api_key');
	$site_code = get_option('improveseo_site_code');
	
	my_plugin_log("API Key: " . ($api_key ? "Configured" : "MISSING") . ", Site Code: " . ($site_code ? "Configured" : "MISSING"));
	
	// Validate credentials
	if (empty($api_key) || empty($site_code)) {
		my_plugin_log("createAIpost2bulk Error: Missing API credentials!");
		error_log("createAIpost2bulk Error: Missing API credentials. Please configure API Key and Site Code in settings.");
		return array(
			'content' => "Error: Missing API credentials. Please configure your API Key and Site Code in ImproveSEO settings.",
			'meta_title' => '',
			'meta_description' => ''
		);
	}
	
	my_plugin_log("Connecting to admin server for bulk generation...");
	
	// Admin server configuration — v2 Claude content route
	$admin_server_url = 'https://imporve-seo-admin-server-nzbm.onrender.com';
    $api_endpoint = $admin_server_url . '/api/v1/content-v2/article';

	// Prepare request payload matching the /content-v2/article (GenerateV2Params) interface.
	$payload = array(
		'seed_keyword' => $seed_keyword,
		'niche' => $niche ?: 'general_blog',
		'title' => $title,
		'nos_of_words' => $nos_of_words,
		'content_lang' => $content_lang,
		'call_to_action' => $call_to_action,
		'humanize' => true,
	);
	if (!empty($niche_data)) {
		$payload['niche_data'] = (object) $niche_data;
	}
	if (!empty($brand_profile)) {
		$payload['brand_profile'] = $brand_profile;
	}
	if (!empty($cta_url)) {
		$payload['cta_url'] = $cta_url;
	}
	if ($target_key !== '') {
		$payload['target_key'] = $target_key;
	}
	
	// Set up cURL for HTTP request to admin server
	// wp_remote_post() rather than cURL. The 480s timeout is carried over from
	// CURLOPT_TIMEOUT and is load-bearing: WordPress defaults to 5 seconds, which would
	// abort every article generation.
	$response_obj = wp_remote_post( $api_endpoint, array(
		'method'  => 'POST',
		'timeout' => 480,
		'headers' => array(
			'Content-Type'  => 'application/json',
			'Accept'        => 'application/json',
			'X-API-Key'     => $api_key,
			'X-Site-Code'   => $site_code,
			'X-Site-Domain' => improveseo_connection_domain_header(),
		),
		'body'    => wp_json_encode( $payload ),
	) );

	if ( is_wp_error( $response_obj ) ) {
		error_log("createAIpost2bulk HTTP Error: " . $response_obj->get_error_message());
		return array(
			'content' => "Error: Failed to connect to content generation server. Please try again.",
			'meta_title' => '',
			'meta_description' => ''
		);
	}

	$response    = wp_remote_retrieve_body( $response_obj );
	$http_status = (int) wp_remote_retrieve_response_code( $response_obj );

	// Check HTTP status
	if ($http_status !== 200) {
		error_log("createAIpost2 HTTP Error: Status $http_status, Response: " . $response);
		$err_body = json_decode($response, true);
		$err_msg  = ( is_array($err_body) && ! empty($err_body['error']) ) ? $err_body['error'] : '';

		// A rejected pairing (wrong key, wrong account, or — since apiAuth.middleware.ts
		// enforces x-site-domain — a site code that belongs to a different one of the
		// account's websites) is logged plainly for an operator, and still keeps the "Error"
		// substring generateBulkAiContent's short-content check matches on (see its retry
		// logic just above where $AI_Content is inspected), so the task retries exactly as it
		// already did for any other failure rather than saving this text as the post body.
		if ($http_status === 401 || $http_status === 403) {
			my_plugin_log("createAIpost2bulk: ImproveSEO rejected this site's API Key or Site Code (HTTP $http_status). Reconnect in Settings.");
			return array(
				'content' => "Error: ISEO_NOT_CONNECTED - " . ( $err_msg !== '' ? $err_msg : "ImproveSEO rejected this site's API Key or Site Code." ),
				'meta_title' => '',
				'meta_description' => ''
			);
		}

		// Keep the legacy prefix (the admin JS matches on it) for every other status.
		return array(
			'content' => "Error: Content generation server returned error status: $http_status" . ( $err_msg !== '' ? ' — ' . $err_msg : '' ),
			'meta_title' => '',
			'meta_description' => ''
		);
	}
	
	// Parse JSON response
	$result = json_decode($response, true);
	
	if (!$result || !isset($result['success'])) {
		error_log("createAIpost2 Invalid Response: " . $response);
		return array(
			'content' => "Error: Invalid response from content generation server.",
			'meta_title' => '',
			'meta_description' => ''
		);
	}
	
	if (!$result['success']) {
		$error_msg = isset($result['error']) ? $result['error'] : 'Unknown error';
		error_log("createAIpost2 API Error: " . $error_msg);
		return array(
			'content' => "Error: " . $error_msg,
			'meta_title' => '',
			'meta_description' => ''
		);
	}
	
	// Extract content from successful response
	if (!isset($result['data']['content'])) {
		error_log("createAIpost2 Missing Content: " . $response);
		return array(
			'content' => "Error: No content returned from generation server.",
			'meta_title' => '',
			'meta_description' => ''
		);
	}
	
	$content_final = $result['data']['content'];
	$meta_title = isset($result['data']['meta_title']) ? $result['data']['meta_title'] : '';
	// v2 returns the correctly-spelled key; keep the legacy fallback for safety.
	$meta_description = isset($result['data']['meta_description'])
		? $result['data']['meta_description']
		: (isset($result['data']['meta_descreption']) ? $result['data']['meta_descreption'] : '');
	
	
	
	// Rebuild the FAQ section as discrete <h3>/<p> blocks — same normalisation the single-post
	// route applies (see createAIpost2 in single_AI_post_function.php). The server merges every
	// Q&A pair into one <p> with inline <strong> questions, which reads as one prose block.
	if ( function_exists( 'improveseo_normalize_faq_markup' ) ) {
		$content_final = improveseo_normalize_faq_markup( $content_final );
	}

	// Add styling like original function
	$content_final = '<div class="main-content-section-improveseo">' . $content_final . '</div>';
	
	
	// Log the generation metadata if available (for debugging)
	if (isset($result['data']['generationMetadata'])) {
		$metadata = $result['data']['generationMetadata'];
		error_log("createAIpost2 Generation Metadata: " . json_encode($metadata));
	}
	
	// Return array with all three values
	return array(
		'content' => $content_final,
		'meta_title' => $meta_title,
		'meta_description' => $meta_description,
		'metadata' => isset($result['data']['generationMetadata']) ? $result['data']['generationMetadata'] : array()
	);
}


add_action('wp_ajax_multiPostData', 'multiPostData');

/**
 * Normalize a user-supplied Call-to-Action URL.
 *
 * A bare host like "example.com/contact" is upgraded to "https://example.com/contact".
 * Returns '' when the value is empty or cannot be made into a valid http(s) URL, so a
 * malformed CTA URL never blocks or breaks bulk project processing.
 */
if (!function_exists('improveseo_normalize_cta_url')) {
    function improveseo_normalize_cta_url($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }

        // Prepend a scheme when the user typed a bare domain.
        if (!preg_match('~^https?://~i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }

        $filtered = filter_var($url, FILTER_VALIDATE_URL);
        if ($filtered === false) {
            return '';
        }

        // Require a dotted host (or localhost) so "https://foo" is discarded.
        $host = wp_parse_url($filtered, PHP_URL_HOST);
        if (!$host || (strpos($host, '.') === false && strtolower($host) !== 'localhost')) {
            return '';
        }

        return esc_url_raw($filtered);
    }
}

function multiPostData()

{
	check_ajax_referer( 'improveseo_ajax', 'nonce' );
	if ( ! improveseo_can_generate() ) {
		wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
	}






	global $wpdb;

	$uploaded_images_count = 0;

	$sequence_manually_images = 0;

	if ($_POST['aiImage'] == 'Multiple_images') {

		$uploaded_images_count = count($_POST['uploaded_images']);



	}





	$project_name = sanitize_text_field($_POST['project_name']);

	//$number_of_post_schedule = sanitize_text_field($_POST['number_of_post_schedule']);

	$number_of_post_schedule = (!empty($_POST['number_of_post_schedule'])) ? $_POST['number_of_post_schedule'] : "1";

	if ($project_name == '') {

		wp_send_json_success(array('status' => 'false', "message" => "Project name is required."));

	}

	// Validate keyword list exists and is not empty
	if (empty($_POST['keyword_list']) || trim($_POST['keyword_list']) == '') {
		wp_send_json_success(array('status' => 'false', "message" => "Keyword list is required. Please add at least one keyword."));
		return;
	}

	if (!empty($_POST['keyword_list'])) {

		$keyword_lists = explode("\n", $_POST['keyword_list']);
		
		// Filter out empty lines and validate keyword length (255 char DB limit)
		$keyword_lists = array_filter($keyword_lists, function($keyword) {
			return trim($keyword) !== '';
		});
		
		// Truncate keywords that exceed 255 characters and log warning
		$keyword_lists = array_map(function($keyword) {
			$keyword = trim($keyword);
			if (strlen($keyword) > 255) {
				my_plugin_log('multiPostData: Keyword exceeds 255 chars, truncating | Original length: ' . strlen($keyword) . ' | Keyword: ' . substr($keyword, 0, 50) . '...');
				return substr($keyword, 0, 255);
			}
			return $keyword;
		}, $keyword_lists);
		
		// Check if we have any valid keywords after filtering
		if (empty($keyword_lists) || count($keyword_lists) == 0) {
			wp_send_json_success(array('status' => 'false', "message" => "Keyword list is empty. Please add at least one keyword."));
			return;
		}



		$timeTaken = 2 * count($keyword_lists); // one post 3 mint

		$linkredirect = home_url('/') . 'wp-admin/admin.php?page=improveseo_bulkprojects';

		$schedule_posts = (!empty($_POST['schedule_posts'])) ? $_POST['schedule_posts'] : "";

		if ($schedule_posts == '') {

			wp_send_json_success(array('status' => 'false', "message" => "Publish - Schedule Posts required. Please check step 5 (Publish Settings)."));

		}

		$number_of_post_schedule = (!empty($_POST['number_of_post_schedule'])) ? $_POST['number_of_post_schedule'] : "1";



		$schedule_frequency = (!empty($_POST['schedule_frequency'])) ? $_POST['schedule_frequency'] : "";



		// Keywords from a keyword plan: their pages and towns. The columns are added before the
		// transaction (ALTER TABLE would commit it).
		$iseo_plan_rows = function_exists( 'improveseo_bulk_plan_rows_from_post' ) ? improveseo_bulk_plan_rows_from_post() : array();
		if ( $iseo_plan_rows && function_exists( 'improveseo_ensure_bulk_v3_columns' ) ) {
			improveseo_ensure_bulk_v3_columns();
		}

		// Start transaction to ensure data integrity
		my_plugin_log('multiPostData: Starting transaction for project creation | Project: ' . $_POST['project_name']);
		$wpdb->query('START TRANSACTION'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- transaction control statement; it takes no parameters
		
		try {
			// Check if the project name already exists - INSIDE transaction for atomicity
			$existing_project = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->prefix}improveseo_bulktasks WHERE name = %s",
					$project_name
				)
			);

			// If the project name exists, rollback and return error
			if ($existing_project > 0) {
				$wpdb->query('ROLLBACK'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- transaction control statement; it takes no parameters
				my_plugin_log('multiPostData: Project name already exists | Project: ' . $project_name);
				wp_send_json_success(array('status' => 'false', "message" => "Project name already exist."));
				return;
			}
			
		$wpdb->insert($wpdb->prefix . "improveseo_bulktasks", array(

			'name' => $_POST['project_name'],

			'number_of_tasks' => count($keyword_lists),

			'schedule_posts' => $schedule_posts,

			'number_of_post_schedule' => $number_of_post_schedule,

			'number_of_completed_task' => 0,

			'schedule_frequency' => $schedule_frequency,

			'state' => "Unpublished",

			'created_at' => current_time('mysql'),
			'updated_at' => current_time('mysql')

		));
		
		if ($wpdb->last_error) {
			throw new Exception('Failed to insert parent project: ' . $wpdb->last_error);
		}





		$lastid = $wpdb->insert_id;
		// Content v3, W5: the project's Target town (a saved town or "Not about a specific location"),
		// kept per project in an option (no new table column); read by improveseo_bulk_v3_common().
		if ( $lastid && isset( $_POST['iseo_v3_bulk_town'] ) && function_exists( 'improveseo_bulk_v3_set_town' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the surrounding handler checks the bulk nonce.
			improveseo_bulk_v3_set_town( (int) $lastid, sanitize_text_field( wp_unslash( $_POST['iseo_v3_bulk_town'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
		// Content v3: the project's Service to feature (a saved service or "__none__"), the same way.
		if ( $lastid && isset( $_POST['iseo_v3_bulk_service'] ) && function_exists( 'improveseo_bulk_v3_set_service' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the surrounding handler checks the bulk nonce.
			improveseo_bulk_v3_set_service( (int) $lastid, sanitize_text_field( wp_unslash( $_POST['iseo_v3_bulk_service'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
		
		if (!$lastid) {
			throw new Exception('Failed to get parent project ID');
		}
		
		my_plugin_log('multiPostData: Parent project created | Project ID: ' . $lastid . ' | Total tasks: ' . count($keyword_lists));



		$pdate = gmdate('Y-m-d');

		$number_of_post_schedule_count = $number_of_post_schedule;
		
		$tasks_inserted = 0;

		foreach ($keyword_lists as $key => $value) {

		if (!empty($value)) {

					// ✅ CRITICAL FIX: These form values MUST be captured - they're used by generateBulkAiContent()
					$keyword_list_name = (!empty($_POST['keyword_list_name'])) ? $_POST['keyword_list_name'] : "";
					$content_type = (!empty($_POST['content_type'])) ? $_POST['content_type'] : "";
					$select_exisiting_options = (!empty($_POST['select_exisiting_options'])) ? $_POST['select_exisiting_options'] : "";

					$details_to_include = (!empty($_POST['details_to_include'])) ? $_POST['details_to_include'] : "";

					$content_lang = (!empty($_POST['content_lang'])) ? $_POST['content_lang'] : "";

					$point_of_view = (!empty($_POST['point_of_view'])) ? $_POST['point_of_view'] : "";

					$call_to_action = (!empty($_POST['call_to_action'])) ? $_POST['call_to_action'] : "";

					// Fold the normalized CTA URL into call_to_action so it's stored and reaches
					// the generator without needing a separate DB column (avoids the
					// "Unknown column 'cta_url'" failure on installs where the column is missing).
					$cta_url = (!empty($_POST['cta_url'])) ? improveseo_normalize_cta_url($_POST['cta_url']) : "";
					if ($cta_url !== "") {
						$call_to_action = trim($call_to_action . "\n\nCTA URL: " . $cta_url);
					}
					// Content v3: the CTA phone and where the call to action sends readers (link, phone
					// or both) travel the same way, as their own lines; improveseo_split_cta_field()
					// takes them out again, so the stored text and v2 are unchanged.
					if ( function_exists( 'improveseo_content_v3_active' ) && improveseo_content_v3_active() && isset( $_POST['iseo_v3_cta_mode'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
						$iseo_cta_mode  = sanitize_key( wp_unslash( $_POST['iseo_v3_cta_mode'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
						$iseo_cta_phone = isset( $_POST['iseo_v3_cta_phone'] ) && function_exists( 'improveseo_sanitize_business_cta_phone' ) ? improveseo_sanitize_business_cta_phone( wp_unslash( $_POST['iseo_v3_cta_phone'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by the helper.
						if ( in_array( $iseo_cta_mode, array( 'phone', 'both' ), true ) && '' !== $iseo_cta_phone ) {
							$call_to_action = trim( $call_to_action . "\nCTA phone: " . $iseo_cta_phone . "\nCTA send to: " . $iseo_cta_mode );
						}
					}

					$nos_of_words = (!empty($_POST['nos_of_words'])) ? $_POST['nos_of_words'] : "";

					$schedule_posts = (!empty($_POST['schedule_posts'])) ? $_POST['schedule_posts'] : "";

					$number_of_post_schedule = (!empty($_POST['number_of_post_schedule'])) ? $_POST['number_of_post_schedule'] : "";

					$schedule_frequency = (!empty($_POST['schedule_frequency'])) ? $_POST['schedule_frequency'] : "";

					$assigning_authors = (!empty($_POST['assigning_authors'])) ? $_POST['assigning_authors'] : "";

					$authors_number = (!empty($_POST['authors_number'])) ? $_POST['authors_number'] : "";

					$author_name = (!empty($_POST['author_name'])) ? $_POST['author_name'] : "";



					$category = '';

					if (!empty($_POST['cats'])) {

						foreach ($_POST['cats'] as $cats) {

							$category = $category . '||' . $cats;

						}

					}



					$testimonial = '';

					if (!empty($_POST['testimonial_SC'])) {

						foreach ($_POST['testimonial_SC'] as $testimonial_SC) {

							$testimonial = $testimonial . '||' . $testimonial_SC;

						}

					}



					if (($schedule_posts == 'schedule_all_posts')) {

						$published_on = gmdate('Y-m-d');

					} elseif ($schedule_posts == 'schedule_posts_input_wise') {

						if ($schedule_frequency == 'per_day') {

							// Check if current date has slots available
							if ($number_of_post_schedule_count > 0) {

								// Assign to current date
								$published_on = $pdate;

								$number_of_post_schedule_count--;  // Use one slot

							} else {

								// No slots left, move to next day
								$pdate = gmdate('Y-m-d', strtotime("+1 day", strtotime($pdate)));

								$number_of_post_schedule_count = $number_of_post_schedule;  // Reset to full quota

								$published_on = $pdate;

								$number_of_post_schedule_count--;  // Use one slot

							}

						} elseif ($schedule_frequency == 'per_week') {

							// Check if current week has slots available
							if ($number_of_post_schedule_count > 0) {

								// Assign to current date
								$published_on = $pdate;

								$number_of_post_schedule_count--;  // Use one slot

							} else {

								// No slots left, move to next week
								$pdate = gmdate('Y-m-d', strtotime("+7 day", strtotime($pdate)));

								$number_of_post_schedule_count = $number_of_post_schedule;  // Reset to full quota

								$published_on = $pdate;

								$number_of_post_schedule_count--;  // Use one slot

							}

						}

					} else {

						$published_on = '';

					}



					$Button_SC = (!empty($_POST['Button_SC'])) ? $_POST['Button_SC'] : "";

					$GoogleMap_SC = (!empty($_POST['GoogleMap_SC'])) ? $_POST['GoogleMap_SC'] : "";
					
					$Video_SC = (!empty($_POST['Video_SC'])) ? $_POST['Video_SC'] : "";

					if ($authors_number == '') {

						$authors_number = $author_name;

					}
					
					// NEW IMAGE LOGIC - Get image method for THIS specific keyword
					$aiImage = isset($_POST['image_method_' . $key]) 
						? $_POST['image_method_' . $key] 
						: 'AI_image_one';
					
					// Get uploaded image URL for THIS specific keyword
					$ai_image = '';
					if ($aiImage == 'Multiple_images' && isset($_POST['keyword_image_url_' . $key])) {
						$image_url = $_POST['keyword_image_url_' . $key];
						if (!empty($image_url)) {
							$ai_image = base64_encode($image_url);
						}
					}
					// If aiImage is 'AI_image_one', leave ai_image empty for cron to generate

					$sequence_manually_images++;




					if ($schedule_posts == 'schedule_posts_input_wise') {

						$status = 'Scheduled';

					} else if ($schedule_posts == 'draft_posts') {

						$status = 'Draft';

					} else {
						// 'schedule_all_posts' - will be published immediately by cron
						// Set as Scheduled initially, will change to Published after post is created
						$status = 'Scheduled';

					}











					$insert_bulk_data = array(

						'bulktask_id' => $lastid,

						'keyword_list_name' => $keyword_list_name,

						'keyword_name' => $value,

						'tone_of_voice' => $content_type,

						'select_exisiting_options' => $select_exisiting_options,

						'details_to_include' => $details_to_include,

						'content_lang' => $content_lang,

						'point_of_view' => $point_of_view,

						'call_to_action' => $call_to_action,

						'nos_of_words' => $nos_of_words,

						'aiImage' => $aiImage,

						'schedule_posts' => $schedule_posts,

						'number_of_post_schedule' => $number_of_post_schedule,

						'assigning_authors' => $assigning_authors,

						'assigning_authors_value' => $authors_number,

						'cats' => $category,

						'ai_image' => $ai_image,

						'testimonial' => $testimonial,

						'schedule_frequency' => $schedule_frequency,

						'Button_SC' => $Button_SC,

						'GoogleMap_SC' => $GoogleMap_SC,

						'Video_SC' => $Video_SC,

						'status' => 'Pending',

						'state' => $status,

						'published_on' => $published_on,

						'created_at' => current_time('mysql'),

						'updated_at' => current_time('mysql'),

					);

					$insert_result = $wpdb->insert($wpdb->prefix . "improveseo_bulktasksdetails", $insert_bulk_data);
					
					if ($insert_result === false) {
						throw new Exception('Failed to insert child task #' . ($tasks_inserted + 1) . ' for keyword: ' . substr($value, 0, 50) . ' | Error: ' . $wpdb->last_error);
					}
					
					$iseo_plan_key = strtolower( trim( sanitize_text_field( (string) $value ) ) );
					if ( isset( $iseo_plan_rows[ $iseo_plan_key ] ) && function_exists( 'improveseo_bulk_set_plan_row' ) ) {
						improveseo_bulk_set_plan_row( (int) $wpdb->insert_id, $iseo_plan_rows[ $iseo_plan_key ] );
					}
					$tasks_inserted++;
					my_plugin_log('multiPostData: Inserted child task ' . $tasks_inserted . '/' . count($keyword_lists) . ' | Task ID: ' . $wpdb->insert_id . ' | Keyword: ' . substr($value, 0, 50));

					$json_d = json_encode($insert_bulk_data);

					if (empty($json_d)) {

						my_plugin_log('Post created --> ' . $json_d);

						return true;

					}

					$sequence_manually_images++;



			}

		}
		
		// All tasks inserted successfully, commit transaction
		// This MUST be outside the foreach loop to ensure it always executes
		if ($tasks_inserted == count($keyword_lists)) {
			$wpdb->query('COMMIT'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- transaction control statement; it takes no parameters
			my_plugin_log('multiPostData: Transaction committed successfully | Project ID: ' . $lastid . ' | Tasks inserted: ' . $tasks_inserted);
		} else {
			// Mismatch in expected vs actual inserts - rollback
			$wpdb->query('ROLLBACK'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- transaction control statement; it takes no parameters
			my_plugin_log('multiPostData: Transaction rolled back - task count mismatch | Expected: ' . count($keyword_lists) . ' | Inserted: ' . $tasks_inserted);
			throw new Exception('Task insertion incomplete: ' . $tasks_inserted . '/' . count($keyword_lists) . ' tasks inserted');
		}

		if (function_exists('improveseo_notify_bulk_status')) {
			improveseo_notify_bulk_status('task_created', array(
				'task_name'   => $project_name,
				'total_tasks' => count($keyword_lists),
				'project_id'  => $lastid,
			));
		}

		//wp_send_json_success(array('status' => 'false',"message"=>'here 1 : '. $wpdb->last_error  ));

		wp_send_json_success(array('status' => 'success', "linkredirect" => $linkredirect));
			
		} catch (Exception $e) {
			// Rollback transaction on any error
			$wpdb->query('ROLLBACK'); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- transaction control statement; it takes no parameters
			my_plugin_log('multiPostData: Transaction rolled back due to error | Error: ' . $e->getMessage());
			wp_send_json_success(array('status' => 'false', "message" => "Failed to create project: " . $e->getMessage()));
		}

	} else {

		wp_send_json_success(array('status' => 'success', "message" => "Keywords should not empty."));

	}

}



add_action('wp_ajax_generateAIMeta', 'generateAIMeta');

function generateAIMeta()

{
	check_ajax_referer( 'improveseo_ajax', 'nonce' );
	if ( ! improveseo_can_generate() ) {
		wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
	}


	$aigeneratedtitle = $_REQUEST['aigeneratedtitle'];

	$seed_keyword = $_REQUEST['seedkeyword'];

	$out = [];

	// Enforce the SEO length limits (title <=60, description <=160): rerun the prompt if
	// over the limit, then trim as a final guard — same helpers as the Step 4 flow.
	$title_raw = generateMetaTitle($aigeneratedtitle, $seed_keyword);
	$desc_raw  = generateMetaDescreption($aigeneratedtitle, $seed_keyword);

	$out['title'] = function_exists('improveseo_enforce_meta_title_length')
		? improveseo_enforce_meta_title_length($title_raw, $aigeneratedtitle, $seed_keyword)
		: $title_raw;
	$out['descreption'] = function_exists('improveseo_enforce_meta_description_length')
		? improveseo_enforce_meta_description_length($desc_raw, $aigeneratedtitle, $seed_keyword, '')
		: $desc_raw;

	wp_send_json_success($out);

	//die($output);

}



function multi_form_data()
{
	check_ajax_referer( 'improveseo_ajax', 'nonce' );
	if ( ! improveseo_can_generate() ) {
		wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
	}

	$keyword_list = isset( $_REQUEST['keyword_list'] ) ? sanitize_textarea_field( $_REQUEST['keyword_list'] ) : '';

	// Failures go out as ISEO_ERROR::<reason>, never as a bare sentence.
	//
	// Whatever this endpoint returns is written STRAIGHT into the "Details to Include"
	// textarea by the client, which cannot tell prose from an error. So an error echoed as
	// plain text BECAME the field's content: the user was left looking at "Error: Could not
	// generate context. Please check your API credentials and try again." sitting in their
	// form as though the AI had written it — and, worse, it would have been submitted with
	// the project and fed to the model as the details to include.
	if ( empty( trim( $keyword_list ) ) ) {
		echo 'ISEO_ERROR::No keywords provided. Add at least one keyword first.';
		die();
	}

	$aux_error = '';
	$aux_not_connected = false;
	$text = improveseo_call_auxiliary_api( 'keyword_context', array( 'seed_keyword' => $keyword_list ), $aux_error, $aux_not_connected );

	if ( empty( $text ) ) {
		// A confirmed 401/403 gets its own sentinel so the client shows the connect modal
		// instead of the generic failure dialog — the same modal every other generation
		// surface shows for a rejected pairing.
		$prefix = $aux_not_connected ? 'ISEO_NOT_CONNECTED::' : 'ISEO_ERROR::';
		// Escaped like the success path below and like generateTitle(): part of this is the
		// admin server's own sentence, so it is remote text and gets the same treatment.
		// iseoDecodeEntities() on the client undoes it for display.
		echo $prefix . esc_html( $aux_error !== '' ? $aux_error : 'Could not generate the details for these keywords.' );
		die();
	}

	echo esc_html( str_replace( "'", '`', $text ) );
	die();
}



add_action('wp_ajax_multi_form_data', 'multi_form_data');



/**
 * Generate an AI title for the bulk wizard.
 *
 * Logged-in + nonce only. This used to be registered on wp_ajax_nopriv_ and read
 * $_REQUEST straight through, so any anonymous visitor could drive the auxiliary
 * API - and burn the site's credits - from admin-ajax.php.
 */
function getGPTdata()

{
	check_ajax_referer( 'improveseo_gpt_nonce', 'nonce' );

	if ( ! improveseo_can_generate() ) {
		echo 'Error: You are not allowed to generate titles.';
		die();
	}

	$seed_type = isset( $_REQUEST['seedtype'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['seedtype'] ) ) : '';

	$seed_keyword = isset( $_REQUEST['seedkeyword'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['seedkeyword'] ) ) : '';

	$content_type = isset( $_REQUEST['contenttype'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['contenttype'] ) ) : '';

	if ( '' === trim( $seed_keyword ) ) {
		echo 'Error: No seed keyword provided.';
		die();
	}

	// Second line of defence behind the client-side connection guard.
	//
	// Without this, a site with no API key answers HTTP 200 with an EMPTY BODY —
	// improveseo_call_auxiliary_api() bails early and generateTitle() echoes nothing — which the
	// browser cannot tell apart from the model returning a blank title. That ambiguity is why the
	// user was shown "Title Generation Failed / check your connection" instead of the connect
	// modal. A named sentinel lets the client respond to the actual cause.
	if ( ! improveseo_is_server_configured() ) {
		echo 'Error: not_connected';
		die();
	}



	$getAudienceData = getAudienceData($seed_keyword);





	//   add_action('init', function() {

	// 		if (!isset($_COOKIE['AudienceData'])) {

	// 			setcookie('AudienceData', 'getAudienceData', strtotime('+1 day'));

	// 		}

	// 	});



	setcookie("AudienceData", $getAudienceData, time() + (86400 * 30), "/"); // 86400 = 1 day

	// generateTitle() echoes the title directly; just terminate the AJAX response.
	generateTitle($seed_type, $seed_keyword, $content_type, $getAudienceData);



	die();

}

add_action( 'wp_ajax_getGPTdata', 'getGPTdata' );

function rudr_multiple_img_upload_metabox($metaboxes)

{

	$metaboxes[] = array(

		'id' => 'my_metabox',

		'name' => 'Meta Box',

		'post_type' => array('page'),

		'fields' => array(

			array(

				'id' => 'my_field',

				'label' => 'Images',

				'type' => 'gallery'

			),

		)

	);

	return $metaboxes;

}

add_filter('cmb2_meta_boxes', 'rudr_multiple_img_upload_metabox');

add_action('wp_ajax_re_generate_post', 're_generate_post');

//add_action('wp_ajax_workdex_builder_update_ajax', 'improveseo_builder_update');



function re_generate_post()
{
	check_ajax_referer( 'improveseo_ajax', 'nonce' );
	if ( ! improveseo_can_generate() ) {
		wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
	}

	// Bulk Post is Optimize / Scale only. Old bulk projects stay viewable on other plans, but
	// regenerating their content is part of the bulk feature, so it is closed here too.
	$bulk_access = improveseo_bulk_access_cached();
	if ($bulk_access !== null && !$bulk_access['allowed']) {
		wp_send_json_error(array(
			'status'  => 'false',
			'code'    => 'plan_restriction',
			'tier'    => $bulk_access['tier'],
			'message' => 'Bulk Post is available on the Optimize and Scale plans.',
		), 403);
	}

	global $wpdb;
	$id = intval($_REQUEST['id']);

	my_plugin_log('re_generate_post: Starting regeneration | Task ID: ' . $id);
	
	// Clear old content and post_id so saveContentInTaskList picks it up after cron regenerates.
	// post_id must be set to SQL NULL (not 0/'') because saveContentInTaskList queries post_id IS NULL.
	// Phase 10: a regeneration also starts a fresh attempt count (a Failed task can be retried).
	if ( function_exists( 'improveseo_ensure_bulk_v3_columns' ) ) {
		improveseo_ensure_bulk_v3_columns();
		$wpdb->update( $wpdb->prefix . 'improveseo_bulktasksdetails', array( 'attempts' => 0, 'last_error' => null, 'v3_review' => null ), array( 'id' => $id ) );
	}
	$update_result = $wpdb->query(
		$wpdb->prepare(
			"UPDATE `{$wpdb->prefix}improveseo_bulktasksdetails`
			 SET ai_content = %s, ai_title = %s, ai_image = %s, post_id = NULL, status = %s, updated_at = %s
			 WHERE id = %d",
			'', '', '', 'Pending', current_time('mysql'), $id
		)
	);
	
	if ($update_result === false) {
		my_plugin_log('re_generate_post: Failed to reset task | Task ID: ' . $id . ' | Error: ' . $wpdb->last_error);
		wp_send_json_error(array('status' => 'false', 'message' => 'Failed to reset task for regeneration'));
		return;
	}
	
	my_plugin_log('re_generate_post: Task reset to Pending | Task ID: ' . $id . ' | Rows affected: ' . $update_result);
	
	// Verify the update was successful
	$task = $wpdb->get_row($wpdb->prepare(
		"SELECT status, ai_content, ai_title FROM {$wpdb->prefix}improveseo_bulktasksdetails WHERE id = %d",
		$id
	));
	
	if ($task && $task->status === 'Pending' && empty($task->ai_content)) {
		my_plugin_log('re_generate_post: Verification successful | Task ID: ' . $id . ' | Status: Pending | Content cleared');
		wp_send_json_success(array('status' => 'true', 'message' => 'Content cleared. Regeneration will start on next cron run.'));
	} else {
		my_plugin_log('re_generate_post: Verification failed | Task ID: ' . $id . ' | Status: ' . ($task ? $task->status : 'NULL'));
		wp_send_json_error(array('status' => 'false', 'message' => 'Task reset but verification failed'));
	}
}





function generateTitle_mutli($proj_name, $keyword_list, $content_type)

{

	global $wpdb, $user_ID;



	// Your OpenAI API key

	$apiKey = get_option('improveseo_chatgpt_api_key');



	// The endpoint URL for OpenAI chat completions API (replace with the correct endpoint)

	$apiUrl = 'https://api.openai.com/v1/chat/completions';



	if ($content_type != '') {

		$content_type = 'voice of content must be ' . $content_type;

	}

	$question = 'In a few sentences (max 500 characters not including spaces) explain what the list of keywords provided is about. What is the common thread. Goal is to create a context that is relevant to all keywords in that list. Do not use the word ‘keyword list’ or ‘list’ in the output. Start the output with "The context is..."

		 Keyword List: ' . $keyword_list . ' ' . $content_type;



	// Your chat messages

	$messages = [

		// ['role' => 'system', 'content' => 'You are a helpful assistant.'],

		['role' => 'user', 'content' => $question]

		// ['role' => 'assistant', 'content' => 'Hello, how can I help you today?'],

	];



	// Additional parameters, including language setting (replace with actual parameters)

	$data = [

		'messages' => $messages,

		'model' => "gpt-4o"



		//'language' => 'fr',  // Specify the result language as French

	];



	// Set up cURL

	// wp_remote_post() rather than cURL. No CURLOPT_TIMEOUT was set, so this inherited
	// cURL's "no limit" default; 60s is set explicitly because WordPress otherwise defaults
	// to 5 seconds, which is too short for a model call.
	$response_obj = wp_remote_post( $apiUrl, array(
		'method'  => 'POST',
		'timeout' => 60,
		'headers' => array(
			'Content-Type'  => 'application/json',
			'Authorization' => 'Bearer ' . $apiKey,
		),
		'body'    => wp_json_encode( $data ),
	) );

	// Was echoed to the page; logged instead. The caller copes with an empty response.
	if ( is_wp_error( $response_obj ) ) {
		error_log( 'improveseo bulk auxiliary request failed: ' . $response_obj->get_error_message() );
		$response = '';
	} else {
		$response = wp_remote_retrieve_body( $response_obj );
	}



	// Decode and display the response

	$result = json_decode($response, true);



	//   print_r($result);

	//   die();

	if (!empty($result['choices'][0]['message']['content'])) {

		return $result;

	} else {

		return "ChatGpt Request Error";

	}

}

function generateTitle($seed_type, $seed_keyword, $content_type, $getAudienceData)

{

	// seed_option1 uses the keyword as-is, so no AI title is generated here.
	if ($seed_type != 'seed_option2' && $seed_type != 'seed_option3') {

		echo '';

		return;

	}

	// Route through the admin server's /auxiliary endpoint (no credit cost) instead of
	// hitting OpenAI directly via improveseo_chatgpt_api_key, matching getAudienceData().
	// seed_option3 wants the title phrased as a question.
	$title_type = ($seed_type == 'seed_option3') ? 'question' : 'normal';

	$aux_error = '';
	$aux_not_connected = false;
	$content = improveseo_call_auxiliary_api('title', array(
		'seed_keyword'  => (string) $seed_keyword,
		'audience_data' => (string) $getAudienceData,
		'title_type'    => $title_type,
	), $aux_error, $aux_not_connected);

	// Strip surrounding quotes and any leading "Title:"-style label the model
	// prepended (same normalizer the bulk path uses), then mirror the historical
	// contract of swapping single quotes for backticks so they don't break the markup.
	$content = improveseo_normalize_generated_title($content);

	// Failure used to be an EMPTY BODY, which is why the browser could only ever say "we
	// couldn't generate a title": a blank response carries no reason. The reason exists —
	// the server sent one and it went to error_log, where a site owner never looks.
	//
	// Sent as a prefixed marker rather than JSON because this endpoint's contract is a bare
	// title string that the client drops straight into a field; switching it to JSON would
	// break every existing caller. A real title can never begin with this marker, since
	// improveseo_normalize_generated_title() strips leading labels and punctuation.
	//
	// The reason is escaped like every other echo on this branch — it is partly remote text
	// (the admin server's own error sentence), so it gets the same treatment as the title.
	// The client calls iseoDecodeEntities() before display, which is what stops an escaped
	// apostrophe reaching the user as "site&#039;s".
	if ($content === '') {
		// A confirmed 401/403 gets its own sentinel — see multi_form_data() above — so the
		// client shows the connect modal instead of the generic failure dialog.
		$prefix = $aux_not_connected ? 'ISEO_NOT_CONNECTED::' : 'ISEO_ERROR::';
		echo $prefix . esc_html( $aux_error !== '' ? $aux_error : 'Title generation failed for an unknown reason.' );
		return;
	}

	echo esc_html( str_replace("'", '`', $content) );

}

?>