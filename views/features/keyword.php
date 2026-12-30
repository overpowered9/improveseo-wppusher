<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}


use ImproveSEO\View;

?>

<?php View::startSection('breadcrumbs') ?>

<a href="<?php echo esc_url( admin_url('admin.php?page=improveseo_dashboard') ); ?>">Improve SEO</a>

&raquo;

<span>Keyword Generator</span>

<?php View::endSection('breadcrumbs') ?>

<?php View::startSection('content') ?>

<style>
/* Clear and Save Results buttons hover state */
input.keyword_clear_btn:hover,
input.clear-search-results.keyword_clear_btn:hover {
    color: #fff !important;
    background-color: #ff4d4f !important;
}

input.keyword_save_result_btn:hover,
input.sw-save-search-results.keyword_save_result_btn:hover {
    color: #fff !important;
    background-color: #59c174 !important;
}
</style>

<h2 class="hidden">Keyword Generator</h2>

    <div class="global-wrap">
        <div class="head-bar">
            <img src="<?php echo esc_url( improveseo_logo_url() ); ?>" alt="ImproveSEO logo">
            <h1>ImproveSEO | <?php echo esc_html( IMPROVESEO_VERSION ); ?></h1>
        </div>
        <div class="box-top">
            <ul class="breadcrumb-seo">
                <li><a href="#">Improve SEO</a></li>
                <li> Keyword Generator</li>
                

            </ul>
        </div>
        <?php
        // Keyword Finder (user view; modules/keyword-finder.php, assets/js/keyword-finder.js).
        // Keyword, verdict, one-line reason and "Write this post"; no volume, score or cost.
        if ( function_exists( 'improveseo_keyword_finder_enabled' ) && improveseo_keyword_finder_enabled() ) :
            $iseo_kf_area  = improveseo_keyword_finder_area();
            $iseo_kf_label = improveseo_keyword_finder_area_label( $iseo_kf_area );
            // The Finder is hidden: the Keyword Plan below gives the same keywords, cleaned and grouped
            // into pages (31 Dec 2026). The filter brings it back if ever needed.
            if ( apply_filters( 'improveseo_show_keyword_finder', false ) ) :
            ?>
        <div class="improve-seo-form-box iseo-kf" id="iseo-kf">
            <div class="iseo-kf-intro">
                <h2 class="iseo-kf-title"><?php esc_html_e( 'Keyword Finder', 'improveseo' ); ?></h2>
                <p class="iseo-kf-sub"><?php esc_html_e( 'Post ideas your customers search for, with a verdict on each.', 'improveseo' ); ?></p>
            </div>
            <form class="iseo-kf-form" onsubmit="return false;">
                <div class="iseo-kf-field iseo-kf-field--seed">
                    <label for="iseo-kf-seed"><?php esc_html_e( 'Keyword', 'improveseo' ); ?></label>
                    <input type="text" id="iseo-kf-seed" maxlength="200" placeholder="<?php esc_attr_e( 'e.g. your main service', 'improveseo' ); ?>">
                </div>
                <div class="iseo-kf-field iseo-kf-field--where">
                    <span class="iseo-kf-label"><?php esc_html_e( 'Where', 'improveseo' ); ?></span>
                    <?php if ( '' !== $iseo_kf_label ) : ?>
                        <p class="iseo-kf-area">
                            <?php
                            /* translators: %s: the service area, e.g. "Tampa, FL and 3 more towns" */
                            echo esc_html( sprintf( __( 'Your service area: %s', 'improveseo' ), $iseo_kf_label ) );
                            ?>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=improveseo_settings' ) . '#iseo-business-details' ); ?>"><?php esc_html_e( 'Change', 'improveseo' ); ?></a>
                        </p>
                        <label class="iseo-kf-nationwide">
                            <input type="checkbox" id="iseo-kf-nationwide" value="1">
                            <?php esc_html_e( 'Search nationwide instead', 'improveseo' ); ?>
                        </label>
                    <?php else : ?>
                        <p class="iseo-kf-area">
                            <?php esc_html_e( 'Nationwide.', 'improveseo' ); ?>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=improveseo_settings' ) . '#iseo-business-details' ); ?>"><?php esc_html_e( 'Set your service area', 'improveseo' ); ?></a>
                        </p>
                    <?php endif; ?>
                </div>
                <div class="iseo-kf-field iseo-kf-field--go">
                    <button type="button" id="iseo-kf-go" class="iseo-kf-go"><?php esc_html_e( 'Find keywords', 'improveseo' ); ?></button>
                </div>
            </form>
            <p class="iseo-kf-left" aria-live="polite" hidden></p>
            <div class="iseo-kf-state" role="status" hidden></div>
            <div class="iseo-kf-results" hidden>
                <div class="iseo-kf-head">
                    <p class="iseo-kf-heading"></p>
                    <div class="iseo-kf-toolbar">
                        <span class="iseo-kf-count" aria-live="polite"></span>
                        <button type="button" class="iseo-kf-save" disabled><?php esc_html_e( 'Save as keyword list', 'improveseo' ); ?></button>
                        <button type="button" class="iseo-kf-bulk" disabled><?php esc_html_e( 'Create bulk project', 'improveseo' ); ?></button>
                    </div>
                </div>
                <p class="iseo-kf-note" hidden></p>
                <div class="iseo-kf-wrap"></div>
                <div class="iseo-kf-tip" hidden></div>
            </div>
        </div>
        <?php endif; // improveseo_show_keyword_finder ?>
        <?php
        // Keyword plan (modules/keyword-plan.php, assets/js/keyword-plan.js): the pages worth writing
        // for one service, grouped and checked against page one of Google. No figures are shown.
        if ( function_exists( 'improveseo_ajax_keyword_plan_start' ) ) :
            ?>
        <div class="improve-seo-form-box iseo-kp" id="iseo-kp">
            <div class="iseo-kf-intro">
                <h2 class="iseo-kf-title"><?php esc_html_e( 'Keyword Plan', 'improveseo' ); ?></h2>
                <p class="iseo-kf-sub"><?php esc_html_e( 'The pages worth writing for one service: your service pages first, then the articles that support them. Each page lists the searches it covers and what to put on it.', 'improveseo' ); ?></p>
            </div>
            <form class="iseo-kf-form" onsubmit="return false;">
                <div class="iseo-kf-field iseo-kf-field--seed">
                    <label for="iseo-kp-seed"><?php esc_html_e( 'Main service', 'improveseo' ); ?></label>
                    <input type="text" id="iseo-kp-seed" maxlength="200" placeholder="<?php esc_attr_e( 'e.g. roof repair', 'improveseo' ); ?>">
                </div>
                <div class="iseo-kf-field iseo-kf-field--where">
                    <span class="iseo-kf-label"><?php esc_html_e( 'Where', 'improveseo' ); ?></span>
                    <?php if ( '' !== $iseo_kf_label ) : ?>
                    <p class="iseo-kf-area">
                        <?php
                        /* translators: %s: the service area, e.g. "Tampa, FL and 3 more towns" */
                        echo esc_html( sprintf( __( 'Your service area: %s', 'improveseo' ), $iseo_kf_label ) );
                        ?>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=improveseo_settings' ) . '#iseo-business-details' ); ?>"><?php esc_html_e( 'Change', 'improveseo' ); ?></a>
                    </p>
                    <label class="iseo-kf-nationwide">
                        <input type="checkbox" id="iseo-kp-nationwide" value="1">
                        <?php esc_html_e( 'Plan nationwide instead', 'improveseo' ); ?>
                    </label>
                    <?php else : ?>
                    <p class="iseo-kf-area">
                        <?php esc_html_e( 'Nationwide.', 'improveseo' ); ?>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=improveseo_settings' ) . '#iseo-business-details' ); ?>"><?php esc_html_e( 'Set your service area', 'improveseo' ); ?></a>
                    </p>
                    <?php endif; ?>
                </div>
                <div class="iseo-kf-field iseo-kf-field--go">
                    <button type="button" id="iseo-kp-go" class="iseo-kf-go"><?php esc_html_e( 'Make a plan', 'improveseo' ); ?></button>
                </div>
            </form>
            <div class="iseo-kp-state" role="status" aria-live="polite" hidden></div>
            <div class="iseo-kp-plan" hidden>
                <p class="iseo-kp-heading"></p>
                <p class="iseo-kp-note" hidden></p>
                <div class="iseo-kp-pages"></div>
            </div>
            <details class="iseo-kp-saved">
                <summary><?php esc_html_e( 'Your saved plans', 'improveseo' ); ?></summary>
                <div class="iseo-kp-saved-list"></div>
            </details>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        <?php
        // The old AI Keyword Generator (22 Dec 2026): hidden wherever the Keyword Finder and Keyword
        // Plan are on. It invents keyword ideas with no search data; the Finder gives real ones
        // (and saves keyword lists for bulk projects), the Plan turns them into pages. Sites
        // without the Finder keep it: there it is still the only keyword tool. Saved keyword lists
        // below stay on every site.
        $iseo_show_old_generator = ! ( function_exists( 'improveseo_keyword_finder_enabled' ) && improveseo_keyword_finder_enabled() );
        if ( $iseo_show_old_generator ) :
            ?>
        <div class="improve-seo-form-box" style="padding-bottom: 0;">
            <form class="improve-seo-form-global">
                <div class="seo-form-field">
                    <label> Seed Keyword </label>
                    <input type="text" id="input" class="sw-project-name keyword_input" placeholder="Write your Seed Keywords here"> 
                </div> 
                <div class="seo-form-field">
                    <label> Results </label>
                    <textarea type="text" id="output" rows="5" class="textarea-control sw-output-ta keyword_input" placeholder="" style="height: 140px;"></textarea>
                </div>
                <div class="seo-form-field">
                    <?php // One row, in the order the job is done: generate, keep, start over, leave.
                          // IDs and classes are unchanged — wt-script.js binds Save/Clear by class and
                          // generate() reads #startjob. Cancel is the old "View Keyword lists" button:
                          // same destination, now worded and styled as the way out. ?>
                    <div class="iseo-kwg-actions">
                        <input id="startjob" onclick="generate();" type="button" value="Generate Keywords">
                        <input type="button" class="sw-save-search-results keyword_save_result_btn" value="Save Results">
                        <input type="button" class="clear-search-results keyword_clear_btn" value="Clear Results">
                        <input id="viewkeywordlists" type="button" onclick="window.location.href='<?php echo esc_url( admin_url('admin.php?page=improveseo_lists') ); ?>'" value="Cancel" class="view-keyword-lists-btn iseo-kwg-cancel">
                    </div>
                </div>
                <?php
                // Search volume / difficulty / intent for the generated keywords, filled by
                // assets/js/keyword-metrics.js after generate() succeeds. The hidden input
                // mirrors the latest metrics so Save Results (wt-script.js) stores them with
                // the list. Hidden until there is something to show.
                ?>
                <input type="hidden" id="iseo_kw_metrics_json" value="">
                <div id="iseo-kw-metrics" class="iseo-kwm" hidden>
                    <div class="iseo-kwm-head">
                        <div>
                            <p class="iseo-kwm-title"><?php esc_html_e( 'Search data', 'improveseo' ); ?></p>
                            <p class="iseo-kwm-note"><?php esc_html_e( 'National (US) figures. Town-level data is not available yet.', 'improveseo' ); ?></p>
                        </div>
                        <div class="iseo-kwm-toolbar">
                            <span class="iseo-kwm-count" aria-live="polite"></span>
                            <button type="button" class="iseo-kwm-bulk" disabled><?php esc_html_e( 'Create bulk project', 'improveseo' ); ?></button>
                        </div>
                    </div>
                    <div class="iseo-kwm-state" hidden></div>
                    <div class="iseo-kwm-wrap" hidden></div>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>

   
    <?php
                
                wt_load_templates('sw-all-saved-keywords.php')
                
                ?>
                <script>
    var maxKeywords = 30; // Limit keywords to 30

    function generate()
    {
        console.log("🔵 KEYWORD.PHP: generate() called from views/features/keyword.php");

        var seed = (jQuery('#input').val() || '').trim();
        if (!seed) {
            iseoModal.warning({ title: '<?php echo esc_js( __( 'Seed keyword required', 'improveseo' ) ); ?>', message: 'Please enter a seed keyword first.' });
            return;
        }

        // Keyword lists are free, but they are generated on the ImproveSEO server, which needs
        // this site's API Key and Site Code — so an unconnected site gets the same connect modal
        // every other generation surface shows, not a bare alert() naming a screen.
        if (typeof iseoRequireConnection === 'function' && !iseoRequireConnection()) {
            return;
        }

        var apiKey = '<?php echo esc_js(get_option("improveseo_api_key")); ?>';
        var siteCode = '<?php echo esc_js(get_option("improveseo_site_code")); ?>';
        if (!apiKey || !siteCode) {
            // Reached only if the guard helper is unavailable on this screen.
            iseoModal.error({ title: '<?php echo esc_js( __( 'API credentials missing', 'improveseo' ) ); ?>', message: 'Missing API credentials. Please configure API Key and Site Code in settings.' });
            return;
        }

        var btn = jQuery('#startjob');
        if (btn.prop('disabled')) {
            return;
        }
        var originalLabel = btn.val();
        btn.prop('disabled', true).val('Generating...');

        jQuery.ajax({
            url: 'https://imporve-seo-admin-server-nzbm.onrender.com/api/v1/generate/generatekeyword',
            type: 'POST',
            contentType: 'application/json',
            timeout: 90000,
            headers: {
                // Deliberately NO X-Site-Domain here, unlike the plugin's server-side calls.
                // This request goes browser → admin server, so adding a custom header would
                // put it in the CORS preflight, and a plugin update that landed BEFORE the
                // server's allow-list was deployed would break keyword generation outright.
                // The browser already sends Origin on a cross-origin request, which the
                // server's domain check reads as its fallback signal — same enforcement,
                // no deploy-order coupling.
                'X-API-Key': apiKey,
                'X-Site-Code': siteCode
            },
            data: JSON.stringify({
                seed_keyword: seed,
                count: maxKeywords
            }),
            success: function(response) {
                var keywords = (response.data && response.data.keywords) || [];
                jQuery('#output').val(keywords.join('\n'));
                console.log('✅ ' + keywords.length + ' keywords generated (keyword lists are free — no credits used)');
                // One bulk metrics call for the whole list (assets/js/keyword-metrics.js).
                if (window.iseoKeywordMetrics && typeof window.iseoKeywordMetrics.load === 'function') {
                    window.iseoKeywordMetrics.load(keywords);
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ Keyword generation failed:', status, error, xhr.responseText);
                // Daily allowance spent: the server answers 429 KEYWORD_DAILY_LIMIT_REACHED and the
                // shared notice (assets/js/keyword-allowance.js) shows the message with [Ok].
                if (typeof window.iseoHandleKeywordGeneratorError === 'function'
                    && window.iseoHandleKeywordGeneratorError(xhr, { returnFocus: btn[0] })) {
                    return;
                }
                // No 402 branch: keyword lists cost no credits, so the server never refuses one for
                // the balance. The daily allowance above is the only limit.
                var serverError = (xhr.responseJSON && xhr.responseJSON.error) || '';
                if (xhr.status === 401 || xhr.status === 403) {
                    // Wrong API Key / Site Code, or a site code that belongs to a different one
                    // of the account's websites — same guard modal every other generation surface
                    // shows, not a raw alert.
                    if (typeof window.iseoShowConnectionGuard === 'function') {
                        window.iseoShowConnectionGuard();
                    } else {
                        iseoModal.error({ title: '<?php echo esc_js( __( 'Authentication failed', 'improveseo' ) ); ?>', message: 'Authentication failed. Please check your API credentials in settings.' });
                    }
                } else {
                    iseoModal.error({ title: '<?php echo esc_js( __( 'Keyword generation failed', 'improveseo' ) ); ?>', message: serverError || 'Keyword generation failed. Please try again.' });
                }
            },
            complete: function() {
                btn.prop('disabled', false).val(originalLabel);
            }
        });
    }
    </script>
<?php View::endSection('content') ?>

<?php View::make('layouts.main') ?>