<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}


use ImproveSEO\View;

?>

<?php View::startSection('breadcrumbs') ?>

<a href="<?php echo esc_url( admin_url('admin.php?page=improveseo_dashboard') ); ?>">Improve SEO</a>

&raquo;

<span>Settings</span>

<?php View::endSection('breadcrumbs') ?>

<?php View::startSection('content') ?>

<h1 class="hidden">Improve SEO Settings</h1>

<?php
// Which card's Save Changes brought us back here. Each form below overrides _wp_http_referer
// with ?iseo_saved=<card>#<card id>, and options.php appends settings-updated=true to it — so
// the page reopens at that card and can say "Saved" right next to the button that was pressed.
// WordPress files its own "Settings saved." under 'general', which this screen never printed.
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- reading redirect flags, not acting on input.
$iseo_saved_card = '';
if ( ! empty( $_GET['settings-updated'] ) && isset( $_GET['iseo_saved'] ) ) {
    $iseo_saved_card = sanitize_key( wp_unslash( $_GET['iseo_saved'] ) );
    if ( ! in_array( $iseo_saved_card, array( 'server', 'business' ), true ) ) {
        $iseo_saved_card = '';
    }
}
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$iseo_settings_url = admin_url( 'admin.php?page=improveseo_settings' );

// Same "credentials are saved" test the Dashboard header uses; the pill starts at "Checking…"
// and improveseoRunConnectionCheck() below sets the real state.
$iseo_conn_creds = improveseo_connection_credentials();
$iseo_conn_saved = ( $iseo_conn_creds['api_key'] !== '' && $iseo_conn_creds['site_code'] !== '' );

$iseo_saved_pill = '<span class="iseo-save-status" role="status" data-autohide="1">'
    . '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="20 6 9 17 4 12"></polyline></svg>'
    . esc_html__( 'Saved', 'improveseo' ) . '</span>';
?>

<?php // Same panel as the Dashboard (.global-wrap.iseo-dash), so both screens share its background, header and card tokens. ?>
<div class="global-wrap iseo-dash iseo-settings-page">
    <div class="improve-seo-container">

        <?php // Dashboard header (views/dashboard/index.php): logo tile, name + version over the breadcrumb, connection pill on the right. ?>
        <div class="iseo-dash-header">
            <span class="iseo-dash-logo"><img src="<?php echo esc_url( improveseo_logo_url() ); ?>" alt="ImproveSEO logo"></span>
            <div class="iseo-dash-header-text">
                <h1 class="iseo-dash-title">ImproveSEO <span class="iseo-dash-version">| <?php echo esc_html( IMPROVESEO_VERSION ); ?></span></h1>
                <ul class="breadcrumb-seo">
                    <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=improveseo_dashboard' ) ); ?>">Improve SEO</a></li>
                    <li>Settings</li>
                </ul>
            </div>
            <span class="iseo-dash-status" id="iseo-dash-status" role="status" data-state="<?php echo $iseo_conn_saved ? 'checking' : 'off'; ?>"><span class="iseo-dash-status-dot" aria-hidden="true"></span><span id="iseo-dash-status-text"><?php echo $iseo_conn_saved ? 'Checking connection&hellip;' : 'Not connected'; ?></span></span>
        </div>

        <?php
        // Tabs: one card per tab, full width. The tab that opens first is decided here from
        // ?iseo_saved= (the card whose Save Changes brought us back), so the right card is showing
        // before any script runs; the script below then honours a #card link from elsewhere
        // (the Dashboard's "Review details" and the Business Details menu item use #iseo-business-details).
        $iseo_tabs = array(
            'connection' => array(
                'label' => __( 'Connection', 'improveseo' ),
                'icon'  => '<rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line>',
            ),
            'business'   => array(
                'label' => __( 'Business Details', 'improveseo' ),
                'icon'  => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline>',
            ),
            'features'   => array(
                'label' => __( 'Content Features', 'improveseo' ),
                'icon'  => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline>',
            ),
            'account'    => array(
                'label' => __( 'Account', 'improveseo' ),
                'icon'  => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle>',
            ),
        );
        $iseo_active_tab = ( 'business' === $iseo_saved_card ) ? 'business' : 'connection';
        ?>

        <div class="iseo-settings-body">

            <div class="iseo-settings-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Settings sections', 'improveseo' ); ?>">
                <?php foreach ( $iseo_tabs as $iseo_tab_key => $iseo_tab ) : $iseo_is_active = ( $iseo_tab_key === $iseo_active_tab ); ?>
                    <button type="button" role="tab" class="iseo-settings-tab<?php echo $iseo_is_active ? ' is-active' : ''; ?>"
                        id="iseo-tab-<?php echo esc_attr( $iseo_tab_key ); ?>"
                        data-tab="<?php echo esc_attr( $iseo_tab_key ); ?>"
                        aria-controls="iseo-panel-<?php echo esc_attr( $iseo_tab_key ); ?>"
                        aria-selected="<?php echo $iseo_is_active ? 'true' : 'false'; ?>"
                        tabindex="<?php echo $iseo_is_active ? '0' : '-1'; ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?php echo $iseo_tab['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup above. ?></svg>
                        <span><?php echo esc_html( $iseo_tab['label'] ); ?></span>
                        <?php if ( 'connection' === $iseo_tab_key ) : ?>
                            <span class="iseo-tab-dot" id="iseo-tab-conn-dot" data-state="<?php echo $iseo_conn_saved ? 'checking' : 'off'; ?>" aria-hidden="true"></span>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- ── Tab: Connection ── -->
            <div class="iseo-settings-panel" role="tabpanel" id="iseo-panel-connection" aria-labelledby="iseo-tab-connection" <?php echo 'connection' === $iseo_active_tab ? '' : 'hidden'; ?>>

                    <!-- ── Card 1: Server Connection (option group improveseo_settings) ── -->
                    <form id="iseo-server-settings" class="improve-seo-form-global iseo-settings-form iseo-settings-card" method="post" action="options.php">
                        <?php settings_fields('improveseo_settings'); ?>
                        <?php // After settings_fields() so it wins over the referer field that prints: brings the save back to this tab. No #fragment: the tab is picked from ?iseo_saved=, and a fragment would make the browser jump past the header. ?>
                        <input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( wp_make_link_relative( add_query_arg( 'iseo_saved', 'server', $iseo_settings_url ) ) ); ?>">

                        <?php
                        // Errors recorded by improveseo_sanitize_and_verify_credentials_field() during
                        // the save this page just redirected from — e.g. the API Key / Site Code being
                        // rejected by the live connection check. Without reading them here they are
                        // recorded but never shown, and a refused save would look identical to a
                        // successful one.
                        //
                        // The three credential codes are lifted OUT of the inline notice list and handed
                        // to the modal at the bottom of this file instead, as the matching
                        // ISEO_SAVE_ISSUES key. That is where a refusal is reported when JavaScript is
                        // on (the submit gate never reaches options.php at all), so routing this path
                        // to the same entry keeps one refusal looking like one refusal, word for word,
                        // rather than two unrelated messages. Anything else still renders as a normal
                        // notice; a successful save is confirmed by the "Saved" pill in the card footer.
                        $iseo_modal_error_issues = array(
                            'iseo_not_connected'      => 'rejected',
                            'iseo_incomplete_pair'    => 'incomplete',
                            'iseo_verify_unreachable' => 'unreachable',
                        );
                        $iseo_save_failure_issue = '';

                        foreach ( get_settings_errors( 'improveseo_settings' ) as $iseo_error ) {
                            if ( isset( $iseo_modal_error_issues[ $iseo_error['code'] ] ) ) {
                                if ( '' === $iseo_save_failure_issue ) {
                                    $iseo_save_failure_issue = $iseo_modal_error_issues[ $iseo_error['code'] ];
                                }
                                continue;
                            }

                            // Same markup settings_errors() would have emitted, including its
                            // 'updated' → 'success' rename, so the surviving notices are unchanged.
                            $iseo_notice_type = ( 'updated' === $iseo_error['type'] ) ? 'success' : $iseo_error['type'];
                            if ( ! in_array( $iseo_notice_type, array( 'error', 'success', 'warning', 'info' ), true ) ) {
                                $iseo_notice_type = 'info';
                            }
                            printf(
                                '<div id="%s" class="notice notice-%s settings-error is-dismissible"><p><strong>%s</strong></p></div>',
                                esc_attr( 'setting-error-' . $iseo_error['code'] ),
                                esc_attr( $iseo_notice_type ),
                                esc_html( $iseo_error['message'] )
                            );
                        }
                        ?>

                        <div class="iseo-card-header">
                            <div class="iseo-card-icon iseo-icon-server">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
                            </div>
                            <div class="iseo-card-header-text">
                                <h3 class="iseo-card-title">ImproveSEO Server Settings</h3>
                                <p class="iseo-card-subtitle">Connect your site to the ImproveSEO AI engine to start generating content.</p>
                            </div>
                        </div>
                        <?php
                        // Two columns that wrap on their own (flex-wrap, no fixed breakpoint): fields,
                        // guide and buttons on the left; the connection status panel on the right.
                        // While the status is empty the right column is hidden (:empty) and the left
                        // takes the full width; on a narrow screen the status drops below.
                        ?>
                        <div class="iseo-conn-layout">
                        <div class="iseo-conn-main">
                        <div class="iseo-card-body">

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_api_key">API Key</label>
                                <input type="text" id="iseo_api_key" class="iseo-input" placeholder="Paste your API Key here" name="improveseo_api_key" value="<?php echo esc_attr( get_option('improveseo_api_key') ); ?>">
                                <!-- I1 — API Key now lives on the Websites tab, not Settings.
                                     OLD: Find your API Key in your ImproveSEO Dashboard &rarr; Settings tab -->
                                <span class="iseo-helper-text">Find your API Key in your ImproveSEO Dashboard &rarr; Websites tab</span>
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_site_code">Site Code</label>
                                <input type="text" id="iseo_site_code" class="iseo-input" placeholder="Paste your Site Code here" name="improveseo_site_code" value="<?php echo esc_attr( get_option('improveseo_site_code') ); ?>">
                                <span class="iseo-helper-text">Find your Site Code in your ImproveSEO Dashboard &rarr; Websites tab</span>
                            </div>

                            <!-- I2 — both credentials now come from the Websites tab, so the
                                 steps no longer send the user to Settings for the API Key,
                                 and the block is titled by what it helps you do rather than
                                 by which fields it fills.
                                 OLD:
                                   <p class="iseo-guide-title"><strong>How to Get API Key &amp; Site Code - Step by Step</strong></p>
                                   <li>Visit your ImproveSEO Dashboard</li>
                                   <li><strong>API Key:</strong> Go to the Settings tab, copy your API Key and paste above</li>
                                   <li><strong>Site Code:</strong> Go to the Websites tab and add the domain you want to connect</li>
                                   <li>A Site Code will be generated, copy the Site Code and paste above</li>
                                   <li>Save settings and start generating content!</li>
                            -->
                            <div class="iseo-guide-block" id="iseo-connect-guide" style="scroll-margin-top: 48px;">
                                <p class="iseo-guide-title"><strong>How to connect this website to your ImproveSEO user account</strong></p>
                                <ol class="iseo-guide-steps">
                                    <li>Visit your <a href="https://account.improveseoplugin.com/" target="_blank">ImproveSEO Dashboard</a></li>
                                    <li>Go to the <strong>Websites</strong> tab and add the website you want to connect</li>
                                    <li>Once the website is added, copy and paste the corresponding <strong>API Key</strong> and <strong>Site Code</strong> one by one into the designated fields above.</li>
                                    <li>Save changes and start generating content!</li>
                                </ol>
                            </div>

                        </div>
                        <div class="iseo-card-footer">
                            <div class="iseo-card-actions">
                                <input type="submit" class="iseo-btn-save active setting_submit" value="<?php esc_attr_e( 'Save Changes', 'improveseo' ); ?>">
                                <div class="iseo-connection-actions">
                                    <button type="button" id="test_server_connection" class="iseo-btn-secondary" aria-describedby="iseo-confirm-connection-tip">
                                        <?php esc_html_e( 'Confirm website connection', 'improveseo' ); ?>
                                    </button>
                                    <span class="iseo-info-tip" tabindex="0" role="button" aria-label="<?php esc_attr_e( 'About Confirm website connection', 'improveseo' ); ?>">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        <span id="iseo-confirm-connection-tip" class="iseo-info-tip-bubble iseo-info-tip-bubble--field iseo-info-tip-bubble--above" role="tooltip">
                                            <?php esc_html_e( "Click 'Confirm website connection' to confirm that this website is properly connected to your ImproveSEO user account.", 'improveseo' ); ?>
                                        </span>
                                    </span>
                                </div>
                                <?php
                                // Only when this card was the one saved AND the save went through: a refused
                                // credentials save is reported by the modal instead (see $iseo_save_failure_issue).
                                if ( 'server' === $iseo_saved_card && '' === $iseo_save_failure_issue ) {
                                    echo $iseo_saved_pill; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from a fixed SVG and esc_html__().
                                }
                                ?>
                            </div>
                        </div>
                        </div><!-- .iseo-conn-main -->
                        <div id="connection_status" class="iseo-connection-status iseo-conn-aside" aria-live="polite"></div>
                        </div><!-- .iseo-conn-layout -->

                        <!-- Legacy Settings (hidden — kept for backwards compatibility) -->
                        <div style="display: none;">
                            <div class="seo-form-field">
                                <label> Chat GPT Key (Legacy - Hidden) </label>
                                <input type="text" placeholder="Ex. sadfe456fds2v1xczv86s65g4s5fd4gr6e5tge5r4g54321xc86dssdfewtwerPP" name="improveseo_chatgpt_api_key" value="<?php echo esc_attr( get_option('improveseo_chatgpt_api_key') ); ?>">
                            </div>
                        </div>
                    </form>

            </div><!-- #iseo-panel-connection -->

            <!-- ── Tab: Business Details ── -->
            <div class="iseo-settings-panel" role="tabpanel" id="iseo-panel-business" aria-labelledby="iseo-tab-business" <?php echo 'business' === $iseo_active_tab ? '' : 'hidden'; ?>>

                    <!-- ── Card 2: Business Details (option group improveseo_business_settings) ── -->
                    <form id="iseo-business-details" class="improve-seo-form-global iseo-business-form iseo-settings-card" method="post" action="options.php">
                        <?php settings_fields('improveseo_business_settings'); ?>
                        <input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( wp_make_link_relative( add_query_arg( 'iseo_saved', 'business', $iseo_settings_url ) ) ); ?>">

                        <div class="iseo-card-header">
                            <div class="iseo-card-icon iseo-icon-business">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                            </div>
                            <div class="iseo-card-header-text">
                                <h3 class="iseo-card-title">Business Details</h3>
                                <p class="iseo-card-subtitle">These details were collected during onboarding and are used for schema markup and AI content personalization. Update them here at any time.</p>
                            </div>
                        </div>
                        <div class="iseo-card-body">

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_type">Business Type</label>
                                <select id="iseo_business_type" name="improveseo_business_type" class="iseo-select">
                                    <option value="">— Select type —</option>
                                    <option value="local_service" <?php selected( get_option('improveseo_business_type'), 'local_service' ); ?>>Local Service Business</option>
                                    <option value="ecommerce"     <?php selected( get_option('improveseo_business_type'), 'ecommerce'     ); ?>>E-Commerce / Online Store</option>
                                    <option value="blog"          <?php selected( get_option('improveseo_business_type'), 'blog'          ); ?>>Blog / Content Site</option>
                                    <option value="saas"          <?php selected( get_option('improveseo_business_type'), 'saas'          ); ?>>SaaS / Software</option>
                                    <option value="agency"        <?php selected( get_option('improveseo_business_type'), 'agency'        ); ?>>Agency / Freelancer</option>
                                    <option value="healthcare"    <?php selected( get_option('improveseo_business_type'), 'healthcare'    ); ?>>Healthcare / Medical</option>
                                    <option value="real_estate"   <?php selected( get_option('improveseo_business_type'), 'real_estate'   ); ?>>Real Estate</option>
                                    <option value="restaurant"    <?php selected( get_option('improveseo_business_type'), 'restaurant'    ); ?>>Restaurant / Hospitality</option>
                                    <option value="education"     <?php selected( get_option('improveseo_business_type'), 'education'     ); ?>>Education / Coaching</option>
                                    <option value="other"         <?php selected( get_option('improveseo_business_type'), 'other'         ); ?>>Other</option>
                                </select>
                                <span class="iseo-helper-text">Used for local schema markup type</span>
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_city">City / Location</label>
                                <input type="text" id="iseo_business_city" class="iseo-input" placeholder="e.g. New York, London, Sydney" name="improveseo_business_city" value="<?php echo esc_attr( get_option('improveseo_business_city', '') ); ?>">
                                <span class="iseo-helper-text">Used for local SEO targeting in AI-generated content</span>
                            </div>

                            <?php
                            // Content v3: reach and served towns. Shown always (harmless with v3 off) so the
                            // details are ready when the site switches v3 on.
                            $iseo_reach = function_exists( 'improveseo_business_reach_setting' ) ? improveseo_business_reach_setting() : 'local';
                            ?>
                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_reach"><?php esc_html_e( 'Who does the business serve?', 'improveseo' ); ?></label>
                                <select id="iseo_business_reach" name="improveseo_business_reach" class="iseo-select">
                                    <option value="local" <?php selected( $iseo_reach, 'local' ); ?>><?php esc_html_e( 'Local: customers in specific towns', 'improveseo' ); ?></option>
                                    <option value="statewide" <?php selected( $iseo_reach, 'statewide' ); ?>><?php esc_html_e( 'Statewide: customers anywhere in one or more states', 'improveseo' ); ?></option>
                                    <option value="nationwide" <?php selected( $iseo_reach, 'nationwide' ); ?>><?php esc_html_e( 'Nationwide: customers anywhere in the country', 'improveseo' ); ?></option>
                                </select>
                                <span class="iseo-helper-text"><?php esc_html_e( 'Your service area. Content v3 and the Keyword Finder use it to look up search results where your customers are.', 'improveseo' ); ?></span>
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_towns"><?php esc_html_e( 'Towns you serve', 'improveseo' ); ?></label>
                                <textarea id="iseo_business_towns" class="iseo-input" rows="3" placeholder="<?php esc_attr_e( "One per line, e.g.\nEspañola, NM\nSanta Fe, NM", 'improveseo' ); ?>" name="improveseo_business_towns"><?php echo esc_textarea( (string) get_option( 'improveseo_business_towns', '' ) ); ?></textarea>
                                <span class="iseo-helper-text"><?php esc_html_e( 'Your business city comes first, then the other towns you serve (up to 25). The Keyword Finder searches all of them, and they are offered as the Target town when you write a post. Add the state (e.g. "Española, NM") so the right town is found.', 'improveseo' ); ?></span>
                            </div>

                            <div class="iseo-field-group" id="iseo_business_states_group"<?php echo 'statewide' === $iseo_reach ? '' : ' style="display:none;"'; ?>>
                                <label class="iseo-label" for="iseo_business_states"><?php esc_html_e( 'States you serve', 'improveseo' ); ?></label>
                                <textarea id="iseo_business_states" class="iseo-input" rows="2" placeholder="<?php esc_attr_e( "One per line, e.g.\nFL\nGeorgia", 'improveseo' ); ?>" name="improveseo_business_states"><?php echo esc_textarea( (string) get_option( 'improveseo_business_states', '' ) ); ?></textarea>
                                <span class="iseo-helper-text"><?php esc_html_e( 'For a statewide business. Left empty, the state in your City / Location is used.', 'improveseo' ); ?></span>
                            </div>
                            <script>
                            (function () {
                                var reach = document.getElementById('iseo_business_reach');
                                var group = document.getElementById('iseo_business_states_group');
                                if (!reach || !group) { return; }
                                reach.addEventListener('change', function () { group.style.display = reach.value === 'statewide' ? '' : 'none'; });
                            })();
                            </script>

                            <?php
                            // Content v3: niche (search-as-you-type over the server's niche list, with synonyms and
                            // small typos tolerated), the closest profile for "Other …", the proof level (the niche's
                            // default is only a suggestion; never set silently), point of view, and the details the
                            // writer uses. assets/js/business-niche-picker.js drives the picker.
                            $iseo_v3_niche     = (string) get_option( 'improveseo_business_niche', '' );
                            $iseo_v3_niche_row = function_exists( 'improveseo_business_niche_row' ) ? improveseo_business_niche_row() : null;
                            $iseo_v3_profile   = (string) get_option( 'improveseo_business_profile', '' );
                            $iseo_v3_proof     = (string) get_option( 'improveseo_business_proof_level', '' );
                            $iseo_v3_pov       = (string) get_option( 'improveseo_business_pov', '' );
                            ?>
                            <div class="iseo-field-group" id="iseo_niche_group">
                                <label class="iseo-label" for="iseo_business_niche_search"><?php esc_html_e( 'Niche', 'improveseo' ); ?></label>
                                <input type="text" id="iseo_business_niche_search" class="iseo-input" autocomplete="off" placeholder="<?php esc_attr_e( 'Start typing, e.g. plumbing, dentist, salon', 'improveseo' ); ?>" value="<?php echo esc_attr( $iseo_v3_niche_row ? $iseo_v3_niche_row['label'] : '' ); ?>" aria-autocomplete="list" aria-controls="iseo_niche_suggestions">
                                <input type="hidden" id="iseo_business_niche" name="improveseo_business_niche" value="<?php echo esc_attr( $iseo_v3_niche ); ?>">
                                <ul id="iseo_niche_suggestions" class="iseo-niche-suggestions" role="listbox" style="display:none;"></ul>
                                <span class="iseo-helper-text" id="iseo_niche_help"><?php esc_html_e( 'Content v3 uses your niche to match how your customers buy and how strictly claims must be sourced.', 'improveseo' ); ?></span>
                            </div>

                            <div class="iseo-field-group" id="iseo_profile_group" style="<?php echo ( $iseo_v3_niche_row && ! empty( $iseo_v3_niche_row['choose_profile'] ) ) ? '' : 'display:none;'; ?>">
                                <label class="iseo-label" for="iseo_business_profile"><?php esc_html_e( 'Closest kind of business', 'improveseo' ); ?></label>
                                <select id="iseo_business_profile" name="improveseo_business_profile" class="iseo-select">
                                    <option value=""><?php esc_html_e( '— Choose —', 'improveseo' ); ?></option>
                                    <?php foreach ( array( 'trades' => __( 'Trades and repair', 'improveseo' ), 'health' => __( 'Health and care', 'improveseo' ), 'money_legal' => __( 'Money and legal', 'improveseo' ), 'appointment' => __( 'Appointment services', 'improveseo' ), 'expertise' => __( 'Expertise and advisory', 'improveseo' ), 'food_venues' => __( 'Food, lodging and venues', 'improveseo' ), 'shops' => __( 'Shops and products', 'improveseo' ), 'content_only' => __( 'Content only', 'improveseo' ) ) as $iseo_pk => $iseo_pl ) : ?>
                                        <option value="<?php echo esc_attr( $iseo_pk ); ?>" <?php selected( $iseo_v3_profile, $iseo_pk ); ?>><?php echo esc_html( $iseo_pl ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_proof_level"><?php esc_html_e( 'Is the business in a regulated field?', 'improveseo' ); ?></label>
                                <select id="iseo_business_proof_level" name="improveseo_business_proof_level" class="iseo-select">
                                    <option value="" <?php selected( $iseo_v3_proof, '' ); ?>><?php esc_html_e( '— Not set (posts are checked one by one) —', 'improveseo' ); ?></option>
                                    <option value="standard" <?php selected( $iseo_v3_proof, 'standard' ); ?>><?php esc_html_e( 'Standard', 'improveseo' ); ?></option>
                                    <option value="regulated" <?php selected( $iseo_v3_proof, 'regulated' ); ?>><?php esc_html_e( 'Regulated (health, legal, financial or insurance)', 'improveseo' ); ?></option>
                                </select>
                                <span class="iseo-helper-text" id="iseo_proof_suggestion" aria-live="polite"></span>
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_pov"><?php esc_html_e( 'How the business refers to itself', 'improveseo' ); ?></label>
                                <select id="iseo_business_pov" name="improveseo_business_pov" class="iseo-select">
                                    <option value="we" <?php selected( in_array( $iseo_v3_pov, array( '', 'we' ), true ) ); ?>><?php esc_html_e( 'We / our', 'improveseo' ); ?></option>
                                    <option value="i" <?php selected( $iseo_v3_pov, 'i' ); ?>><?php esc_html_e( 'I / my', 'improveseo' ); ?></option>
                                    <option value="business_name" <?php selected( $iseo_v3_pov, 'business_name' ); ?>><?php esc_html_e( 'Business name only', 'improveseo' ); ?></option>
                                </select>
                                <span class="iseo-helper-text"><?php esc_html_e( 'The default for every post; you can change it per post.', 'improveseo' ); ?></span>
                            </div>

                            <?php
                            // Single wizard spec, step 2: the tone and the call to action are prefilled from
                            // Business details (both wizards), and a change made in the wizard is offered for
                            // saving here. Witty is not offered for a regulated niche (G5).
                            $iseo_v3_tone_saved = function_exists( 'improveseo_sanitize_business_tone' ) ? improveseo_sanitize_business_tone( get_option( 'improveseo_business_tone', '' ) ) : '';
                            $iseo_v3_tone_list  = function_exists( 'improveseo_v3_tone_labels' ) ? improveseo_v3_tone_labels() : array();
                            if ( function_exists( 'improveseo_v3_regulated_niche' ) && improveseo_v3_regulated_niche() ) {
                                unset( $iseo_v3_tone_list['witty'] );
                            }
                            ?>
                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_tone"><?php esc_html_e( 'Default tone of voice', 'improveseo' ); ?></label>
                                <select id="iseo_business_tone" name="improveseo_business_tone" class="iseo-select">
                                    <option value="" <?php selected( $iseo_v3_tone_saved, '' ); ?>><?php esc_html_e( '— Not set (Professional) —', 'improveseo' ); ?></option>
                                    <?php foreach ( $iseo_v3_tone_list as $iseo_tone_key => $iseo_tone_label ) : ?>
                                    <option value="<?php echo esc_attr( $iseo_tone_key ); ?>" <?php selected( $iseo_v3_tone_saved, $iseo_tone_key ); ?>><?php echo esc_html( $iseo_tone_label ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="iseo-helper-text"><?php esc_html_e( 'The tone every new post starts with; you can change it per post.', 'improveseo' ); ?></span>
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_cta_text"><?php esc_html_e( 'Call to action text', 'improveseo' ); ?></label>
                                <textarea id="iseo_business_cta_text" class="iseo-input" rows="2" maxlength="300" name="improveseo_business_cta_text" placeholder="<?php esc_attr_e( 'e.g. Book a free first class', 'improveseo' ); ?>"><?php echo esc_textarea( (string) get_option( 'improveseo_business_cta_text', '' ) ); ?></textarea>
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_cta_url"><?php esc_html_e( 'Call to action link', 'improveseo' ); ?></label>
                                <input type="text" id="iseo_business_cta_url" class="iseo-input" maxlength="500" name="improveseo_business_cta_url" value="<?php echo esc_attr( (string) get_option( 'improveseo_business_cta_url', '' ) ); ?>" placeholder="https://example.com/contact">
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_cta_phone"><?php esc_html_e( 'Call to action phone', 'improveseo' ); ?></label>
                                <input type="tel" id="iseo_business_cta_phone" class="iseo-input" maxlength="40" name="improveseo_business_cta_phone" value="<?php echo esc_attr( (string) get_option( 'improveseo_business_cta_phone', '' ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. 650-555-0100', 'improveseo' ); ?>">
                                <span class="iseo-helper-text"><?php esc_html_e( 'Prefilled in each post\'s closing call to action; choose per post whether readers are sent to the link, the phone or both.', 'improveseo' ); ?></span>
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_name"><?php esc_html_e( 'Business name', 'improveseo' ); ?></label>
                                <input type="text" id="iseo_business_name" class="iseo-input" maxlength="120" name="improveseo_business_name" value="<?php echo esc_attr( (string) get_option( 'improveseo_business_name', '' ) ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_description"><?php esc_html_e( 'What the business does', 'improveseo' ); ?></label>
                                <textarea id="iseo_business_description" class="iseo-input" rows="2" maxlength="600" name="improveseo_business_description" placeholder="<?php esc_attr_e( 'One or two sentences, in your own words', 'improveseo' ); ?>"><?php echo esc_textarea( (string) get_option( 'improveseo_business_description', '' ) ); ?></textarea>
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_ideal_client"><?php esc_html_e( 'Your ideal client', 'improveseo' ); ?></label>
                                <textarea id="iseo_business_ideal_client" class="iseo-input" rows="2" maxlength="600" name="improveseo_business_ideal_client" placeholder="<?php esc_attr_e( 'Who you most want to reach, e.g. homeowners with older houses', 'improveseo' ); ?>"><?php echo esc_textarea( (string) get_option( 'improveseo_business_ideal_client', '' ) ); ?></textarea>
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_stand_out"><?php esc_html_e( 'What makes you stand out', 'improveseo' ); ?></label>
                                <textarea id="iseo_business_stand_out" class="iseo-input" rows="2" maxlength="600" name="improveseo_business_stand_out" placeholder="<?php esc_attr_e( 'Facts only: years in business, licences, guarantees you really offer', 'improveseo' ); ?>"><?php echo esc_textarea( (string) get_option( 'improveseo_business_stand_out', '' ) ); ?></textarea>
                                <span class="iseo-helper-text"><?php esc_html_e( 'Posts only state what you write here; nothing is made up.', 'improveseo' ); ?></span>
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_proof"><?php esc_html_e( 'Proof you can back up', 'improveseo' ); ?></label>
                                <textarea id="iseo_business_proof" class="iseo-input" rows="2" maxlength="600" name="improveseo_business_proof" placeholder="<?php esc_attr_e( 'e.g. Teaching since 2011. Licensed in New Mexico. 500-hour Yoga Alliance registration.', 'improveseo' ); ?>"><?php echo esc_textarea( (string) get_option( 'improveseo_business_proof', '' ) ); ?></textarea>
                                <span class="iseo-helper-text"><?php esc_html_e( 'Years, licences, registrations, awards. A post claims experience or a track record only from here.', 'improveseo' ); ?></span>
                            </div>

                            <div class="iseo-field-group">
                                <label class="iseo-label" for="iseo_business_service">Main Service or Topic</label>
                                <input type="text" id="iseo_business_service" class="iseo-input" placeholder="e.g. Plumbing, Wedding Photography, Digital Marketing" name="improveseo_business_service" value="<?php echo esc_attr( get_option('improveseo_business_service', '') ); ?>">
                                <span class="iseo-helper-text">Used as the default keyword seed for AI article generation</span>
                            </div>

                        </div>
                        <div class="iseo-card-footer">
                            <div class="iseo-card-actions">
                                <input type="submit" class="iseo-btn-save active setting_submit" value="<?php esc_attr_e( 'Save Changes', 'improveseo' ); ?>">
                                <?php
                                if ( 'business' === $iseo_saved_card ) {
                                    echo $iseo_saved_pill; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from a fixed SVG and esc_html__().
                                }
                                ?>
                            </div>
                        </div>
                    </form>

            </div><!-- #iseo-panel-business -->

            <!-- ── Tab: Content Features ── -->
            <div class="iseo-settings-panel" role="tabpanel" id="iseo-panel-features" aria-labelledby="iseo-tab-features" hidden>

                    <!-- Content Features Card (toggles auto-save via AJAX — no Save button) -->
                    <div class="iseo-settings-card iseo-features-card" id="iseo-content-features">
                        <div class="iseo-card-header">
                            <div class="iseo-card-icon iseo-icon-image">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                            </div>
                            <div class="iseo-card-header-text">
                                <h3 class="iseo-card-title">Content Features</h3>
                                <p class="iseo-card-subtitle">Control which AI content generation options are active on your site.</p>
                            </div>
                        </div>
                        <div class="iseo-card-body iseo-toggles-body">

                            <!-- Main toggle: Enable Featured Images -->
                            <div class="iseo-toggle-group">

                                <div class="iseo-toggle-row iseo-toggle-main">
                                    <div class="iseo-toggle-info">
                                        <span class="iseo-toggle-label">
                                            Enable Featured Images
                                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What is a Featured Image?">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                                <span class="iseo-info-tip-bubble" role="tooltip">
                                                    <strong>What is a Featured Image?</strong>
                                                    This is the main image WordPress uses to represent your post — in blog listings, social media shares, and sometimes at the top of the post itself. By default, we set your hero image as the Featured Image. If your theme already displays the hero image inside the post, turn this off to avoid showing it twice.
                                                </span>
                                            </span>
                                        </span>
                                        <span class="iseo-toggle-desc">Automatically attach main post image (AI generated or uploaded) as WP featured image to AI-created posts.</span>
                                    </div>
                                    <label class="iseo-toggle-switch" aria-label="Enable Featured Images">
                                        <input type="checkbox" id="iseo_featured_images_enabled" name="improveseo_featured_images_enabled" value="1" <?php checked( get_option( 'improveseo_featured_images_enabled', '1' ), '1' ); ?>>
                                        <span class="iseo-toggle-track"></span>
                                    </label>
                                </div>

                                <!-- Sub-toggles (indented) -->
                                <div class="iseo-sub-toggles">

                                    <div class="iseo-toggle-row iseo-toggle-sub">
                                        <div class="iseo-toggle-info">
                                            <span class="iseo-toggle-label">For Bulk Posts</span>
                                            <span class="iseo-toggle-desc">Apply when running bulk post generation projects.</span>
                                        </div>
                                        <label class="iseo-toggle-switch" aria-label="Enable for Bulk Posts">
                                            <input type="checkbox" id="iseo_featured_images_bulk" name="improveseo_featured_images_bulk" value="1" <?php checked( get_option( 'improveseo_featured_images_bulk', '1' ), '1' ); ?>>
                                            <span class="iseo-toggle-track"></span>
                                        </label>
                                    </div>

                                    <div class="iseo-toggle-row iseo-toggle-sub iseo-toggle-last">
                                        <div class="iseo-toggle-info">
                                            <span class="iseo-toggle-label">For Single Post</span>
                                            <span class="iseo-toggle-desc">Apply when generating a single post at a time.</span>
                                        </div>
                                        <label class="iseo-toggle-switch" aria-label="Enable for Single Post">
                                            <input type="checkbox" id="iseo_featured_images_single" name="improveseo_featured_images_single" value="1" <?php checked( get_option( 'improveseo_featured_images_single', '1' ), '1' ); ?>>
                                            <span class="iseo-toggle-track"></span>
                                        </label>
                                    </div>

                                </div><!-- .iseo-sub-toggles -->

                            </div><!-- .iseo-toggle-group -->

                            <?php // Content v3 keyword data (beta). Default OFF. Saved by the same auto-save as the toggles above (includes/ajax.php). ?>
                            <div class="iseo-toggle-group iseo-toggle-group-v3kw">
                                <div class="iseo-toggle-row iseo-toggle-main">
                                    <div class="iseo-toggle-info">
                                        <span class="iseo-toggle-label">
                                            <?php esc_html_e( 'Use keyword data in Content v3 (beta)', 'improveseo' ); ?>
                                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="<?php esc_attr_e( 'What does keyword data do?', 'improveseo' ); ?>">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                                <span class="iseo-info-tip-bubble" role="tooltip">
                                                    <strong><?php esc_html_e( 'Keyword data (beta)', 'improveseo' ); ?></strong>
                                                    <?php esc_html_e( 'When on, the Content v3 title and planning steps can use search volume, difficulty and intent for your keyword (US, national figures). The server only reads data it already has; nothing is sent from this site. Off: everything works exactly as before.', 'improveseo' ); ?>
                                                </span>
                                            </span>
                                        </span>
                                        <span class="iseo-toggle-desc"><?php esc_html_e( 'Let the Content v3 title and planner steps use search data for the chosen keyword. Off by default.', 'improveseo' ); ?></span>
                                    </div>
                                    <label class="iseo-toggle-switch" aria-label="<?php esc_attr_e( 'Use keyword data in Content v3 (beta)', 'improveseo' ); ?>">
                                        <input type="checkbox" id="iseo_v3_keyword_data" name="improveseo_v3_keyword_data" value="1" <?php checked( get_option( 'improveseo_v3_keyword_data', '0' ), '1' ); ?>>
                                        <span class="iseo-toggle-track"></span>
                                    </label>
                                </div>
                            </div><!-- .iseo-toggle-group-v3kw -->

                            <?php // Content v3. Default OFF. Same auto-save. Only takes effect while the server has v3 switched on. ?>
                            <div class="iseo-toggle-group iseo-toggle-group-v3">
                                <div class="iseo-toggle-row iseo-toggle-main">
                                    <div class="iseo-toggle-info">
                                        <span class="iseo-toggle-label">
                                            <?php esc_html_e( 'Use Content v3', 'improveseo' ); ?>
                                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="<?php esc_attr_e( 'What does Content v3 do?', 'improveseo' ); ?>">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                                <span class="iseo-info-tip-bubble" role="tooltip">
                                                    <strong><?php esc_html_e( 'Content v3', 'improveseo' ); ?></strong>
                                                    <?php esc_html_e( 'The new article pipeline: a title from real search results, topic research, a plan you can review, then the article. It is used only when the ImproveSEO server has it switched on as well; otherwise posts are generated exactly as before.', 'improveseo' ); ?>
                                                </span>
                                            </span>
                                        </span>
                                        <span class="iseo-toggle-desc">
                                            <?php esc_html_e( 'Generate posts with the Content v3 pipeline. Off by default.', 'improveseo' ); ?>
                                            <?php
                                            if ( function_exists( 'improveseo_content_v3_site_enabled' ) && improveseo_content_v3_site_enabled() && function_exists( 'improveseo_content_v3_server_known' ) ) {
                                                if ( ! improveseo_content_v3_server_known() ) {
                                                    echo ' <strong>' . esc_html__( 'We could not reach the ImproveSEO server to check Content v3. It will be tried again when you generate a post.', 'improveseo' ) . '</strong>';
                                                } elseif ( ! improveseo_content_v3_server_enabled() ) {
                                                    echo ' <strong>' . esc_html__( 'The ImproveSEO server has not switched Content v3 on yet, so posts still use the standard writer.', 'improveseo' ) . '</strong>';
                                                } elseif ( ! improveseo_content_v3_business_allowed() ) {
                                                    echo ' <strong>' . esc_html__( 'Content v3 is not available for your regulated business yet, so posts still use the standard writer.', 'improveseo' ) . '</strong>';
                                                }
                                            }
                                            ?>
                                        </span>
                                    </div>
                                    <label class="iseo-toggle-switch" aria-label="<?php esc_attr_e( 'Use Content v3', 'improveseo' ); ?>">
                                        <input type="checkbox" id="iseo_content_v3" name="improveseo_content_v3" value="1" <?php checked( get_option( 'improveseo_content_v3', '0' ), '1' ); ?>>
                                        <span class="iseo-toggle-track"></span>
                                    </label>
                                </div>
                                <?php // 6.1 (23 Nov 2026): the table of contents for Content v3 posts. Same auto-save. ?>
                                <div class="iseo-toggle-row">
                                    <div class="iseo-toggle-info">
                                        <label class="iseo-toggle-label" for="iseo_v3_toc"><?php esc_html_e( 'Table of contents', 'improveseo' ); ?></label>
                                        <span class="iseo-toggle-desc"><?php esc_html_e( 'For Content v3 posts. Auto adds one to Medium and Large posts.', 'improveseo' ); ?></span>
                                    </div>
                                    <?php $iseo_v3_toc = function_exists( 'improveseo_v3_toc_pref' ) ? improveseo_v3_toc_pref() : 'auto'; ?>
                                    <select id="iseo_v3_toc" class="iseo-input" style="max-width:160px;">
                                        <option value="auto" <?php selected( $iseo_v3_toc, 'auto' ); ?>><?php esc_html_e( 'Auto', 'improveseo' ); ?></option>
                                        <option value="include" <?php selected( $iseo_v3_toc, 'include' ); ?>><?php esc_html_e( 'Include', 'improveseo' ); ?></option>
                                        <option value="omit" <?php selected( $iseo_v3_toc, 'omit' ); ?>><?php esc_html_e( 'Omit', 'improveseo' ); ?></option>
                                    </select>
                                </div>
                            </div><!-- .iseo-toggle-group-v3 -->

                        </div>
                        <?php // No Save button here: each toggle saves the moment it changes. The note says so, so nobody looks for one. ?>
                        <div class="iseo-card-footer iseo-features-footer">
                            <span class="iseo-autosave-note">Changes save automatically</span>
                            <span class="iseo-features-save" id="iseo_toggle_save_status" aria-live="polite"></span>
                        </div>
                    </div><!-- .iseo-features-card -->

            </div><!-- #iseo-panel-features -->

            <!-- ── Tab: Account ── -->
            <div class="iseo-settings-panel" role="tabpanel" id="iseo-panel-account" aria-labelledby="iseo-tab-account" hidden>

                    <!-- Account & Subscription -->
                    <div class="iseo-settings-card iseo-account-card" id="iseo-account">
                        <div class="iseo-card-header">
                            <div class="iseo-card-icon iseo-icon-account">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            </div>
                            <div class="iseo-card-header-text">
                                <h3 class="iseo-card-title">ImproveSEO Account</h3>
                                <p class="iseo-card-subtitle">Manage your subscription, credits, support tickets, and website settings from your ImproveSEO dashboard.</p>
                            </div>
                        </div>
                        <div class="iseo-account-actions">
                            <?php $iseo_ext_icon = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>'; ?>
                            <a href="https://account.improveseoplugin.com/" target="_blank" rel="noopener noreferrer" class="iseo-btn-primary">
                                Open Dashboard <?php echo $iseo_ext_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG. ?>
                            </a>
                            <a href="https://account.improveseoplugin.com/support" target="_blank" rel="noopener noreferrer" class="iseo-btn-outlined">
                                Support Tickets <?php echo $iseo_ext_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG. ?>
                            </a>
                        </div>
                    </div>

            </div><!-- #iseo-panel-account -->

        </div><!-- .iseo-settings-body -->

    </div><!-- .improve-seo-container -->
</div><!-- .iseo-settings-page -->

<!-- ── Save-refused modal ─────────────────────────────────────────────────
     Save Changes already refuses an API Key + Site Code pair the server does not accept —
     the submit gate in the script below client-side, improveseo_sanitize_and_verify_credentials_field()
     server-side. It used to say so only by rewriting #connection_status, at the BOTTOM of the
     connection card, below the guide block and a scroll or two down on a laptop, while the Save
     button is at the top. Pressing Save and seeing the page sit still is indistinguishable from
     pressing Save and having it work, which is exactly the complaint.

     Deliberately its own message rather than the shared connection guard in views/layouts/main.php:
     that modal's whole job is to send someone TO this page, and its copy ("This site isn't
     connected", button "Connect Website" → Settings) is nonsense once you are standing on Settings.
     Shown in the shared popup (assets/js/iseo-popups.js) so it looks like every other popup —
     see iseoShowSaveIssue() below. Only the two "where to find the right values" lines live
     here, as static markup in a <template>, so their dashboard link stays real HTML without an
     innerHTML write. At most one is shown, chosen by the issue's `hint` key; neither when the
     server simply could not be reached. -->
<template id="iseo-save-issue-hints">
	<p data-iseo-hint="rejected">
		You will find the correct API Key and Site Code combination for this website on your <a href="https://account.improveseoplugin.com/" target="_blank" rel="noopener noreferrer">ImproveSEO Dashboard</a> &rarr; Websites tab
	</p>
	<p data-iseo-hint="incomplete">
		You will find the API Key and Site Code for this website on your <a href="https://account.improveseoplugin.com/" target="_blank" rel="noopener noreferrer">ImproveSEO Dashboard</a> &rarr; Websites tab
	</p>
</template>

<script>
document.addEventListener('DOMContentLoaded', function() {

    // ── Featured-image toggle cascade ─────────────────────
    // Main toggle drives both sub-toggles; the sub-toggles drive the main
    // back. Rules:
    //   • Main ON/OFF  → both subs follow the main.
    //   • A sub turns ON → main turns ON (the other sub is left untouched).
    //   • Both subs OFF  → main turns OFF.
    (function() {
        var main = document.getElementById('iseo_featured_images_enabled');
        var subs = [
            document.getElementById('iseo_featured_images_bulk'),
            document.getElementById('iseo_featured_images_single')
        ];
        if (!main || subs.some(function(s) { return !s; })) return;

        // Auto-save (no Save button): every toggle change is written immediately
        // via the same admin-ajax + nonce pattern as the connection test. The
        // cascade can flip more than one toggle per interaction, so the current
        // state of all three is sent together — only these three options, nothing else.
        var statusEl = document.getElementById('iseo_toggle_save_status');
        var statusTimer = null;
        // Same "Saved" pill the two Save Changes cards show (.iseo-save-status), so all three
        // cards confirm a save the same way. state: 'busy' | 'ok' | 'error'.
        var ISEO_CHECK_SVG = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="20 6 9 17 4 12"></polyline></svg>';
        function showToggleStatus(text, state) {
            if (!statusEl) return;
            if (statusTimer) clearTimeout(statusTimer);
            statusEl.className = 'iseo-features-save iseo-save-status'
                + (state === 'error' ? ' is-error' : (state === 'busy' ? ' is-busy' : ''));
            statusEl.innerHTML = state === 'ok' ? ISEO_CHECK_SVG : '';
            statusEl.appendChild(document.createTextNode(text));
            if (state === 'ok') {
                statusTimer = setTimeout(function() {
                    statusEl.className = 'iseo-features-save';
                    statusEl.textContent = '';
                }, 2500);
            }
        }
        function saveFeatureToggles() {
            var data = new FormData();
            data.append('action', 'improveseo_save_feature_toggles');
            data.append('nonce', '<?php echo esc_js( wp_create_nonce("improveseo_feature_toggles_nonce") ); ?>');
            data.append('enabled', main.checked ? '1' : '0');
            data.append('bulk', subs[0].checked ? '1' : '0');
            data.append('single', subs[1].checked ? '1' : '0');
            // Content v3 keyword data (beta): same request, one more whitelisted field.
            var v3kw = document.getElementById('iseo_v3_keyword_data');
            if (v3kw) { data.append('v3_keyword_data', v3kw.checked ? '1' : '0'); }
            var v3 = document.getElementById('iseo_content_v3');
            if (v3) { data.append('content_v3', v3.checked ? '1' : '0'); }
            var v3toc = document.getElementById('iseo_v3_toc');
            if (v3toc) { data.append('v3_toc', v3toc.value); }
            showToggleStatus('Saving…', 'busy');
            // Resolves true when saved, so a toggle can act on it.
            return fetch('<?php echo esc_url( admin_url("admin-ajax.php") ); ?>', { method: 'POST', body: data })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res && res.success) {
                        showToggleStatus('Saved', 'ok');
                        return true;
                    }
                    showToggleStatus('Save failed — try again', 'error');
                    return false;
                })
                .catch(function() {
                    showToggleStatus('Save failed — try again', 'error');
                    return false;
                });
        }

        // Content v3 also needs the ImproveSEO server: switching it on asks the server and says so
        // when it cannot be used yet, instead of the next post quietly coming out of the old writer.
        var ISEO_V3_STATES = <?php echo wp_json_encode( array(
            'off'           => array( __( 'Content v3 is not available yet', 'improveseo' ), __( 'Your setting is saved, but the ImproveSEO server has not switched Content v3 on yet. Until it does, posts use the standard writer.', 'improveseo' ) ),
            'regulated'     => array( __( 'Content v3 is not available for your business yet', 'improveseo' ), __( 'Your setting is saved. Your business is set to Regulated, and Content v3 does not cover your regulated niche yet. Until it does, posts use the standard writer.', 'improveseo' ) ),
            'not_connected' => array( __( 'Connect your site first', 'improveseo' ), __( 'Your setting is saved, but this site is not connected to ImproveSEO yet. Enter your API Key and Site Code on this page, then save.', 'improveseo' ) ),
            'unreachable'   => array( __( 'We could not check Content v3', 'improveseo' ), __( 'Your setting is saved, but the ImproveSEO server did not answer. It may be starting up, which takes up to a minute. You can switch Content v3 off and on to check again.', 'improveseo' ) ),
        ) ); ?>;
        function checkContentV3() {
            var v3 = document.getElementById('iseo_content_v3');
            var data = new FormData();
            data.append('action', 'improveseo_v3_check');
            data.append('nonce', '<?php echo esc_js( wp_create_nonce( "improveseo_feature_toggles_nonce" ) ); ?>');
            showToggleStatus('Checking Content v3…', 'busy');
            fetch('<?php echo esc_url( admin_url("admin-ajax.php") ); ?>', { method: 'POST', body: data })
                .then(function(r) { return r.json(); })
                .then(function(res) { return res && res.success && res.data ? res.data.state : 'unreachable'; })
                .catch(function() { return 'unreachable'; })
                .then(function(state) {
                    showToggleStatus('Saved', 'ok');
                    if (!v3.checked) { return; } // switched off again meanwhile
                    var say = ISEO_V3_STATES[state];
                    if (!say) {
                        if (window.iseoToast) { window.iseoToast.success('<?php echo esc_js( __( 'Content v3 is on', 'improveseo' ) ); ?>', '<?php echo esc_js( __( 'New posts will use Content v3.', 'improveseo' ) ); ?>'); }
                    } else if (window.iseoModal) {
                        window.iseoModal.warning({ title: say[0], message: say[1], primary: { label: '<?php echo esc_js( __( 'OK', 'improveseo' ) ); ?>' } });
                    }
                });
        }

        main.addEventListener('change', function() {
            subs.forEach(function(sub) { sub.checked = main.checked; });
            saveFeatureToggles();
        });

        subs.forEach(function(sub) {
            sub.addEventListener('change', function() {
                if (sub.checked) {
                    main.checked = true;
                } else if (subs.every(function(s) { return !s.checked; })) {
                    main.checked = false;
                }
                saveFeatureToggles();
            });
        });
        var v3kwToggle = document.getElementById('iseo_v3_keyword_data');
        if (v3kwToggle) { v3kwToggle.addEventListener('change', saveFeatureToggles); }
        var v3Toggle = document.getElementById('iseo_content_v3');
        if (v3Toggle) {
            v3Toggle.addEventListener('change', function() {
                saveFeatureToggles().then(function(saved) {
                    if (saved && v3Toggle.checked) { checkContentV3(); }
                });
            });
        }
        var v3TocSelect = document.getElementById('iseo_v3_toc');
        if (v3TocSelect) { v3TocSelect.addEventListener('change', saveFeatureToggles); }
    })();

    // Build the connection-test status panel — mirrors the dashboard's plan/credit view.
    // Null-safe: if the server omits the richer plan/trial/credit_details fields (older
    // build), it falls back to the flat credit totals.
    function renderConnectionPanel(d) {
        d = d || {};
        function esc(s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, function(c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }

        var plan = d.plan || null;
        var trial = d.trial || null;
        var cd = d.credit_details || null;

        // Plan / trial status line + badge.
        //
        // The label itself comes from iseoPlanLabel() in views/layouts/main.php — one resolver
        // shared with the bulk-post gate, so the same account can never be named "Scale" here
        // and "Pro" there. This screen only chooses the tone and the sentence beneath it.
        // badgeTone: 'active' (mint tag, paid or trial) or 'neutral' (grey tag, Basic): the
        // Dashboard's tag styles (.iseo-card-tag / --mint), see .iseo-conn-badge in settings-redesign.css.
        var badgeText, badgeTone, statusLine;
        badgeText = (typeof iseoPlanLabel === 'function')
            ? iseoPlanLabel(plan, d.subscription, trial)
            : ((plan && plan.name) ? plan.name : 'Connected');

        // OLD: if (plan && plan.is_paid) — true even for a cancelled subscription.
        var paidLive = (typeof iseoHasLivePlan === 'function')
            ? iseoHasLivePlan(plan, d.subscription)
            : !!(plan && plan.is_paid);

        if (paidLive) {
            badgeTone = 'active';
            statusLine = 'Active subscription — full access.';
        // OLD: } else if (trial && trial.expired) {
        //     badgeColor = '#b3521a';
        //     statusLine = 'Your free trial has ended. Upgrade to restore full access — any credits you purchased remain usable.';
        // REQUESTED: on Basic, say what the CMS's Basic plan says.
        } else if (!(trial && trial.active)) {
            badgeTone = 'neutral';
            statusLine = 'Basic plan — no monthly charge. Pay as you go.';
        } else if (trial && trial.active) {
            badgeTone = 'active';
            var days = (trial.days_remaining != null) ? trial.days_remaining : null;
            var ends = trial.ends_at ? new Date(trial.ends_at).toLocaleDateString() : '';
            statusLine = 'Free trial active'
                + (days != null ? ' — ' + days + ' day' + (days === 1 ? '' : 's') + ' left' : '')
                + (ends ? ' (ends ' + esc(ends) + ')' : '') + '.';
        } else {
            badgeTone = 'active';
            statusLine = 'Account connected.';
        }
        badgeText = esc(badgeText);

        // ── Credits ────────────────────────────────────────────────────────────────────
        // One pooled balance, presented the way the CMS presents it under TOTAL CREDITS
        // REMAINING. This used to be three rows — Content / Images / Keyword lists — which
        // read as three separate allowances but were the same pool printed three times, so
        // the two screens described the same account in incompatible ways.
        var pooled = (cd && cd.content) ? cd.content : null;
        var total = null;
        // d.balance.total first: it is summed from the same live credit batches (d.lots) the
        // breakdown below lists, so the headline can never disagree with the rows under it.
        // credit_details is the server's cached balance, which kept counting a batch after it
        // expired (QA: "1,251" above a single "Purchased credits 120" row). Older servers omit
        // d.balance and fall through to the cached figure, as before.
        if (d.balance && d.balance.total != null && !isNaN(Number(d.balance.total))) { total = Number(d.balance.total); }
        else if (pooled && pooled.total != null)         { total = pooled.total; }
        else if (d.credits && d.credits.total != null)   { total = d.credits.total; }
        else if (d.credits && d.credits.content != null) { total = d.credits.content; }

        // What the balance buys. The number is the admin server's (GET /credits/estimate,
        // fetched by test_improveseo_connection), the same one the CMS shows — this used to
        // divide here by article + image and read 7 pieces where the CMS read 5.
        var pieces = (d.pieces != null && !isNaN(parseInt(d.pieces, 10))) ? parseInt(d.pieces, 10) : null;

        // Breakdown rows.
        //
        // Mirrors CreditBreakdown.jsx / creditBreakdown.js on the CMS: one row per
        // BATCH (source + expiry date), not one row per source. A pooled
        // plan_remaining/purchased_remaining split cannot say which batch expires
        // when — the CMS moved off that shape for the same reason. d.lots carries
        // the batches (added server-side alongside credit_details, see
        // getCreditLotSummary in users.routes.ts); an older, un-redeployed server
        // omits it, and the two-row pooled view below is what this card showed
        // before lots existed.
        var breakdownRows = '';
        var breakdownFooterHtml = '';
        var lots = Array.isArray(d.lots) ? d.lots : null;
        var trialActive = !!(trial && trial.active);
        var trialEndsOn = trialActive ? trial.ends_at : null;

        function formatExpiry(value) {
            if (!value) { return null; }
            var parsed = new Date(value);
            return isNaN(parsed.getTime())
                ? null
                : parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', timeZone: 'UTC' });
        }
        // Whole calendar days from today (UTC) to an expiry date, so "expiring
        // soon" cannot flip a day early or late depending on the visitor's
        // timezone offset.
        function daysUntil(value) {
            var parsed = value ? new Date(value) : null;
            if (!parsed || isNaN(parsed.getTime())) { return null; }
            var now = new Date();
            var startUTC = Date.UTC(now.getFullYear(), now.getMonth(), now.getDate());
            var endUTC = Date.UTC(parsed.getUTCFullYear(), parsed.getUTCMonth(), parsed.getUTCDate());
            return Math.round((endUTC - startUTC) / 86400000);
        }
        function fmtAmount(n) {
            return Number(n).toLocaleString();
        }

        if (lots && lots.length) {
            // A trial's plan lot IS the trial grant; the expiry stored on it is a
            // two-month default that never actually applies (the trial-end path
            // zeroes those credits first) — see creditBreakdown.js on the CMS for
            // the full reasoning. Substituting the real trial end here keeps this
            // card from promising two months of use for credits with days left.
            var cleanLots = lots
                .filter(function (l) { return l && Number(l.remaining) > 0; })
                .map(function (l) {
                    var isPlan = l.source === 'plan';
                    return {
                        source: isPlan ? 'plan' : 'purchased',
                        // From the server's is_free (credit_lots joined to
                        // subscription_plans) — true only for a Free Plan's
                        // own allotment, never for a paid plan's. Threaded
                        // through so planLabel() can name it, without
                        // touching `source` itself (still just plan/purchased
                        // everywhere else this card uses it — sorting, the
                        // trial-active branch below).
                        isFree: isPlan && !!l.is_free,
                        expiresOn: (trialEndsOn && isPlan) ? trialEndsOn : (l.expires_on || null),
                        remaining: Number(l.remaining) || 0,
                    };
                });

            // A plan balance spans at most two billing cycles, so at most two plan
            // batches exist; the later-expiring one is necessarily this cycle's.
            var planExpiries = cleanLots
                .filter(function (l) { return l.source === 'plan'; })
                .map(function (l) { return l.expiresOn; })
                .filter(Boolean)
                .sort();
            var latestPlanExpiry = planExpiries.length ? planExpiries[planExpiries.length - 1] : null;
            var severalPlanBatches = new Set(planExpiries).size > 1;

            function planLabel(expiresOn, isFree) {
                // Active-trial wording takes priority over isFree: the two can
                // both be true (a Free Trial's own lot IS free-plan-sourced),
                // and "Free trial credits" is the more specific, already-correct
                // answer for that case — this must not regress it.
                if (trialActive) { return 'Free trial credits'; }
                // Free Plan (not mid-trial — trial ended, or none at all) still
                // holding its free allotment: this is the case that used to fall
                // all the way through to generic "Plan credits", which is what
                // the account's own "Free Plan" status line was reported as
                // contradicting.
                if (isFree) { return 'Free credits'; }
                if (!severalPlanBatches) { return 'Plan credits'; }
                return expiresOn === latestPlanExpiry ? 'Plan credits — this cycle' : 'Plan credits — last cycle';
            }

            var lotRows = cleanLots.map(function (l) {
                var days = daysUntil(l.expiresOn);
                return {
                    source: l.source,
                    label: l.source === 'plan' ? planLabel(l.expiresOn, l.isFree) : 'Purchased credits',
                    remaining: l.remaining,
                    expiresOn: l.expiresOn,
                    expiresLabel: formatExpiry(l.expiresOn),
                    // Same 14-day window the CMS flags (EXPIRING_SOON_DAYS).
                    expiringSoon: days != null && days >= 0 && days <= 14,
                };
            });

            // Soonest-first — both the display order and the order the credits are
            // actually spent (first-expiring-first), so the list cannot misrepresent
            // which balance is at risk. No date sorts last: it cannot be urgent.
            lotRows.sort(function (a, b) {
                if (a.expiresOn == null) { return 1; }
                if (b.expiresOn == null) { return -1; }
                if (a.expiresOn !== b.expiresOn) { return a.expiresOn < b.expiresOn ? -1 : 1; }
                if (a.source === b.source) { return 0; }
                return a.source === 'plan' ? -1 : 1;
            });

            breakdownRows = lotRows.map(function (row) {
                // The flag span is rendered on every row, visible or not — a
                // conditionally-present 3rd element would change the flex
                // distribution and shift the amount sideways only on flagged
                // rows. Reserving it keeps the amount column aligned down every
                // row, flagged or not (same reasoning as the CMS's grid column).
                return '<div class="iseo-credits-row' + (row.expiringSoon ? ' is-expiring-soon' : '') + '">'
                     + '<div class="iseo-credits-row-label"><span>' + esc(row.label) + '</span>'
                     + '<small>' + esc(row.expiresLabel ? ('expiring ' + row.expiresLabel) : 'no expiry date') + '</small>'
                     + '</div>'
                     + '<span class="iseo-credits-row-value">' + esc(fmtAmount(row.remaining)) + '</span>'
                     + '<span class="iseo-credits-row-flag"' + (row.expiringSoon ? '' : ' aria-hidden="true"') + '>Expiring soon</span>'
                     + '</div>';
            }).join('');

            breakdownFooterHtml = '<div class="iseo-credits-footer">' + esc(
                trialActive
                    ? 'Free trial credits are usable until your trial ends. Credits expiring soonest are used first.'
                    : 'Plan credits stay usable for two billing cycles. Credits expiring soonest are used first.'
            ) + '</div>';
        } else {
            // Fallback for a server that has not shipped per-batch data yet: the
            // pooled plan-vs-purchased split, no dates — what this card showed
            // before d.lots existed.
            function creditRow(label, note, value) {
                return '<div class="iseo-credits-row">'
                     + '<div class="iseo-credits-row-label"><span>' + esc(label) + '</span>'
                     + (note ? '<small>' + esc(note) + '</small>' : '')
                     + '</div>'
                     + '<span class="iseo-credits-row-value">' + esc(fmtAmount(value)) + '</span>'
                     + '</div>';
            }
            if (pooled && pooled.plan_remaining != null) {
                breakdownRows += creditRow('Plan credits', 'Included with your subscription', pooled.plan_remaining);
            }
            if (pooled && pooled.purchased_remaining != null) {
                breakdownRows += creditRow('Purchased credits', 'Top-ups you bought', pooled.purchased_remaining);
            }
        }

        var creditsCard = ''
          + '<div class="iseo-credits-card">'
          +   '<div class="iseo-credits-heading">Total credits remaining</div>'
          +   '<div class="iseo-credits-total">' + esc(total != null ? fmtAmount(total) : '—') + '</div>'
          +   (pieces != null
                ? '<div class="iseo-credits-hint">This equals approximately ' + esc(pieces)
                  + ' piece' + (pieces === 1 ? '' : 's') + ' of SEO content with AI Images</div>'
                : '')
          +   (breakdownRows
                ? '<button type="button" class="iseo-credits-toggle" aria-expanded="true">Hide breakdown</button>'
                  + '<div class="iseo-credits-breakdown">' + breakdownRows + breakdownFooterHtml + '</div>'
                : '')
          + '</div>';

        var who = esc(d.email || d.user || 'Authenticated');

        // Styled in settings-redesign.css (.iseo-conn-*), with the Dashboard's tokens: a mint
        // dot like the header pill, and the plan as a Dashboard-style tag.
        return ''
          + '<div class="iseo-conn-panel">'
          +   '<div class="iseo-conn-head">'
          +     '<span class="iseo-conn-dot" aria-hidden="true"></span>'
          +     '<strong class="iseo-conn-title">Connected</strong>'
          +     '<span class="iseo-conn-badge is-' + badgeTone + '">' + badgeText + '</span>'
          +   '</div>'
          +   '<div class="iseo-conn-line">' + statusLine + '</div>'
          +   creditsCard
          +   '<div class="iseo-conn-foot">Account: ' + who + ' · Server: ' + esc(d.server || 'Connected') + '</div>'
          + '</div>';
    }

    /**
     * Show/Hide breakdown, bound once by delegation because the card is re-rendered on every
     * connection check — a handler bound to the button itself would be thrown away with it.
     */
    document.addEventListener('click', function (e) {
        var toggle = e.target.closest ? e.target.closest('.iseo-credits-toggle') : null;
        if (!toggle) { return; }
        var breakdown = toggle.parentNode.querySelector('.iseo-credits-breakdown');
        if (!breakdown) { return; }
        var hidden = breakdown.classList.toggle('is-hidden');
        toggle.setAttribute('aria-expanded', hidden ? 'false' : 'true');
        toggle.textContent = hidden ? 'Show breakdown' : 'Hide breakdown';
    });

    /**
     * Ask the server whether the saved API Key and Site Code actually work together.
     *
     * The server is the only thing that can answer this: it resolves the user from the key, then
     * requires the site code to belong to a website that user owns (findWebsiteByCode in
     * apiAuth.middleware.ts). A key that is valid on its own paired with another website's code
     * comes back 403 "Website not found or not authorized", which is exactly the mistake this
     * screen invites — the key is shared across a customer's sites, the code is not.
     *
     * `auto` distinguishes the check this page runs for itself on load from the one the button
     * runs. They differ only in chrome: the automatic one must not seize the button or shout while
     * it is working, because the user did not ask for it and may be mid-edit.
     */
    // Same string as the button's markup, so restoring it after a click cannot drift from it.
    const ISEO_CONFIRM_LABEL = <?php echo wp_json_encode( __( 'Confirm website connection', 'improveseo' ) ); ?>;

    // Shown whenever the answer is "these credentials do not connect this website to an
    // account" — including a click with a field left empty. It points back at the steps printed
    // just above the button rather than paraphrasing them.
    const ISEO_NOT_CONNECTED_HTML =
        '<div class="iseo-status-error">❌ <div><strong>Not connected.</strong><br>' +
        'This website is not connected to your ImproveSEO user account. Follow the steps as outlined above under ' +
        '\'<strong>How to connect this website to your ImproveSEO user account</strong>\'</div></div>';

    // For text that did not originate on this page (server or network messages).
    function iseoEscapeHtml(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    /* ── "That save did not go through" ─────────────────────────────────────
       The refusal used to be reported only by rewriting #connection_status, which sits at the
       BOTTOM of the connection card — below the guide block, two screens down on a laptop —
       while Save Changes is at the top. Pressing Save and seeing the page sit still is
       indistinguishable from pressing Save and having it work, which is the whole complaint.
       The panel is still written (it is the connection card's own state, and it survives the
       modal being dismissed); the modal is what makes the refusal impossible to walk past.

       Shown in the shared popup (iseoModal); the hint lines come from #iseo-save-issue-hints. */
    const iseoSaveIssueHints = document.getElementById('iseo-save-issue-hints');

    // Where the cursor goes when the modal closes: the field most likely to be wrong, and the
    // reason the modal has no link of its own — everything it asks for is on the page behind it.
    function iseoFocusCredentialField() {
        const apiInput = document.querySelector('input[name="improveseo_api_key"]');
        if (apiInput) { apiInput.focus(); }
    }

    function iseoSaveIssueLine(text, className) {
        const p = document.createElement('p');
        if (className) { p.className = className; }
        p.textContent = text;
        return p;
    }

    /**
     * @param {{title: string, text: string, hint: ?string, note: (string|undefined)}} issue - the
     *   refusal, in the user's terms. `hint` names the data-iseo-hint line to show ('rejected',
     *   'incomplete') or is null for none; `note` is an optional closing line.
     * @param {string=} detail - the server's or the network's own words, when there are any.
     *   Shown underneath, smaller: it explains nothing to most people, but it is the only thing
     *   that helps when someone pastes a screenshot into support.
     */
    function iseoShowSaveIssue(issue, detail) {
        if (!issue) { return; }
        if (typeof iseoModal === 'undefined') {
            window.alert(issue.title + '\n\n' + issue.text);
            iseoFocusCredentialField();
            return;
        }

        const content = [];
        // The server's or the network's own words, when there are any. Quieter: it explains
        // nothing to most people, but it helps when someone sends the screenshot to support.
        // textContent, not innerHTML: these strings never originated on this page.
        if (detail) { content.push(iseoSaveIssueLine(detail, 'iseo-ui-note')); }
        if (issue.hint && iseoSaveIssueHints && iseoSaveIssueHints.content) {
            const hint = iseoSaveIssueHints.content.querySelector('[data-iseo-hint="' + issue.hint + '"]');
            if (hint) { content.push(hint.cloneNode(true)); }
        }
        // A closing line some refusals add (the incomplete pair's "how to disconnect instead").
        if (issue.note) { content.push(iseoSaveIssueLine(issue.note)); }

        // Dismiss, and nothing else: the fields to correct are on the page behind it, so every
        // way of closing puts the cursor in the first of them.
        iseoModal.warning({
            title: issue.title,
            message: issue.text,
            content: content,
            primary: { label: 'Got it' },
            onClose: iseoFocusCredentialField
        });
    }

    // The three refusals this screen can produce, and the ONE place their copy lives: the submit
    // gate below and the server-side fallback at the bottom of this script both show these
    // entries, so a refusal reads the same whichever path caught it. Worded for someone who has
    // just pressed Save Changes, so each title says their update was not saved before the body
    // says what to do — that is the question the silent version of this screen left them asking.
    const ISEO_SAVE_ISSUES = {
        // Live 401/403: wrong key, a site code from another account, or a site code issued for
        // a DIFFERENT one of this account's websites (the admin server enforces x-site-domain).
        // All three are one thing to the user: this pair does not connect THIS website.
        rejected: {
            title: 'Your update was not saved',
            text: 'The API Key and Site Code combination for this website is not correct.',
            hint: 'rejected'
        },
        // Only one of the two filled in. Also reached from the Single and Bulk wizards, whose
        // "Connect Website" button opens this screen — so the note spells out the other valid
        // outcome, disconnecting, for someone who did not arrive here to connect.
        incomplete: {
            title: 'Your update was not saved',
            text: 'To connect this website to your ImproveSEO account, both, the API Key and the Site Code are required.',
            hint: 'incomplete',
            note: 'To disconnect this website from your ImproveSEO account, clear both fields - API Key and Site Code - and click save.'
        },
        // Not a verdict on the credentials: the server never answered. Saying "not connected"
        // here would send someone off to fix something that is not broken.
        unreachable: {
            title: 'Could not verify your credentials',
            text: 'The ImproveSEO server did not answer, so nothing has been saved. This is usually temporary — press Save Changes again in a moment.',
            hint: null
        }
    };

    /**
     * Header pill: the same states and words as the Dashboard's (views/dashboard/index.php,
     * iseoSetConnStatus), so the two screens never describe one connection differently.
     */
    function iseoSetConnStatus(state) {
        const pill = document.getElementById('iseo-dash-status');
        const text = document.getElementById('iseo-dash-status-text');
        if (!pill || !text) { return; }
        const labels = {
            checking:    'Checking connection…',
            active:      'API Connected & Active',
            rejected:    'API connection rejected',
            unavailable: 'Connection status unavailable',
            off:         'Not connected'
        };
        pill.setAttribute('data-state', state);
        text.textContent = labels[state];
        // The Connection tab carries the same state as a dot.
        const tabDot = document.getElementById('iseo-tab-conn-dot');
        if (tabDot) { tabDot.setAttribute('data-state', state); }
    }

    /**
     * @param {boolean} auto - true for the silent on-load/on-focus check; false for the
     *   "Confirm website connection" button click, which owns the button's busy state.
     * @param {function(boolean, object=)=} onDone - called once with (connected, failure).
     *   Lets a caller (the Save-button submit gate below) react to the result without
     *   duplicating this function's request/response handling.
     * @param {string=} context - 'presubmit' swaps the network/5xx-failure copy from
     *   "your settings are saved" (true for the Confirm button, which runs after a save)
     *   to "settings have not been saved" (true here, which runs before one).
     */
    function improveseoRunConnectionCheck(auto, onDone, context) {
        const button    = document.getElementById('test_server_connection');
        const statusDiv = document.getElementById('connection_status');
        const apiInput  = document.querySelector('input[name="improveseo_api_key"]');
        const codeInput = document.querySelector('input[name="improveseo_site_code"]');
        const apiKey    = apiInput.value.trim();
        const siteCode  = codeInput.value.trim();

        // The header pill describes the SAVED connection. defaultValue is what PHP rendered,
        // i.e. what is stored; a check of half-typed or unsaved values (Confirm button, or the
        // Save gate's pre-check) must not tell the header the saved connection is broken.
        const checksSaved = apiKey === apiInput.defaultValue.trim() && siteCode === codeInput.defaultValue.trim();
        const pill = function (state) { if (checksSaved) { iseoSetConnStatus(state); } };

        if (!apiKey || !siteCode) {
            // Nothing to check. Silent when automatic: a fresh install has no credentials yet and
            // an error on first sight of the screen would read as a fault.
            pill('off');
            if (!auto) {
                statusDiv.innerHTML = ISEO_NOT_CONNECTED_HTML;
            }
            return;
        }

        pill('checking');

        if (!auto) {
            button.disabled = true;
            button.textContent = 'Confirming connection…';
        }
        statusDiv.innerHTML = auto
            ? '<div class="iseo-status-loading">⏳ Checking connection…</div>'
            : '<div class="iseo-status-loading">⏳ Confirming this website\'s connection…</div>';

        const restore = function () {
            if (auto) { return; }
            button.disabled = false;
            button.textContent = ISEO_CONFIRM_LABEL;
        };

        const data = new FormData();
        data.append('action', 'test_improveseo_connection');
        data.append('api_key', apiKey);
        data.append('site_code', siteCode);
        data.append('nonce', '<?php echo esc_js( wp_create_nonce("test_connection_nonce") ); ?>');

        fetch('<?php echo esc_url( admin_url("admin-ajax.php") ); ?>', {
            method: 'POST',
            body: data
        })
        .then(response => response.json())
        .then(result => {
            restore();
            if (result.success) {
                pill('active');
                statusDiv.innerHTML = renderConnectionPanel(result.data);
                if (onDone) { onDone(true); }
            } else {
                const failure = result.data || {};
                // 401 (API key unknown) and 403 (site code not on that key's account, OR — now
                // that the admin server enforces x-site-domain — a site code that belongs to a
                // DIFFERENT one of this account's websites) mean the same thing to the user:
                // this website is not connected to their account. The steps above are the fix.
                if (failure.status === 401 || failure.status === 403) {
                    pill('rejected');
                    statusDiv.innerHTML = ISEO_NOT_CONNECTED_HTML;
                    if (onDone) { onDone(false, failure); }
                    return;
                }
                pill('unavailable');
                // Anything else is the server failing to answer, not a verdict on the credentials,
                // so saying "not connected" would send the user to fix something that is not broken.
                const err = failure.error || failure.message || 'Unknown error';
                const savedNote = context === 'presubmit'
                    ? 'Settings have not been saved — try Save Changes again.'
                    : 'Your settings are saved. Press Confirm website connection to try again.';
                statusDiv.innerHTML = `
                    <div class="iseo-status-error">
                        ❌ <div><strong>Could not confirm the connection.</strong><br>
                        ${iseoEscapeHtml(err)}<br>
                        ${savedNote}</div>
                    </div>
                `;
                if (onDone) { onDone(false, failure); }
            }
        })
        .catch(error => {
            restore();
            pill('unavailable');
            const savedNote = context === 'presubmit'
                ? 'Settings have not been saved — try Save Changes again.'
                : 'Your settings are saved. Press Confirm website connection to try again.';
            statusDiv.innerHTML = `
                <div class="iseo-status-error">
                    ❌ <div><strong>Could not reach the ImproveSEO server.</strong><br>
                    ${iseoEscapeHtml(error.message)}<br>
                    ${savedNote}</div>
                </div>
            `;
            if (onDone) { onDone(false, { error: error.message }); }
        });
    }

    document.getElementById('test_server_connection').addEventListener('click', function () {
        improveseoRunConnectionCheck(false);
    });

    /**
     * Save-button gate: block the native options.php submit until we know the pair
     * verifies, using the same live check as the Confirm-connection button — so a bad
     * pairing is caught without a wasted page reload. This is UX only; includes/settings.php
     * enforces the real gate server-side (sanitize_callback on both options), so a direct
     * POST or JS-disabled browser is still refused there.
     */
    (function () {
        const settingsForm = document.querySelector('form.iseo-settings-form');
        if (!settingsForm) { return; }

        var iseoBypassSubmitGate = false;

        settingsForm.addEventListener('submit', function (e) {
            if (iseoBypassSubmitGate) { return; } // programmatic re-submit after a passed check

            const apiInput  = document.querySelector('input[name="improveseo_api_key"]');
            const codeInput = document.querySelector('input[name="improveseo_site_code"]');
            const apiKey    = apiInput.value.trim();
            const siteCode  = codeInput.value.trim();

            // Clearing both fields disconnects the site — nothing to verify, let it save.
            if (!apiKey && !siteCode) { return; }

            // Credentials untouched — don't hold this save hostage to a network call.
            //
            // defaultValue is the value PHP rendered into the markup, i.e. what is currently
            // stored, so this is "did the user actually edit either field". Business Details
            // saves from its own form now, but a connection-card save with untouched credentials
            // still should not be blocked by a cold or unreachable admin server. Mirrors the same
            // skip in improveseo_sanitize_and_verify_credentials_field().
            if (apiKey === apiInput.defaultValue.trim() && siteCode === codeInput.defaultValue.trim()) {
                return;
            }

            e.preventDefault();

            const statusDiv = document.getElementById('connection_status');

            // Incomplete pair: same refusal the server-side gate would give, without spending
            // a round trip on the admin server to learn what we already know.
            if (!apiKey || !siteCode) {
                statusDiv.innerHTML = ISEO_NOT_CONNECTED_HTML;
                iseoShowSaveIssue(ISEO_SAVE_ISSUES.incomplete);
                return;
            }

            const saveBtn = settingsForm.querySelector('.setting_submit');
            const originalLabel = saveBtn ? saveBtn.value : '';
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.value = 'Verifying connection…';
            }

            improveseoRunConnectionCheck(true, function (connected, failure) {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.value = originalLabel;
                }
                if (connected) {
                    iseoBypassSubmitGate = true;
                    settingsForm.submit();
                    return;
                }

                // Not connected: stay on the page. The inline panel has already been written by
                // the check itself; the modal is what actually tells someone standing at the Save
                // button, two screens above it, that their credentials were not stored.
                //
                // 401/403 is a verdict on the pair; anything else (timeout, 5xx, DNS) is the
                // server failing to answer, and the two must not be worded the same — see the
                // copy in ISEO_SAVE_ISSUES.
                failure = failure || {};
                if (failure.status === 401 || failure.status === 403) {
                    iseoShowSaveIssue(ISEO_SAVE_ISSUES.rejected);
                } else {
                    iseoShowSaveIssue(ISEO_SAVE_ISSUES.unreachable, failure.error || failure.message || '');
                }
            }, 'presubmit');
        });
    })();

    // "Saved" pill from the card whose Save Changes was just pressed (PHP prints it only after a
    // successful save of that card). Fades after a moment, and the redirect flags are taken out
    // of the address bar so a refresh does not claim a second save.
    (function () {
        try {
            const url = new URL(window.location.href);
            if (url.searchParams.has('iseo_saved') || url.searchParams.has('settings-updated')) {
                url.searchParams.delete('iseo_saved');
                url.searchParams.delete('settings-updated');
                window.history.replaceState(null, '', url.pathname + url.search + url.hash);
            }
        } catch (e) { /* old browser without URL(): the flags simply stay */ }
        document.querySelectorAll('.iseo-save-status[data-autohide]').forEach(function (el) {
            setTimeout(function () { el.classList.add('is-fading'); }, 4000);
        });
    })();

    // ── Tabs ─────────────────────────────────────────────
    // One card per tab. PHP already opened the right tab for a save redirect; a #card link
    // (the Dashboard's "Review details", the Business Details menu item, the connection
    // guide) opens that card's tab instead. Switching writes the card's #id into the URL, so
    // a reload or a shared link lands on the same tab.
    (function () {
        const tabs = Array.prototype.slice.call(document.querySelectorAll('.iseo-settings-tab'));
        if (!tabs.length) { return; }
        const HASH_TO_TAB = {
            'iseo-server-settings': 'connection',
            'iseo-connect-guide':   'connection',
            'iseo-business-details': 'business',
            'iseo-content-features': 'features',
            'iseo-account':          'account'
        };
        const TAB_TO_HASH = {
            connection: 'iseo-server-settings',
            business:   'iseo-business-details',
            features:   'iseo-content-features',
            account:    'iseo-account'
        };

        function activate(key, opts) {
            opts = opts || {};
            tabs.forEach(function (tab) {
                const on = tab.getAttribute('data-tab') === key;
                tab.classList.toggle('is-active', on);
                tab.setAttribute('aria-selected', on ? 'true' : 'false');
                tab.setAttribute('tabindex', on ? '0' : '-1');
                const panel = document.getElementById(tab.getAttribute('aria-controls'));
                if (panel) { panel.hidden = !on; }
                if (on && opts.focus) { tab.focus(); }
            });
            if (opts.updateHash && window.history && window.history.replaceState) {
                window.history.replaceState(null, '', window.location.pathname + window.location.search + '#' + TAB_TO_HASH[key]);
            }
        }

        tabs.forEach(function (tab, i) {
            tab.addEventListener('click', function () {
                activate(tab.getAttribute('data-tab'), { updateHash: true });
            });
            // Arrow keys / Home / End move between tabs (WAI-ARIA tabs pattern).
            tab.addEventListener('keydown', function (e) {
                let next = null;
                if (e.key === 'ArrowRight') { next = tabs[(i + 1) % tabs.length]; }
                else if (e.key === 'ArrowLeft') { next = tabs[(i - 1 + tabs.length) % tabs.length]; }
                else if (e.key === 'Home') { next = tabs[0]; }
                else if (e.key === 'End') { next = tabs[tabs.length - 1]; }
                if (next) {
                    e.preventDefault();
                    activate(next.getAttribute('data-tab'), { focus: true, updateHash: true });
                }
            });
        });

        const fromHash = HASH_TO_TAB[window.location.hash.slice(1)];
        if (fromHash) { activate(fromHash); }
    })();

<?php if ( '' !== $iseo_save_failure_issue ) : ?>
    // A save that reached options.php and was refused THERE — anything that POSTs this form
    // without the submit gate above having run first. The gate normally catches these before the
    // request leaves the page. Shown as the same ISEO_SAVE_ISSUES entry the gate would have used,
    // in the same card, instead of as a notice that scrolls away.
    iseoShowSaveIssue(ISEO_SAVE_ISSUES[<?php echo wp_json_encode( $iseo_save_failure_issue ); ?>]);
<?php endif; ?>

    // Answer "did that work?" on page load without making the user hunt for the button — it
    // runs after the page is already interactive, so a slow server costs nothing but a spinner
    // in one corner.
    //
    // NOTE this is no longer the only live check on this screen: editing either credential and
    // pressing Save Changes now verifies BEFORE the form is allowed through (see the submit gate
    // above, and the authoritative one in includes/sanitize callbacks). The connection ping in
    // includes/connection-status.php is still fire-and-forget — that one is only CMS status
    // bookkeeping and nothing waits on its answer.
    improveseoRunConnectionCheck(true);
});
</script>

<?php View::endSection('content') ?>

<?php View::make('layouts.main') ?>
