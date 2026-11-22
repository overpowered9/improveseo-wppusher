<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}


use ImproveSEO\View;

function get_post_by_project_id($project_id)
{
	global $wpdb;

	$post_id = $wpdb->get_var($wpdb->prepare(
		"SELECT post_id FROM {$wpdb->postmeta} 
         WHERE meta_key = 'improveseo_project_id' 
         AND meta_value = %s 
         LIMIT 1",
		$project_id
	));

	if ($post_id) {
		$post = get_post($post_id);
		if ($post && $post->post_status !== 'trash') {
			return $post;
		}
	}

	return null;
}

if (isset($_GET['post_preview']) && $_GET['post_preview'] == 'true' && isset($_GET['preview_id'])) {
	global $wpdb;
	$preview_id = intval($_GET['preview_id']);
	// Only ever act on a genuine preview project, identified by the dedicated
	// 'Preview' state — never on a real Draft/Published/Updated project.
	$preview_project = $wpdb->get_row($wpdb->prepare(
		"SELECT id, state, iteration, max_iterations FROM {$wpdb->prefix}improveseo_tasks WHERE id = %d AND state = 'Preview'",
		$preview_id
	));
	if ($preview_project && (int) $preview_project->iteration >= (int) $preview_project->max_iterations) {
		$export_url = admin_url("admin.php?page=improveseo_projects&action=export_preview_url&id={$preview_project->id}&noheader=true");
		header("Location:" . $export_url);
		exit;
	}
}

?>

<?php View::startSection('breadcrumbs') ?>

<a href="<?php echo esc_url( admin_url('admin.php?page=improveseo_dashboard') ); ?>">Improve SEO</a>

&raquo;

<span>Single Projects</span>

<?php View::endSection('breadcrumbs') ?>

<?php View::startSection('content') ?>

<?php View::render('import/import') ?>

<h1 class="hidden">Product Listing</h1>

<div class="global-wrap">
	<div class="head-bar">
		<img src="<?php echo esc_url( improveseo_logo_url() ); ?>" alt="ImproveSEO logo">
		<h1>ImproveSEO | <?php echo esc_html( IMPROVESEO_VERSION ); ?></h1>
	</div>
	<div class="box-top">
		<ul class="breadcrumb-seo">
			<li><a href="<?php echo esc_url( admin_url('admin.php?page=improveseo_dashboard') ); ?>">Improve SEO</a></li>
			<li>Single Projects</li>
		</ul>
	</div>
	<div class="iseo-search-sort-row">
		<form method="GET" action="" class="iseo-search-form">
			<input type="hidden" name="page" value="improveseo_projects">
			<input type="text" name="search" value="<?php echo  esc_attr($search) ?>"
				class="iseo-search-input" placeholder="Search Here">
			<button type="submit" class="iseo-search-btn">
				<img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/clarity_search-line.svg' ); ?>" alt="search">
			</button>
		</form>
		<?php if ($search): ?>
			<a href="<?php echo esc_url( admin_url('admin.php?page=improveseo_projects') ); ?>" class="iseo-clear-btn">&#x2715; Clear</a>
		<?php endif; ?>
		<?php
		$_sbase = admin_url('admin.php?page=improveseo_projects&paged=1' . ($search ? '&search=' . urlencode($search) : ''));
		$_name_order  = ($orderBy === 'name' && $order === 'ASC') ? 'DESC' : 'ASC';
		// "Date" sorts by Last Updated — the only date the list shows since Created At was removed.
		$_date_order  = ($orderBy === 'updated_at' && $order === 'ASC') ? 'DESC' : 'ASC';
		$_name_arrow  = $orderBy === 'name' ? ($order === 'ASC' ? ' ↑' : ' ↓') : '';
		$_date_arrow  = $orderBy === 'updated_at' ? ($order === 'ASC' ? ' ↑' : ' ↓') : '';
		?>
		<div class="iseo-sort-controls">
			<span class="iseo-sort-label">Sort by</span>
			<a href="<?php echo  esc_url($_sbase . '&orderBy=name&order=' . $_name_order) ?>"
				class="iseo-sort-pill<?php echo  $orderBy === 'name' ? ' iseo-sort-on' : '' ?>">Name<?php echo esc_html( $_name_arrow ); ?></a>
			<a href="<?php echo  esc_url($_sbase . '&orderBy=updated_at&order=' . $_date_order) ?>"
				class="iseo-sort-pill<?php echo  $orderBy === 'updated_at' ? ' iseo-sort-on' : '' ?>">Date<?php echo esc_html( $_date_arrow ); ?></a>
		</div>
		<div class="import-export-btn">
			<button onclick="window.location.href='<?php echo esc_url( admin_url('admin.php?page=improveseo_posting&action=create_post_single') ); ?>';"
				class="active">+ New Single Post</button>
		</div>
	</div>
	<div class="actions">
		<div>
			<button type="button" class="btn_delete" id="bulk-delete-btn">Delete Selected Projects</button>
		</div>
		<div class="pagination">
			<?php if ($page > 1): ?>
				<a href="<?php echo esc_url( admin_url('admin.php?page=improveseo_projects' . ($search ? '&search=' . urlencode($search) : '') . '&orderBy=' . urlencode($orderBy) . '&order=' . urlencode($order) . '&paged=' . ($page - 1)) ); ?>"
					class="prev pagination-btn">
					< Prev</a>
					<?php else: ?>
						<span class="prev pagination-btn disabled">
							< Prev</span>
							<?php endif; ?>

							<?php
							// Calculate pagination range
							$start_page = max(1, $page - 2);
							$end_page = min($pages, $page + 2);

							// Show first page if we're not showing it
							if ($start_page > 1): ?>
								<a href="<?php echo esc_url( admin_url('admin.php?page=improveseo_projects' . ($search ? '&search=' . urlencode($search) : '') . '&orderBy=' . urlencode($orderBy) . '&order=' . urlencode($order) . '&paged=1') ); ?>"
									class="pagination-btn">1</a>
								<?php if ($start_page > 2): ?>
									<span class="pagination-btn">...</span>
								<?php endif; ?>
							<?php endif; ?>

							<?php for ($i = $start_page; $i <= $end_page; $i++): ?>
								<?php if ($i == $page): ?>
									<button class="pagination-btn active"><?php echo esc_html( $i ); ?></button>
								<?php else: ?>
									<a href="<?php echo esc_url( admin_url('admin.php?page=improveseo_projects' . ($search ? '&search=' . urlencode($search) : '') . '&orderBy=' . urlencode($orderBy) . '&order=' . urlencode($order) . '&paged=' . $i) ); ?>"
										class="pagination-btn"><?php echo esc_html( $i ); ?></a>
								<?php endif; ?>
							<?php endfor; ?>

							<?php
							// Show last page if we're not showing it
							if ($end_page < $pages): ?>
								<?php if ($end_page < $pages - 1): ?>
									<span class="pagination-btn">...</span>
								<?php endif; ?>
								<a href="<?php echo esc_url( admin_url('admin.php?page=improveseo_projects' . ($search ? '&search=' . urlencode($search) : '') . '&orderBy=' . urlencode($orderBy) . '&order=' . urlencode($order) . '&paged=' . $pages) ); ?>"
									class="pagination-btn"><?php echo esc_html( $pages ); ?></a>
							<?php endif; ?>

							<?php if ($page < $pages): ?>
								<a href="<?php echo esc_url( admin_url('admin.php?page=improveseo_projects' . ($search ? '&search=' . urlencode($search) : '') . '&orderBy=' . urlencode($orderBy) . '&order=' . urlencode($order) . '&paged=' . ($page + 1)) ); ?>"
									class="next pagination-btn">Next ></a>
							<?php else: ?>
								<span class="next pagination-btn disabled">Next ></span>
							<?php endif; ?>
		</div>
		<div class="import-export">
			<p>Showing <?php echo esc_html( (($page - 1) * $limit) + 1 ) ?> to <?php echo esc_html( min($page * $limit, $total) ) ?> of <?php echo esc_html( $total ); ?> Items
			</p>
		</div>
	</div>
	<div class="improve-seo-container">
		<div class="project-lists">
			<form id="bulk-delete-form" method="POST" action="<?php echo esc_url( admin_url('admin.php?page=improveseo_projects') ); ?>">
				<?php wp_nonce_field('bulk_delete_projects', 'bulk_delete_nonce'); ?>
				<input type="hidden" name="action" value="bulk_delete">

				<div class="table-responsive">
					<table class="table project_table_listing">
						<?php
						// Build a base URL that preserves search and resets to page 1
						$sort_base = admin_url('admin.php?page=improveseo_projects&paged=1' . ($search ? '&search=' . urlencode($search) : ''));
						function iseo_sort_link($base, $col, $label, $currentCol, $currentOrder) {
							$nextOrder = ($currentCol === $col && $currentOrder === 'ASC') ? 'DESC' : 'ASC';
							$url = $base . '&orderBy=' . $col . '&order=' . $nextOrder;
							$arrow = '';
							if ($currentCol === $col) {
								$arrow = $currentOrder === 'ASC' ? ' ↑' : ' ↓';
							}
							return '<a href="' . esc_url($url) . '" style="color:inherit; text-decoration:none; white-space:nowrap;">' . esc_html($label) . $arrow . '</a>';
						}
						?>
						<thead>
							<tr>
								<th>
									<label class="checkbox style-c" for="cb-select-all">
										<input type="checkbox" id="cb-select-all">
										<div class="checkbox__checkmark"></div>
									</label>
									<h4><?php echo iseo_sort_link($sort_base, 'name', 'Project Name', $orderBy, $order); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns a complete <a> built from esc_url()/esc_html() parts ?></h4>
								</th>
								<th><?php echo iseo_sort_link($sort_base, 'keyword', 'Keyword', $orderBy, $order); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns a complete <a> built from esc_url()/esc_html() parts ?></th>
								<th><?php echo iseo_sort_link($sort_base, 'updated_at', 'Last Updated', $orderBy, $order); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns a complete <a> built from esc_url()/esc_html() parts ?></th>
								<th>Post Status</th>
								<th>Action</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($projects as $project): ?>
								<tr>
									<td data-label="Name">
										<div class="styling_projects_name_td">
											<label class="checkbox style-c">
												<input id="cb-select-<?php echo esc_attr( $project->id ); ?>" type="checkbox"
													name="project_ids[]" value="<?php echo esc_attr( $project->id ); ?>"
													class="project-checkbox">
												<div class="checkbox__checkmark"></div>
											</label>
											<h4 class="iseo-project-name" data-id="<?php echo (int) $project->id; ?>"><?php echo esc_html( $project->name ); ?></h4>
											<button type="button" class="iseo-rename-btn" data-id="<?php echo (int) $project->id; ?>" title="Rename project"
												style="background:none;border:none;cursor:pointer;padding:2px 4px;color:#aaa;font-size:14px;line-height:1;margin-left:6px;align-self:center;">&#9998;</button>
										</div>
									</td>
									<?php // seed_keyword is decoded from the project's options by the controller (modules/projects.php). ?>
									<td data-label="Keyword"><?php echo ( '' !== $project->seed_keyword ) ? esc_html( $project->seed_keyword ) : '&mdash;'; ?></td>
									<td data-label="Last Updated"><?php
									$date = new DateTime($project->updated_at);
									echo esc_html( $date->format('m/d/Y H:i:s') );
									?></td>
									<td data-label="Status" class="status finished">

										<?php
										if ($project->state == 'Draft')
											echo 'Draft';
										else {
											if ($project->iteration >= $project->max_iterations)
												echo '<p class="post-fd">Published</p>';
											else {
												$updated = strtotime($project->updated_at);
												if ($project->deleted_at == '1970-01-01 11:11:11')
													echo '<p class="post-fd">Canceled</p>';
												elseif (time() - $updated > 1200)
													echo '<p class="post-fd">Paused</p>';
												else
													echo 'Processing';
											}
										}
										?>
									</td>
									<?php
									// The unlabeled column that used to sit here (Publish / Update posts /
									// Edit Draft buttons) is gone; those actions now live in this row's
									// action menu below. build_project()/update_project() read the project's
									// max iterations from this hidden input, so it moves here with them.
									?>
									<td style="width: 4%;" scope="col" data-label="Action" class="actions-btn">
										<input type="hidden" name="max-iterations" id="max-iterations"
											data-project="<?php echo esc_attr( $project->id ); ?>"
											value="<?php echo esc_attr( $project->max_iterations ); ?>" />
										<a href="#" class="action-btn-pop">
											<img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/ri_more-2-fill.svg' ); ?>"
												alt="ri_more-2-fill">
										</a>
										<div class="actionpopup">
											<div class="popup-arrow"></div>
											<ul class="popup-menu">
												<li>
													<?php
													// Top item. A post that is live (or private/scheduled, which an admin
													// can open) gets View Post. A draft has no public page to open: a Draft
													// project has no post at all until it is published, and a post still in
													// draft/pending 404s for visitors. Those get Preview Post instead, the
													// same in-modal preview as the Project Details page
													// (views/projects/preview-modal.php).
													$associated_post = get_post_by_project_id($project->id);
													$post_is_draft   = $associated_post && in_array($associated_post->post_status, array('draft', 'pending', 'auto-draft'), true);
													if ($associated_post && !$post_is_draft): ?>
														<a href="<?php echo esc_url( get_permalink($associated_post->ID) ) ?>" target="_blank" rel="noopener"
															style="max-width: max-content !important;" class="popup-link">
															View Post
														</a>
													<?php elseif ($project->state == 'Draft' || $post_is_draft): ?>
														<a href="#" onclick="iseoPreviewProject(<?php echo (int) $project->id; ?>); return false;"
															style="max-width: max-content !important;" class="popup-link">
															Preview Post
														</a>
													<?php else: ?>
														<span
															style="max-width: max-content !important; color: #999; cursor: not-allowed;"
															class="popup-link disabled">
															No Post Created
														</span>
													<?php endif; ?>
												</li>
												<?php
												// Menu order: View/Preview Post, Edit Post, (state-specific actions), View Details, Delete Post.
												// Once a post exists it is edited in WordPress — the plugin's draft editor would
												// only redirect there (improveseo_redirect_edit_post_to_wp) — so a row gets one
												// edit entry, never both.
												$edit_link = $associated_post ? get_edit_post_link($associated_post->ID, 'raw') : '';
												if ($edit_link): ?>
												<li><a target="_blank" rel="noopener"
														href="<?php echo  esc_url($edit_link) ?>"
														style="max-width: max-content !important;" class="popup-link">Edit
														Post</a>
												</li>
												<?php elseif ($project->state == 'Draft'): ?>
												<li><a href="<?php echo esc_url( admin_url('admin.php?page=improveseo_dashboard&action=edit_post&id=' . $project->id) ); ?>"
														style="max-width: max-content !important;" class="popup-link">Edit Draft Post</a></li>
												<?php endif; ?>
												<?php if ($project->state == 'Published' && $project->iteration < $project->max_iterations): ?>
												<li><a href="javascript:build_project(<?php echo esc_attr( $project->id ); ?>)"
														data-iseo-confirm="<?php echo esc_attr__( 'Publish this post now?', 'improveseo' ); ?>"
														data-iseo-confirm-title="<?php echo esc_attr__( 'Publish post', 'improveseo' ); ?>"
														data-iseo-confirm-label="<?php echo esc_attr__( 'Publish', 'improveseo' ); ?>"
														style="max-width: max-content !important;" class="popup-link">Publish</a></li>
												<?php endif; ?>
												<?php if ($project->state == 'Updated' && $project->iteration < $project->max_iterations): ?>
												<li><a href="javascript:update_project(<?php echo esc_attr( $project->id ); ?>)"
														style="max-width: max-content !important;" class="popup-link">Update posts</a></li>
												<?php endif; ?>
												<li><a href="<?php echo esc_url( admin_url('admin.php?page=improveseo_projects&action=view_details&id=' . $project->id) ); ?>" style="max-width: max-content !important;"
														class="popup-link">View Details</a></li>
												<?php
												// Same tab, behind a confirmation, and nonce'd — the delete action checks it
												// (modules/projects.php). "Delete Selected Projects" already asks first, and
												// deleting one project is just as permanent.
												$delete_url = wp_nonce_url(
													admin_url('admin.php?page=improveseo_projects&action=delete&id=' . (int) $project->id . '&noheader=true'),
													'improveseo_delete_project_' . (int) $project->id
												);
												$delete_confirm = sprintf(
													$associated_post
														? 'Are you sure you want to delete "%s"? Its WordPress post/page will be deleted too. This action cannot be undone.'
														: 'Are you sure you want to delete "%s"? This action cannot be undone.',
													$project->name
												);
												?>
												<li style="margin: 0px !important;"><a
														href="<?php echo esc_url( $delete_url ); ?>"
														data-iseo-confirm="<?php echo esc_attr( $delete_confirm ); ?>"
														data-iseo-confirm-title="<?php echo esc_attr__( 'Delete project', 'improveseo' ); ?>"
														data-iseo-confirm-label="<?php echo esc_attr__( 'Delete', 'improveseo' ); ?>"
														data-iseo-confirm-variant="destructive"
														style="max-width: max-content !important;"
														class="popup-link delete-link">Delete Post</a></li>
											</ul>
										</div>

									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</form>
		</div>
	</div>
</div>

<script type="text/javascript">
	function build_project(id) {
		jQuery('.show_loading').css("display", "block");
		jQuery(".show_loading h1")
			.html("Building project.... in progress");
		start_build(id);
	}
	var numm;

	function start_build(ids) {
		var max_iterations = parseInt(jQuery('#max-iterations').val());
		// wp_json_encode() rather than esc_url(): this lands inside a <script> block,
		// where there is no HTML entity decoding, so esc_url() would leave a literal
		// &amp; in the query string and the built URL would 404. wp_json_encode()
		// emits a complete, correctly quoted JS string literal.
		var export_url = <?php echo wp_json_encode( admin_url( 'admin.php?page=improveseo_projects&action=export_preview_url&id=' ) ); ?>;
		jQuery
			.ajax({
				url: "<?php echo esc_url( admin_url("admin-ajax.php") ); ?>",
				data: ({
					action: 'workdex_builder_ajax',
					nonce: '<?php echo esc_js( wp_create_nonce( 'improveseo_ajax' ) ); ?>',
					page: 100,
					ajax: 1,
					id: ids
				}),
				success: function (data) {
					jQuery(".show_loading h1")
						.html("Building project.... in progress");
					jQuery(".show_loading h2")
						.html("Posts generated by now " + data);
					var is_preview_available = jQuery('#is_preview_available').val();
					if (max_iterations > 100) {
						if (numm == data) {
							jQuery('.show_loading').css("display", "none");
							if (is_preview_available == "yes") {
								window.location.href = export_url + ids + '&noheader=true';
							}
						} else {
							numm = data;
							setTimeout("start_build(" + ids + ")", 100);
						}
						location.reload(true);
					} else {

						if (is_preview_available == "yes") {
							jQuery(".show_loading h1").html("Exporting posts. Please wait");
							jQuery(".show_loading h2").html("");
							window.location.href = export_url + ids + '&noheader=true';
						} else if (window.iseoV3OpenAfterBuild) {
							// RO9: open the v3 post (saved as a draft) in the editor.
							window.location.href = window.iseoV3OpenAfterBuild;
						} else {
							setTimeout(function () {
								jQuery('.show_loading').css("display", "none");
								location.reload(true);
							}, 100);
						}
					}
				}
			});
	}

	function update_project(id) {
		jQuery('.show_loading').css("display", "block");
		jQuery(".show_loading h1")
			.html("Updating project.... in progress");
		start_update(id);
	}
	var numm_update;

	function start_update(ids) {

		var new_location = "<?php echo esc_url( admin_url('admin.php?page=improveseo_projects') ); ?>";
		var max_iterations = parseInt(jQuery('#max-iterations[data-project="' + ids + '"]').val());
		jQuery.ajax({
			url: "<?php echo esc_url( admin_url("admin-ajax.php") ); ?>",
			data: ({
				action: 'workdex_builder_update_ajax',
				nonce: '<?php echo esc_js( wp_create_nonce( 'improveseo_ajax' ) ); ?>',
				page: 100,
				ajax: 1,
				id: ids
			}),
			success: function (data) {
				jQuery(".show_loading h1")
					.html("Updating posts.... in progress");
				jQuery(".show_loading h2")
					.html("Posts generated by now " + data + '/' + max_iterations);

				if (numm_update == data) {
					jQuery('.show_loading').css("display", "none");
				} else {
					numm_update = data;
					if (max_iterations < data) {
						setTimeout("start_update(" + ids + ")", 500);
					}
				}
				if (max_iterations == data) {
					// RO9: a v3 single-wizard post (saved as a draft) opens in the editor.
					window.location.href = window.iseoV3OpenAfterBuild ? window.iseoV3OpenAfterBuild : new_location;
				} else {
					location.reload(true);
				}
			}
		});
	}
	jQuery('#cb-select-all').click(function (e) {
		jQuery("input[type=checkbox]").prop('checked', jQuery(this).prop('checked'));
	});

	jQuery(document).ready(function ($) {
		$('#cb-select-all').click(function (e) {
			$('.project-checkbox').prop('checked', $(this).prop('checked'));
			updateDeleteButtonState();
		});

		$(document).on('change', '.project-checkbox', function () {
			updateSelectAllState();
			updateDeleteButtonState();
		});

		function updateSelectAllState() {
			var totalCheckboxes = $('.project-checkbox').length;
			var checkedCheckboxes = $('.project-checkbox:checked').length;

			$('#cb-select-all').prop('checked', totalCheckboxes === checkedCheckboxes);
			$('#cb-select-all').prop('indeterminate', checkedCheckboxes > 0 && checkedCheckboxes < totalCheckboxes);
		}

		function updateDeleteButtonState() {
			var checkedCount = $('.project-checkbox:checked').length;
			if (checkedCount > 0) {
				$('#bulk-delete-btn').prop('disabled', false).text('Delete ' + checkedCount + ' Selected Project' + (checkedCount > 1 ? 's' : ''));
			} else {
				$('#bulk-delete-btn').prop('disabled', true).text('Delete Selected Projects');
			}
		}

		$('#bulk-delete-btn').click(function () {
			var checkedBoxes = $('.project-checkbox:checked');
			if (checkedBoxes.length === 0) {
				iseoModal.warning({ title: '<?php echo esc_js( __( 'No projects selected', 'improveseo' ) ); ?>', message: 'Please select at least one project to delete.' });
				return;
			}

			var projectNames = [];
			checkedBoxes.each(function () {
				var row = $(this).closest('tr');
				// Target the name by its class rather than by tag name, so the lookup does
				// not break if the heading element ever changes; row.find('h4') would then
				// return nothing and the confirmation dialog would list blank names.
				var projectName = row.find('.iseo-project-name').text();
				projectNames.push(projectName);
			});

			var confirmMessage = 'Are you sure you want to delete the following ' + checkedBoxes.length + ' project(s)?\n\n';
			confirmMessage += projectNames.join('\n');
			confirmMessage += '\n\nThis action cannot be undone.';

			iseoModal.destructive({
				title: '<?php echo esc_js( __( 'Delete projects', 'improveseo' ) ); ?>',
				message: confirmMessage,
				primary: { label: '<?php echo esc_js( __( 'Delete', 'improveseo' ) ); ?>' }
			}).then(function (ok) {
				if (!ok) { return; }
				$('#bulk-delete-form').submit();
			});
		});

		updateDeleteButtonState();

		// ── Inline rename ──
		// Mirrors the bulk projects list (views/bulkprojects/index.php): a pencil
		// beside the name swaps it for an input with Save/Cancel, rather than the
		// row action menu + window.prompt this used to use.
		$(document).on('click', '.iseo-rename-btn', function (e) {
			e.stopPropagation();
			var btn      = $(this);
			var nameEl   = btn.siblings('.iseo-project-name');
			var id       = btn.data('id');
			var current  = nameEl.text().trim();

			// Already editing
			if (btn.data('editing')) return;
			btn.data('editing', true);

			var input  = $('<input type="text" class="iseo-rename-input">').val(current)
				.css({ padding:'4px 8px', border:'1px solid #1C7293', borderRadius:'4px', fontSize:'13px', minWidth:'160px' });
			var save   = $('<button type="button" class="iseo-rename-save active" style="margin-left:6px;padding:4px 10px;font-size:12px;">Save</button>');
			var cancel = $('<button type="button" class="iseo-rename-cancel" style="margin-left:4px;padding:4px 10px;font-size:12px;background:none;border:1px solid #ccc;border-radius:50px;cursor:pointer;">Cancel</button>');

			nameEl.hide();
			btn.hide();
			nameEl.after(input, save, cancel);
			input.focus().select();

			// Shown under the input when the server refuses the name (e.g. another project
			// already has it); the editor stays open so the user can pick another.
			var error = $('<div class="iseo-rename-error" role="alert"></div>')
				.css({ flexBasis:'100%', boxSizing:'border-box', color:'#d63638', fontSize:'13px', lineHeight:'1.4', marginTop:'6px' }).hide();

			function stopEdit() {
				input.remove(); save.remove(); cancel.remove(); error.remove();
				nameEl.show(); btn.show();
				btn.data('editing', false);
			}

			function showError(msg) {
				error.text(msg).show();
				// The message wraps onto its own line, which starts under the row's checkbox;
				// indent it so it starts where the text inside the input does, in the input's size.
				error.css('paddingLeft', 0);
				var textLeft = input[0].getBoundingClientRect().left
					+ (parseFloat(input.css('borderLeftWidth')) || 0)
					+ (parseFloat(input.css('paddingLeft')) || 0);
				error.css('paddingLeft', Math.max(0, Math.round(textLeft - error[0].getBoundingClientRect().left)) + 'px');
				input.css('borderColor', '#d63638').focus().select();
				save.prop('disabled', false).text('Save');
			}

			nameEl.parent().css('flexWrap', 'wrap');
			cancel.after(error);
			cancel.on('click', stopEdit);
			input.on('input', function () { error.hide(); input.css('borderColor', '#1C7293'); });

			save.on('click', function () {
				var newName = input.val().trim();
				if (!newName) { input.focus(); return; }
				if (newName === current) { stopEdit(); return; }
				save.prop('disabled', true).text('Saving…');
				$.post(ajaxurl, {
					action: 'rename_project',
					id:     id,
					name:   newName,
					nonce:  '<?php echo esc_js(wp_create_nonce("rename_project_nonce")); ?>'
				}, function (res) {
					if (res && res.success) {
						nameEl.text(res.data.name);
						stopEdit();
					} else {
						showError((res && typeof res.data === 'string') ? res.data : 'The project could not be renamed. Please try again.');
					}
				}).fail(function () {
					showError('The project could not be renamed. Please try again.');
				});
			});

			input.on('keydown', function (e) {
				if (e.which === 13) save.trigger('click');
				if (e.which === 27) stopEdit();
			});
		});

		// Pencil highlights on hover, same as the bulk list.
		$(document).on('mouseenter', '.iseo-rename-btn', function () {
			$(this).css('color', '#1C7293');
		}).on('mouseleave', '.iseo-rename-btn', function () {
			$(this).css('color', '#aaa');
		});
	});
</script>

<?php // Row-level "Preview Post" (Draft rows): the in-modal preview, shared with Project Details. ?>
<?php View::render('projects.preview-modal'); ?>

<!-- Building Post Preview -->
<?php

if (isset($_GET['post_preview']) && $_GET['post_preview'] == 'true' && isset($_GET['preview_id'])) {

	global $wpdb;
	$preview_id = intval($_GET['preview_id']);
	$preview_project = $wpdb->get_row($wpdb->prepare(
		"SELECT id, state, iteration, max_iterations FROM {$wpdb->prefix}improveseo_tasks WHERE id = %d AND state = 'Preview'",
		$preview_id
	));

	if ($preview_project && (int) $preview_project->iteration < (int) $preview_project->max_iterations) { ?>

		<script type="text/javascript">
			build_project(<?php echo (int) $preview_project->id ?>);
		</script>
		<?php
	}
}


if (isset($_GET['create_build_id']) || isset($_GET['build_posts_id'])) { ?>
	<?php
	// RO9 (Content v3): a v3 single-wizard project opens its draft post in the editor once built
	// (the single wizard's Submit arrives with build_posts_id; a new project with create_build_id).
	$iseo_v3_build_id = intval( isset( $_GET['create_build_id'] ) ? $_GET['create_build_id'] : $_GET['build_posts_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only; the open step verifies its own nonce.
	$iseo_v3_build    = ( new \ImproveSEO\Models\Task() )->find( $iseo_v3_build_id );
	if ( $iseo_v3_build && function_exists( 'improveseo_v3_is_single_project' ) && improveseo_v3_is_single_project( $iseo_v3_build->options ) ) :
		?>
	<script type='text/javascript'>
		window.iseoV3OpenAfterBuild = <?php echo wp_json_encode( add_query_arg( array( 'iseo_v3_open_post' => $iseo_v3_build_id, '_iseo_nonce' => wp_create_nonce( 'iseo_v3_open_post_' . $iseo_v3_build_id ) ), admin_url( 'admin.php?page=improveseo_projects' ) ) ); ?>;
	</script>
	<?php endif; ?>
<?php } ?>
<?php if (isset($_GET['create_build_id'])) { ?>

	<script type='text/javascript'>
		build_project(<?php echo  intval($_GET['create_build_id']) ?>);
	</script>

<?php } elseif (isset($_GET['build_posts_id'])) { ?>

	<script type='text/javascript'>
		update_project(<?php echo  intval($_GET['build_posts_id']) ?>);
	</script>

<?php } ?>
<?php View::endSection('content') ?>
<?php View::make('layouts.main') ?>