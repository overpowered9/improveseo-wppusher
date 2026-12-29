<?php if ( ! defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly. ?>
<?php
// The Bootstrap, smartWizard and Font Awesome tags that used to sit here are now registered
// in includes/assets.php (improveseo_enqueue_vendor_assets) and served from assets/vendor/.
// Three of them came from jsdelivr's GitHub passthrough pinned to "@main", so whoever
// controlled that repository could push arbitrary JavaScript into wp-admin.
//
// They are enqueued in the HEAD, not the footer, so smartWizard is defined before
// assets/js/custom-plugin-script.js calls .smartWizard() from the footer.
?>
<?php
$plugin_url = plugin_dir_url(dirname(__FILE__, 2)); // Go up 2 levels to the root of the plugin
$image_url = $plugin_url . 'assets/images/AI-generated.gif';
$image_url1 = $plugin_url . 'assets/images/Writing-Optimization.gif';
$image_url2 = $plugin_url . 'assets/images/loaderr.gif';
global $ai_modal_type;
?>
<style>
    .modal {
        max-width: unset;
    }

    /*#exampleModal { z-index: 9999; }*/
    .modal-backdrop {
        height: unset;
    }

    .input-group>.form-control {
        width: 100%;
    }

    #popupcontainer input[type=checkbox] {
        display: none
    }

    #getpopupselected {
        margin: 20px 0;
    }

    .overlay {
        // margin :54px;
        display: none;
        position: fixed;
        width: 100%;
        height: 100%;
        // top: 209px;
        left: 0;
        z-index: 999;
        background: rgb(255, 255, 255) url("<?php echo esc_url( $image_url1 ); ?>") center no-repeat;

    }

    .overlay2 {
        // margin :54px;
        display: none;
        position: fixed;
        width: 100%;
        height: 100%;
        // top: 209px;
        left: 0;
        z-index: 999;
        background: rgb(255, 255, 255) url("<?php echo esc_url( $image_url2 ); ?>") center no-repeat;

    }

    .overlay_ai_data {
        // margin :54px;
        display: none;
        position: fixed;
        width: 100%;
        height: 100%;
        // top: 209px;
        left: 0;
        z-index: 999;
        /* Keep the 400x400 gif centred in the overlay. */
        background: rgb(255, 255, 255) url("<?php echo esc_url( $image_url1 ); ?>") center no-repeat;

    }


    .overlay_ai_image {
        display: none;
        position: fixed;
        width: 100%;
        height: 100%;
        left: 0;
        z-index: 999;
        background: rgb(255, 255, 255) url("<?php echo esc_url( $image_url ); ?>") center no-repeat;
    }

    .sw-theme-dots>ul.step-anchor:before {
        top: 58px !important;
    }

    .selected {
        background: #b0b0b0 !important;
        color: #fff !important;
        font-weight: 600 !important;
    }

    .content_type {
        margin-top: 20px;
    }

    #gettitle span {
        display: flex;
        align-items: center;
    }

    #gettitle {
        display: flex;
        align-items: center;
    }

    .resultdata {
        /* border: 1px solid #bfbfbf; */
        padding: 0px !important;
        align-items: center;
        width: 100%;
        border-radius: 20px;
        margin-right: 10px;
    }

    #langerror {
        color: #f00;
    }

    /* Step 4 content preview: image on the left (sticky, small), article on the right */
    .iseo-preview-layout {
        display: flex;
        gap: 24px;
        align-items: flex-start;
    }

    .iseo-preview-media {
        flex: 0 0 260px;
        max-width: 260px;
        position: sticky;
        top: 0;
        align-self: flex-start;
    }

    .iseo-preview-media img {
        max-width: 100% !important;
        max-height: 220px;
        width: 100%;
        height: auto;
        object-fit: cover;
        border-radius: 8px;
    }

    .iseo-preview-body {
        flex: 1 1 auto;
        min-width: 0;
    }

    @media (max-width: 768px) {
        .iseo-preview-layout {
            flex-direction: column;
        }

        .iseo-preview-media {
            position: static;
            flex-basis: auto;
            max-width: 100%;
            align-self: center;
        }
    }

    /* Step 4 preview laid out as ONE post in three stacked "fields": the title, then the
       cover image, then the content (without its title). Spacing (not borders) separates
       them so they read as a single post, and the image sits in its own field instead of
       floating over the text. Each field is dynamic-height (fits its own content). */
    .iseo-post-field {
        margin: 0;
    }
    .iseo-post-title {
        margin: 0 0 16px;              /* grows to 1 or 2 lines as needed */
    }
    .iseo-post-title h1,
    .iseo-post-title h2 {
        margin: 0;
        font-size: 30px;
        line-height: 1.25;
        font-weight: 700;
        color: #1a1a1a;
    }
    .iseo-post-image {
        margin: 0 0 20px;             /* sizes to the image */
    }
    .iseo-post-image img {
        display: block;
        max-width: 100%;
        height: auto;
        border-radius: 8px;
    }
    .iseo-post-content {
        color: #2b2b2b;
        font-size: 16px;
        line-height: 1.7;
    }
    /* Normalise the article body to ONE consistent size. The AI HTML sometimes carries
       inline font-size on paragraphs/spans/divs, which made the preview mix sizes. Force
       a single body size (overriding inline styles); the heading rules below are more
       specific, so they restore the hierarchy. Scoped to the preview content only. */
    .iseo-post-content * {
        font-size: 16px !important;
        line-height: 1.7 !important;
    }
    .iseo-post-content .main-content-section-improveseo > *:first-child { margin-top: 0; }
    /* Headings (and any inline spans inside them) keep their size — a bit smaller than
       the 30px title above, in a clear hierarchy. */
    .iseo-post-content h1, .iseo-post-content h1 * { font-size: 26px !important; line-height: 1.25 !important; }
    .iseo-post-content h2, .iseo-post-content h2 * { font-size: 23px !important; line-height: 1.3 !important; }
    .iseo-post-content h3, .iseo-post-content h3 * { font-size: 19px !important; line-height: 1.35 !important; }
    .iseo-post-content h4, .iseo-post-content h4 * { font-size: 17px !important; line-height: 1.4 !important; }
    .iseo-post-content h2,
    .iseo-post-content h3 { font-weight: 700; color: #1a1a1a; }
    .iseo-post-content h2 { margin: 26px 0 10px; }
    .iseo-post-content h3 { margin: 22px 0 8px; }
    .iseo-post-content h4 { font-weight: 600; color: #1a1a1a; margin: 18px 0 6px; }
    .iseo-post-content p { margin: 0 0 14px; }
    /* Generated FAQ blocks — questions as real headings with their answer beneath.
       font-size needs !important ONLY here: this surface carries a blanket
       `.iseo-post-content * { font-size: 16px !important }` above, which would otherwise
       flatten the question back to body size. The margin rules need no such override. */
    .iseo-post-content .improveseo-faq-item { margin-bottom: 24px; }
    .iseo-post-content .improveseo-faq-question { font-size: 18px !important; font-weight: 600; margin: 0 0 8px; line-height: 1.4; }
    .iseo-post-content .improveseo-faq-answer { margin: 0; line-height: 1.7; }
    .iseo-post-content ul,
    .iseo-post-content ol { margin: 0 0 14px; padding-left: 22px; }
    .iseo-post-content li { margin: 4px 0; }
    .iseo-post-content a { color: #1C7293; text-decoration: underline; }
    /* Fallback: if a leading title heading is still present (its text didn't match the
       known title), hide it so the title never appears twice. */
    .iseo-post-content > .main-content-section-improveseo > h1:first-child { display: none; }

    /* Live character counter + pass/fail check under each meta field. Colours use
       !important so admin/theme styles can't wash them out. */
    .iseo-meta-count {
        display: inline-block !important;
        margin-top: 6px;
        font-size: 13px !important;
        font-weight: 600 !important;
        color: #6b7280 !important;               /* empty field — neutral */
        font-family: "Poppins", sans-serif;
    }
    .iseo-meta-count.is-ideal { color: #2E9E6B !important; }  /* ideal range — check passes */
    .iseo-meta-count.is-over  { color: #d92d20 !important; }  /* over the limit — check fails */
    .iseo-meta-count.is-under { color: #b45309 !important; }  /* under the ideal — too short */

    /* Disclaimer under the meta description: other SEO plugins may override these. */
    .iseo-meta-note {
        margin: 12px 0 0;
        font-size: 13px;
        line-height: 1.5;
        color: #6b7280;
        font-family: "Poppins", sans-serif;
    }
    .iseo-meta-note strong { color: #23282d; }
    .iseo-meta-note a { color: #1C7293; font-weight: 600; text-decoration: underline; }
    .iseo-meta-note a:hover { color: #0B132B; }

    /* Step 4 Approve / Regenerate controls. The same pair appears at the top-right of
       the content (hidden until content exists) and below it. All four buttons share
       one class so they are exactly the same size. */
    .iseo-content-actions {
        align-items: center;
        gap: 14px;
    }
    /* Step 4 content preview: use far more of the wizard width than the default 790px
       .generate-data cap, so the article reads wide and clear like the post-preview
       screen. Caps at 1040px and shrinks to fit narrower wizards (width:100%). */
    .generate-data.generate-data--preview {
        max-width: 1040px !important;
    }
    /* Collapsed content preview: show only the top of the article and fade it out, so the
       user sees a taste of the content. Clicking it (or the button) opens the full content
       in a new tab. */
    .iseo-preview-collapse {
        position: relative;
        max-height: 520px;
        overflow: hidden;
        cursor: pointer;
        border-radius: 12px;
    }
    .iseo-preview-collapse::after {
        content: "";
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 150px;
        background: linear-gradient(to bottom, rgba(255, 255, 255, 0) 0%, #ffffff 92%);
        pointer-events: none;
        border-radius: 0 0 12px 12px;
    }
    .iseo-preview-expand-row {
        text-align: center;
        position: relative;
        z-index: 2;
        margin-top: -26px;              /* lift the button up over the fade */
    }
    .iseo-open-full-preview {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 24px;
        border-radius: 50px;
        background: #1C7293;
        color: #fff;
        border: none;
        cursor: pointer;
        font-family: "Poppins", sans-serif;
        font-weight: 500;
        font-size: 14px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
    }
    .iseo-open-full-preview:hover {
        background: #0B132B;
    }
    .iseo-open-full-preview.is-hidden {
        display: none;
    }
    /* Two-column content preview: the article fills the left column, the action
       stack sits in a right-hand column beside it (not above/overlapping it). */
    .iseo-preview-row {
        display: flex;
        align-items: flex-start;       /* stack aligns with the top of the content */
        gap: 24px;
    }
    .iseo-preview-main {               /* left column: content card + the bottom button row */
        flex: 1 1 auto;
        min-width: 0;                  /* let the article shrink, not overflow */
    }
    .iseo-content-actions-top {
        display: none;                 /* revealed once content exists (.is-visible) */
        flex: 0 0 auto;                /* fixed right-hand column */
        flex-direction: column;        /* the two buttons stacked one above the other */
        align-items: stretch;
        gap: 10px;
        margin: 0;
    }
    .iseo-content-actions-top.is-visible {
        display: flex;
    }
    /* Compact buttons for the right-hand stack; the pair below stays full size. */
    .iseo-content-actions-top .iseo-content-btn {
        width: 180px;
        padding: 8px 16px !important;
        font-size: 14px !important;
    }
    @media (max-width: 768px) {
        /* On small screens drop the side column; the full-size pair below serves. */
        .iseo-preview-row { display: block; }
        .iseo-content-actions-top { display: none !important; }
    }
    .iseo-content-actions-bottom {
        display: flex !important;
        flex-wrap: wrap;               /* wrap on very narrow cards */
        justify-content: center !important;
        align-items: center !important;
        gap: 12px !important;
        margin: 20px 0 8px;            /* directly under the content card */
        /* Change Image / Regenerate Content / Review Input, stacked in that order. */
        flex-direction: column;
    }
    /* One button plus its hover hint. The marker hangs off the right of the button, so
       the row is wider than the button — every row is built the same way, which keeps
       the buttons themselves aligned with each other. */
    .iseo-action-row {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    /* Bottom buttons: compact (same as the top-right stack) and close together. The
       fixed width keeps the group well within the card, and margin:0 defeats any
       inherited spacing that would spread or widen them. */
    .iseo-content-actions-bottom .iseo-content-btn {
        width: 180px !important;
        padding: 8px 16px !important;
        font-size: 14px !important;
        margin: 0 !important;
    }
    .iseo-content-btn {
        background: #1C7293 !important;
        color: #fff !important;
        border: 1px solid #1C7293 !important;
        border-radius: 50px !important;
        padding: 11px 20px !important;
        font-size: 18px !important;
        font-weight: 500 !important;
        line-height: 1.4 !important;
        /* Fixed width + border-box so every button is exactly the same size,
           regardless of label length ("Approve Content" vs "Regenerate Content"). */
        width: 235px;
        box-sizing: border-box !important;
        text-align: center;
        cursor: pointer !important;
        font-family: "Poppins", sans-serif;
    }
    .iseo-content-btn:hover {
        background: #0B132B !important;
        border-color: #0B132B !important;
        color: #fff !important;
    }
    .iseo-content-btn.is-hidden {
        display: none !important;
    }
    /* Guidance under the (now single, centred) Regenerate button: tells the user how to get
       different content. Muted so it supports the button without competing with it. */
    .iseo-regen-hint {
        margin: 12px auto 4px !important;
        max-width: 470px;
        text-align: center !important;
        font-family: "Poppins", sans-serif;
        font-size: 13.5px !important;
        line-height: 1.55 !important;
        color: rgba(80, 87, 94, 0.9) !important;
    }
    .iseo-regen-hint b {
        color: #1C7293;
        font-weight: 600;
    }
    /* Keeps the nav hint marker beside the Next/Approve/Submit button rather than
       stranded in the middle of the bar, which is what space-between would do to it. */
    .iseo-nav-btn-group {
        display: flex;
        align-items: center;
        gap: 12px;
    }


    .multi-upload-gallery span {
        height: 100px;
        width: 100px;
        background-size: cover;
        background-position: center;
        display: block;
    }

    ul.multi-upload-gallery.ui-sortable {
        grid-template-columns: repeat(6, 1fr);
        display: grid;
        column-gap: 5px;
    }

    a.multi-upload-gallery-remove {
        color: black;
        position: relative;
        padding-right: -10px !important;
        right: 20px;
        top: -25px;
        font-size: 30px;
    }
    
    /* Bulk Category Styles */
    .bulk-category-item {
        display: inline-flex;
        align-items: center;
        padding: 10px 18px;
        background: white;
        border: 2px solid #1C7293;
        border-radius: 25px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 14px;
        font-weight: 500;
        color: #333;
    }
    
    .bulk-category-item:hover {
        border-color: #1C7293;
        background: #f0f8ff;
        box-shadow: 0 3px 8px rgba(30, 112, 184, 0.15);
        transform: translateY(-1px);
    }
    
    .bulk-category-item input[type="checkbox"] {
        display: inline-block !important;
        margin-right: 10px;
        cursor: pointer;
        width: 18px;
        height: 18px;
    }
    
    .bulk-category-item input[type="checkbox"]:checked {
        accent-color: #1C7293;
    }
    
    .category-selection-section h2 {
        font-size: 18px;
        font-weight: 600;
        color: #23282d;
        margin-bottom: 15px;
    }
    
    .category-selection-section h3 {
        font-size: 16px;
        font-weight: 500;
        color: #23282d;
        margin-bottom: 12px;
    }
    
    .bulk-category-box {
        background: white !important;
        padding: 25px !important;
        border-radius: 15px !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        margin-bottom: 20px !important;
    }
    
    .add-category-section {
        border-top: 1px solid #e8e8e8 !important;
        padding-top: 20px !important;
        margin-top: 20px;
    }
    
    /* Height/border/radius/font come from the shared bulk-field rule in
       made_by_me.css so this input matches every other field in the wizard. */
    .add-category-section input[type="text"] {
        flex: 1;
        transition: all 0.3s ease;
    }

    .add-category-section input[type="text"]:focus {
        outline: none;
        border-color: #1C7293 !important;
        box-shadow: 0 0 0 3px rgba(28, 114, 147, 0.1);
    }
    
    .add-category-section button {
        padding: 0 30px !important;
        height: 52px !important;
        box-sizing: border-box !important;
        border: 1px solid #1C7293 !important;
        border-radius: 50px !important;
        font-weight: normal !important;
        cursor: pointer !important;
        font-size: 18px !important;
        background: #1C7293 !important;
        color: #fff !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 5px !important;
        justify-content: center !important;
        box-shadow: 0 2px 8px rgba(30, 112, 184, 0.15);
        transition: all 0.3s ease;
    }
    
    .add-category-section button:hover {
        background: #0B132B !important;
        transform: translateY(-1px);
        box-shadow: 0 3px 12px rgba(30, 112, 184, 0.25) !important;
    }
    
    .category-selection-section > p {
        padding: 15px 20px !important;
        background: #fff9e6;
        border-left: 4px solid #ffc107;
        border-radius: 8px;
        color: #666 !important;
        font-size: 14px !important;
        margin-top: 15px !important;
    }

    /* The notification and loading popups that lived here now come from the shared popup
       system (assets/js/iseo-popups.js + assets/css/iseo-popups.css). These keyframe names
       are generic and global, so they stay in case anything else on the page uses them. */
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes slideUp {
        from { transform: translateY(50px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    @keyframes pulse {
        0%, 100% { transform: scale(1); opacity: 0.2; }
        50% { transform: scale(1.1); opacity: 0; }
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>





<div class="modal fade" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="false" aria-modal="false">

    <div class="improve-ai-modal" role="document">
        <div class="improve-ai-header">
            <span class="improve-ai-title" id="exampleModalLabel"> <img
                    src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/iconoir_sparks-solid.svg' ); ?>"
                    alt="iconoir_sparks-solid"> Generate AI Content</span>
            <span class="improve-ai-close-btn"> <img id="close_generate_ai_popup"
                    src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/akar-icons_cross.svg' ); ?>"
                    alt="akar-icons_cross"> </span>
        </div>
        <div class="improve-ai-body">
            <div class="improve-ai-option">
                <img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/aiai.svg' ); ?>" alt="Single AI Post">
                <div class="improve-ai-option-box">
                    <button class="btn open_single_AI_Post_popup" id="#exampleModal1" data-toggle="modal"
                        data-target="#exampleModal1">Create
                        Single AI Post </button>
                    <img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/ep_info-filled.svg' ); ?>"
                        alt="ep_info-filled">
                </div>
            </div>
            <div class="improve-ai-option">
                <img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/bulk.svg' ); ?>" alt="Bulk AI Posts">
                <div class="improve-ai-option-box">
                    <button class="btn open_bulk_AI_Post_popup" id="#exampleModal1" data-toggle="modal"
                        data-target="#exampleModal2">Bulk Create
                        AI Posts </button>
                    <img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/ep_info-filled.svg' ); ?>"
                        alt="ep_info-filled">
                </div>
            </div>
        </div>
    </div>

</div>

<div class="modal fade" id="exampleModal1" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="true">


    <div id="loadingImage" style="display:none ;" class="overlay2">
        <!-- <img src="' . home_url('/') . 'wp-content/plugins/jobseq_jobs_pugin/assets/image/loader.gif" alt="Loading..."> -->
    </div>
    <div id="loadingAIData" style="display:none;" class="overlay_ai_data"><?php improveseo_ai_loader( 'content' ); ?></div>

    <?php // AI loaders: animation + changing status text, see improveseo_ai_loader() in includes/helpers.php. ?>
    <div id="loadingAIImage" style="display:none;" class="overlay_ai_image"><?php improveseo_ai_loader( 'image' ); ?></div>

    <!-- Shared lightbox: clicking any generated/uploaded cover image opens it enlarged here.
         Close via the X, clicking the backdrop, or pressing Escape. -->
    <div id="iseoImageLightbox" class="iseo-lightbox" role="dialog" aria-modal="true" aria-label="Enlarged image">
        <button type="button" class="iseo-lightbox-close" id="iseoLightboxClose" aria-label="Close">&times;</button>
        <img id="iseoLightboxImg" src="" alt="Enlarged cover image">
    </div>

    <div class="improveseo-bulk-ai">
        <div class="singlepost-title">
            <h1> <img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/iconoir_sparks-solid.svg' ); ?>"
                    alt="iconoir_sparks"> <?php esc_html_e( 'Single Post Wizard - Create posts based on one keyword', 'improveseo' ); ?></h1>
            <!-- Close (X). It used to only hide the wizard, leaving the user on the bare edit-post
                 form behind it. Now it asks "Are you sure?" and then returns to the page the
                 wizard was started from — handled by posting.leave-wizard-modal. -->
            <button type="button" class="iseo-wizard-close" id="iseo_close_single_wizard"
                aria-label="<?php esc_attr_e( 'Close the wizard', 'improveseo' ); ?>">
                <img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/akar-icons_cross.svg' ); ?>" alt="">
            </button>
        </div>

        <div class="steps">
            <div class="line-step">
                <div class="percent active" id="progressLine">
                    <div class="step" id="step-1">
                        <div class="circle">1</div>
                        <p>Keyword & <br>Post Title</p>
                    </div>
                </div>

                <div class="percent" id="progressLine">

                    <div class="step" id="step-2">
                        <div class="circle">2</div>
                        <p>Content <br> Settings</p>
                    </div>

                </div>

                <div class="percent" id="progressLine">

                    <div class="step" id="step-3">
                        <div class="circle">3</div>
                        <p>Add Media</p>
                    </div>
                </div>


                <div class="percent" id="progressLine">

                    <div class="step" id="step-4">
                        <div class="circle">4</div>
                        <p>Generate AI <br>Content</p>
                    </div>
                </div>

                <div class="percent">
                    <div class="step" id="step-5">
                        <div class="circle">5</div>
                        <p>Media Title & <br>Description</p>
                    </div>
                </div>

                <div class="percent">
                    <div class="step" id="step-6">
                        <div class="circle">6</div>
                        <p>Project <br>Name</p>
                    </div>
                </div>
            </div>
        </div>

        <form id="popup_form" method="post" class="pop_up_form improve-seo-form-global">
            <?php
            // The slot this piece of work occupies, sent with every generation request.
            //
            // The server prices a regeneration cheaper (ISEO_COST_IMAGE_REGEN) but only when it can
            // PROVE this slot has been generated before — isRegeneration() looks for an earlier
            // successful user_generations row with the same key, and returns false immediately on an
            // empty one. A client flag is ignored. So without this field every regeneration is
            // charged at the full first-generation price, which is what was happening.
            //
            // Minted per wizard session because there is nothing else stable to use: in this flow
            // the WordPress post does not exist yet (it is created on publish), so there is no post
            // ID to send. Deliberately NOT derived from the keyword or title — regeneration is
            // supposed to run on EDITED inputs, and a content-derived key would change exactly when
            // the user edits, silently losing them the discount.
            //
            // A reload mints a new key, so the first generation after a reload is priced as a first
            // generation. That is the safe direction to fail: it can only ever overcharge relative
            // to the discount, never undercharge.
            $iseo_target_key = 'iseo_tk_' . bin2hex( random_bytes( 16 ) );
            ?>
            <input type="hidden" name="target_key" id="iseo_target_key" value="<?php echo esc_attr( $iseo_target_key ); ?>">
            <?php // Filled by the regenerate modal; cleared after each submit so it never leaks into the next run. ?>
            <input type="hidden" name="custom_instruction" id="iseo_custom_instruction" value="">

            <div class="improveseo-sections">

                <!-- option 1  -->
                <div class="data dataJS">
                    <!-- <form class="improve-seo-form-global"> -->
                    <input type="hidden" name="step_value" id="step_value" value="1">
                    <?php
                    // Task 1 (23 Nov 2026): the single wizard follows "Single wizard: input fields" while
                    // Content v3 is active. Every change below is behind this flag, so v2 is unchanged.
                    $iseo_v3_on = function_exists( 'improveseo_content_v3_active' ) && improveseo_content_v3_active();
                    // Pre-fill seed keyword when arriving from the onboarding wizard
                    $prefill_keyword = '';
                    if ( isset( $_GET['from'] ) && $_GET['from'] === 'onboarding' ) {
                        $service = get_option( 'improveseo_business_service', '' );
                        $city    = get_option( 'improveseo_business_city', '' );
                        if ( $service ) {
                            $prefill_keyword = trim( $service );
                            if ( $city ) {
                                $prefill_keyword .= ' in ' . trim( $city );
                            }
                        }
                        $prefill_keyword = esc_attr( $prefill_keyword );
                    }
                    // Pre-fill from the Keyword Generator's "Write a post" link:
                    // &keyword=<kw>&kw_src=finder[&kw_list=<id>]. Read-only; the keyword is
                    // sanitised and the list id is only ever used to look metrics up.
                    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- pre-fills a field; changes nothing.
                    $iseo_kw_source  = '';
                    $iseo_kw_list_id = 0;
                    if ( '' === $prefill_keyword && isset( $_GET['keyword'] ) ) {
                        $prefill_keyword = esc_attr( sanitize_text_field( wp_unslash( $_GET['keyword'] ) ) );
                        if ( '' !== $prefill_keyword ) {
                            $iseo_kw_source  = ( isset( $_GET['kw_src'] ) && 'finder' === sanitize_key( wp_unslash( $_GET['kw_src'] ) ) ) ? 'keyword_finder' : 'typed';
                            $iseo_kw_list_id = isset( $_GET['kw_list'] ) ? absint( wp_unslash( $_GET['kw_list'] ) ) : 0;
                        }
                    }
                    // phpcs:enable WordPress.Security.NonceVerification.Recommended
                    ?>
                    <div class="seo-form-field">
                        <label class="data-label" for="seed_keyword">Seed keyword
                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What is a seed keyword?">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                    <strong>Enter your Keyword</strong>
                                    Enter what your ideal customer is searching for in search engines (like Google) and AI chatbots to find services like yours, for example &lsquo;dog grooming santa fe&rsquo;. This seed keyword will be the main topic for this post.
                                </span>
                            </span>
                        </label>
                        <input type="text" class="form-control" placeholder="Enter Seed Keyword" id="seed_keyword"
                            name="seed_keyword" value="<?php echo esc_attr( $prefill_keyword ); ?>"></input>
                        <span id="error_seed_keyword" style="color: red;"></span>
                        <?php if ( $prefill_keyword && '' === $iseo_kw_source ) : ?>
                        <span class="iseo-prefill-hint" style="font-size:12px;color:#888;display:block;">
                            Pre-filled from your business setup — you can edit this.
                        </span>
                        <?php endif; ?>
                        <?php
                        // Search data for the keyword, one line: "US monthly searches: 2,400 · Difficulty: 18 ·
                        // Intent: commercial". Filled by assets/js/keyword-wizard.js; hidden when there is none.
                        // The hidden inputs carry what the user saw into the post's meta (_iseo_keyword_data)
                        // via copyAIFieldsToHiddenInputs(); the numbers are never sent to the server.
                        ?>
                        <div id="iseo-kw-summary" class="iseo-kw-summary" style="font-size:12px;color:#4b5563;display:none;margin-top:4px;" aria-live="polite"></div>
                        <input type="hidden" name="iseo_keyword_data" id="iseo_keyword_data_json" value="">
                        <input type="hidden" name="iseo_keyword_source" id="iseo_keyword_source" value="<?php echo esc_attr( $iseo_kw_source ); ?>">
                        <input type="hidden" name="iseo_keyword_list" id="iseo_keyword_list" value="<?php echo esc_attr( $iseo_kw_list_id ); ?>">
                        <?php
                        // Keyword plan: the page this post is written for (&kw_plan_item=). Sent with the title,
                        // approve and article requests, so the server gives the AI the page's supporting searches,
                        // questions and local details. data-keyword: the page's main keyword; once the user types
                        // another keyword the page no longer describes the post, and the id is not sent
                        // (content-v3-wizard.js keeps the value in step).
                        $iseo_plan_item = function_exists( 'improveseo_keyword_plan_item_from_request' ) && 'keyword_finder' === $iseo_kw_source ? improveseo_keyword_plan_item_from_request() : 0;
                        ?>
                        <input type="hidden" name="iseo_plan_item" id="iseo_plan_item" value="<?php echo esc_attr( $iseo_plan_item ); ?>" data-item="<?php echo esc_attr( $iseo_plan_item ); ?>" data-keyword="<?php echo esc_attr( $iseo_plan_item ? $prefill_keyword : '' ); ?>">
                    </div>
                    <?php
                    // Content v3, W5/W6: a local business chooses the post's Target town (a saved town, a
                    // new one, or "Not about a specific location"). Rendered only while v3 is active
                    // (modules/content-v3.php), so the v2 wizard is unchanged. assets/js/content-v3-wizard.js
                    // sends the choice with Generate title and shows the town check line.
                    if ( function_exists( 'improveseo_content_v3_active' ) && improveseo_content_v3_active() && 'local' === improveseo_business_reach() ) :
                        $iseo_v3_towns = improveseo_business_towns();
                        // "Write this page" from a keyword plan: the plan's town for the page, preselected.
                        $iseo_v3_pick = function_exists( 'improveseo_keyword_plan_town_from_request' ) ? improveseo_keyword_plan_town_from_request( $iseo_v3_towns ) : '';
                        ?>
                    <div class="seo-form-field" id="iseo_v3_town_wrap">
                        <label for="iseo_v3_target_town"><?php esc_html_e( 'Target town', 'improveseo' ); ?>
                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="<?php esc_attr_e( 'What is the Target town?', 'improveseo' ); ?>">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                    <strong><?php esc_html_e( 'Which town is this post for?', 'improveseo' ); ?></strong>
                                    <?php esc_html_e( 'We look up what people in this town search for before writing the title. Choose "Not about a specific location" for a general topic.', 'improveseo' ); ?>
                                </span>
                            </span>
                        </label>
                        <select class="form-control" id="iseo_v3_target_town" name="iseo_v3_target_town" style="max-width:100% !important;">
                            <option value="" <?php selected( $iseo_v3_pick, '' ); ?>><?php esc_html_e( '— Choose the town this post is about —', 'improveseo' ); ?></option>
                            <?php foreach ( $iseo_v3_towns as $iseo_v3_i => $iseo_v3_town ) : ?>
                                <option value="<?php echo esc_attr( $iseo_v3_town ); ?>" <?php selected( $iseo_v3_pick, $iseo_v3_town ); ?>><?php echo esc_html( $iseo_v3_town ); ?></option>
                            <?php endforeach; ?>
                            <option value="__new"><?php esc_html_e( 'A new town…', 'improveseo' ); ?></option>
                            <option value="__none" <?php selected( $iseo_v3_pick, '__none' ); ?>><?php esc_html_e( 'Not about a specific location', 'improveseo' ); ?></option>
                        </select>
                        <input type="text" class="form-control" id="iseo_v3_new_town" maxlength="120" placeholder="<?php esc_attr_e( 'Town, ST (for example Española, NM)', 'improveseo' ); ?>" style="display:none;margin-top:6px;">
                        <span id="error_iseo_v3_target_town" style="color: red;"></span>
                        <div id="iseo_v3_town_check" class="iseo-v3-town-check" style="display:none;font-size:12px;color:#92400e;margin-top:4px;" aria-live="polite"></div>
                    </div>
                    <?php endif; ?>
                    <?php if ( $iseo_v3_on ) : ?>
                    <?php
                    // FD1: Language, on step 1 (it decides the market of the search data lookup and the
                    // research). Default: the site's WordPress language, else English (US).
                    $iseo_v3_lang = improveseo_v3_default_language();
                    ?>
                    <div class="seo-form-field" id="iseo_v3_language_wrap">
                        <label for="language"><?php esc_html_e( 'Language', 'improveseo' ); ?></label>
                        <select class="form-control" name="content_lang" id="language" style="max-width:100% !important;">
                            <option value="US English" <?php selected( $iseo_v3_lang, 'US English' ); ?>><?php esc_html_e( 'English (US)', 'improveseo' ); ?></option>
                            <option value="UK English" <?php selected( $iseo_v3_lang, 'UK English' ); ?>><?php esc_html_e( 'English (UK)', 'improveseo' ); ?></option>
                            <option value="German" <?php selected( $iseo_v3_lang, 'German' ); ?>><?php esc_html_e( 'German', 'improveseo' ); ?></option>
                        </select>
                    </div>
                    <?php
                    // FD2: "Writing for": the niche (read-only, from Business details) and the ideal
                    // client beside it (editable for this post; a change is offered for saving on Next).
                    $iseo_v3_niche_row = function_exists( 'improveseo_business_niche_row' ) ? improveseo_business_niche_row() : null;
                    $iseo_v3_ideal     = trim( (string) get_option( 'improveseo_business_ideal_client', '' ) );
                    ?>
                    <div class="seo-form-field iseo-v3-writing-for" id="iseo_v3_writing_for">
                        <span class="data-label" style="display:block;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Writing for', 'improveseo' ); ?></span>
                        <p style="margin:0 0 6px;font-size:13px;">
                            <?php esc_html_e( 'Niche:', 'improveseo' ); ?>
                            <strong id="iseo_v3_niche_label"><?php echo $iseo_v3_niche_row ? esc_html( $iseo_v3_niche_row['label'] ) : esc_html__( 'Not set yet (Settings → Business details)', 'improveseo' ); ?></strong>
                        </p>
                        <label for="iseo_v3_ideal_client" style="font-size:13px;"><?php esc_html_e( 'Ideal client', 'improveseo' ); ?></label>
                        <input type="text" class="form-control" id="iseo_v3_ideal_client" name="iseo_v3_ideal_client" maxlength="300"
                            value="<?php echo esc_attr( $iseo_v3_ideal ); ?>" data-saved="<?php echo esc_attr( $iseo_v3_ideal ); ?>"
                            placeholder="<?php esc_attr_e( 'Who the business wants to reach, e.g. homeowners in older houses', 'improveseo' ); ?>">
                    </div>
                    <?php
                    // FD4: Service to feature, optional: a saved service or a new one.
                    $iseo_v3_services = improveseo_business_services();
                    ?>
                    <div class="seo-form-field" id="iseo_v3_service_wrap">
                        <label for="iseo_v3_service"><?php esc_html_e( 'Service to feature (optional)', 'improveseo' ); ?></label>
                        <select class="form-control" id="iseo_v3_service" name="iseo_v3_service" style="max-width:100% !important;">
                            <option value=""><?php esc_html_e( '— None —', 'improveseo' ); ?></option>
                            <?php foreach ( $iseo_v3_services as $iseo_v3_svc ) : ?>
                                <option value="<?php echo esc_attr( $iseo_v3_svc ); ?>"><?php echo esc_html( $iseo_v3_svc ); ?></option>
                            <?php endforeach; ?>
                            <option value="__new"><?php esc_html_e( 'A new service…', 'improveseo' ); ?></option>
                        </select>
                        <input type="text" class="form-control" id="iseo_v3_new_service" maxlength="200" style="display:none;margin-top:6px;"
                            placeholder="<?php esc_attr_e( 'Service name, and a few words on what it includes', 'improveseo' ); ?>">
                    </div>
                    <?php endif; ?>
                    <?php
                    // Pre-select the niche from the onboarding business type when it maps cleanly.
                    // Token => niche key; first substring match of the business type wins.
                    $iseo_prefill_niche = '';
                    $iseo_bt = strtolower( (string) get_option( 'improveseo_business_type', '' ) );
                    if ( $iseo_bt ) {
                        $iseo_niche_tokens = array(
                            'hvac' => 'hvac', 'heating' => 'hvac', 'cooling' => 'hvac',
                            'plumb' => 'plumbing',
                            'electric' => 'electrical',
                            'roof' => 'roofing',
                            'contractor' => 'contractor', 'remodel' => 'contractor', 'construction' => 'contractor',
                            'landscap' => 'landscaping', 'tree service' => 'landscaping',
                            'pest' => 'home_services', 'cleaning' => 'home_services', 'locksmith' => 'home_services', 'moving' => 'home_services',
                            'dental' => 'dental', 'dentist' => 'dental', 'orthodont' => 'dental',
                            'medical' => 'medical', 'clinic' => 'medical',
                            'wellness' => 'wellness', 'chiropract' => 'wellness', 'massage' => 'wellness',
                            'fitness' => 'fitness', 'personal train' => 'fitness', 'gym' => 'fitness', 'yoga' => 'fitness',
                            'beauty' => 'beauty', 'salon' => 'beauty', ' spa' => 'beauty',
                            'vet' => 'pet_services', 'pet ' => 'pet_services',
                            'auto repair' => 'auto_repair', 'body shop' => 'auto_repair', 'automotive' => 'auto_repair',
                            'legal' => 'legal_services', 'attorney' => 'legal_services', 'lawyer' => 'legal_services', 'law firm' => 'legal_services',
                            'real estate' => 'realestate', 'realestate' => 'realestate', 'realtor' => 'realestate',
                            'mortgage' => 'mortgage', 'insurance' => 'mortgage', 'financ' => 'mortgage',
                            'account' => 'accounting', 'bookkeep' => 'accounting', 'tax prep' => 'accounting',
                            'tutor' => 'education', 'test prep' => 'education', 'education' => 'education',
                            'restaurant' => 'restaurant', 'cafe' => 'restaurant', 'bakery' => 'restaurant',
                            'ecommerce' => 'ecommerce', 'e-commerce' => 'ecommerce',
                        );
                        foreach ( $iseo_niche_tokens as $iseo_tok => $iseo_nk ) {
                            if ( strpos( $iseo_bt, $iseo_tok ) !== false ) { $iseo_prefill_niche = $iseo_nk; break; }
                        }
                    }
                    ?>
                    <div class="seo-form-field"<?php echo $iseo_v3_on ? ' style="display:none;" data-iseo-v3-hidden="niche"' : ''; ?>>
                        <label class="data-label" for="niche_select">Business niche
                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What is a business niche?">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                    <strong>Pick your Business Niche</strong>
                                    (Optional) Choose the niche that best matches your business, for example &lsquo;Pet Services/Vet&rsquo;. This tailors the writing style, post structure, and cover-image look to your industry.
                                </span>
                            </span>
                        </label>
                        <select id="niche_select" name="niche" class="form-control custom-selcected" style="max-width:100% !important;">
                            <?php
                            $iseo_niches = array(
                                'hvac' => 'HVAC / Heating & Cooling',
                                'plumbing' => 'Plumbing',
                                'electrical' => 'Electrical',
                                'roofing' => 'Roofing / Exterior',
                                'contractor' => 'Contractor / Remodeling / Construction',
                                'landscaping' => 'Landscaping / Tree Service',
                                'home_services' => 'Home Services (Pest Control, Cleaning, Locksmith, Moving, etc.)',
                                'dental' => 'Dental / Orthodontics',
                                'medical' => 'Medical / Health Clinic',
                                'wellness' => 'Wellness / Chiropractic / Massage',
                                'fitness' => 'Fitness / Yoga / Personal Training',
                                'beauty' => 'Beauty / Salon / Spa',
                                'pet_services' => 'Pet Services / Vet',
                                'auto_repair' => 'Auto Repair / Body Shop',
                                'legal_services' => 'Legal Services (Personal Injury, Family Law, etc.)',
                                'realestate' => 'Real Estate Agent / Broker',
                                'mortgage' => 'Financial Services (Mortgage, Insurance, etc.)',
                                'accounting' => 'Accounting / Bookkeeping / Tax',
                                'education' => 'Tutoring / Test Prep / Education',
                                'restaurant' => 'Restaurant / Cafe / Bakery',
                                'ecommerce' => 'Ecommerce / Product Review',
                                'general_blog' => 'General Blog / Digital Content',
                                'other' => 'Other',
                            );
                            $iseo_selected = $iseo_prefill_niche ? $iseo_prefill_niche : 'general_blog';
                            foreach ( $iseo_niches as $iseo_val => $iseo_label ) {
                                printf( '<option value="%s"%s>%s</option>', esc_attr( $iseo_val ), selected( $iseo_selected, $iseo_val, false ), esc_html( $iseo_label ) );
                            }
                            ?>
                        </select>
                        <span class="iseo-prefill-hint" style="font-size:12px;color:#888;display:block;">
                            Drives the writing style, structure and cover-image look for your niche.
                        </span>
                    </div>
                    <div class="seo-form-field" id="niche_other_wrap" style="display:none;">
                        <label class="data-label" for="niche_other">What's your niche?</label>
                        <input type="text" class="form-control" placeholder="e.g. Wedding photography, solar installation, boat rentals"
                            id="niche_other" name="niche_other">
                    </div>
                    <?php if ( $iseo_v3_on ) : ?>
                    <?php // FD5: "Select Title Type" is removed: one title box. The scripts still read #seed_select (Smart Title). ?>
                    <select id="seed_select" name="seed_options" style="display:none;" aria-hidden="true"><option value="seed_option2" selected>Smart Title</option></select>
                    <?php else : ?>
                    <div class="seo-form-field">
                        <div class="title-tune">
                            <div class="title">
                                <label for="seed_options">Select Title Type
                                    <span class="iseo-info-tip" tabindex="0" role="button" aria-label="Which title type should I choose?">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field is-interactive" role="tooltip">
                                            <strong>Choose Title Style</strong>
                                            <span class="iseo-tip-item"><b>Smart Title:</b> Generates a classical blog post title optimized for search engines and AI chatbots.</span>
                                            <span class="iseo-tip-item"><b>Question-Style Title:</b> Generates a post title in the form of a question. This can be helpful for SEO purposes because search engines and AI chatbots love when you answer questions people are actually asking.</span>
                                            <span class="iseo-tip-item"><b>Exact Keyword as Title:</b> we will use the exact seed keyword you entered above as your title. Note: this is a manual advanced SEO title option. <a href="https://account.improveseoplugin.com/tutorial" target="_blank" rel="noopener noreferrer">Learn More</a></span>
                                        </span>
                                    </span>
                                </label>
                                <select id="seed_select" name="seed_options" id="title" class="custom-selcected">

                                    <option value="seed_option2">Smart Title (AI-Generated)</option>
                                    <option value="seed_option3">Question-Style Title (AI-Generated)</option>
                                    <option value="seed_option1">Exact Keyword as Title</option>
                                </select>
                            </div>
                            <span id="error_seed_select" style="color: red;"></span>
                            <div style="clear: both"> </div>
                            <div class="tune" id="seed">
                                <label for="tune">Tone of voice
                                    <span class="iseo-info-tip" tabindex="0" role="button" aria-label="Which tone of voice should I choose?">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field iseo-info-tip-bubble--end is-interactive" role="tooltip">
                                            <strong>Set Your Tone of Voice</strong>
                                            Choose the writing style for your audience. For example, &lsquo;Professional&rsquo; suits service businesses; &lsquo;Informational&rsquo; works well for how-to guides.
                                            <span class="iseo-tip-para"><a href="https://account.improveseoplugin.com/tutorial" target="_blank" rel="noopener noreferrer">Learn more about which tone of voice to choose</a></span>
                                        </span>
                                    </span>
                                </label>
                                <select name="content_type" id="cotnt_type" id="tune" class="custom-selcected">
                                    
                                    <option value="friendly">Friendly</option>
                                    <option value="professional">Professional</option>
                                    <option value="informational">Informational</option>
                                    <option value="transactional">Transactional</option>
                                    <option value="inspirational">Inspirational</option>
                                    <option value="neutral">Neutral</option>
                                    <option value="witty">Witty</option>
                                    <option value="casual">Casual</option>
                                    <option value="authoritative">Authoritative</option>
                                    <option value="encouraging">Encouraging</option>
                                    <option value="persuasive">Persuasive</option>
                                    <option value="poetic">Poetic</option>
                                </select>
                                <span id="error_cotnt_type" style="color: red;"></span>
                                <div class="form-group col-md-1"></div>
                            </div>
                        </div>
                    </div>
                    <?php endif; // v3: title type gone; tone is on step 2 ?>
                    <div style="clear: both"> </div>
                    
                    <div style="clear: both"> </div>
                    <?php
                    // Article Size sits on Step 1, not Step 2, because it is what the post COSTS.
                    // The server prices content per size variant (small/medium/large), so neither
                    // the estimate below nor the Step 1 credit pre-check can be priced until the
                    // size is known. While this lived on Step 2 the pre-check had to assume
                    // "medium" for every post, and a Large run was gated at the wrong price.
                    //
                    // The three <option value> strings are the WIRE FORMAT: the server's
                    // variantFromWords() matches these literals. Do not reword them.
                    //
                    // The select carries an inline max-width because it no longer sits inside
                    // .step-opton2-content-box, whose rule in made_by_me.css was what lifted the
                    // `.wp-core-ui select` 25rem cap. Without it this field would render narrower
                    // than the Step 1 fields above it.
                    ?>
                    <div class="seo-form-field"<?php echo $iseo_v3_on ? ' style="display:none;" data-iseo-v3-hidden="post_size"' : ''; ?>>
                        <label for="post_size">Post Size
                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="How long should my post be?">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                    <strong>Post Length</strong>
                                    <span class="iseo-tip-item"><b>Small</b> (600 &ndash; 1,200 words) is good for lightweight, easy to read blog posts.</span>
                                    <span class="iseo-tip-item"><b>Medium</b> (1,200 &ndash; 2,400 words) is a great starting point for most niches.</span>
                                    <span class="iseo-tip-item">Longer posts often rank better for competitive keywords.</span>
                                </span>
                            </span>
                        </label>
                        <select class="form-control" name="nos_of_words" required
                            style="max-width: 100% !important;" id="post_size">
                            <option value="600 to 1200 words">Small (600 to 1200 words) </option>
                            <option value="1200 to 2400 words">Medium (1200 to 2400 words) </option>
                            <option value="2400 to 3600 words">Large (2400 to 3600 words)</option>
                        </select>
                        <input type="text" id="post_size_select" readonly style="width: 100% !important; display: none !important;"
                            value="600-1200 words">
                        <?php
                        // Filled by iseoCreditEstimate (script block further down) once the server's
                        // price table has arrived. Deliberately empty in the markup: the price table
                        // is fetched per wizard session, and a number baked in server-side here would
                        // survive in page cache and go stale.
                        ?>
                        <div class="iseo-credit-estimate" id="iseo_credit_estimate_single" aria-live="polite"></div>
                    </div>
                    <!-- Visible by default: the default title type is Smart Title (seed_option2),
                         which needs the Generate/Approve area. JS hides it for Exact Keyword. -->
                    <div class="seo-form-field hide_on_seed_option1 ">
                        <div class="generate-title">
                            <div class="title-input">
                                <label for="Generate">AI Generated Title
                                    <span class="iseo-info-tip" tabindex="0" role="button" aria-label="How do I generate and approve a title?">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                            <strong>Generate &amp; Approve your Title</strong>
                                            Click the Generate button on the right to create an optimized post title from your seed keyword based on the &lsquo;Title Type&rsquo; selection you made above.
                                            <span class="iseo-tip-para">You can regenerate and edit the title until you are satisfied with it. Click &lsquo;Approve&rsquo; below the &lsquo;Generate&rsquo; button to confirm and proceed.</span>
                                        </span>
                                    </span>
                                </label>
                                <span id="maintitle">
                                    <div class="resultdata">
                                        <textarea class="title-text" name="maintitlearea" id="maintitlearea"
                                            required></textarea>
                                        <div id="for_approve_content_validation" style="display: none;">
                                            <p class="for_approve_content_validation_error"
                                                style="color: #FFC107 !important;">Approve AI generated title in order to
                                                continue</p>
                                        </div>
                                    </div>
                                </span>

                                <label id=""><span><input style=" display: none;" type="checkbox" id="" /></span><span
                                        id="maintitle"> </span><label style=" display: none;" id=""><i
                                            class="fa fa-refresh" aria-hidden="true"></i></label></label>
                                <input type="hidden" name="aigeneratedtitle" id="aigeneratedtitle" />




                            </div>

                            <div class="title-btn">
                                <button type="button" id="reload"><img
                                        src="<?php echo esc_url( WT_URL . '/assets/images/Vector.png' ); ?>"
                                        alt="ep_arrow-rights">&nbsp;<span id="reload-btn-text">Generate</span></button>
                                <label class="step_one_approve_button" for="checkbox_need"><input type="checkbox"
                                        id="checkbox_need" /><span style="display: none;" class="icon"><img
                                            src="<?php echo esc_url( WT_URL . '/assets/images/hugeicons_tick-01.png' ); ?>"
                                            alt="ep_arrow-rights"></span><span class="label-text">Approve</span></label>
                            </div>
                        </div>
                    </div>
                    <?php if ( $iseo_v3_on ) : ?>
                    <?php
                    // RO4: shown when an approved title is edited (anything other than its number).
                    ?>
                    <p id="iseo_v3_reruns_line" class="iseo-v3-reruns-line" style="display:none;font-size:12px;color:#92400e;margin:6px 0 0;" aria-live="polite"><?php esc_html_e( 'Changing the approved title reruns research', 'improveseo' ); ?></p>
                    <?php
                    // RO3, FD6, FD7, FD8: Approve title runs the title check, research and the Planner
                    // right here on step 1, then shows the post size (the Planner's suggestion and its
                    // one-line reason; sizes too small for the title greyed out, with a one-click fix),
                    // the article type line and, when flagged, the regulated line. Filled by
                    // assets/js/content-v3-wizard.js.
                    ?>
                    <div id="iseo_v3_plan" class="iseo-v3-plan" style="display:none;margin:16px 0 0;">
                        <div class="seo-form-field">
                            <label for="iseo_v3_post_size"><?php esc_html_e( 'Post size', 'improveseo' ); ?></label>
                            <select class="form-control" id="iseo_v3_post_size" name="iseo_v3_post_size" style="max-width:100% !important;">
                                <option value="small"><?php esc_html_e( 'Small (600 to 1,200 words)', 'improveseo' ); ?></option>
                                <option value="medium"><?php esc_html_e( 'Medium (1,200 to 2,400 words)', 'improveseo' ); ?></option>
                                <option value="large"><?php esc_html_e( 'Large (2,400 to 3,600 words)', 'improveseo' ); ?></option>
                            </select>
                            <span id="iseo_v3_size_reason" class="iseo-prefill-hint" style="font-size:12px;color:#4b5563;display:block;margin-top:4px;"></span>
                            <span id="iseo_v3_size_fix" style="font-size:12px;color:#4b5563;display:none;margin-top:4px;"></span>
                        </div>
                        <p id="iseo_v3_type_line" class="seo-form-field" style="margin:0 0 8px;font-size:14px;">
                            <?php esc_html_e( 'Article type:', 'improveseo' ); ?> <strong id="iseo_v3_type_label"></strong>
                            &middot; <a href="#" id="iseo_v3_type_change"><?php esc_html_e( 'change', 'improveseo' ); ?></a>
                        </p>
                        <select class="form-control" id="iseo_v3_article_type" name="iseo_v3_article_type" style="display:none;max-width:100% !important;margin-bottom:8px;" aria-label="<?php esc_attr_e( 'Article type', 'improveseo' ); ?>">
                            <option value="cost"><?php esc_html_e( 'Cost guide', 'improveseo' ); ?></option>
                            <option value="decision"><?php esc_html_e( 'Decision guide', 'improveseo' ); ?></option>
                            <option value="question"><?php esc_html_e( 'Question guide', 'improveseo' ); ?></option>
                            <option value="topic"><?php esc_html_e( 'Topic guide', 'improveseo' ); ?></option>
                        </select>
                        <div id="iseo_v3_regulated" class="seo-form-field" style="display:none;">
                            <input type="hidden" name="iseo_v3_regulated_shown" id="iseo_v3_regulated_shown" value="0">
                            <p id="iseo_v3_regulated_text" style="margin:0 0 6px;"></p>
                            <label style="margin-right:16px;"><input type="radio" name="iseo_v3_regulated_choice" value="keep" checked> <?php esc_html_e( 'Keep', 'improveseo' ); ?></label>
                            <label><input type="radio" name="iseo_v3_regulated_choice" value="off"> <?php esc_html_e( 'Turn off', 'improveseo' ); ?></label>
                        </div>
                        <p id="iseo_v3_plan_note" style="font-size:12px;color:#6b7280;display:none;"></p>
                    </div>
                    <input type="hidden" name="featured_service" id="iseo_v3_featured_service" value="">
                    <?php endif; ?>


                </div>

                <!-- option 1  -->

                <!-- option 2 -->
                <div class="data">
                    <?php if ( $iseo_v3_on ) : ?>
                    <?php
                    // Step 2 (v3), "About this post": the Planner's questions for this post (optional, not
                    // saved; filled by assets/js/content-v3-wizard.js), then the tone (FD9: exactly seven).
                    ?>
                    <div id="iseo_v3_owner_questions"></div>
                    <?php
                    // Spec, step 2: the tone and the call to action are prefilled from Business details;
                    // a change is offered for saving on Next (data-saved, content-v3-wizard.js).
                    $iseo_v3_s2 = improveseo_business_step2_defaults();
                    ?>
                    <div class="seo-form-field" id="iseo_v3_tone_wrap">
                        <label for="cotnt_type"><?php esc_html_e( 'Tone of voice', 'improveseo' ); ?></label>
                        <select name="content_type" id="cotnt_type" class="form-control" style="max-width:100% !important;" data-saved="<?php echo esc_attr( $iseo_v3_s2['tone'] ); ?>">
                            <?php foreach ( improveseo_v3_tone_labels() as $iseo_v3_tone_key => $iseo_v3_tone_label ) : ?>
                                <option value="<?php echo esc_attr( $iseo_v3_tone_key ); ?>" <?php selected( $iseo_v3_tone_key, $iseo_v3_s2['tone'] ); ?>><?php echo esc_html( $iseo_v3_tone_label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <?php
                    // Article Size used to be the first of THREE columns in this row; it now lives on
                    // Step 1 (see the comment there for why). The row is left as two columns on
                    // purpose rather than re-laid-out: .step-opton-col is flex: 1, so Point of View
                    // and Select Language simply take half each.
                    ?>
                    <div class="step-opton2-content-box">
                        <div class="step-opton-col">
                            <div class="seo-form-field">
                                <label for="size">Point of View
                                    <span class="iseo-info-tip" tabindex="0" role="button" aria-label="Which point of view should I choose?">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                            <strong>Point of View</strong>
                                            <?php if ( function_exists( 'improveseo_content_v3_active' ) && improveseo_content_v3_active() ) : ?>
                                            <?php esc_html_e( 'How the business refers to itself in this post (the post always speaks to the reader as "you"):', 'improveseo' ); ?>
                                            <span class="iseo-tip-item"><b><?php esc_html_e( 'We / our', 'improveseo' ); ?></b>: <?php esc_html_e( 'the business speaks as a team.', 'improveseo' ); ?></span>
                                            <span class="iseo-tip-item"><b><?php esc_html_e( 'I / my', 'improveseo' ); ?></b>: <?php esc_html_e( 'the owner speaks personally.', 'improveseo' ); ?></span>
                                            <span class="iseo-tip-item"><b><?php esc_html_e( 'Business name only', 'improveseo' ); ?></b>: <?php esc_html_e( 'the business is named, never "we" or "I".', 'improveseo' ); ?></span>
                                            <?php else : ?>
                                            Choose from which perspective the post shall be written:
                                            <span class="iseo-tip-item"><b>Speaking to the Reader</b> (you, your): you are addressing the reader directly. This option is recommended for engaging, direct copy.</span>
                                            <span class="iseo-tip-item"><b>Business Voice</b> (we, our): you are talking from the perspective of your company and your team. This option is recommended if you write an informational piece about your business.</span>
                                            <span class="iseo-tip-item"><b>Personal Voice</b> (I, mine): you are talking from your own perspective as the business owner. This option is recommended for sharing your personal experience (trust building).</span>
                                            <?php endif; ?>
                                        </span>
                                    </span>
                                </label>
                                <?php if ( function_exists( 'improveseo_content_v3_active' ) && improveseo_content_v3_active() ) : ?>
                                <?php
                                // Content v3, W9: how the business refers to itself. Three options, prefilled from
                                // Business details and changeable per post. ("Speaking to the reader" and "Auto"
                                // are gone; stored old values map to the Business details value,
                                // improveseo_v3_map_point_of_view().)
                                $iseo_v3_pov = improveseo_business_pov();
                                ?>
                                <select class="content-opt custom-selcected" name="point_of_view" id="size" data-iseo-v3-pov="1" aria-describedby="iseo_v3_pov_help">
                                    <option value="we" <?php selected( $iseo_v3_pov, 'we' ); ?>><?php esc_html_e( 'We / our', 'improveseo' ); ?></option>
                                    <option value="i" <?php selected( $iseo_v3_pov, 'i' ); ?>><?php esc_html_e( 'I / my', 'improveseo' ); ?></option>
                                    <option value="business_name" <?php selected( $iseo_v3_pov, 'business_name' ); ?>><?php esc_html_e( 'Business name only', 'improveseo' ); ?></option>
                                </select>
                                <span id="iseo_v3_pov_help" class="iseo-prefill-hint" style="font-size:12px;color:#888;display:block;"><?php esc_html_e( 'How the business refers to itself in this post. The default comes from Business details.', 'improveseo' ); ?></span>
                                <?php else : ?>
                                <select class="content-opt custom-selcected" name="point_of_view" id="size">
                                    <option value="none">Auto (AI Decides)</option>
                                    <option value="Second Person (you,your,yours)">Speaking to the Reader ("you", "your")</option>
                                    <option value="First person plural (we,us,our,ours)">Business Voice ("we", "our")</option>
                                    <option value="First person singular (I,me,my,mine)">Personal Voice ("I", "my")</option>

                                </select>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ( ! $iseo_v3_on ) : // v3: Language is on step 1 (FD1). ?>
                        <div class="step-opton-col">
                            <div class="seo-form-field">
                                <label for="language">Select Language</label>
                                <select class="content-opt custom-selcected" name="content_lang" id="language">
                                    <option value="US English">English (US)</option>
                                    <option value="UK English">English (Uk)</option>
                                    <option value="German">German (De)</option>

                                </select>
                            </div>
                        </div>
                        <?php endif; ?>

                    </div>
                    <?php if ( $iseo_v3_on ) : ?>
                    <?php
                    // FD11: what the business does and what makes it stand out, collapsed and editable for
                    // this post (prefilled from Business details; a change is offered for saving on Next);
                    // "anything else" for this post (not saved). FD12: the niche detail fields ("Your
                    // personal experience", "Your honest opinion or contrarian take", "A specific result or
                    // example") are gone under v3; the Planner's questions replace them.
                    $iseo_v3_desc  = trim( (string) get_option( 'improveseo_business_description', '' ) );
                    $iseo_v3_stand = trim( (string) get_option( 'improveseo_business_stand_out', '' ) );
                    $iseo_v3_proof = trim( (string) get_option( 'improveseo_business_proof', '' ) );
                    ?>
                    <details class="seo-form-field iseo-v3-collapsed" id="iseo_v3_desc_wrap">
                        <summary style="cursor:pointer;font-weight:600;"><?php esc_html_e( 'Business description', 'improveseo' ); ?>
                            <span style="font-weight:normal;color:#6b7280;"><?php echo '' !== $iseo_v3_desc ? esc_html( wp_trim_words( $iseo_v3_desc, 10 ) ) : esc_html__( '(not set)', 'improveseo' ); ?></span></summary>
                        <textarea class="form-control" id="iseo_v3_business_description" name="iseo_v3_business_description" rows="3" maxlength="1000"
                            data-saved="<?php echo esc_attr( $iseo_v3_desc ); ?>"><?php echo esc_textarea( $iseo_v3_desc ); ?></textarea>
                    </details>
                    <details class="seo-form-field iseo-v3-collapsed" id="iseo_v3_stand_wrap">
                        <summary style="cursor:pointer;font-weight:600;"><?php esc_html_e( 'What makes the business stand out', 'improveseo' ); ?>
                            <span style="font-weight:normal;color:#6b7280;"><?php echo '' !== $iseo_v3_stand ? esc_html( wp_trim_words( $iseo_v3_stand, 10 ) ) : esc_html__( '(not set)', 'improveseo' ); ?></span></summary>
                        <textarea class="form-control" id="iseo_v3_stand_out" name="iseo_v3_stand_out" rows="3" maxlength="600"
                            data-saved="<?php echo esc_attr( $iseo_v3_stand ); ?>"><?php echo esc_textarea( $iseo_v3_stand ); ?></textarea>
                    </details>
                    <?php // 11.1 (23 Nov 2026): "Proof you can back up", editable for this post like stand-out. ?>
                    <details class="seo-form-field iseo-v3-collapsed" id="iseo_v3_proof_wrap">
                        <summary style="cursor:pointer;font-weight:600;"><?php esc_html_e( 'Proof you can back up', 'improveseo' ); ?>
                            <span style="font-weight:normal;color:#6b7280;"><?php echo '' !== $iseo_v3_proof ? esc_html( wp_trim_words( $iseo_v3_proof, 10 ) ) : esc_html__( '(not set)', 'improveseo' ); ?></span></summary>
                        <textarea class="form-control" id="iseo_v3_proof" name="iseo_v3_proof" rows="3" maxlength="600"
                            placeholder="<?php esc_attr_e( 'Years, licences, registrations. The post claims experience only from here.', 'improveseo' ); ?>"
                            data-saved="<?php echo esc_attr( $iseo_v3_proof ); ?>"><?php echo esc_textarea( $iseo_v3_proof ); ?></textarea>
                    </details>
                    <div class="seo-form-field">
                        <label for="iseo_v3_anything_else"><?php esc_html_e( 'Anything else to include for this post (optional)', 'improveseo' ); ?></label>
                        <textarea class="form-control" id="iseo_v3_anything_else" name="iseo_v3_anything_else" rows="3" maxlength="1000"
                            placeholder="<?php esc_attr_e( 'Used where it helps the reader. Not saved.', 'improveseo' ); ?>"></textarea>
                    </div>
                    <?php else : ?>
                    <div class="seo-form-field iseo-details-block">
                        <label class="iseo-details-head">Details for this post <small style="color:#888;font-weight:normal;margin-left:6px;">(optional &mdash; tailored to your niche)</small>
                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="Why should I add details?">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                    Google and AI chatbots like high quality and unique content. Provide as many details relevant to your business and this post to significantly improve the quality of this post.
                                </span>
                            </span>
                        </label>
                        <!-- Niche-specific fields are rendered here by iseoRenderNicheFields() based on the
                             Business Niche selected in Step 1. Each input is named nd_<id> and flows into niche_data. -->
                        <div id="niche_fields_container" class="niche-fields"></div>
                        <span class="iseo-prefill-hint" style="font-size:12px;color:#888;display:block;" data-iseo-details-hint="1">
                            These prompts adapt to your niche. Your business name, location and services come from <strong>Settings &rarr; Business Details</strong> automatically.
                        </span>
                    </div>
                    <?php endif; // v3 details ?>
                    <div class="seo-form-field">
                        <?php // Replaced a stub info icon whose only content was title="Information". ?>
                        <label for="call_to_action">Call to Action Text
                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What is a call to action?">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                    <strong>Call to Action</strong>
                                    What action do you want readers to take? E.g. Contact us for a free quote.
                                </span>
                            </span>
                        </label>
                        <textarea class="form-control" id="call_to_action" rows="3" name="call_to_action"
                            onkeypress="return countContentCallToAction()" onblur="LimitText(this,1000,2)"
                            <?php if ( $iseo_v3_on ) : ?>data-saved="<?php echo esc_attr( $iseo_v3_s2['cta_text'] ); ?>"<?php endif; ?>
                            placeholder="What action would you like the reader of your content to take?"><?php echo $iseo_v3_on ? esc_textarea( $iseo_v3_s2['cta_text'] ) : ''; ?></textarea>
                        <span id="countContentCallToAction"></span>
                    </div>
                    <div class="seo-form-field">
                        <label for="cta_url">Call to Action URL <small style="color:#888; font-weight:normal; margin-left:6px;">(optional)</small>
                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What is the call to action URL for?">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                    <strong>Call to Action URL</strong>
                                    Add the URL where you want readers to go &mdash; e.g. your contact page or booking form. Leave blank if you don&rsquo;t want to add a link.
                                </span>
                            </span>
                        </label>
                        <input type="text" id="cta_url" name="cta_url" class="form-control"
                            <?php if ( $iseo_v3_on ) : ?>value="<?php echo esc_attr( $iseo_v3_s2['cta_url'] ); ?>" data-saved="<?php echo esc_attr( $iseo_v3_s2['cta_url'] ); ?>"<?php endif; ?>
                            placeholder="https://example.com/contact">
                        <span id="error_cta_url" style="color:red; display:block;"></span>
                    </div>
                    <?php if ( $iseo_v3_on ) : ?>
                    <div class="seo-form-field" id="iseo_v3_cta_phone_wrap">
                        <label for="iseo_v3_cta_phone"><?php esc_html_e( 'Call to action phone (optional)', 'improveseo' ); ?></label>
                        <?php // type="text" (inputmode tel) so it takes the wizard's input style, which targets text inputs. ?>
                        <input type="text" inputmode="tel" autocomplete="tel" id="iseo_v3_cta_phone" name="iseo_v3_cta_phone" class="form-control" maxlength="40" value="<?php echo esc_attr( $iseo_v3_s2['cta_phone'] ); ?>" data-saved="<?php echo esc_attr( $iseo_v3_s2['cta_phone'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. 650-555-0100', 'improveseo' ); ?>">
                        <span class="iseo-v3-cta-mode" style="display:flex;flex-wrap:wrap;align-items:center;gap:6px 18px;margin-top:8px;padding:0 20px;font-size:15px;color:rgba(80,87,94,0.8);"><span><?php esc_html_e( 'Send readers to:', 'improveseo' ); ?></span>
                            <label style="display:inline-flex;align-items:center;gap:6px;padding:0;margin:0;font-size:15px;cursor:pointer;"><input type="radio" name="iseo_v3_cta_mode" value="link" <?php checked( $iseo_v3_s2['cta_mode'], 'link' ); ?>> <?php esc_html_e( 'the link', 'improveseo' ); ?></label>
                            <label style="display:inline-flex;align-items:center;gap:6px;padding:0;margin:0;font-size:15px;cursor:pointer;"><input type="radio" name="iseo_v3_cta_mode" value="phone" <?php checked( $iseo_v3_s2['cta_mode'], 'phone' ); ?>> <?php esc_html_e( 'the phone', 'improveseo' ); ?></label>
                            <label style="display:inline-flex;align-items:center;gap:6px;padding:0;margin:0;font-size:15px;cursor:pointer;"><input type="radio" name="iseo_v3_cta_mode" value="both" <?php checked( $iseo_v3_s2['cta_mode'], 'both' ); ?>> <?php esc_html_e( 'both', 'improveseo' ); ?></label>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- option 2 -->



                <!-- option 3 -->
                <div class="data">
                    <div class="seo-slide-steps-fours">

                        <div class="iseo-media-head">
                            <h2>Add your cover image</h2>
                            <p>Choose how you want the cover image created.</p>
                        </div>

                        <div class="iseo-media-methods" role="radiogroup" aria-label="Cover image method">
                            <input type="radio" class="iseo-media-radio" name="aiImage" value="AI_image" id="AI_image">
                            <label class="iseo-media-card" for="AI_image">
                                <span class="iseo-media-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
                                <span class="iseo-media-icon"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l1.9 5.1L19 9l-5.1 1.9L12 16l-1.9-5.1L5 9l5.1-1.9L12 2z"/><path d="M19 13l.9 2.4L22 16l-2.1.9L19 19l-.9-2.1L16 16l2.1-.6L19 13z"/></svg></span>
                                <span class="iseo-media-copy">
                                    <span class="iseo-media-title">AI Image From Title</span>
                                    <span class="iseo-media-desc">Fastest &mdash; we write the prompt from your title and generate a cover for you.</span>
                                </span>
                                <span class="iseo-media-cost" data-iseo-cost="image"><span class="iseo-cost-dot"></span>Uses image credits</span>
                            </label>

                            <input type="radio" class="iseo-media-radio" name="aiImage" value="manually_promt_image" id="manually_promt_image">
                            <label class="iseo-media-card" for="manually_promt_image">
                                <span class="iseo-media-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
                                <span class="iseo-media-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg></span>
                                <span class="iseo-media-copy">
                                    <span class="iseo-media-title">AI Image - Custom Prompt</span>
                                    <span class="iseo-media-desc">We draft a prompt from your title &mdash; edit it your way, then generate.</span>
                                </span>
                                <span class="iseo-media-cost" data-iseo-cost="image"><span class="iseo-cost-dot"></span>Uses image credits</span>
                            </label>

                            <input type="radio" class="iseo-media-radio" name="aiImage" value="Manually_image" id="Manually_image">
                            <label class="iseo-media-card" for="Manually_image">
                                <span class="iseo-media-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
                                <span class="iseo-media-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M17 8l-5-5-5 5"/><path d="M12 3v12"/></svg></span>
                                <span class="iseo-media-copy">
                                    <span class="iseo-media-title">Upload your own</span>
                                    <span class="iseo-media-desc">Use an image from your computer. Nothing is generated.</span>
                                </span>
                                <span class="iseo-media-cost free"><span class="iseo-cost-dot"></span>No credits used</span>
                            </label>
                        </div>
                        <!-- <div class="flex_imgae_gereater_radio">
                            <div class="col" style="text-align: left; margin-top: 30px;">
                                <label for="AI_image" class="style_imgae_gereater_radio">
                                    <input class="for_styling_generate_image_radio_buttons" type="radio" name="aiImage"
                                        onclick="SeedHide()" value="AI_image" id="AI_image">
                                    <span class="custom-radio"></span>
                                    Generate AI Image Based On Title
                                </label>
                            </div>
                            <div class="col" style="text-align: left; margin-top: 30px;">
                                <label for="manually_promt_image" class="style_imgae_gereater_radio">
                                    <input class="for_styling_generate_image_radio_buttons" type="radio" name="aiImage"
                                        value="manually_promt_image" id="manually_promt_image">
                                    <span class="custom-radio"></span>
                                    Generate AI Image - Edit Prompt
                                </label>
                            </div>
                            <div class="col" style="text-align: left; margin-top: 30px;">
                                <label for="Manually_image" class="style_imgae_gereater_radio">
                                    <input class="for_styling_generate_image_radio_buttons" type="radio" name="aiImage"
                                        onclick="SeedShow()" value="Manually_image" id="Manually_image">
                                    <span class="custom-radio"></span>
                                    Manually Upload Image
                                </label>
                            </div>
                        </div> -->

                        <div id="AI_image_div" class="iseo-media-panel" style="display:none;">
                            <div class="iseo-title-gen">
                                <div class="iseo-for-line iseo-title-lead">Click the button below to generate your cover image.</div>
                                <div class="iseo-title-image" id="iseo-preview-title">
                                    <div id="ai-image-display"></div>
                                </div>
                                <div class="iseo-title-actions" id="AIrefreshOption">
                                    <button type="button" class="style_next_button_in_popup" onclick="return refreshAIImage()" style="padding: 12px 30px !important;">Generate AI image</button>
                                    <span class="iseo-hint" data-iseo-cost="image-hint">Costs image credits when you press Generate.</span>
                                </div>
                            </div>
                            <input type="hidden" id="AI-Image-uploaded-path" name="AI-Image-uploaded-path">
                        </div>

                        <div id="manually_image_div" class="iseo-media-panel" style="display:none;">
                            <div class="improve-seo-upload-box">
                                <h2 class="frg-drp">Drag & Drop Your File here <br> <span> or </span></h2>
                                <label for="upload-image-button">Choose a File</label>
                                <p style="font-size: 14px; color: #adb5bd;">from your Storage</p>
                                <input type="file" id="upload-image-button" name="Manually_image">
                                <div id="manually-image-display"></div>
                                <input type="hidden" id="manually-image-uploaded-path"
                                    name="manually-image-uploaded-path">



                            </div>
                        </div>



                        <div class="iseo-media-panel" id="Prompt_to_create_Dalle_Image"
                            style="display: none;">

                            <div id="manually_promt" style="margin: 0;">
                                <div class="textarea_in_image_genration_center">
                                    <textarea class="form-control" id="manually_promt_for_image" rows="7"
                                        style="background-color:white !important; padding: 20px 20px 0px 20px; width: 100% !important;"
                                        name="manually_promt_for_image" onkeypress="return countContent()"
                                        OnBlur="LimitText(this,1000,3)"></textarea>
                                    <span id="error_manually_promt_for_image"></span>
                                </div>
                                <div class="generate-data-widt-ai">
                                    <!-- <h3> Retrieving Article Size... </h3>-->
                                    <!-- <img id="hide_older_genrated_image_on_step3"
                                    src="<?php echo esc_url( WT_URL . '/assets/images/83d0e43cd6c5b0bd5633c1a8567f877a.jpeg' ); ?>"
                                    alt="ep_arrow-rights"> -->
                                    <div id="prompt_image_div" class="col-md-12" style="display:none;">
                                        <div class="iseo-for-line iseo-title-lead">Click the image below to view it at full size.</div>
                                        <div id="ai-with-prompt-image-display" style="margin-bottom: 10px;"></div>

                                        <input type="hidden" id="AI-Prompt-Image-uploaded-path"
                                            name="AI-Prompt-Image-uploaded-path">
                                    </div>
                                </div>

                                <input type="button" name="generate_i_image" class="styling_post_page_action_buttons "
                                    id="generate_i_image" value="Generate AI Image" style="margin: 10px auto;" />
                            </div>
                        </div>

                    </div>

                </div>

                <!-- option 3 -->


                <!-- option 4 -->
                <div class="data">
                    <div class="generate-data generate-data--preview">

                        <textarea class="form-control" id="showmydataindivText" rows="1" style="opacity: 0;"></textarea>

                        <!-- Two-column layout: the content preview fills the left column and the
                             Approve / Regenerate stack sits in a right-hand column beside it (revealed
                             once content exists via .is-visible). -->
                        <div class="iseo-preview-row">
                            <div class="iseo-preview-main">
                                <!-- Collapsed preview: shows the top of the article and fades out. Click it
                                     (or the button below) to open the full content in a new tab. -->
                                <?php // 11.2 / R4 (23 Nov 2026): how many owner answers the article used, and what Repair could not fix. ?>
                                <div id="iseo_v3_step4_notes" class="iseo-v3-step4-notes" style="display:none;margin:0 0 10px;padding:10px 12px;border:1px solid #dbe3ef;border-radius:6px;background:#f6f8fb;font-size:13px;" role="status" aria-live="polite"></div>
                                <div class="iseo-preview-collapse" onclick="iseoOpenFullPreview()"
                                    title="Open the full preview in a new tab">
                                    <div id="showmydataindiv1" name="showmydataindiv1"
                                        style="display: block;max-width: 100%;"></div>
                                </div>
                                <div class="iseo-preview-expand-row">
                                    <button type="button" class="iseo-open-full-preview is-hidden"
                                        onclick="iseoOpenFullPreview(); return false;">&#10530; Open full preview in a new tab</button>
                                </div>

                                <!-- Centred stack of the three things a user can do with the result:
                                     swap the cover image only, regenerate the article (#generateapivalue,
                                     relabelled "Regenerate Content" after the first generation), or go
                                     back and revise the inputs. Approving happens on the wizard's own
                                     bottom nav button, which reads "Approve Content" on this step — an
                                     in-preview Approve button used to sit here and was removed as
                                     redundant. Only Regenerate spends a credit. -->
                                <div class="iseo-content-actions iseo-content-actions-bottom">
                                    <span class="iseo-action-row">
                                        <button type="button" class="iseo-content-btn" id="iseoChangeImageBtn">Change Image</button>
                                        <span class="iseo-info-tip" tabindex="0" role="button" aria-label="How do I change just the image?">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                            <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                                <strong>Want to change the image only?</strong>
                                                If you want to change the post image only, you can do so without regenerating the whole post. Click on &lsquo;Change Image&rsquo; and create or upload a different image.
                                            </span>
                                        </span>
                                    </span>
                                    <span class="iseo-action-row">
                                    <input type="button" name="genaipost" class="iseo-content-btn iseo-regenerate-content"
                                        id="generateapivalue" value="Generate AI Post" />
                                        <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What does regenerating do?">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                            <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                                <strong>Regenerate Content</strong>
                                                Something not right with your post? Click on &lsquo;Review Input&rsquo; to go back to the beginning of this wizard and review and change any inputs you have made so far. Once you made all necessary changes click on &lsquo;Regenerate Content&rsquo; to generate the post based on your revised inputs. Regenerating content will use an additional content credit.
                                                <span class="iseo-tip-para">Note: you will be able to make manual edits in a later step before you finalize and publish your post.</span>
                                            </span>
                                        </span>
                                    </span>
                                    <span class="iseo-action-row">
                                        <button type="button" class="iseo-content-btn" id="iseoReviewInputBtn">Review Input</button>
                                        <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What does reviewing my inputs do?">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                            <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                                <strong>Review your Inputs</strong>
                                                Something not right with your post? Click &lsquo;Review Input&rsquo; to go back to the beginning of this wizard and review or change any inputs you have made so far. Once you&rsquo;ve made all necessary changes, click &lsquo;Regenerate Content&rsquo; to generate the post based on your revised inputs. Regenerating content will use an additional content credit.
                                                <span class="iseo-tip-para">Note: you will be able to make manual edits in a later step before you finalize and publish your post.</span>
                                            </span>
                                        </span>
                                    </span>
                                </div>
                                <p class="iseo-regen-hint">Want a different result? Go back to <b>Step&nbsp;1</b>, tweak your inputs, then regenerate.</p>
                            </div>
                        </div>
                        <input type="hidden" name="ai_tittle" id="ai_title" />
                        <span style="display:none;"><input type="checkbox" value="1" id="for_testing_only" name="for_testing_only"></span>
                        <input type="hidden" name="AI_Title" id="AI_Title">
                        <input type="hidden" name="AI_descreption" id="AI_descreption">
                    </div>
                </div>
                <!-- option 5 -->
                <div class="data meta-data">
                    <div class="seo-form-field">
                        <label for="meta_title">Meta Title
                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What is a meta title?">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                    <strong>SEO Meta Title</strong>
                                    This meta title appears on the SERP (search engine results page), for example, when your post ranks in Google. We suggested one, but you can edit it freely. For best results keep it under 60 characters.
                                </span>
                            </span>
                        </label>
                        <input type="text" id="meta_title" name="meta_title" placeholder="Enter title..." />
                        <span class="iseo-meta-count" id="meta_title_count" data-max="60" data-min="0">0 / 60</span>
                    </div>
                    <div class="seo-form-field">
                        <label for="meta_descreption">Meta Description
                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What is a meta description?">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                    <strong>Meta Description</strong>
                                    A short description shown under the meta title in search engines like Google. We suggested one, but you can edit it freely. For best results keep it under 160 characters and make it compelling to increase clicks!
                                </span>
                            </span>
                        </label>
                        <textarea id="meta_descreption" name="meta_descreption"
                            placeholder="Enter description...."></textarea>
                        <span class="iseo-meta-count" id="meta_descreption_count" data-max="160" data-min="150">0 / 160</span>
                    </div>
                    <p class="iseo-meta-note">
                        <strong>Note:</strong> If you have another SEO plugin installed on this website, the
                        meta title and meta description for this post might be generated according to those SEO
                        plugins, and may differ and override the meta title and description above.
                        <a href="https://account.improveseoplugin.com/tutorial" target="_blank" rel="noopener noreferrer">Learn More</a>
                    </p>
                </div>

                <!-- option 6 — Project Name & Category -->
                <div class="data project-name-data">
                    <div class="seo-form-field">
                        <label for="modal_project_name">Project Name
                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What is the project name for?">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                    <strong>Project Name</strong>
                                    We&rsquo;ve auto-filled an internal name based on the seed keyword that you provided earlier &mdash; it&rsquo;s for your reference only and won&rsquo;t be published. You can edit it, if you like.
                                </span>
                            </span>
                        </label>
                        <input type="text" id="modal_project_name" name="modal_project_name" class="form-control" placeholder="Enter project name...">
                        <span>Auto-filled from your keyword — you can edit it.</span>
                        <?php // Filled by the Submit click when another project already uses this name. ?>
                        <p id="error_modal_project_name" class="text-danger" role="alert" style="display:none; margin:6px 0 0; font-size:14px;"></p>
                    </div>

                    <div class="category-selection-section" style="margin-top: 20px;">
                        <h3 style="font-size:18px; font-weight:400; color:rgba(80,87,94,0.8); margin-bottom:10px; text-align:left;">Assign Categories
                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="Why assign a category?">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                    <strong>Assign a Category</strong>
                                    Choose one or more categories to keep your posts organized on your website. Improve SEO is selected by default &mdash; you can add other categories or create a new one below.
                                </span>
                            </span>
                        </h3>
                        <div class="bulk-category-box" style="padding: 16px !important; margin-bottom: 0 !important;">
                            <div class="bulk-category-list" id="single-modal-category-list" style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
                                <?php
                                $args = array("hide_empty" => 0, "type" => "post", "orderby" => "name", "order" => "ASC");
                                $cats = get_categories($args);
                                foreach ($cats as $category) {
                                    $checked  = ($category->slug === 'improve-seo') ? 'checked' : '';
                                    $disabled = ($category->slug === 'improve-seo') ? 'onclick="return false"' : '';
                                    $style    = ($category->slug === 'improve-seo') ? ' style="background:#1C7293;color:white;"' : '';
                                    // $checked/$disabled/$style are fixed literals set by the ternaries above; the
                                            // term id and name are escaped at insertion.
                                            // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $checked/$disabled/$style are fixed literals from the ternaries above; the term id and name are escaped at insertion.
                                            echo '<label class="bulk-category-item"' . $style . '>
                                        <input type="checkbox" name="modal_single_cats[]" value="' . esc_attr($category->term_id) . '" ' . $checked . ' ' . $disabled . '>
                                        <span>' . esc_html($category->name) . '</span>
                                    </label>';
                                            // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
                                }
                                ?>
                            </div>
                            <div class="add-category-section">
                                <h3 style="font-size:18px; font-weight:400; color:rgba(80,87,94,0.8); margin-bottom:10px; text-align:left;">Create New Category</h3>
                                <div style="display:flex; gap:10px; align-items:center;">
                                    <input type="text" id="new_category_name_single" placeholder="Enter category name">
                                    <button type="button" id="add_category_single_btn">Add Category</button>
                                </div>
                                <p id="category_add_message_single" style="margin-top:8px; font-size:13px;"></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
        <div class="btn-dev">
            <button id="prevStepButton"> <img
                    src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/ep_arrow-left.svg' ); ?>" alt="ep_arrow-left">
                Previous</button>
            <?php // The nav button changes role per step, so its hint travels with it and swaps
                  // copy to match. iseoUpdateNavTip() shows the [data-nav-step] matching the step
                  // and hides the marker where there is nothing to say. ?>
            <span class="iseo-nav-btn-group">
                <span class="iseo-info-tip" id="iseoNavTip" tabindex="0" role="button" aria-label="What does this button do?" style="display:none;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                    <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field iseo-info-tip-bubble--end iseo-info-tip-bubble--above" role="tooltip">
                        <span data-nav-step="4" style="display:none;">
                            <strong>Review &amp; Approve</strong>
                            Satisfied with the post? Click &lsquo;Approve Content&rsquo; to continue.
                        </span>
                        <span data-nav-step="6" style="display:none;">
                            Click &lsquo;Submit&rsquo; to continue.
                        </span>
                    </span>
                </span>
                <button id="nextStepButton" class="style_next_button_in_popup">Next <img
                        src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/ep_arrow-rights.svg' ); ?>"
                        alt="ep_arrow-rights"> </button>
            </span>
        </div>
    </div>

</div>

<div class="modal fade" id="exampleModal2" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="false" aria-modal="false">

    <div id="loadingImage" style="display:none ;" class="overlay2">

        <!-- <img src="' . home_url('/') . 'wp-content/plugins/jobseq_jobs_pugin/assets/image/loader.gif" alt="Loading..."> -->
    </div>
    <div id="loadingAIData" style="display:none;" class="overlay_ai_data"><?php improveseo_ai_loader( 'content' ); ?></div>

    <?php // AI loaders: animation + changing status text, see improveseo_ai_loader() in includes/helpers.php. ?>
    <div id="loadingAIImage" style="display:none;" class="overlay_ai_image"><?php improveseo_ai_loader( 'image' ); ?></div>

    <div class="improveseo-bulk-ai_multi">
        <div class="singlepost-title_multi">
            <h1><img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/iconoir_sparks-solid.svg' ); ?>"
                    alt="iconoir_sparks"> <?php esc_html_e( 'Bulk Post Wizard - Create posts based on a keyword list', 'improveseo' ); ?></h1>
            <!-- Close (X): asks "Are you sure?" and returns to where the wizard was started —
                 handled by posting.leave-wizard-modal for any .iseo-wizard-close. -->
            <button type="button" class="iseo-wizard-close" id="iseo_close_bulk_wizard"
                aria-label="<?php esc_attr_e( 'Close the wizard', 'improveseo' ); ?>">
                <img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/akar-icons_cross.svg' ); ?>" alt="">
            </button>
        </div>
        <form id="pop_up_multi_form" action="multipost_form_submit" method="post" class="pop_up_multi_form">
            <div class="steps_multi">
                <div class="line-step_multi">
                    <!-- Step 1 -->
                    <div class="percent_multi active_multi">
                        <div class="step_multi">
                            <div class="circle_multi">1</div>
                            <p>Keyword & <br>Post Title</p>
                        </div>
                    </div>
                    <!-- Step 2 -->
                    <div class="percent_multi">
                        <div class="step_multi">
                            <div class="circle_multi">2</div>
                            <p>Content <br>Settings</p>
                        </div>
                    </div>
                    <!-- Step 3 -->
                    <div class="percent_multi">
                        <div class="step_multi">
                            <div class="circle_multi">3</div>
                            <p>Add <br>Media</p>
                        </div>
                    </div>
                    <!-- Step 4 -->
                    <div class="percent_multi">
                        <div class="step_multi">
                            <div class="circle_multi">4</div>
                            <p>Select <br>Category</p>
                        </div>
                    </div>
                    <!-- Step 5 -->
                    <div class="percent_multi">
                        <div class="step_multi">
                            <div class="circle_multi">5</div>
                            <p>Publish <br>Settings</p>
                        </div>
                    </div>
                    <!-- Step 6 -->
                    <div class="percent_multi">
                        <div class="step_multi">
                            <div class="circle_multi">6</div>
                            <p>Finalize</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="improveseo-sections_multi">
                <!-- Step 1 Content -->
                <?php
                // Content v3 (bulk): the form follows the single wizard's field list where it applies to a
                // whole project. Every v3 change below is behind this flag, so v2 renders as before.
                $iseo_bulk_v3_on = function_exists( 'improveseo_content_v3_active' ) && improveseo_content_v3_active();
                $iseo_bulk_s2    = $iseo_bulk_v3_on ? improveseo_business_step2_defaults() : array();
                ?>
                <div class="data_multi dataJSmulti_multi">
                    <div class="bulk-widths1170_multi">
                        <div class="improve-seo-form-global_multi">
                            <div class="form-group">
                                <label style="padding-left:20px;" for="keyword_list_name">Keyword List
                                    <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What is a keyword list for?">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field is-interactive" role="tooltip">
                                            A Bulk Post Project allows you to generate posts in bulk based on a keyword list, one post per keyword.
                                            <span class="iseo-tip-para">Ideally, you have already prepared a keyword list and select it below.</span>
                                            <span class="iseo-tip-para">If you haven&rsquo;t, create a new keyword list here: <a href="<?php echo esc_url( admin_url('admin.php?page=improveseo_lists') ); ?>" target="_blank" rel="noopener noreferrer">Generate Keyword List</a>. Once you are done, start a new bulk project.</span>
                                        </span>
                                    </span>
                                </label>
                                <select id="keyword_list_name" name="keyword_list_name"
                                    class="form-control bulk_post_input_style"
                                    style="max-width: 100% !important; width: 100%; padding: 10px 20px !important;">
                                    <option value="">Select a Keyword List</option>
                                    
                                    <?php echo $html_key_to_send; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- assembled from fixed literals plus values escaped at insertion; escaping the whole string would print the tags. ?>
                                </select>
                                <span id="error_keyword_list_name" style="color: red;"></span>
                            </div>
                            <div class="form-group" id="keyword_list_container" style="display: none;">
                                <label style="padding-left:20px;" for="keyword_list">Keywords
                                    <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What are these keywords?">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                            Below are all keywords from your selected keyword list. You can edit this list for this bulk project. At least one keyword is required.
                                        </span>
                                    </span>
                                </label>
                                <textarea id="keyword_list" name="keyword_list" class="form-control" rows="10"
                                    style="max-width: 100% !important; width: 100%;"></textarea>
                                <div id="keyword_count"></div>
                                <?php // How many of the list's keywords have search data; assets/js/keyword-wizard.js fills it from the list's stored metrics. ?>
                                <div id="iseo-bulk-kw-summary" style="font-size:12px;color:#4b5563;display:none;padding-left:20px;margin-top:4px;" aria-live="polite"></div>
                            </div>
                            <div id="create_keyword_container"
                                style="display: none; max-width: 100% !important; width: 100%; padding-bottom:15px;">
                                <label style="padding-left:20px;"> How do you want to create a new list?</label><br>
                                <select id="create_keyword" name="create_keyword" class="form-control"
                                    style="max-width: 100% !important; width: 100%;    padding: 10px 20px !important;">
                                    <!-- <option value="none">Select</option> -->
                                    <option value="copy_paste">Copy & Paste</option>
                                    <option value="google_suggestion">Generate Google Suggest KW list
                                    </option>
                                    
                                </select>
                                <div id="copy_paste_container" style="width:100%;"></div>
                                <div id="google_suggestion_container" style="width:100%;"></div>
                                <div id="ai_suggestion_container" style="width:100%;"></div>
                            </div>
                            <?php
                            // Article size sits between the keyword list and the tone so the panel
                            // reads keywords -> size -> tone, and so the estimate below can multiply
                            // the per-post price by the keyword count the user has just chosen. It
                            // was on Step 2, which put the two halves of the project's cost on
                            // different panels and left the Step 1 credit gate pricing every run at
                            // "medium" — a Large bulk run passed a gate it could not afford.
                            //
                            // The <option value> strings are the WIRE FORMAT matched by the server's
                            // variantFromWords(). Do not reword them.
                            ?>
                            <div id="bulk_article_size">
                                <label style="padding-left:20px;" for="post_size_bulk">Post Size
                                    <span class="iseo-info-tip" tabindex="0" role="button" aria-label="How long should these posts be?">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                            <strong>Choose a post length that will be applied to all posts within this bulk project:</strong>
                                            <span class="iseo-tip-item"><b>Small</b> (600 &ndash; 1,200 words) is good for lightweight, easy to read blog posts.</span>
                                            <span class="iseo-tip-item"><b>Medium</b> (1,200 &ndash; 2,400 words) is a great starting point for most niches.</span>
                                            <span class="iseo-tip-item">Longer posts often rank better for competitive keywords.</span>
                                        </span>
                                    </span>
                                </label>
                                <select class="form-control" name="nos_of_words" required
                                    style="max-width: 100% !important; width: 100%;    padding: 10px 20px !important;"
                                    id="post_size_bulk">
                                    <option value="600 to 1200 words">Small (600 to 1200 words) </option>
                                    <option value="1200 to 2400 words">Medium (1200 to 2400 words) </option>
                                    <option value="2400 to 3600 words">Large (2400 to 3600 words)</option>
                                </select>
                                <?php // REQUESTED: the cost line under Post Size is removed — it only appeared after
                                // Continue -> Previous, and the "Confirm content generation" popup already shows the
                                // same figures. renderBulk() returns early when this box is absent.
                                // OLD: <div class="iseo-credit-estimate" id="iseo_credit_estimate_bulk" aria-live="polite"></div> ?>
                            </div>
                            <?php // Hidden mirror of the selection, kept with the field it mirrors. ?>
                            <div class="row" style="display: none;">
                                <div class="form-group col-md-12">
                                    <input type="text" id="post_size_select_bulk" readonly
                                        style="width: 100% !important;  padding: 10px 20px !important;"
                                        value="600-1200 words">
                                </div>
                            </div>
                            <div id="tone_of_voice">
                                <label style="padding-left:20px;" for="cotnt_type"> Tone of Voice
                                    <span class="iseo-info-tip" tabindex="0" role="button" aria-label="Which tone of voice should I choose?">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field is-interactive" role="tooltip">
                                            <strong>Set Your Tone of Voice</strong>
                                            <?php if ( $iseo_bulk_v3_on ) : ?>
                                            <?php esc_html_e( 'The writing style for every post in this project, prefilled from your Business details. For example, Professional suits most service businesses; Friendly or Encouraging suit readers who are worried about a problem.', 'improveseo' ); ?>
                                            <?php else : ?>
                                            Choose the writing style for your audience. For example, &lsquo;Professional&rsquo; suits service businesses; &lsquo;Informational&rsquo; works well for how-to guides.
                                            <?php endif; ?>
                                            <span class="iseo-tip-para"><a href="https://account.improveseoplugin.com/tutorial" target="_blank" rel="noopener noreferrer">Learn more about which tone of voice to choose</a></span>
                                        </span>
                                    </span>
                                </label>
                                <select class="form-control" name="content_type" id="cotnt_type"
                                    style="max-width: 100% !important; width: 100%;    padding: 10px 20px !important;">
                                    <!-- <option value="">Tone of Voice</option> -->
                                    <?php if ( $iseo_bulk_v3_on ) : // FD9: the seven tones under v3, prefilled from Business details ?>
                                    <?php foreach ( improveseo_v3_tone_labels() as $iseo_v3_tone_key => $iseo_v3_tone_label ) : ?>
                                    <option value="<?php echo esc_attr( $iseo_v3_tone_key ); ?>" <?php selected( $iseo_v3_tone_key, $iseo_bulk_s2['tone'] ); ?>><?php echo esc_html( $iseo_v3_tone_label ); ?></option>
                                    <?php endforeach; ?>
                                    <?php else : ?>
                                    <option value="friendly">Friendly</option>
                                    <option value="professional">Professional</option>
                                    <option value="informational">Informational</option>
                                    <option value="transactional">Transactional</option>
                                    <option value="inspirational">Inspirational</option>
                                    <option value="neutral">Neutral</option>
                                    <option value="witty">Witty</option>
                                    <option value="casual">Casual</option>
                                    <option value="authoritative">Authoritative</option>
                                    <option value="encouraging">Encouraging</option>
                                    <option value="persuasive">Persuasive</option>
                                    <option value="poetic">Poetic</option>
                                    <?php endif; ?>
                                </select>
                                <span id="error_cotnt_type" style="color: red;"></span>
                                <div class="form-group col-md-1"></div>
                            </div>
                            <?php if ( $iseo_bulk_v3_on ) : ?>
                            <?php
                            // Spec (FD5): the user no longer picks a title type; the Title prompt writes each
                            // title from the search data. The one choice left for a whole project is to use
                            // each keyword as its title. The hidden input keeps the stored field and the
                            // validation (custom-plugin-script.js) unchanged: seed_option2 = written by AI,
                            // seed_option1 = exact keyword (improveseo_bulk_v3_title()).
                            ?>
                            <div class="form-group" id="iseo_v3_bulk_title_wrap" style="padding-left:20px;">
                                <input type="hidden" id="existing_select" name="select_exisiting_options" value="seed_option2">
                                <label for="iseo_v3_bulk_exact_title" style="font-weight:400;cursor:pointer;">
                                    <input type="checkbox" id="iseo_v3_bulk_exact_title" value="1"
                                        onchange="document.getElementById('existing_select').value = this.checked ? 'seed_option1' : 'seed_option2';">
                                    <?php esc_html_e( 'Use each keyword exactly as its title', 'improveseo' ); ?>
                                </label>
                                <span class="iseo-prefill-hint" style="font-size:12px;color:#888;display:block;"><?php esc_html_e( 'Unticked: each title is written for its keyword from what already ranks in search, in your searchers\' words.', 'improveseo' ); ?></span>
                                <span id="error_existing_select" style="color: red;"></span>
                            </div>
                            <?php else : ?>
                            <label style="padding-left:20px;" for="existing_select">Select Title Type
                                <span class="iseo-info-tip" tabindex="0" role="button" aria-label="Which title type should I choose?">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                    <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field is-interactive" role="tooltip">
                                        <strong>Choose one title style for all posts within this bulk project:</strong>
                                        <span class="iseo-tip-item"><b>Smart Title:</b> Generates a classical blog post title optimized for search engines and AI chatbots.</span>
                                        <span class="iseo-tip-item"><b>Question-Style Title:</b> Generates a post title in the form of a question. This can be helpful for SEO purposes because search engines and AI chatbots love when you answer questions people are actually asking.</span>
                                        <span class="iseo-tip-item"><b>Exact Keyword as Title:</b> we will use the exact keyword as your title. Note: this is a manual advanced SEO title option. <a href="https://account.improveseoplugin.com/tutorial" target="_blank" rel="noopener noreferrer">Learn More</a></span>
                                    </span>
                                </span>
                            </label>
                            <select id="existing_select" name="select_exisiting_options" class="form-control"
                                style="max-width: 100% !important; width: 100%;    padding: 10px 20px !important;">
                                <!-- <option value="">Select</option> -->
                                <option value="seed_option2">Smart Title (AI-Generated)</option>
                                <option value="seed_option3">Question-Style Title (AI-Generated)</option>
                                <option value="seed_option1">Exact Keyword as Title</option>
                            </select>
                            <span id="error_existing_select" style="color: red;"></span>
                            <?php endif; ?>
                            <div class="form-group col-md-12" style="padding: 20px 0px !important;">
                                <?php if ( $iseo_bulk_v3_on ) : ?>
                                <?php
                                // Spec: "Anything else to include for this post" (<anything_else>), here for every
                                // post of the project. The AI-drafted context button is not offered under v3: its
                                // text would reach the Writer as if the owner had given it (no-invention rule).
                                ?>
                                <label style="padding-left:20px;" for="exampleFormControlTextarea1"><?php esc_html_e( 'Anything else to include in these posts (optional)', 'improveseo' ); ?></label>
                                <textarea class="form-control" id="exampleFormControlTextarea1" rows="3" maxlength="1000"
                                    name="details_to_include" style=" max-width: 100% !important; width: 100%;"
                                    placeholder="<?php esc_attr_e( 'e.g. Mention our free first consultation. Avoid talking about prices.', 'improveseo' ); ?>"
                                    onkeypress="return countContent()" OnBlur="LimitText(this,1000,1)"></textarea>
                                <span class="iseo-prefill-hint" style="font-size:12px;color:#888;display:block;padding-left:20px;"><?php esc_html_e( 'Written into every post of this project where it helps the reader. Your business details (description, what makes you stand out, proof) are added automatically.', 'improveseo' ); ?></span>
                                <span id="countContent"></span>
                                <?php else : ?>
                                <?php // Replaced an info icon that carried its guidance in a title="" attribute only. ?>
                                <label style="padding-left:20px;" for="sel1">Details to Include
                                    <span class="iseo-info-tip" tabindex="0" role="button" aria-label="Why should I add details?">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                            Google and AI chatbots like high quality and unique content. Provide as many details relevant to your business and all posts within this project to significantly improve the quality of the content.
                                        </span>
                                    </span>
                                </label>
                                <textarea class="form-control" id="exampleFormControlTextarea1" rows="3"
                                    name="details_to_include" style=" max-width: 100% !important; width: 100%;"
                                    onkeypress="return countContent()" OnBlur="LimitText(this,1000,1)"></textarea>

                                <div class="BasicForm__row mb-3"
                                    style="max-width:100%; text-align:end; justify-content: end;  padding:15px 0px;">
                                    <input type="button" style="margin-top:20px;" onclick="return SaveResultsButton();"
                                        class="styling_post_page_action_buttons only_for_mobile_style"
                                        value="AI Generate Context Based On Keyword List">
                                    <span id="countContent"></span>
                                </div>
                                <?php endif; ?>

                            </div>
                            <div style="margin-top: 20px;" class="show_lists"><?php echo $list_to_send; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- assembled from fixed literals plus values escaped at insertion; escaping the whole string would print the tags. ?> </div>
                            <textarea placeholder="Context Prompt"
                                style="margin-top: 20px; max-width: 100% !important; width: 100%; display: none; resize:none;"
                                class="form-control" name="existing_keyword"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Step 2 Content -->
                <div class="data_multi">
                    <div class="bulk-widths1170_multi">
                        <div class="improve-seo-form-global_multi">
                            <?php
                            // Article size and its hidden mirror used to open this panel; both moved
                            // to bulk Step 1, next to the keyword list they are multiplied against.
                            // See the comment there.
                            ?>
                            <div class="row only_for_multi_mobile">
                                <div class="form-group col">
                                    <label style="padding-left:20px;" for="sel1">Point of View
                                        <span class="iseo-info-tip" tabindex="0" role="button" aria-label="Which point of view should I choose?">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                            <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                                <strong>Point of View</strong>
                                                <?php $iseo_bulk_v3 = function_exists( 'improveseo_content_v3_active' ) && improveseo_content_v3_active(); ?>
                                                <?php if ( $iseo_bulk_v3 ) : ?>
                                                <?php esc_html_e( 'How the business refers to itself in these posts (they always speak to the reader as "you"):', 'improveseo' ); ?>
                                                <span class="iseo-tip-item"><b><?php esc_html_e( 'We / our', 'improveseo' ); ?></b>: <?php esc_html_e( 'the business speaks as a team.', 'improveseo' ); ?></span>
                                                <span class="iseo-tip-item"><b><?php esc_html_e( 'I / my', 'improveseo' ); ?></b>: <?php esc_html_e( 'the owner speaks personally.', 'improveseo' ); ?></span>
                                                <span class="iseo-tip-item"><b><?php esc_html_e( 'Business name only', 'improveseo' ); ?></b>: <?php esc_html_e( 'the business is named, never "we" or "I".', 'improveseo' ); ?></span>
                                                <?php else : ?>
                                                Choose from which perspective the posts within this bulk project shall be written:
                                                <span class="iseo-tip-item"><b>Speaking to the Reader</b> (you, your): you are addressing the reader directly. This option is recommended for engaging, direct copy.</span>
                                                <span class="iseo-tip-item"><b>Business Voice</b> (we, our): you are talking from the perspective of your company and your team. This option is recommended if you write an informational piece about your business.</span>
                                                <span class="iseo-tip-item"><b>Personal Voice</b> (I, mine): you are talking from your own perspective as the business owner. This option is recommended for sharing your personal experience (trust building).</span>
                                                <?php endif; ?>
                                            </span>
                                        </span>
                                    </label>
                                    <?php if ( $iseo_bulk_v3 ) : ?>
                                    <?php
                                    // Content v3, W9: the same three options as the single wizard, prefilled from
                                    // Business details. ("Speaking to the reader" and "Auto" are gone under v3.)
                                    $iseo_bulk_pov = improveseo_business_pov();
                                    ?>
                                    <select class="form-control" name="point_of_view" data-iseo-v3-pov="1"
                                        style="max-width: 100% !important;  padding: 10px 20px !important;">
                                        <option value="we" <?php selected( $iseo_bulk_pov, 'we' ); ?>><?php esc_html_e( 'We / our', 'improveseo' ); ?></option>
                                        <option value="i" <?php selected( $iseo_bulk_pov, 'i' ); ?>><?php esc_html_e( 'I / my', 'improveseo' ); ?></option>
                                        <option value="business_name" <?php selected( $iseo_bulk_pov, 'business_name' ); ?>><?php esc_html_e( 'Business name only', 'improveseo' ); ?></option>
                                    </select>
                                    <?php else : ?>
                                    <select class="form-control" name="point_of_view"
                                        style="max-width: 100% !important;  padding: 10px 20px !important;">

                                        <option value="Whatever is suited to keyword">Auto (AI Decides)</option>
                                        <option value="Second Person (you,your,yours)">Speaking to the Reader ("you", "your")</option>
                                        <option value="First person plural (we,us,our,ours)">Business Voice ("we", "our")</option>
                                        <option value="First person singular (I,me,my,mine)">Personal Voice ("I", "my")</option>

                                    </select>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group col">
                                    <label style="padding-left:20px;" for="language">Select Language</label>
                                    <select class="form-control" name="content_lang" id="language"
                                        style="max-width: 100% !important;  padding: 10px 20px !important;">

                                        <?php if ( $iseo_bulk_v3_on ) : ?>
                                        <?php
                                        // FD1 parity: default is the site's WordPress language, else English (US).
                                        $iseo_bulk_lang = improveseo_v3_default_language();
                                        ?>
                                        <option value="US English" <?php selected( $iseo_bulk_lang, 'US English' ); ?>><?php esc_html_e( 'English (US)', 'improveseo' ); ?></option>
                                        <option value="UK English" <?php selected( $iseo_bulk_lang, 'UK English' ); ?>><?php esc_html_e( 'English (UK)', 'improveseo' ); ?></option>
                                        <option value="German" <?php selected( $iseo_bulk_lang, 'German' ); ?>><?php esc_html_e( 'German', 'improveseo' ); ?></option>
                                        <?php else : ?>
                                        <option value="US English">English (US)</option>
                                        <option value="UK English">English (Uk)</option>
                                        <option value="German">German (De)</option>
                                        <?php endif; ?>

                                    </select>
                                </div>
                            </div>

                            <?php
                            // Content v3, W5: the town these posts are about, for the whole project (a local
                            // business). Default: the first saved town, as before.
                            $iseo_bulk_towns = ( $iseo_bulk_v3 && function_exists( 'improveseo_business_reach' ) && 'local' === improveseo_business_reach() ) ? improveseo_business_towns() : array();
                            if ( $iseo_bulk_v3 && function_exists( 'improveseo_business_reach' ) && 'local' === improveseo_business_reach() ) :
                            ?>
                            <div class="row">
                                <div class="form-group col">
                                    <label style="padding-left:20px;" for="iseo_v3_bulk_town"><?php esc_html_e( 'Target town', 'improveseo' ); ?></label>
                                    <select class="form-control" name="iseo_v3_bulk_town" id="iseo_v3_bulk_town" aria-describedby="iseo_v3_bulk_town_help"
                                        style="max-width: 100% !important;  padding: 10px 20px !important;">
                                        <?php // FD3 parity (decided 2 Nov): no default; the user chooses before going on. ?>
                                        <option value="" selected><?php esc_html_e( 'Choose a town…', 'improveseo' ); ?></option>
                                        <?php foreach ( $iseo_bulk_towns as $iseo_town ) : ?>
                                        <option value="<?php echo esc_attr( $iseo_town ); ?>"><?php echo esc_html( $iseo_town ); ?></option>
                                        <?php endforeach; ?>
                                        <option value="__none__"><?php esc_html_e( 'Not about a specific location', 'improveseo' ); ?></option>
                                    </select>
                                    <span id="iseo_v3_bulk_town_help" class="iseo-prefill-hint" style="font-size:12px;color:#888;display:block;padding-left:20px;"><?php esc_html_e( 'Every post in this project is written for this town. Add towns in Settings, Business details.', 'improveseo' ); ?></span>
                                    <span id="error_iseo_v3_bulk_town" style="color:red; display:block; padding-left:20px;"></span>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if ( $iseo_bulk_v3_on ) : ?>
                            <?php
                            // Spec, "Service to feature" (optional), for the whole project. Preselected with the
                            // Business details main service, which every bulk post featured until now.
                            $iseo_bulk_services = improveseo_business_services();
                            $iseo_bulk_main_svc = trim( (string) get_option( 'improveseo_business_service', '' ) );
                            ?>
                            <div class="row">
                                <div class="form-group col">
                                    <label style="padding-left:20px;" for="iseo_v3_bulk_service"><?php esc_html_e( 'Service to feature (optional)', 'improveseo' ); ?></label>
                                    <select class="form-control" name="iseo_v3_bulk_service" id="iseo_v3_bulk_service" aria-describedby="iseo_v3_bulk_service_help"
                                        style="max-width: 100% !important;  padding: 10px 20px !important;">
                                        <option value="__none__" <?php selected( '' === $iseo_bulk_main_svc ); ?>><?php esc_html_e( '— None —', 'improveseo' ); ?></option>
                                        <?php foreach ( $iseo_bulk_services as $iseo_svc ) : ?>
                                        <option value="<?php echo esc_attr( $iseo_svc ); ?>" <?php selected( $iseo_svc, $iseo_bulk_main_svc ); ?>><?php echo esc_html( $iseo_svc ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span id="iseo_v3_bulk_service_help" class="iseo-prefill-hint" style="font-size:12px;color:#888;display:block;padding-left:20px;"><?php esc_html_e( 'Ties every post in this project to this service. Add services in Settings, Business details.', 'improveseo' ); ?></span>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="row">
                                <div class="form-group col-md-12">
                                    <div class="seo-form-field">
                                        <?php // Replaced a stub info icon whose only content was title="Information". ?>
                                        <label for="call_to_action_multi">Call to Action Text
                                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What is a call to action?">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                                    <strong>Call to Action</strong>
                                                    What action do you want readers to take? E.g. Contact us for a free quote.
                                                    <span class="iseo-tip-para">Note: This will apply to all posts within this bulk project.</span>
                                                </span>
                                            </span>
                                        </label>
                                        <textarea class="form-control" id="call_to_action_multi" rows="3" name="call_to_action"
                                            onkeypress="return countContentCallToAction()" onblur="LimitText(this,1000,2)"
                                            placeholder="What action would you like the reader of your content to take?"
                                            style="max-width: 100% !important;"><?php echo $iseo_bulk_v3_on ? esc_textarea( $iseo_bulk_s2['cta_text'] ) : ''; ?></textarea><span
                                            id="countContentCallToAction"></span>
                                    </div>
                                    <div class="seo-form-field" style="margin-top:30px;">
                                        <label for="cta_url_multi">Call to Action URL <small style="color:#888; font-weight:normal; margin-left:6px;">(optional)</small>
                                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What is the call to action URL for?">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                                    <strong>Call to Action URL</strong>
                                                    Add the URL where you want readers to go &mdash; e.g. your contact page or booking form. Leave blank if you don&rsquo;t want to add a link.
                                                    <span class="iseo-tip-para">Note: This will apply to all posts within this bulk project.</span>
                                                </span>
                                            </span>
                                        </label>
                                        <input type="text" id="cta_url_multi" name="cta_url" class="form-control"
                                            <?php if ( $iseo_bulk_v3_on ) : ?>value="<?php echo esc_attr( $iseo_bulk_s2['cta_url'] ); ?>"<?php endif; ?>
                                            placeholder="https://example.com/contact" style="max-width:100% !important;">
                                        <span id="error_cta_url_multi" style="color:red; display:block; padding-left:20px;"></span>
                                    </div>
                                    <?php if ( $iseo_bulk_v3_on ) : ?>
                                    <?php // FD11 parity: the call to action sends readers to the link, the phone, or both. ?>
                                    <div class="seo-form-field" id="iseo_v3_bulk_cta_phone_wrap" style="margin-top:30px;">
                                        <label for="iseo_v3_bulk_cta_phone"><?php esc_html_e( 'Call to action phone (optional)', 'improveseo' ); ?></label>
                                        <input type="text" inputmode="tel" autocomplete="tel" id="iseo_v3_bulk_cta_phone" name="iseo_v3_cta_phone" class="form-control" maxlength="40"
                                            value="<?php echo esc_attr( $iseo_bulk_s2['cta_phone'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. 650-555-0100', 'improveseo' ); ?>" style="max-width:100% !important;">
                                        <span class="iseo-v3-cta-mode" style="display:flex;flex-wrap:wrap;align-items:center;gap:6px 18px;margin-top:8px;padding:0 20px;font-size:15px;color:rgba(80,87,94,0.8);"><span><?php esc_html_e( 'Send readers to:', 'improveseo' ); ?></span>
                                            <label style="display:inline-flex;align-items:center;gap:6px;padding:0;margin:0;font-size:15px;cursor:pointer;"><input type="radio" name="iseo_v3_cta_mode" value="link" <?php checked( $iseo_bulk_s2['cta_mode'], 'link' ); ?>> <?php esc_html_e( 'the link', 'improveseo' ); ?></label>
                                            <label style="display:inline-flex;align-items:center;gap:6px;padding:0;margin:0;font-size:15px;cursor:pointer;"><input type="radio" name="iseo_v3_cta_mode" value="phone" <?php checked( $iseo_bulk_s2['cta_mode'], 'phone' ); ?>> <?php esc_html_e( 'the phone', 'improveseo' ); ?></label>
                                            <label style="display:inline-flex;align-items:center;gap:6px;padding:0;margin:0;font-size:15px;cursor:pointer;"><input type="radio" name="iseo_v3_cta_mode" value="both" <?php checked( $iseo_bulk_s2['cta_mode'], 'both' ); ?>> <?php esc_html_e( 'both', 'improveseo' ); ?></label>
                                        </span>
                                    </div>
                                    <p class="iseo-prefill-hint" id="iseo_v3_bulk_details_note" style="font-size:12px;color:#888;margin-top:20px;padding-left:20px;">
                                        <?php
                                        printf(
                                            /* translators: %s: link to Settings, Business details */
                                            esc_html__( 'These posts also use your Business details: niche, ideal client, description, what makes you stand out and proof. Edit them in %s.', 'improveseo' ),
                                            '<a href="' . esc_url( admin_url( 'admin.php?page=improveseo_settings' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Settings, Business details', 'improveseo' ) . '</a>'
                                        );
                                        ?>
                                    </p>
                                    <?php endif; ?>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 3 Content -->
                <div class="data_multi">
                    <div class="seo-slide-steps-fours_multi bulk-boxx_multi">
                        <!-- New per-keyword image selection container -->
                        <div id="keyword-image-selection-container" style="display:none; padding: 20px;">
                            <h3 style="margin-bottom: 20px; font-size: 18px; font-weight: 500; color: rgba(80, 87, 94, 0.8);">Select Image Method for Each Keyword
                                <span class="iseo-info-tip" tabindex="0" role="button" aria-label="How do I choose an image for each post?">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                    <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                        <strong>Choose a Cover Image for Each Post</strong>
                                        Each keyword below becomes one post. Pick how its cover image is created:
                                        <span class="iseo-tip-item"><b>Generate Image Using AI</b> (selected by default): we create a cover image from the post title. Uses image credits.</span>
                                        <span class="iseo-tip-item"><b>Upload Image</b>: use your own image instead (JPG, PNG, etc., max 5&nbsp;MB).</span>
                                        <span class="iseo-tip-para">Note: a preview of the AI images is not available at this step.</span>
                                    </span>
                                </span>
                            </h3>
                            <div id="keyword-image-list">
                                <!-- Will be populated dynamically when Step 3 loads -->
                            </div>
                        </div>
                        
                        <!-- Keep old radio buttons hidden as fallback (for backwards compatibility) -->
                        <div id="old-image-selection" style="display:none;">
                            <div class="seo-slide-steps-fours bulk-boxx">
                                <div class="radio-container">
                                    <input type="radio" name="aiImage" class="show_hide_content_in_bulk_part_3"
                                        value="AI_image_one" id="AI_image_multi" onclick="multiple_image_div();">
                                    <label for="AI_image_multi">Generate AI Image Based On Title</label>

                                    <input type="radio" name="aiImage" value="Multiple_images"
                                        onclick="SelectexisitingHide();" id="Multiple_images">
                                    <label for="Multiple_images">Upload Your Own Images (Up to 10)</label>
                                </div>
                            </div>
                            <div class="form-group col-md-12" style="margin: 0 0 0 0;">
                                <div id="multiple_image_div" style="display:none;">
                                    <form id="uploadForm">
                                        <div class="improve-seo-upload-box">
                                            <h2 class="frg-drp">Drag & Drop Your File here <br> <span> or </span></h2>
                                            <input type="file" id="images" name="images[]" multiple>
                                            <div
                                                style="width: 100%; display: flex; justify-content: center; align-items: center; flex-direction: column;">
                                                <label style="max-width: max-content;"
                                                    class="styling_post_page_action_buttons2 styling_post_page_action_buttons"
                                                    for="images">Choose a File</label>
                                                <div id="preview"></div>
                                                <div id="response"></div>
                                                <div id="hiddenInputs"></div>
                                                <button style="max-width: max-content; padding: 5px 54px !important; "
                                                    type="button" class="styling_post_page_action_buttons"
                                                    id="uploadBtn">Upload</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <div id="ai-image-generating" class="ai-image-content active text-center ok-aii">
                                <h3> Ok, AI images will be generated based on the post titles. </h3>
                                <p> <strong> Note: </strong> a preview of the images is not available yet at this step. </p>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Step 4 Content -->
                <div class="data_multi">
                    <div class="fourth_ttepss_multi">
                        <div class="category-selection-section">
                            <h2 style="padding-left:20px; margin-bottom: 20px;">Assign Categories
                                <span class="iseo-info-tip" tabindex="0" role="button" aria-label="Why assign a category?">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                    <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                        <strong>Assign a Category</strong>
                                        Choose one or more categories to keep your posts organized on your website. Improve SEO is selected by default &mdash; you can add other categories or create a new one below.
                                        <span class="iseo-tip-para">Note: Your category selection will apply to all posts within this bulk project.</span>
                                    </span>
                                </span>
                            </h2>
                            
                            <!-- Category Selection -->
                            <div class="bulk-category-box">
                                <h3>Select Categories</h3>
                                <div class="bulk-category-list" id="bulk-category-list" style="display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 25px;">
                                    <?php
                                    $args = array(
                                        "hide_empty" => 0,
                                        "type" => "post",
                                        "orderby" => "name",
                                        "order" => "ASC"
                                    );
                                    $cats = get_categories($args);
                                    foreach ($cats as $category) {
                                        $checked = '';
                                        $disabled = '';
                                        
                                        if ($category->slug == "improve-seo") {
                                            $checked = 'checked';
                                            $disabled = 'onclick="return false"';
                                        }
                                        
                                        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $checked/$disabled/$style are fixed literals from the ternaries above; the term id and name are escaped at insertion.
                                        echo '<label class="bulk-category-item">
                                            <input type="checkbox" name="cats[]" value="' . esc_attr($category->term_id) . '" ' . $checked . ' ' . $disabled . '>
                                            <span>' . esc_html($category->name) . '</span>
                                        </label>';
                                        // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
                                    }
                                    ?>
                                </div>
                                
                                <!-- Add New Category -->
                                <div class="add-category-section">
                                    <h3>Create New Category</h3>
                                    <div style="display: flex; gap: 12px; align-items: center;">
                                        <input type="text" id="new_category_name_bulk" placeholder="Enter category name">
                                        <button type="button" id="add_category_bulk_btn">
                                            Add Category
                                        </button>
                                    </div>
                                    <p id="category_add_message_bulk" style="margin-top: 12px; color: #46b450; font-size: 14px;"></p>
                                </div>
                            </div>
                            
                            <p style="padding-left: 20px; color: #666; font-size: 14px; margin-top: 10px;">
                                <strong>Note:</strong> Selected categories will be assigned to all posts in this bulk project. You can select multiple categories.
                            </p>
                        </div>
                        <!-- <div class="fourth_ttepss_outer_multi">
                            <div class="fourth_ttepss-lft_multi">Testimonial:</div>
                            <div class="fourth_ttepss-rgt_multi">
                                <div class="category-box_multi">
                                    <div class="category-list_multi">
                                        <span class="category_multi active_multi">Test 1</span>
                                        <span class="category_multi">Testimonial 1</span>
                                        <span class="category_multi">Testimonial 2</span>
                                        <span class="category_multi">SAT testimonial</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="fourth_ttepss_outer_multi">
                            <div class="fourth_ttepss-lft_multi">Button:</div>
                            <div class="fourth_ttepss-rgt_multi whit-bbg_multi">
                                <div class="category-box_multi">
                                    <div class="category-list_multi">
                                        <span class="category_multi active_multi">Test button</span>
                                        <span class="category_multi">Janaki button</span>
                                        <span class="category_multi">Free trial button</span>
                                        <span class="category_multi">Janaki test</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="fourth_ttepss_outer_multi">
                            <div class="fourth_ttepss-lft_multi">Google map:</div>
                            <div class="fourth_ttepss-rgt_multi whit-bbg_multi">
                                <div class="category-box_multi">
                                    <div class="category-list_multi">
                                        <span class="category_multi active_multi">Google map</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="fourth_ttepss_outer_multi">
                            <div class="fourth_ttepss-lft_multi">Video:</div>
                            <div class="fourth_ttepss-rgt_multi whit-bbg_multi">
                                <div class="category-box_multi">
                                    <div class="category-list_multi">
                                        <span class="category_multi active_multi">Video 1</span>
                                        <span class="category_multi">Video 2</span>
                                        <span class="category_multi">Mr test free trial video</span>
                                        <span class="category_multi">Kaizen- mads</span>
                                    </div>
                                </div>
                            </div>
                        </div> -->
                    </div>
                </div>

                <!-- Step 5 Content -->
                <div class="data_multi">
                    <div class="seo-slide-steps-fours_multi seps-six_multi">
                        <h2 style="padding-left:20px;">Define Save &amp; Publish Preference
                            <span class="iseo-info-tip" tabindex="0" role="button" aria-label="What is this preference for?">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                <span class="iseo-info-tip-bubble iseo-info-tip-bubble--field" role="tooltip">
                                    Choose how all posts within this project should be saved or published.
                                </span>
                            </span>
                        </h2>
                        <div class="radio-container_multi seps-six-col_multi">
                            <div class="schedule_posts_parent">
                                <div class="flex_schedule_radio">
                                    <div class="col_schedule">
                                        <label class="style_schedule_radio">
                                            <input type="radio" name="schedule_posts" value="schedule_all_posts"
                                                id="AI_image">&nbsp;&nbsp;Publish all posts immediately
                                        </label>
                                    </div>
                                    <div class="col_schedule">
                                        <label class="style_schedule_radio">
                                            <input type="radio" name="schedule_posts" value="draft_posts"
                                                id="AI_image">&nbsp;&nbsp;Save all posts in draft mode, so you can review and edit them before publishing
                                        </label>
                                    </div>
                                    <div class="col_schedule">
                                        <label class="style_schedule_radio">
                                            <input type="radio" name="schedule_posts" value="schedule_posts_input_wise"
                                                id="schedule_posts_input_wise">&nbsp;&nbsp;Create a publishing schedule for all posts (if you don’t want to publish them all at once)
                                        </label>
                                    </div>
                                </div>
                                <span id="error_schedule_posts" style="color:red; display:block; padding-left:20px;"></span>
                            </div>
                            <div class="defines-saves_multi">
                                <div class="col-md-12" id="number_of_post_schedule_box"
                                    style="display:none; padding: 0px !important;">
                                    <span>
                                        <Input type="number" name="number_of_post_schedule" id="number_of_post_schedule"
                                            style=" padding: 8px 23px !important;" Placeholder="Number of post">
                                        <select class="schedule_frequency" name="schedule_frequency"
                                            style="padding: 8px 20px !important;">
                                            <option value="per_day" selected>Per Day</option>
                                            <option value="per_week">Per Week</option>
                                        </select></span>
                                    <p id="error_number_of_post_schedule" style="color: red;"></p>
                                </div>
                            </div>
                        </div>

                        <h2 style="padding-left:20px;">Assign Author</h2>
                        <div class="iseo-bw-author">
                            <?php echo $all_auths; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- assembled from fixed literals plus values escaped at insertion; escaping the whole string would print the tags. ?>
                        </div>

                        <?php // Spacing and type for this section: see .iseo-bw-meta-* in assets/css/made_by_me.css. ?>
                        <h2 class="iseo-bw-meta-heading" style="padding-left:20px;">Meta Title &amp; Description</h2>
                        <p class="iseo-bw-meta-note">
                            An SEO optimized meta title and meta description will be generated in the background. A preview is not available at this time, however, you can view it under 'View Details' in the Bulk Post Projects list (post level) once content generation is complete.
                        </p>

                        <!-- <h2 style="padding-left:20px;">Choose or Create Category</h2>
                        <div class="category-box_multi">
                            <div class="cta-check_multi clearfix ">
                                <?php //echo $select_to_send; ?>
                            </div>
                            <div class="add_cat">
                                <form method="post" action="add_category_form" class="form-wrap m-0">
                                    <div class="add-category">
                                        <input type="text" class="form-control" style="padding:20px !important;"
                                            name="cat_name_1" placeholder="Write Your Category" value=""
                                            aria-label="default input example" id="add_category_1">
                                        <input type="button"
                                            class="btn-trans btn btn-outline-primary btn-lg px-5 mx-auto"
                                            onclick="addcategory()" value="Add Category">
                                    </div>
                                </form>
                            </div>
                        </div> -->
                    </div>
                </div>

                <!-- Step 6 Content -->
                <div class="data_multi height-adjusts_multi">
                    <div class="bulk-widths1170_multi">
                        <div class="improve-seo-form-global_multi improve-seo-form-global_multi_step7">
                            <div class="seo-form-field_multi">
                                <label class="data-label_multi " style="padding: 0px 20px !important;"
                                    for="project_name">Project Name</label>
                                <input type="text" style=" padding: 10px 20px !important;" class="form-control"
                                    id="project_name" name="project_name" placeholder="Enter project name">
                                <span style="padding-left:20px; font-size:13px; color:#666;">Auto-filled from your keyword list — you can edit it.</span>
                            </div>
                            <div class="seo-form-field_multi" style="padding-left: 20px;">
                                <p class="font-20_multi" style="color:#0061B6;">
                                    <strong>Next:</strong> Once you click the submit button below, all posts within this
                                    project will be generated in the background. We&rsquo;ll email you at
                                    <strong id="iseo-notif-email">the address registered to your ImproveSEO account</strong>
                                    when they are finished.
                                </p>
                            </div>
                            <script>
                            // Fill the notification email live from the server so it's never a
                            // stale/hardcoded value baked into (possibly cached) page HTML.
                            (function () {
                                function run() {
                                    var el = document.getElementById('iseo-notif-email');
                                    if (!el || typeof jQuery === 'undefined' || typeof ajaxurl === 'undefined') { return; }
                                    jQuery.post(ajaxurl, {
                                        action: 'improveseo_get_notification_email',
                                        nonce: '<?php echo esc_js( wp_create_nonce('improveseo_notif_email_nonce') ); ?>'
                                    }).done(function (resp) {
                                        if (resp && resp.success && resp.data && resp.data.email) {
                                            el.textContent = resp.data.email;
                                        }
                                    });
                                }
                                if (document.readyState === 'loading') {
                                    document.addEventListener('DOMContentLoaded', run);
                                } else {
                                    run();
                                }
                            })();
                            </script>
                            <input type="submit" value="Submit" id="bulk_ai_post_submi_button">
                            <div class="seo-form-field_multi" style="padding-left: 20px;">
                                <p class="font-20_multi"><strong>Note:</strong> Based on your selections, this project
                                    will generate <span id="keywordcounts">0</span> AI posts. Generation runs in the
                                    background and should take up to <span id="keywordtime">a few minutes</span>.</p>
                            </div>
                            <script>
                            // Estimated time = number of posts × an upper-bound of ~3 minutes each,
                            // shown as a human-readable maximum ("X minutes" / "H hours M minutes")
                            // rather than a fractional-hour value like "0.2 hr".
                            window.formatEstimatedTime = function (postCount) {
                                var MAX_MINUTES_PER_POST = 3;
                                var total = Math.max(1, Math.ceil((parseInt(postCount, 10) || 0) * MAX_MINUTES_PER_POST));
                                if (total < 60) {
                                    return total + (total === 1 ? ' minute' : ' minutes');
                                }
                                var hours = Math.floor(total / 60);
                                var mins = total % 60;
                                var out = hours + (hours === 1 ? ' hour' : ' hours');
                                if (mins > 0) { out += ' ' + mins + (mins === 1 ? ' minute' : ' minutes'); }
                                return out;
                            };
                            </script>
                        </div>
                    </div>
                </div>
            </div>
        </form>
        <div class="btn-dev_multi">
            <button id="prevStepButton_multi"><img
                    src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/ep_arrow-left.svg' ); ?>" alt="prev">
                Previous</button>
            <button id="nextStepButton_multi" class="style_next_button_in_popup">Next <img
                    src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/ep_arrow-rights.svg' ); ?>" alt="next"></button>
        </div>

    </div>
</div>

<?php
// Ask before the admin sidebar or toolbar throws an unsaved Bulk project away — it is only
// saved by the wizard's final Submit. The Single wizard's page renders its own copy, which
// guards the whole page, so it is skipped there (one overlay per page).
if ( 'single' !== $ai_modal_type ) {
    \ImproveSEO\View::render( 'posting.leave-wizard-modal', array( 'while_open' => '#exampleModal2', 'wizard_action' => 'create_post_bulk' ) );
}
?>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        let currentStep = 0;

        const nextStepButton = document.getElementById("nextStepButton");
        const prevStepButton = document.getElementById("prevStepButton");
        const close_single_post = document.getElementById("close_single_post");
        const close_generate_ai_popup = document.getElementById("close_generate_ai_popup");
        const close_bulk_post = document.getElementById("close_bulk_post");
        const generate_ai_popup_open = document.getElementById("generate_ai_popup_open");
        const open_single_AI_Post_popup = document.querySelectorAll(".open_single_AI_Post_popup");
        const open_bulk_AI_Post_popup = document.querySelectorAll(".open_bulk_AI_Post_popup");

        // Close Single Post Modal — also copy AI field values to hidden inputs
        if (close_single_post) {
            close_single_post.addEventListener('click', () => {
                if (typeof copyAIFieldsToHiddenInputs === 'function') copyAIFieldsToHiddenInputs();
                document.getElementById("exampleModal1").classList.add("hide_and_show_ai_popup");
            });
        }

        // Close Bulk Post Modal
        if (close_bulk_post) {
            close_bulk_post.addEventListener('click', () => {
                document.getElementById("exampleModal2").classList.add("hide_and_show_ai_popup");
            });
        }

        // Close Generate AI Popup Modal
        if (close_generate_ai_popup) {
            close_generate_ai_popup.addEventListener('click', () => {
                document.getElementById("exampleModal").classList.add("hide_and_show_ai_popup");
            });
        }
        
    var aiModalType = "<?php echo isset($ai_modal_type) ? esc_js($ai_modal_type) : 'default'; ?>";
    console.log("modal type in generate ai popup", aiModalType);
   
        
        // Open Generate AI Popup Modal
        if (generate_ai_popup_open) {
            
            generate_ai_popup_open.addEventListener('click', () => {
                switch (aiModalType) {
                    case 'bulk':
                        document.getElementById("exampleModal2").classList.remove("hide_and_show_ai_popup");
                        break;
                    case 'single':
                        document.getElementById("exampleModal1").classList.remove("hide_and_show_ai_popup");
                        break;
                    default:
                        document.getElementById("exampleModal").classList.remove("hide_and_show_ai_popup");
                        break;
                }
            });
        }

      







        function updateSteps() {
            document.querySelectorAll(".percent").forEach((step, index) => {
                step.classList.remove("completed", "active");
                if (index < currentStep) {
                    step.classList.add("completed");
                } else if (index === currentStep) {
                    step.classList.add("active");
                }
            });
        }



        nextStepButton.addEventListener("click", () => {
            if (currentStep < document.querySelectorAll(".percent").length) {



                prevStepButton.disabled = false;


            }
        });



        prevStepButton.addEventListener("click", () => {
            if (currentStep > 0) {

                nextStepButton.disabled = false;

                if (currentStep === 0) {
                    prevStepButton.disabled = true;
                }
            }
        });

        updateSteps();
        prevStepButton.disabled = true;
    });






    // document.addEventListener("DOMContentLoaded", () => {
    //     // DOM Elements
    //     const data = document.querySelectorAll('.data');
    //     const nextStepButton = document.getElementById("nextStepButton");
    //     const prevStepButton = document.getElementById("prevStepButton");
    //     const approve_content_check_box = document.getElementById('checkbox_need');
    //     const mainTitleArea = document.getElementById('maintitlearea');
    //     const forApproveValidation = document.getElementById('for_approve_content_validation');
    //     const stepInput = document.getElementById('step_value');

    //     // State Management
    //     let currentStep = 0;

    //     // Initialize the form
    //     initForm();

    //     // Core Functions
    //     function initForm() {
    //         updateDataDisplay();
    //         updateSteps();
    //         prevStepButton.disabled = true;
    //         nextStepButton.disabled = false; // Enabled by default

    //         // Special case for step 1 validation
    //         if (currentStep === 0) {
    //             nextStepButton.disabled = false;
    //         }
    //     }

    //     function updateDataDisplay() {
    //         data.forEach((item, index) => {
    //             item.classList.remove('dataJS');
    //             if (index === currentStep) item.classList.add('dataJS');
    //         });
    //     }

    //     function updateSteps() {
    //         document.querySelectorAll(".percent").forEach((step, index) => {
    //             step.classList.remove("completed", "active");
    //             if (index < currentStep) step.classList.add("completed");
    //             else if (index === currentStep) step.classList.add("active");
    //         });
    //     }

    //     function validateCheckbox(showError = false) {
    //         if (approve_content_check_box.checked) {
    //             resetValidationUI();
    //             return true;
    //         } else {
    //             if (showError) showValidationError();
    //             return false;
    //         }
    //     }

    //     function resetValidationUI() {
    //         mainTitleArea.style.border = '1px solid #D2D2D2';
    //         forApproveValidation.style.display = 'none';
    //     }

    //     function showValidationError() {
    //         mainTitleArea.style.border = '2px solid red';
    //         forApproveValidation.style.display = "block";
    //     }

    //     function updateButtonText() {
    //         const stepValue = parseInt(stepInput.value, 10);
    //         let buttonText = 'Next';

    //         if (stepValue === 3) {
    //             buttonText = 'Generate AI Post';
    //         } else if (stepValue === 4) {
    //             buttonText = 'Approve Content';
    //             nextStepButton.disabled = false;
    //             jQuery("#generateapivalue").trigger("click");
    //         } else if (stepValue === 5) {
    //             buttonText = 'Submit';
    //             nextStepButton.disabled = false;
    //         } else if (stepValue === 6) {
    //             saveFinalData();
    //             nextStepButton.disabled = true;
    //         }

    //         nextStepButton.innerHTML = `${buttonText} <img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/ep_arrow-rights.svg' ); ?>" alt="arrow-right">`;
    //     }

    //     // Event Handlers
    //     approve_content_check_box.addEventListener('change', () => {
    //         if (currentStep === 0) {
    //             validateCheckbox(true);
    //             nextStepButton.disabled = !approve_content_check_box.checked;
    //         }
    //     });

    //     nextStepButton.addEventListener("click", () => {
    //         if (currentStep === 0 && !validateCheckbox(true)) {
    //             return;
    //         }

    //         if (currentStep >= data.length) return;

    //         // Step-specific validation

    //         // Progress to next step
    //         currentStep++;
    //         updateDataDisplay();
    //         updateSteps();

    //         // Update step tracking
    //         const stepValue = parseInt(stepInput.value, 10);
    //         if (!isNaN(stepValue)) {
    //             stepInput.value = stepValue + 1;
    //             updateButtonText();
    //         }

    //         // Enable previous button
    //         prevStepButton.disabled = false;
    //     });

    //     prevStepButton.addEventListener("click", () => {
    //         if (currentStep <= 0) return;

    //         // Go back to previous step
    //         currentStep--;
    //         updateDataDisplay();
    //         updateSteps();
    //         resetValidationUI();

    //         // Update step tracking
    //         const stepValue = parseInt(stepInput.value, 10);
    //         if (!isNaN(stepValue)) {
    //             stepInput.value = stepValue - 1;
    //             updateButtonText();
    //         }

    //         // Update button states
    //         nextStepButton.disabled = false;
    //         prevStepButton.disabled = (currentStep === 0);
    //     });
    // });






    // document.addEventListener("DOMContentLoaded", () => {
    //     // DOM Elements
    //     const data = document.querySelectorAll('.data');
    //     const nextStepButton = document.getElementById("nextStepButton");
    //     const prevStepButton = document.getElementById("prevStepButton");
    //     const approve_content_check_box = document.getElementById('checkbox_need');
    //     const mainTitleArea = document.getElementById('maintitlearea');
    //     const forApproveValidation = document.getElementById('for_approve_content_validation');
    //     const stepInput = document.getElementById('step_value');
    //     const seedSelect = document.getElementById("seed_select");

    //     // State Management
    //     let currentStep = 0;

    //     // Initialize the form
    //     initForm();

    //     // Core Functions
    //     function initForm() {
    //         updateDataDisplay();
    //         updateSteps();
    //         prevStepButton.disabled = true;
    //         updateNextButtonState();
    //     }

    //     function updateNextButtonState() {
    //         if (currentStep === 0) {
    //             if (seedSelect && seedSelect.value === "seed_option1") {
    //                 // Always enable for seed_option1
    //                 nextStepButton.disabled = false;
    //             } else {
    //                 // For other options, check checkbox state
    //                 nextStepButton.disabled = !approve_content_check_box.checked;
    //                 // Show validation error if needed
    //                 if (!approve_content_check_box.checked) {
    //                     showValidationError();
    //                 } else {
    //                     resetValidationUI();
    //                 }
    //             }
    //         } else {
    //             // For steps other than 0, always enable
    //             nextStepButton.disabled = false;
    //         }
    //     }

    //     function updateDataDisplay() {
    //         data.forEach((item, index) => {
    //             item.classList.remove('dataJS');
    //             if (index === currentStep) item.classList.add('dataJS');
    //         });
    //     }

    //     function updateSteps() {
    //         document.querySelectorAll(".percent").forEach((step, index) => {
    //             step.classList.remove("completed", "active");
    //             if (index < currentStep) step.classList.add("completed");
    //             else if (index === currentStep) step.classList.add("active");
    //         });
    //     }

    //     function validateCheckbox(showError = false) {
    //         if (seedSelect && seedSelect.value === "seed_option1") {
    //             return true;
    //         }

    //         if (approve_content_check_box.checked) {
    //             resetValidationUI();
    //             return true;
    //         } else {
    //             if (showError) showValidationError();
    //             return false;
    //         }
    //     }

    //     function resetValidationUI() {
    //         mainTitleArea.style.border = '1px solid #D2D2D2';
    //         forApproveValidation.style.display = 'none';
    //     }

    //     function showValidationError() {
    //         mainTitleArea.style.border = '2px solid red';
    //         forApproveValidation.style.display = "block";
    //     }

    //     function updateButtonText() {
    //         const stepValue = parseInt(stepInput.value, 10);
    //         let buttonText = 'Next';

    //         if (stepValue === 3) {
    //             buttonText = 'Generate AI Post';
    //         } else if (stepValue === 4) {
    //             buttonText = 'Approve Content';
    //             nextStepButton.disabled = false;
    //             jQuery("#generateapivalue").trigger("click");
    //         } else if (stepValue === 5) {
    //             buttonText = 'Submit';
    //             nextStepButton.disabled = false;
    //         } else if (stepValue === 6) {
    //             saveFinalData();
    //             nextStepButton.disabled = true;
    //         }

    //         nextStepButton.innerHTML = `${buttonText} <img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/ep_arrow-rights.svg' ); ?>" alt="arrow-right">`;
    //     }

    //     // Event Handlers
    //     approve_content_check_box.addEventListener('change', () => {
    //         if (currentStep === 0) {
    //             updateNextButtonState();
    //         }
    //     });

    //     // Add seed select change handler
    //     if (seedSelect) {
    //         seedSelect.addEventListener("change", function () {
    //             if (currentStep === 0) {
    //                 if (this.value !== "seed_option1" && !approve_content_check_box.checked) {
    //                     showValidationError();
    //                 } else {
    //                     resetValidationUI();
    //                 }
    //                 updateNextButtonState();
    //             }
    //         });
    //     }

    //     nextStepButton.addEventListener("click", () => {
    //         if (currentStep === 0 && !validateCheckbox(true)) {
    //             return;
    //         }

    //         if (currentStep >= data.length) return;

    //         currentStep++;
    //         updateDataDisplay();
    //         updateSteps();

    //         const stepValue = parseInt(stepInput.value, 10);
    //         if (!isNaN(stepValue)) {
    //             stepInput.value = stepValue + 1;
    //             updateButtonText();
    //         }

    //         prevStepButton.disabled = false;
    //         updateNextButtonState();
    //     });

    //     prevStepButton.addEventListener("click", () => {
    //         if (currentStep <= 0) return;

    //         currentStep--;
    //         updateDataDisplay();
    //         updateSteps();
    //         resetValidationUI();

    //         const stepValue = parseInt(stepInput.value, 10);
    //         if (!isNaN(stepValue)) {
    //             stepInput.value = stepValue - 1;
    //             updateButtonText();
    //         }

    //         prevStepButton.disabled = (currentStep === 0);
    //         updateNextButtonState();
    //     });
    // });



    document.addEventListener("DOMContentLoaded", () => {
        // DOM Elements
        const data = document.querySelectorAll('.data');
        const nextStepButton = document.getElementById("nextStepButton");
        const prevStepButton = document.getElementById("prevStepButton");
        const approve_content_check_box = document.getElementById('checkbox_need');
        const mainTitleArea = document.getElementById('maintitlearea');
        const forApproveValidation = document.getElementById('for_approve_content_validation');
        const stepInput = document.getElementById('step_value');
        const seedSelect = document.getElementById("seed_select");

        // State Management
        let currentStep = 0;
        let hasInteracted = false; // Track if user has interacted with the form

        // Initialize the form
        initForm();

        // Core Functions
        function initForm() {
            updateDataDisplay();
            updateSteps();
            syncPrevButton();
            resetValidationUI(); // Start with no validation errors
            updateNextButtonState();
        }

        // Step 1 has nowhere to go back to, so Previous isn't shown there at all rather
        // than sitting on screen greyed out. visibility, not display: .btn-dev spreads its
        // two children to either edge (space-between), so the slot is kept and Next stays
        // on the right exactly where it is on every other step. A visibility:hidden button
        // also can't be clicked or tabbed to.
        function syncPrevButton() {
            var onFirst = (currentStep === 0);
            prevStepButton.disabled = onFirst;
            prevStepButton.style.visibility = onFirst ? 'hidden' : '';
        }

        function updateNextButtonState() {
            if (currentStep === 0) {
                if (seedSelect && seedSelect.value === "seed_option1") {
                    // Always enable for seed_option1
                    nextStepButton.disabled = false;
                } else {
                    // For other options that require AI title approval, keep the button
                    // enabled but do NOT surface the approval message here — that would fire
                    // prematurely on title-type selection. The message is only shown when the
                    // user actually clicks Next without approving (see nextStepButton handler).
                    resetValidationUI();
                }
            } else {
                // For steps other than 0, always enable
                nextStepButton.disabled = false;
            }
        }

        function updateDataDisplay() {
            data.forEach((item, index) => {
                item.classList.remove('dataJS');
                if (index === currentStep) item.classList.add('dataJS');
            });
        }

        function updateSteps() {
            document.querySelectorAll(".percent").forEach((step, index) => {
                step.classList.remove("completed", "active");
                if (index < currentStep) step.classList.add("completed");
                else if (index === currentStep) step.classList.add("active");
            });
        }

        function validateCheckbox(showError = false) {
            if (seedSelect && seedSelect.value === "seed_option1") {
                return true;
            }

            if (approve_content_check_box.checked) {
                resetValidationUI();
                return true;
            } else {
                if (showError) {
                    hasInteracted = true; // Mark as interacted when validation fails
                    showValidationError();
                }
                return false;
            }
        }

        function resetValidationUI() {
            mainTitleArea.style.border = '1px solid #D2D2D2';
            forApproveValidation.style.display = 'none';
        }

        function showValidationError() {
            mainTitleArea.style.border = '2px solid #FFC107';
            forApproveValidation.style.display = "block";
        }

        function autoPopulateProjectName() {
            var nameInput = document.getElementById('modal_project_name');
            if (!nameInput || nameInput.value.trim()) return;
            var keyword = (document.getElementById('seed_keyword') || {}).value || '';
            var now = new Date();
            var mm = String(now.getMonth() + 1).padStart(2, '0');
            var dd = String(now.getDate()).padStart(2, '0');
            var yyyy = now.getFullYear();
            var rand = Math.floor(100 + Math.random() * 900);
            nameInput.value = (keyword ? keyword + ' ' : '') + mm + '/' + dd + '/' + yyyy + ' #' + rand;
        }

        // Gate on the final ("Submit") step, same shape as the bulk wizard's
        // validateBulkProjectName()/validateBulkKeywordListForSubmit(). Submitting hands
        // #main_form to do_create_post, which requires name/title/content — without this
        // an incomplete project bounces off the server-side validator and the user is
        // redirected to a fresh, empty create screen with everything lost.
        function validateSinglePostBeforeSubmit() {
            var nameInput = document.getElementById('modal_project_name');
            if (!nameInput || !nameInput.value.trim()) {
                showImproveSEONotification(
                    'warning',
                    'Project Name Required',
                    'Please enter a project name for this post before submitting.',
                    null
                );
                nameInput && nameInput.focus();
                return false;
            }

            var generated = document.getElementById('showmydataindivText');
            if (!generated || !generated.value.trim()) {
                showImproveSEONotification(
                    'warning',
                    'Content Not Ready',
                    'Please generate and approve your post content before submitting.',
                    null
                );
                return false;
            }
            // Never publish a generator error as the post: error text, a not-connected marker, or
            // content with no readable text at all.
            var generatedText = generated.value.trim();
            var readable = generatedText.replace(/<[^>]*>/g, ' ').replace(/&nbsp;/g, ' ').trim();
            if (/^(Error:|ISEO_NOT_CONNECTED::)/.test(generatedText) || readable === '' || /^Error:/.test(readable)) {
                showImproveSEONotification(
                    'error',
                    'Content Not Ready',
                    'The generated content is an error message, not an article. Please generate the post again.',
                    null
                );
                return false;
            }

            return true;
        }

        function updateButtonText() {
            const stepValue = parseInt(stepInput.value, 10);
            let buttonText = 'Next';

            if (stepValue === 3) {
                // On the Add Media step this button normally kicks off generation. But if content
                // was already generated (the user navigated back here), advancing to Step 4 won't
                // regenerate — so label it 'Next' to reflect that no generation will happen.
                var generatedArticle = jQuery("#showmydataindiv1").data("articleHtml");
                buttonText = (generatedArticle && jQuery.trim(generatedArticle)) ? 'Next' : 'Generate AI Post';
            } else if (stepValue === 4) {
                buttonText = 'Approve Content';
                nextStepButton.disabled = false;
                // Auto-generate only the first time we land on Step 4. If content already
                // exists (the user navigated back from a later step), preserve it instead
                // of regenerating — same as every other input the wizard keeps. The user
                // can still re-run it via the panel's "Re-Generate AI Post" button.
                var existingAIContent = jQuery("#showmydataindiv1").html();
                if (!existingAIContent || !existingAIContent.trim()) {
                    jQuery("#generateapivalue").trigger("click");
                } else if (typeof recomposePreviewWithCurrentImage === 'function') {
                    // Content is preserved, but the cover image may have changed in Step 3 —
                    // re-composite the preview + saved content with the current image selection.
                    recomposePreviewWithCurrentImage();
                }
            } else if (stepValue === 5) {
                buttonText = 'Next';
                nextStepButton.disabled = false;
            } else if (stepValue === 6) {
                buttonText = 'Submit';
                nextStepButton.disabled = false;
                autoPopulateProjectName();
            } else if (stepValue === 7) {
                saveFinalData();
                nextStepButton.disabled = true;
            }

            iseoUpdateNavTip(stepValue);

            nextStepButton.innerHTML = `${buttonText} <img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/ep_arrow-rights.svg' ); ?>" alt="arrow-right">`;
        }

        /* The nav button is a single element that changes role as the wizard advances, so
           its hint has to change with it — and stay hidden on the steps where the button
           is just "Next" and there is nothing worth saying. */
        function iseoUpdateNavTip(stepValue) {
            var tip = document.getElementById('iseoNavTip');
            if (!tip) return;

            var shown = false;
            tip.querySelectorAll('[data-nav-step]').forEach(function (copy) {
                var matches = parseInt(copy.getAttribute('data-nav-step'), 10) === stepValue;
                copy.style.display = matches ? 'block' : 'none';
                if (matches) shown = true;
            });

            tip.style.display = shown ? 'inline-flex' : 'none';
        }

        // Event Handlers
        approve_content_check_box.addEventListener('change', () => {
            hasInteracted = true; // Mark as interacted when checkbox changes
            if (currentStep === 0) {
                updateNextButtonState();
            }
        });

        // Add seed select change handler
        if (seedSelect) {
            seedSelect.addEventListener("change", function () {
                hasInteracted = true; // Mark as interacted when seed changes
                if (currentStep === 0) {
                    // Changing the title type should never surface the "Approve AI generated
                    // title" message on its own — that's premature. Clear any stale error and
                    // defer the approval gate to the Next click.
                    resetValidationUI();
                    updateNextButtonState();
                }
            });
        }

        // #exampleModal1 (position:fixed, overflow-y:auto — see custom_plugin.css .modal)
        // is the element that actually scrolls, not the window. Switching steps only
        // toggles which .data section is visible; it never resets that scrollTop, so a
        // step reached while the modal was scrolled down (e.g. after seeing a validation
        // error near the bottom of step 1) opens already scrolled past its heading.
        //
        // Reset twice: now, and again once the new step has actually been laid out. The
        // step's sections swap in the same tick, and anything that shifts layout after
        // that (images, the credit estimate, fonts) could otherwise leave the new step
        // sitting partway down instead of at its heading.
        function iseoScrollWizardToTop() {
            var modalEl = document.getElementById('exampleModal1');
            function reset() {
                if (modalEl) { modalEl.scrollTop = 0; }
                try { window.scrollTo(0, 0); } catch (e) {}
            }
            reset();
            if (window.requestAnimationFrame) {
                requestAnimationFrame(function () { requestAnimationFrame(reset); });
            }
        }

        // Helper to advance single post wizard by one step
        function advanceSingleStep() {
            currentStep++;
            updateDataDisplay();
            updateSteps();
            iseoScrollWizardToTop();
            var sv = parseInt(stepInput.value, 10);
            if (!isNaN(sv)) {
                stepInput.value = sv + 1;
                updateButtonText();
            }
            syncPrevButton();
            updateNextButtonState();
        }

        nextStepButton.addEventListener("click", () => {
            // Require a seed keyword before leaving step 1 — nothing downstream works without it.
            if (currentStep === 0) {
                const seedKeywordInput = document.getElementById('seed_keyword');
                const seedKeywordError = document.getElementById('error_seed_keyword');
                if (!seedKeywordInput || !seedKeywordInput.value.trim()) {
                    if (seedKeywordError) seedKeywordError.innerText = 'Please enter a seed keyword.';
                    seedKeywordInput && seedKeywordInput.focus();
                    return;
                }
                if (seedKeywordError) seedKeywordError.innerText = '';
            }

            // Enforce AI title approval: if in AI title generation mode (seed_select not 'seed_option1')
            // and approval checkbox not checked, show popup and move title to editable prompt.
            if (currentStep === 0 && seedSelect && seedSelect.value !== 'seed_option1' && !approve_content_check_box.checked) {
                showValidationError();
                // Shift current AI title into seed keyword prompt (if exists) for user edits
                const seedKeywordInput = document.getElementById('seed_keyword');
                if (seedKeywordInput && mainTitleArea && mainTitleArea.value) {
                    seedKeywordInput.value = mainTitleArea.value;
                }
                showImproveSEONotification(
                    'warning',
                    'Approve AI Title',
                    'Please approve or edit the AI generated title before continuing.',
                    null
                );
                mainTitleArea && mainTitleArea.focus();
                return;
            }

            if (currentStep === 0 && !validateCheckbox(true)) {
                showValidationError();
                return;
            }

            // Single Post: Check CONTENT credits at step 0
            if (currentStep === 0) {
                var savedHTML = nextStepButton.innerHTML;
                nextStepButton.disabled = true;
                nextStepButton.textContent = 'Validating...';
                checkSingleContentCredits()
                    .then(function() {
                        // Content v3: Approve title runs the title check, research and the planner
                        // (assets/js/content-v3-wizard.js). Without v3 this resolves at once.
                        return (typeof window.iseoV3BeforeAdvance === 'function') ? window.iseoV3BeforeAdvance() : true;
                    })
                    .then(function(ok) {
                        nextStepButton.disabled = false;
                        nextStepButton.innerHTML = savedHTML;
                        if (ok === false) { return; }
                        advanceSingleStep();
                    })
                    .catch(function() {
                        nextStepButton.disabled = false;
                        nextStepButton.innerHTML = savedHTML;
                    });
                return;
            }

            // Normalize + validate the Call to Action URL when leaving Step 2 (index 1) —
            // same gate as the bulk wizard: a bare domain gets https:// prepended and
            // written back; an invalid URL shows an inline error and keeps the wizard here.
            if (currentStep === 1 && !normalizeAndValidateCtaUrl('#cta_url', '#error_cta_url')) {
                return;
            }

            // Content v3 (Task 1, 23 Nov 2026): Next from step 2 offers to save what changed on step 2
            // (the save prompt); "Approve Content" (step 4 → 5) writes the meta from the approved
            // article. Both are no-ops without v3 (assets/js/content-v3-wizard.js).
            var iseoV3Hook = currentStep === 1 ? window.iseoV3BeforeLeaveStep2 : (currentStep === 3 ? window.iseoV3BeforeApproveContent : null);
            if (typeof iseoV3Hook === 'function') {
                var hookHTML = nextStepButton.innerHTML;
                nextStepButton.disabled = true;
                Promise.resolve(iseoV3Hook()).then(function (ok) {
                    nextStepButton.disabled = false;
                    nextStepButton.innerHTML = hookHTML;
                    if (ok !== false) { advanceSingleStep(); }
                }, function () {
                    nextStepButton.disabled = false;
                    nextStepButton.innerHTML = hookHTML;
                });
                return;
            }

            // Final step: this click is "Submit", and advancing runs saveFinalData(),
            // which posts the real create/publish form. Validate first so we never
            // hand a half-filled project to the controller.
            if (currentStep === data.length - 1 && !validateSinglePostBeforeSubmit()) {
                return;
            }

            if (currentStep >= data.length) return;

            // Final step: the project name must not already belong to another project.
            // Checked here, before anything is submitted, so the user can simply edit it
            // in place. (If the check can't be reached the server still refuses to create
            // a duplicate — it suffixes the name instead: improveseo_unique_single_project_name.)
            if (currentStep === data.length - 1) {
                var nameInput = document.getElementById('modal_project_name');
                var nameError = document.getElementById('error_modal_project_name');
                var savedHTML = nextStepButton.innerHTML;
                nextStepButton.disabled = true;
                nextStepButton.textContent = 'Checking name...';
                jQuery.post(ajaxurl, {
                    action: 'improveseo_check_project_name',
                    id:     0,
                    name:   nameInput ? nameInput.value.trim() : '',
                    nonce:  <?php echo wp_json_encode( wp_create_nonce( 'rename_project_nonce' ) ); ?>
                }).always(function (res) {
                    nextStepButton.disabled = false;
                    nextStepButton.innerHTML = savedHTML;
                    if (res && res.success && res.data && res.data.taken) {
                        if (nameError) { nameError.textContent = res.data.message; nameError.style.display = 'block'; }
                        if (nameInput) { nameInput.focus(); nameInput.select(); }
                        return;
                    }
                    if (nameError) { nameError.style.display = 'none'; }
                    advanceSingleStep();
                });
                return;
            }

            advanceSingleStep();
        });

        (function () {
            var nameInput = document.getElementById('modal_project_name');
            var nameError = document.getElementById('error_modal_project_name');
            if (nameInput && nameError) {
                nameInput.addEventListener('input', function () { nameError.style.display = 'none'; });
            }
        })();

        prevStepButton.addEventListener("click", () => {
            if (currentStep <= 0) return;

            currentStep--;
            updateDataDisplay();
            updateSteps();
            iseoScrollWizardToTop();
            resetValidationUI();

            const stepValue = parseInt(stepInput.value, 10);
            if (!isNaN(stepValue)) {
                stepInput.value = stepValue - 1;
                updateButtonText();
            }

            syncPrevButton();
            updateNextButtonState();
        });

        /* Step 4 shortcuts. "Change Image" returns to Add Media, "Review Input" returns to
           the first step. Both walk back by clicking Previous rather than setting the step
           directly, so every side effect of the normal Back path still runs — step label,
           progress bar, scroll, validation reset. Neither costs a credit: returning to
           Step 4 preserves existing content and only re-composites the cover image
           (see updateButtonText), so only the Regenerate button spends one. */
        function iseoGoBackToStep(targetStepValue) {
            var guard = 0;
            while (parseInt(stepInput.value, 10) > targetStepValue && guard++ < 12) {
                prevStepButton.click();
            }
        }

        var iseoChangeImageBtn = document.getElementById('iseoChangeImageBtn');
        if (iseoChangeImageBtn) {
            iseoChangeImageBtn.addEventListener('click', function () {
                iseoGoBackToStep(3);   // Add Media
            });
        }

        var iseoReviewInputBtn = document.getElementById('iseoReviewInputBtn');
        if (iseoReviewInputBtn) {
            iseoReviewInputBtn.addEventListener('click', function () {
                iseoGoBackToStep(1);   // Keyword & Post Title
            });
        }
    });




    document.querySelectorAll('input[name="imageOption"]').forEach((radio) => {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.ai-image-content').forEach(div => div.classList.remove('active'));
            document.getElementById(this.value).classList.add('active');
        });
    });

    // Select option display setup

</script>
<script>
    document.addEventListener("DOMContentLoaded", () => {
        let currentStep = 0;
        const steps = document.querySelectorAll(".percent_multi");
        const dataSections = document.querySelectorAll(".data_multi");
        const prevButton = document.getElementById("prevStepButton_multi");
        const nextButton = document.getElementById("nextStepButton_multi");
        // Content v3: the Target town message goes away as soon as a town is chosen.
        jQuery(document).on('change', '#iseo_v3_bulk_town', function () {
            if (this.value) { jQuery('#error_iseo_v3_bulk_town').text(''); }
        });

        function updateSteps() {
            steps.forEach((step, index) => {
                step.classList.remove("active_multi", "completed_multi");
                if (index < currentStep) {
                    step.classList.add("completed_multi");
                } else if (index === currentStep) {
                    step.classList.add("active_multi");
                }
            });
        }

        function updateDataDisplay() {
            dataSections.forEach((section, index) => {
                section.classList.remove("dataJSmulti_multi");
                if (index === currentStep) {
                    section.classList.add("dataJSmulti_multi");
                }
            });
        }

        function autoPopulateBulkProjectName() {
            var nameInput = document.getElementById('project_name');
            if (!nameInput || nameInput.value.trim()) return;
            var listName = jQuery('#keyword_list_name option:selected').text().trim();
            if (!listName || listName === 'Select a Keyword List') listName = '';
            var now = new Date();
            var mm   = String(now.getMonth() + 1).padStart(2, '0');
            var dd   = String(now.getDate()).padStart(2, '0');
            var yyyy = now.getFullYear();
            var rand = Math.floor(100 + Math.random() * 900);
            nameInput.value = (listName ? listName + ' ' : '') + mm + '/' + dd + '/' + yyyy + ' #' + rand;
        }

        function updateButtonText() {
            prevButton.style.visibility = currentStep === 0 ? 'hidden' : 'visible';

            let buttonText = 'Next';
            const totalSteps = steps.length;

            if (currentStep === totalSteps - 1) { // Last step (step 6)
                buttonText = 'Submit';
                autoPopulateBulkProjectName();
            } else if (currentStep === totalSteps - 2) { // Last step (step 6)
                var text = jQuery('#keyword_list').val();

                // Split the text into lines
                var lines = text.split('\n');

                // Filter out empty lines
                var nonEmptyLines = lines.filter(function (line) {
                    return line.trim().length > 0;
                });

                // Count the non-empty lines
                var keywordCount = nonEmptyLines.length;

                // Update the text in the elements
                jQuery('#keywordcounts').text(keywordCount);
                jQuery('#keywordtime').text(window.formatEstimatedTime(keywordCount));
            }

            nextButton.innerHTML = `${buttonText} <img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/ep_arrow-rights.svg' ); ?>" alt="arrow-right">`;
        }

        // Validate if keyword list has keywords
        function validateKeywordList() {
            var text = jQuery('#keyword_list').val();
            
            if (!text || text.trim().length === 0) {
                return false;
            }
            
            // Split by lines and filter empty ones
            var lines = text.split('\n');
            var nonEmptyLines = lines.filter(function(line) {
                return line.trim().length > 0;
            });
            
            return nonEmptyLines.length > 0;
        }
        
        // Step 6: a publish preference must be chosen before leaving the step.
        // Also enforces the "how many posts" input that belongs to the
        // schedule option, which the old step handler validated but the current
        // Next handler never called.
        function validateSchedulePosts() {
            var $error = jQuery('#error_schedule_posts');
            $error.text('');

            var chosen = jQuery('input[name="schedule_posts"]:checked').val();
            if (!chosen) {
                $error.text('Please choose how your posts should be saved or published.');
                jQuery('.schedule_posts_parent')[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                return false;
            }

            if (chosen === 'schedule_posts_input_wise') {
                var $count = jQuery('#number_of_post_schedule');
                var count = parseInt(($count.val() || '').trim(), 10);
                if (!count || count < 1) {
                    jQuery('#error_number_of_post_schedule')
                        .text('Please enter how many posts to publish per day/week.');
                    $count.focus();
                    return false;
                }
                jQuery('#error_number_of_post_schedule').text('');
            }

            return true;
        }

        // Clear the message as soon as the user makes a choice.
        jQuery(document).on('change', 'input[name="schedule_posts"]', function () {
            jQuery('#error_schedule_posts').text('');
        });

        // Initialize button state manager
        BulkSubmitButton.init(nextButton);

        nextButton.addEventListener("click", () => {
            // Connection guard — block all wizard steps when site is not connected.
            if (typeof iseoRequireConnection === 'function' && !iseoRequireConnection()) {
                return;
            }

            // Validate keyword list and check CONTENT credits on step 0 (first step)
            if (currentStep === 0) {
                var keywordListName = jQuery('#keyword_list_name').val();
                
                // Check if a list is selected
                if (!keywordListName || keywordListName === '' || keywordListName === 'none') {
                    showImproveSEONotification(
                        'warning',
                        'Keyword List Required',
                        'Please select a keyword list or create a new one before proceeding.',
                        null
                    );
                    return;
                }
                
                // Check if selected list has keywords
                if (!validateKeywordList()) {
                    showImproveSEONotification(
                        'warning',
                        'Empty Keyword List',
                        'The selected keyword list is empty. Please add at least one keyword before proceeding.',
                        null
                    );
                    return;
                }
                
                // NEW: Check CONTENT GENERATION credits at step 1
                BulkSubmitButton.setValidating();
                
                const proceedToStep2 = () => {
                    if (currentStep < steps.length - 1) {
                        currentStep++;
                        updateSteps();
                        updateDataDisplay();
                        updateButtonText();
                        prevButton.disabled = false;
                        BulkSubmitButton.reset();
                    }
                };
                
                // Run content credit check
                checkBulkContentCredits()
                    .then((creditData) => {
                        console.log('✅ Content credit check passed:', creditData);
                        proceedToStep2();
                    })
                    .catch((error) => {
                        console.log('❌ Content credit check failed:', error);
                        BulkSubmitButton.setError();
                    });
                
                return; // Don't proceed automatically
            }
            
            // NEW: Check IMAGE credits when moving from Step 3 (index 2) to Step 4 (index 3)
            if (currentStep === 2) {
                // Set button to validating state
                BulkSubmitButton.setValidating();
                
                // Prevent default progression
                const proceedToNextStep = () => {
                    if (currentStep < steps.length - 1) {
                        currentStep++;
                        updateSteps();
                        updateDataDisplay();
                        updateButtonText();
                        prevButton.disabled = false;
                        BulkSubmitButton.reset();
                    }
                };
                
                // Run IMAGE credit check only
                checkBulkImageCredits()
                    .then((creditData) => {
                        // Image credits OK - proceed to next step
                        console.log('✅ Image credit check passed:', creditData);
                        proceedToNextStep();
                    })
                    .catch((error) => {
                        // Image credits insufficient or error - stay on current step
                        console.log('❌ Image credit check failed:', error);
                        BulkSubmitButton.setError();
                        // User already notified via popup
                    });
                
                return; // Don't proceed automatically
            }
            
            // Normalize + validate the Call to Action URL when leaving Step 2 (index 1).
            // Without this, an unschemed URL (e.g. "example.com") that used to sit in a
            // type="url" field silently blocked native form submission, leaving the final
            // "Processing..." button stuck forever.
            if (currentStep === 1) {
                if (!normalizeAndValidateCtaUrl('#cta_url_multi', '#error_cta_url_multi')) {
                    return;
                }
                // Content v3, FD3 parity: a local business chooses the project's Target town (no
                // default). The select only exists under v3 for a local business.
                var $bulkTown = jQuery('#iseo_v3_bulk_town');
                if ($bulkTown.length) {
                    if (!$bulkTown.val()) {
                        jQuery('#error_iseo_v3_bulk_town').text(<?php echo wp_json_encode( __( 'Choose the town these posts are about, or "Not about a specific location".', 'improveseo' ) ); ?>);
                        $bulkTown.trigger('focus');
                        return;
                    }
                    jQuery('#error_iseo_v3_bulk_town').text('');
                }
            }

            // Step 5 (index 4) — Save & Publish Preference is a required choice.
            // None of the three radios is pre-selected, so without this the user
            // could walk past the step and the project was created with an empty
            // schedule_posts. Same inline-error pattern as the CTA URL above.
            if (currentStep === 4) {
                if (!validateSchedulePosts()) {
                    return;
                }
            }

            if (currentStep < steps.length - 1) { // Only go up to step 6
                currentStep++;
                updateSteps();
                updateDataDisplay();
                updateButtonText();
                prevButton.disabled = false;

                // Generate keyword image options when moving to Step 3 (index 2)
                if (currentStep === 2) {
                    generateKeywordImageOptionsForBulk();
                }

            }
            else if (currentStep === steps.length - 1) { // When on last step
                // Validate before submission
                if (!validateBulkProjectName()) {
                    return;
                }
                
                if (!validateBulkKeywordListForSubmit()) {
                    return;
                }
                
                // Set button to processing state
                BulkSubmitButton.setProcessing();
                
                // Trigger bulk submission
                jQuery("#bulk_ai_post_submi_button").trigger("click");
            }
        });

        prevButton.addEventListener("click", () => {
            if (currentStep > 0) {
                currentStep--;
                updateSteps();
                updateDataDisplay();
                updateButtonText();
                
                // Reset button state when going back
                BulkSubmitButton.reset();
                
                if (currentStep === 0) {
                    prevButton.disabled = true;
                }
            }
        });

        // Initialize
        updateSteps();
        updateDataDisplay();
        updateButtonText();
        prevButton.disabled = true;
    });
</script>

<script>
    // Bulk Post: Per-Keyword Image Selection Functions
    function generateKeywordImageOptionsForBulk() {
        const keywordText = jQuery('#keyword_list').val();
        
        if (!keywordText || keywordText.trim() === '') {
            return;
        }
        
        // Split keywords and filter empty lines
        const keywords = keywordText.split('\n').filter(k => k.trim() !== '');
        
        if (keywords.length === 0) {
            return;
        }
        
        const container = jQuery('#keyword-image-list');
        container.empty();
        
        keywords.forEach((keyword, index) => {
            // Escaped: keywords can come from Google Suggest or a pasted list, and this
            // template is inserted as HTML.
            const keywordHtml = jQuery('<div>').text(keyword.trim()).html();

            const html = `
                <div class="keyword-image-row" style="padding: 15px; border: 1px solid #ddd; margin-bottom: 15px; border-radius: 12px; background: #f9f9f9;">
                    <div style="margin-bottom: 10px;">
                        <strong style="font-size: 16px; color: rgba(80, 87, 94, 0.8);">Keyword:</strong>
                        <span style="font-size: 16px; color: rgba(80, 87, 94, 0.8);">${keywordHtml}</span>
                    </div>
                    <div class="image-method-radio" style="margin-bottom: 10px;">
                        <label style="margin-right: 20px; cursor: pointer; display: inline-flex; align-items: center; font-size: 16px; color: rgba(80, 87, 94, 0.8);">
                            <input type="radio" name="image_method_${index}" value="AI_image_one" checked style="margin-right: 5px;">
                            Generate Image Using AI
                        </label>
                        <label style="cursor: pointer; display: inline-flex; align-items: center; font-size: 16px; color: rgba(80, 87, 94, 0.8);">
                            <input type="radio" name="image_method_${index}" value="Multiple_images" style="margin-right: 5px;">
                            Upload Image
                        </label>
                    </div>
                    <div class="upload-section-${index}" style="display: none; padding: 15px; background: #fff; border: 1px solid #e0e0e0; border-radius: 10px; margin-top: 10px;">
                        <input type="file" class="keyword-upload-input" data-index="${index}" accept="image/*" 
                               style="margin-bottom: 10px; padding: 5px;">
                        <div class="preview-${index}" style="margin: 10px 0;"></div>
                        <button type="button" class="btn-remove-image" data-index="${index}" 
                                style="display: none; background: #dc3545; color: #fff; padding: 8px 15px; border: none; border-radius: 3px; cursor: pointer; font-size: 13px;">
                            Remove Image
                        </button>
                        <input type="hidden" name="keyword_image_url_${index}" value="">
                    </div>
                </div>
            `;
            container.append(html);
        });
        
        // Show the container
        jQuery('#keyword-image-selection-container').show();
        jQuery('#old-image-selection').hide();
    }
    
    // Toggle upload section when radio changes
    jQuery(document).on('change', 'input[name^="image_method_"]', function() {
        const index = jQuery(this).attr('name').match(/\d+/)[0];
        const uploadSection = jQuery('.upload-section-' + index);
        
        if (jQuery(this).val() === 'Multiple_images') {
            uploadSection.show();
        } else {
            uploadSection.hide();
            // Clear uploaded image data when switching back to AI
            jQuery('input[name="keyword_image_url_' + index + '"]').val('');
            jQuery('.preview-' + index).empty();
            jQuery('.btn-remove-image[data-index="' + index + '"]').hide();
            jQuery('.keyword-upload-input[data-index="' + index + '"]').val('');
        }
    });
    
    // Handle file upload for each keyword
    jQuery(document).on('change', '.keyword-upload-input', function() {
        const index = jQuery(this).data('index');
        const file = this.files[0];
        
        if (!file) return;
        
        // Validate file type
        if (!file.type.match('image.*')) {
            iseoModal.warning({ title: '<?php echo esc_js( __( 'Invalid image file', 'improveseo' ) ); ?>', message: 'Please select a valid image file.' });
            jQuery(this).val('');
            return;
        }
        
        // Validate file size (max 5MB)
        if (file.size > 5 * 1024 * 1024) {
            iseoModal.warning({ title: '<?php echo esc_js( __( 'Image too large', 'improveseo' ) ); ?>', message: 'Image size should not exceed 5MB.' });
            jQuery(this).val('');
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'upload_keyword_image');
        formData.append('nonce', '<?php echo esc_js( wp_create_nonce( 'improveseo_ajax' ) ); ?>');
        formData.append('image', file);
        
        // Show loading indicator
        jQuery('.preview-' + index).html('<p style="color: #0073aa;">Uploading...</p>');
        
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    // Store URL in hidden input
                    jQuery('input[name="keyword_image_url_' + index + '"]').val(response.data.image_url);
                    
                    // Show preview
                    jQuery('.preview-' + index).html(
                        '<img src="' + response.data.image_url + '" style="max-width: 200px; max-height: 150px; border-radius: 3px; border: 1px solid #ddd;">'
                    );
                    
                    // Show remove button
                    jQuery('.btn-remove-image[data-index="' + index + '"]').show();
                } else {
                    jQuery('.preview-' + index).html('<p style="color: #dc3545;">Upload failed. Please try again.</p>');
                    setTimeout(() => {
                        jQuery('.preview-' + index).empty();
                    }, 3000);
                }
            },
            error: function() {
                jQuery('.preview-' + index).html('<p style="color: #dc3545;">Upload failed. Please try again.</p>');
                setTimeout(() => {
                    jQuery('.preview-' + index).empty();
                }, 3000);
            }
        });
    });
    
    // Handle remove image
    jQuery(document).on('click', '.btn-remove-image', function() {
        const index = jQuery(this).data('index');
        jQuery('input[name="keyword_image_url_' + index + '"]').val('');
        jQuery('.preview-' + index).empty();
        jQuery('.keyword-upload-input[data-index="' + index + '"]').val('');
        jQuery(this).hide();
    });
    
    /* ── ISEO credit estimate ───────────────────────────────────────────────────
       Live cost preview under the Article Size dropdown in both wizards.

       Display only, and deliberately powerless: the server prices every action and
       its atomic reservation at generation time is the real gate. Two rules follow
       from that, and both matter more than showing something:

         1. No cached price table -> render NOTHING. A confident wrong number here is
            worse than an empty box, because the user plans against it and is then
            charged something else.
         2. A size string the table does not recognise falls back to "medium", which
            is what the server's variantFromWords() does. Failing closed to the SAME
            variant on both sides is what keeps the preview and the charge in
            agreement; failing closed differently would be a quiet mispricing.

       The price table and balance are fetched ONCE per wizard session, on modal open,
       and every dropdown change recomputes locally — a round trip per change would
       put a cold-starting server between the user and a dropdown. The Step 1 credit
       check returns the same two fields, so its response refreshes the cache free.
    ───────────────────────────────────────────────────────────────────────────── */
    var iseoCreditEstimate = (function () {
        var balance   = null;   // pooled ISEO credits; null until a fetch succeeds
        var requested = false;  // one fetch attempt per wizard session, success or not

        // Mirror of the server's variantFromWords(). These three literals are the wire
        // format carried by the <option value>s, not display text.
        function variantFromWords(words) {
            switch (String(words == null ? '' : words).trim()) {
                case '600 to 1200 words':  return 'small';
                case '2400 to 3600 words': return 'large';
                case '1200 to 2400 words': return 'medium';
            }
            return 'medium';
        }

        // Per-post price for the selected size, or null when there is no price to
        // quote — which is the signal to draw nothing at all (rule 1 above).
        function unitPrice(words) {
            var pricing = window.iseoCreditPricing;
            if (!pricing || !pricing.content) return null;
            var amount = pricing.content[variantFromWords(words)];
            return (typeof amount === 'number' && amount > 0) ? amount : null;
        }

        // Price of one AI cover image, or null when there is no price to quote — same
        // fail-closed shape as unitPrice(), so an unfetched table draws nothing rather
        // than a wrong number. This is ISEO_COST_IMAGE on the admin server; the cards
        // used to hardcode 1, which was wrong the moment an image stopped costing one
        // credit.
        function imagePrice() {
            var pricing = window.iseoCreditPricing;
            if (!pricing) return null;
            var amount = pricing.image;
            return (typeof amount === 'number' && amount > 0) ? amount : null;
        }

        // Price of REgenerating a cover, or null when unknown.
        //
        // The server charges this only when it can prove the slot has been generated before, which
        // it does from its own user_generations history keyed on the target_key the wizard sends.
        // The client never claims it, so this is display only — but with #iseo_target_key now on
        // the form the two agree: the second press of Generate really is billed at this price.
        function imageRegenPrice() {
            var pricing = window.iseoCreditPricing;
            if (!pricing) return null;
            var amount = pricing.image_regen;
            return (typeof amount === 'number' && amount > 0) ? amount : null;
        }

        // "5 image credits" / "1 image credit".
        function imageCreditWords(n) {
            return n + ' image credit' + (n === 1 ? '' : 's');
        }

        // Fill the Add Media cards and the generate hint from the live table. Both the
        // markup fallback and this function avoid stating a figure when the price is
        // unknown: vague beats wrong for a number the user is about to be charged.
        function renderMediaCosts() {
            var price = imagePrice();

            jQuery('[data-iseo-cost="image"]').each(function () {
                var $dot = jQuery(this).find('.iseo-cost-dot');
                jQuery(this)
                    .text(price === null ? 'Uses image credits' : 'Uses ' + imageCreditWords(price))
                    .prepend($dot);
            });

            jQuery('[data-iseo-cost="image-hint"]').each(function () {
                // Only the resting copy is owned here. Once a cover has been generated
                // custom-plugin-script.js swaps this node to the "ready" message and adds
                // .ok; overwriting that on a later refresh would undo the confirmation the
                // user just got.
                if (jQuery(this).hasClass('ok')) return;
                jQuery(this).text(price === null
                    ? 'Costs image credits when you press Generate.'
                    : 'Costs ' + imageCreditWords(price) + ' when you press Generate.');
            });
        }

        // Same non-empty-line count the rest of the bulk wizard uses.
        function keywordCount() {
            var text = jQuery('#keyword_list').val();
            if (!text) return 0;
            return text.split('\n').filter(function (line) {
                return line.trim().length > 0;
            }).length;
        }

        function num(n) { return '<b>' + String(n) + '</b>'; }

        // Trailing " · balance · remaining after", or the shortfall. Returns '' when the
        // balance is unknown, so a failed fetch degrades to just the price rather than
        // to a subtraction from nothing.
        function balanceTail(cost) {
            if (balance === null) return '';
            var tail = ' &middot; Your balance: ' + num(balance);
            if (cost > balance) {
                return tail + ' &middot; Short by ' + num(cost - balance) + ' &mdash; top up to generate.';
            }
            return tail + ' &middot; Remaining after: ' + num(balance - cost);
        }

        function paint($el, html, isShort) {
            $el.toggleClass('is-warning', !!isShort).html(html);
        }

        function renderSingle() {
            var $el = jQuery('#iseo_credit_estimate_single');
            if (!$el.length) return;

            var unit = unitPrice(jQuery('#post_size').val());
            if (unit === null) { $el.removeClass('is-warning').empty(); return; }

            paint($el,
                'This article will use ' + num(unit) + ' ISEO credits' + balanceTail(unit),
                balance !== null && unit > balance);
        }

        function renderBulk() {
            var $el = jQuery('#iseo_credit_estimate_bulk');
            if (!$el.length) return;

            var unit = unitPrice(jQuery('#post_size_bulk').val());
            if (unit === null) { $el.removeClass('is-warning').empty(); return; }

            var count = keywordCount();

            // No keyword list yet means no project total exists. Quoting the per-post
            // price is honest; subtracting ONE post from the balance would advertise a
            // "remaining after" for a one-post run nobody asked for.
            if (count < 1) {
                paint($el,
                    'Each post will use ' + num(unit) + ' ISEO credits'
                        + (balance === null ? '' : ' &middot; Your balance: ' + num(balance))
                        + ' &middot; Add keywords to see the project total',
                    false);
                return;
            }

            var cost = count * unit;
            paint($el,
                count + ' post' + (count === 1 ? '' : 's') + ' &times; ' + unit + ' credits = '
                    + num(cost) + ' ISEO credits' + balanceTail(cost),
                balance !== null && cost > balance);
        }

        function render() { renderSingle(); renderBulk(); renderMediaCosts(); }

        // Both fields come back on every check_bulk_credits response, so the Step 1 gate
        // keeps the preview current without a second call.
        function cacheFrom(data) {
            if (!data) return;
            if (data.pricing) { window.iseoCreditPricing = data.pricing; }
            if (typeof data.credits_total === 'number') {
                balance = data.credits_total;
            } else if (data.content_check && typeof data.content_check.available === 'number') {
                balance = data.content_check.available;   // response shape before credits_total
            }
            render();
        }

        // One attempt per wizard session. A failure is deliberately not retried: the
        // preview is a convenience, and retrying would re-hit a cold server on every
        // modal open to produce a box that stays empty either way.
        function ensureFetched() {
            if (requested) { render(); return; }
            requested = true;

            var apiKey   = '<?php echo esc_js(get_option("improveseo_api_key")); ?>';
            var siteCode = '<?php echo esc_js(get_option("improveseo_site_code")); ?>';
            if (!apiKey || !siteCode) { return; }   // not connected — nothing to quote

            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'check_bulk_credits',
                    api_key: apiKey,
                    site_code: siteCode,
                    keyword_count: 0,   // pricing + balance only; nothing is being gated here
                    ai_image_count: 0,
                    article_size: jQuery('#post_size').val() || '',
                    nonce: '<?php echo esc_js( wp_create_nonce("check_credits_nonce") ); ?>'
                },
                success: function (response) {
                    if (response && response.success) { cacheFrom(response.data); }
                }
                // No error branch, on purpose: rule 1. Nothing cached, nothing drawn.
            });
        }

        jQuery(function () {
            jQuery(document).on('change', '#post_size, #post_size_bulk', render);

            // The bulk total moves with the keyword list as well as the size. 'input'
            // catches typing and paste — but the list picker and the Google-suggest
            // fetch write the textarea with .val(), which fires no event at all. Hence
            // the ajaxComplete sweep: the writers live in several files this module does
            // not own, and re-rendering one small node is cheaper than hooking each.
            jQuery(document).on('input change', '#keyword_list', renderBulk);
            jQuery(document).ajaxComplete(function () {
                if (jQuery('#iseo_credit_estimate_bulk').is(':visible')) { renderBulk(); }
            });

            jQuery(document).on('shown.bs.modal', '#exampleModal1, #exampleModal2', ensureFetched);
        });

        return { refresh: render, cacheFrom: cacheFrom, unitPrice: unitPrice,
                 variantFromWords: variantFromWords, imagePrice: imagePrice,
                 imageCreditWords: imageCreditWords, renderMediaCosts: renderMediaCosts,
                 imageRegenPrice: imageRegenPrice };
    })();

    // Single Post: Content Credit Check Function
    function checkSingleContentCredits() {
        return new Promise(function(resolve, reject) {
            // Connection guard — show modal if site is not connected.
            if (typeof iseoRequireConnection === 'function' && !iseoRequireConnection()) {
                reject('not_connected');
                return;
            }

            var apiKey = '<?php echo esc_js(get_option("improveseo_api_key")); ?>';
            var siteCode = '<?php echo esc_js(get_option("improveseo_site_code")); ?>';

            if (!apiKey || !siteCode) {
                // Fallback: show the connection guard modal
                if (typeof iseoRequireConnection === 'function') { iseoRequireConnection(); reject('not_connected'); return; }
                showImproveSEONotification('error', 'Configuration Required', 'Please configure your API Key and Site Code in ImproveSEO settings first.', null);
                reject('missing_credentials');
                return;
            }

            if (typeof ImproveSEOLoading !== 'undefined' && ImproveSEOLoading.show) {
                ImproveSEOLoading.show({ title: 'Checking Content Credits...', message: 'Verifying you have enough credits for this post.' });
            }

            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'check_bulk_credits',
                    api_key: apiKey,
                    site_code: siteCode,
                    keyword_count: 1,
                    ai_image_count: 0,
                    // Article Size now lives on this panel, so the gate can be priced on the
                    // size the user actually picked instead of assuming medium.
                    article_size: jQuery('#post_size').val() || '',
                    nonce: '<?php echo esc_js( wp_create_nonce("check_credits_nonce") ); ?>'
                },
                success: function(response) {
                    if (typeof ImproveSEOLoading !== 'undefined' && ImproveSEOLoading.hide) { ImproveSEOLoading.hide(); }
                    if (response.success) {
                        var d = response.data;
                        // Refresh the cost preview from the same response that gates the step.
                        if (typeof iseoCreditEstimate !== 'undefined') { iseoCreditEstimate.cacheFrom(d); }
                        if (d.content_check && !d.content_check.sufficient) {
                            // Read the amount off the response rather than recomputing it. This
                            // said a flat "required: 1" for a post the server charges 6/10/14 for,
                            // which is how a user could be told they were one credit short of a
                            // fourteen-credit article.
                            var needed = (d.content_check && d.content_check.needed != null)
                                ? d.content_check.needed : '';
                            showImproveSEONotification('warning', 'Not Enough Content Credits', 'ISEO credits required: ' + needed + '\nCredits available now: ' + d.content_check.available + '\n\nYou don\'t have enough credits to generate this post. Please purchase more to continue.', 'https://account.improveseoplugin.com//pricing');
                            reject('insufficient_content_credits');
                            return;
                        }
                        resolve(d);
                    } else {
                        // A confirmed 401/403 (wrong API Key/Site Code, or a site code that
                        // belongs to a different one of the account's websites) gets the same
                        // connect-guard modal every other generation surface shows.
                        var failStatus = response.data && response.data.status;
                        if ((failStatus === 401 || failStatus === 403) && typeof window.iseoShowConnectionGuard === 'function') {
                            window.iseoShowConnectionGuard();
                        } else {
                            showImproveSEONotification('error', 'Credit Check Failed', (response.data && (response.data.message || response.data.error)) ? (response.data.message || response.data.error) : 'Unable to verify credits. Please try again.', null);
                        }
                        reject('check_failed');
                    }
                },
                error: function() {
                    if (typeof ImproveSEOLoading !== 'undefined' && ImproveSEOLoading.hide) { ImproveSEOLoading.hide(); }
                    showImproveSEONotification('error', 'Connection Error', 'Unable to verify credits. Please check your connection and try again.', null);
                    reject('ajax_error');
                }
            });
        });
    }

    // Bulk Post: Content Credit Check Function (Step 1)
    function checkBulkContentCredits() {
        return new Promise((resolve, reject) => {
            // Connection guard — show modal if site is not connected.
            if (typeof iseoRequireConnection === 'function' && !iseoRequireConnection()) {
                reject('not_connected');
                return;
            }

            // Get API credentials
            const apiKey = '<?php echo esc_js(get_option("improveseo_api_key")); ?>';
            const siteCode = '<?php echo esc_js(get_option("improveseo_site_code")); ?>';
            
            if (!apiKey || !siteCode) {
                // Fallback: show the connection guard modal
                if (typeof iseoRequireConnection === 'function') { iseoRequireConnection(); reject('not_connected'); return; }
                showImproveSEONotification(
                    'error',
                    'Configuration Required',
                    'Please configure your API Key and Site Code in ImproveSEO settings first.',
                    null
                );
                reject('missing_credentials');
                return;
            }
            
            // Get keyword list and count
            const keywordText = jQuery('#keyword_list').val();
            const keywords = keywordText.split('\n').filter(k => k.trim() !== '');
            const keywordCount = keywords.length;
            
            // Show loading
            if (typeof ImproveSEOLoading !== 'undefined' && ImproveSEOLoading.show) {
                ImproveSEOLoading.show({
                    title: 'Checking Content Credits...',
                    message: 'Verifying you have enough credits for ' + keywordCount + ' posts.'
                });
            }
            
            // Make AJAX call to check credits
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'check_bulk_credits',
                    api_key: apiKey,
                    site_code: siteCode,
                    keyword_count: keywordCount,
                    ai_image_count: 0, // Not checking images at step 1
                    // Article Size now lives on this panel, so the gate is priced on the size
                    // the user picked. Without it a Large run was checked at the medium price
                    // and passed a gate it could not afford.
                    article_size: jQuery('#post_size_bulk').val() || '',
                    nonce: '<?php echo esc_js( wp_create_nonce("check_credits_nonce") ); ?>'
                },
                success: function(response) {
                    if (typeof ImproveSEOLoading !== 'undefined' && ImproveSEOLoading.hide) {
                        ImproveSEOLoading.hide();
                    }
                    
                    if (response.success) {
                        const data = response.data;
                        
                        // Check 1: Plan restriction — Bulk Post is Optimize / Scale only. The live
                        // verdict also covers a missing or stale snapshot at page load. tier picks
                        // the Subscribe (free / trial) or Upgrade (Grow) wording.
                        if (data.plan_check && !data.plan_check.allowed) {
                            iseoBulkUpgradeModal(data.plan_check.tier);
                            reject('plan_restriction');
                            return;
                        }
                        
                        // Cache the server's price list for the Article Size cost preview.
                        // Display only — the server prices and charges; see iseoCreditEstimate.
                        if (typeof iseoCreditEstimate !== 'undefined') {
                            iseoCreditEstimate.cacheFrom(data);
                        } else if (data.pricing) {
                            window.iseoCreditPricing = data.pricing;
                        }

                        // Both dialogs below report CREDITS, read off the response. They used to
                        // report keywordCount — the number of POSTS — as though a post cost one
                        // credit, so a 40-post run costing 400 credits was announced as "required:
                        // 40" and its "remaining after" was 360 credits too high. The unit price is
                        // the server's, echoed back, so these numbers are the ones the check was
                        // actually made against.
                        const creditsNeeded = (data.content_check && data.content_check.needed != null)
                            ? data.content_check.needed : null;
                        const unitPrice = (data.content_unit != null) ? data.content_unit : null;

                        // Cache the server's price list for the regenerate dialog's cost line.
                        // Display only — the server prices and charges; see iseoRegenCostNote().
                        if (data.pricing) { window.iseoCreditPricing = data.pricing; }

                        // "5622" -> "5,622", same formatter as the dashboard's credit figures.
                        const fmt = (n) => Number(n).toLocaleString();
                        const plural = (n, word) => fmt(n) + ' ' + word + (Number(n) === 1 ? '' : 's');

                        // Check 2: Content credits insufficient
                        if (data.content_check && !data.content_check.sufficient) {
                            const available = data.content_check.available;
                            const shortBy = creditsNeeded - available;
                            // How many keywords (one post each) the balance DOES cover, at the
                            // selected size. The old copy told the user to cut the list to
                            // `available` posts, which was the credit balance mislabelled as a
                            // post count. When it covers none, cutting the list can't help, so
                            // only purchasing is offered.
                            const affordable = unitPrice
                                ? Math.floor(available / unitPrice)
                                : 0;
                            const msg =
                                'This project requires ' + plural(creditsNeeded, 'credit') +
                                ' based on your selections, but you only have ' + plural(available, 'credit') +
                                ' available. You are ' + plural(shortBy, 'credit') + ' short.\n\n' +
                                (affordable > 0
                                    ? 'Reduce your keyword list to ' + plural(affordable, 'keyword') + ' or purchase more credits to continue.'
                                    : 'Purchase more credits to continue.');

                            showImproveSEONotification(
                                'warning',
                                'Not Enough Content Credits',
                                msg,
                                'https://account.improveseoplugin.com//pricing'
                            );
                            reject('insufficient_content_credits');
                            return;
                        }

                        // Content credits are sufficient — confirm before advancing.
                        // Only Continue moves the wizard on. Cancel, ×, Esc and a click outside
                        // all reject, so the user stays on this step (BulkSubmitButton.setError()
                        // restores the button). This used to be a one-button notice whose every
                        // way of closing — outside click included — counted as a confirmation.
                        iseoModal.confirm({
                            icon: 'file-text',
                            title: '<?php echo esc_js( __( 'Confirm content generation', 'improveseo' ) ); ?>',
                            message: '<?php echo esc_js( __( 'This project will use the credits below, based on your selections.', 'improveseo' ) ); ?>',
                            details: [
                                { label: '<?php echo esc_js( __( 'Posts', 'improveseo' ) ); ?>', value: fmt(keywordCount) },
                                { label: '<?php echo esc_js( __( 'Credits required', 'improveseo' ) ); ?>', value: fmt(creditsNeeded) },
                                { label: '<?php echo esc_js( __( 'Credits available', 'improveseo' ) ); ?>', value: fmt(data.content_check.available) },
                                { label: '<?php echo esc_js( __( 'Remaining after generation', 'improveseo' ) ); ?>', value: fmt(data.content_check.available - creditsNeeded), tone: 'primary' }
                            ],
                            primary: { label: '<?php echo esc_js( __( 'Continue', 'improveseo' ) ); ?>' }
                        }).then(function (confirmed) {
                            if (confirmed) {
                                resolve(data);
                            } else {
                                reject('cancelled');
                            }
                        });
                        
                    } else {
                        // A confirmed 401/403 (wrong API Key/Site Code, or a site code that
                        // belongs to a different one of the account's websites) gets the same
                        // connect-guard modal every other generation surface shows.
                        var bulkFailStatus = response.data && response.data.status;
                        if ((bulkFailStatus === 401 || bulkFailStatus === 403) && typeof window.iseoShowConnectionGuard === 'function') {
                            window.iseoShowConnectionGuard();
                        } else {
                            showImproveSEONotification(
                                'error',
                                'Credit Check Failed',
                                response.data && (response.data.message || response.data.error) ? (response.data.message || response.data.error) : 'Unable to verify credits. Please try again.',
                                null
                            );
                        }
                        reject('check_failed');
                    }
                },
                error: function(xhr, status, error) {
                    if (typeof ImproveSEOLoading !== 'undefined' && ImproveSEOLoading.hide) {
                        ImproveSEOLoading.hide();
                    }

                    showImproveSEONotification(
                        'error',
                        'Connection Error',
                        'Unable to verify credits. Please check your connection and try again.',
                        null
                    );
                    reject('ajax_error');
                }
            });
        });
    }
    
    // Bulk Post: Image Credit Check Function (Step 3)
    function checkBulkImageCredits() {
        return new Promise((resolve, reject) => {
            // Connection guard — show modal if site is not connected.
            if (typeof iseoRequireConnection === 'function' && !iseoRequireConnection()) {
                reject('not_connected');
                return;
            }

            // Get API credentials
            const apiKey = '<?php echo esc_js(get_option("improveseo_api_key")); ?>';
            const siteCode = '<?php echo esc_js(get_option("improveseo_site_code")); ?>';
            
            if (!apiKey || !siteCode) {
                // Fallback: show the connection guard modal
                if (typeof iseoRequireConnection === 'function') { iseoRequireConnection(); reject('not_connected'); return; }
                showImproveSEONotification(
                    'error',
                    'Configuration Required',
                    'Please configure your API Key and Site Code in ImproveSEO settings first.',
                    null
                );
                reject('missing_credentials');
                return;
            }
            
            // Get keyword list and count
            const keywordText = jQuery('#keyword_list').val();
            const keywords = keywordText.split('\n').filter(k => k.trim() !== '');
            const keywordCount = keywords.length;
            
            // Count how many keywords selected AI image generation
            let aiImageCount = 0;
            keywords.forEach((keyword, index) => {
                const imageMethod = jQuery('input[name="image_method_' + index + '"]:checked').val();
                if (imageMethod === 'AI_image_one') {
                    aiImageCount++;
                }
            });

            // Nothing to price: every keyword uses "Upload Image". Content credits were
            // already checked at step 1, so there is no reason to call the server or to
            // flash a "Checking Image Credits... 0 AI images" loader.
            if (aiImageCount === 0) {
                resolve({ skipped: true });
                return;
            }

            // Show loading
            if (typeof ImproveSEOLoading !== 'undefined' && ImproveSEOLoading.show) {
                ImproveSEOLoading.show({
                    title: 'Checking Image Credits...',
                    message: 'Verifying you have enough credits for ' + aiImageCount + ' AI images.'
                });
            }
            
            // Make AJAX call to check credits
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'check_bulk_credits',
                    api_key: apiKey,
                    site_code: siteCode,
                    keyword_count: keywordCount,
                    ai_image_count: aiImageCount,
                    nonce: '<?php echo esc_js( wp_create_nonce("check_credits_nonce") ); ?>'
                },
                success: function(response) {
                    if (typeof ImproveSEOLoading !== 'undefined' && ImproveSEOLoading.hide) {
                        ImproveSEOLoading.hide();
                    }
                    
                    if (response.success) {
                        const data = response.data;
                        
                        // Only check image credits at this step (content already checked at step 1)
                        // Check: Image credits insufficient
                        if (data.image_check && !data.image_check.sufficient) {
                            // needed/available/shortage are all CREDITS. They used to be a count of
                            // images, on the assumption that an image costs one credit.
                            const needed = data.image_check.needed;
                            const available = data.image_check.available;
                            const shortage = needed - available;

                            // The advice has to be in IMAGES, not credits — "switch 10 keywords" for
                            // a 10-credit shortfall would be wrong by the unit price. Ceil because a
                            // partly-covered image still has to be switched. Falls back to the old
                            // one-for-one wording only if the server published no unit price.
                            const imageUnit = (typeof data.image_unit === 'number' && data.image_unit > 0)
                                ? data.image_unit : 1;
                            const switchCount = Math.ceil(shortage / imageUnit);

                            const msg =
                                'Image credits required: ' + needed + '\n' +
                                'Credits available now: ' + available + '\n' +
                                'Short by: ' + shortage + '\n\n' +
                                'Switch ' + switchCount + ' keyword(s) to "Upload Image", or purchase more credits to continue.';

                            showImproveSEONotification(
                                'warning',
                                'Not Enough Image Credits',
                                msg,
                                'https://account.improveseoplugin.com//pricing'
                            );
                            reject('insufficient_image_credits');
                            return;
                        }

                        // Image credits are sufficient.
                        console.log('✅ Image credit check passed:', data);
                        if (aiImageCount > 0) {
                            // Confirm before advancing — only Continue gates the step change.
                            // Cancel, ×, Esc and an outside click reject and keep the user here;
                            // the old one-button notice resolved on any close.
                            //
                            // aiImageCount is a COUNT of images. It used to be reported as the
                            // credit cost and subtracted from the credit balance, so at
                            // ISEO_COST_IMAGE=5 a one-image run said "required: 1" and
                            // overstated what was left by 4. image_check.needed is the priced
                            // figure the gate itself used.
                            iseoModal.confirm({
                                icon: 'image',
                                title: '<?php echo esc_js( __( 'Confirm AI image generation', 'improveseo' ) ); ?>',
                                details: [
                                    { label: '<?php echo esc_js( __( 'Images', 'improveseo' ) ); ?>', value: aiImageCount },
                                    { label: '<?php echo esc_js( __( 'Credits per image', 'improveseo' ) ); ?>', value: data.image_unit || 1 },
                                    { label: '<?php echo esc_js( __( 'Credits required', 'improveseo' ) ); ?>', value: data.image_check.needed },
                                    { label: '<?php echo esc_js( __( 'Credits available', 'improveseo' ) ); ?>', value: data.image_check.available },
                                    { label: '<?php echo esc_js( __( 'Remaining after generation', 'improveseo' ) ); ?>', value: data.image_check.available - data.image_check.needed, tone: 'primary' }
                                ],
                                primary: { label: '<?php echo esc_js( __( 'Continue', 'improveseo' ) ); ?>' }
                            }).then(function (confirmed) {
                                if (confirmed) {
                                    resolve(data);
                                } else {
                                    reject('cancelled');
                                }
                            });
                        } else {
                            resolve(data);
                        }
                    } else {
                        // A confirmed 401/403 (wrong API Key/Site Code, or a site code that
                        // belongs to a different one of the account's websites) gets the same
                        // connect-guard modal every other generation surface shows.
                        var imgFailStatus = response.data && response.data.status;
                        if ((imgFailStatus === 401 || imgFailStatus === 403) && typeof window.iseoShowConnectionGuard === 'function') {
                            window.iseoShowConnectionGuard();
                        } else {
                            showImproveSEONotification(
                                'error',
                                'Credit Check Failed',
                                (response.data && response.data.error) || 'Unable to verify credits. Please try again.',
                                null
                            );
                        }
                        reject('check_failed');
                    }
                },
                error: function(xhr, status, error) {
                    if (typeof ImproveSEOLoading !== 'undefined' && ImproveSEOLoading.hide) {
                        ImproveSEOLoading.hide();
                    }
                    showImproveSEONotification(
                        'error',
                        'Connection Error',
                        'Unable to connect to ImproveSEO server. Please check your internet connection and settings.',
                        null
                    );
                    reject('connection_error');
                }
            });
        });
    }
    
    // Bulk Post: Button State Management
    const BulkSubmitButton = {
        button: null,
        originalHTML: '',
        
        init: function(buttonElement) {
            this.button = buttonElement;
            if (this.button) {
                this.originalHTML = this.button.innerHTML;
            }
        },
        
        setValidating: function() {
            if (!this.button) return;
            this.button.disabled = true;
            this.button.innerHTML = 'Validating... <img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/ep_arrow-rights.svg' ); ?>" alt="arrow-right">';
        },
        
        setProcessing: function() {
            if (!this.button) return;
            this.button.disabled = true;
            this.button.innerHTML = 'Processing... <img src="<?php echo esc_url( WT_URL . '/assets/images/latest-images/ep_arrow-rights.svg' ); ?>" alt="arrow-right">';
        },
        
        setError: function() {
            if (!this.button) return;
            this.button.disabled = false;
            this.button.innerHTML = this.originalHTML;
        },
        
        setSuccess: function() {
            if (!this.button) return;
            this.button.disabled = true;
            this.button.innerHTML = 'Completed! ✓';
        },
        
        reset: function() {
            if (!this.button) return;
            this.button.disabled = false;
            this.button.innerHTML = this.originalHTML;
        }
    };
    
    // Bulk Post: Validation Functions
    function validateBulkProjectName() {
        const projectName = jQuery('#project_name').val();
        
        if (!projectName || projectName.trim() === '') {
            showImproveSEONotification(
                'warning',
                'Project Name Required',
                'Please enter a project name for this bulk task before submitting.',
                null
            );
            return false;
        }
        
        return true;
    }
    
    function validateBulkKeywordListForSubmit() {
        const keywordListName = jQuery('#keyword_list_name').val();
        const keywordList = jQuery('#keyword_list').val();
        
        if (!keywordListName || keywordListName === '' || keywordListName === 'none') {
            showImproveSEONotification(
                'warning',
                'Keyword List Required',
                'Please select a keyword list before submitting.',
                null
            );
            return false;
        }
        
        if (!keywordList || keywordList.trim() === '') {
            showImproveSEONotification(
                'warning',
                'Empty Keyword List',
                'The selected keyword list is empty. Please select a list with keywords.',
                null
            );
            return false;
        }
        
        const keywords = keywordList.split('\n').filter(k => k.trim() !== '');
        if (keywords.length === 0) {
            showImproveSEONotification(
                'warning',
                'No Valid Keywords',
                'Please ensure your keyword list contains at least one valid keyword.',
                null
            );
            return false;
        }

        return true;
    }

    // Normalize a Call-to-Action URL in place and validate it.
    // - Empty is allowed (the field is optional) → returns true.
    // - A bare host like "example.com/contact" is upgraded to "https://example.com/contact".
    // - If it still doesn't look like a valid URL, shows an inline error and returns false
    //   so the wizard stays put instead of the submit button hanging on "Processing...".
    window.normalizeAndValidateCtaUrl = function (inputSelector, errorSelector) {
        var $input = jQuery(inputSelector);
        var $error = jQuery(errorSelector);
        if (!$input.length) { return true; }
        if ($error.length) { $error.text(''); }

        var raw = (($input.val() || '') + '').trim();
        if (raw === '') { $input.val(''); return true; } // optional

        // Add a scheme when the user typed a bare domain.
        var normalized = raw;
        if (!/^https?:\/\//i.test(normalized)) {
            normalized = normalized.replace(/^\/+/, '');
            normalized = 'https://' + normalized;
        }

        var valid = false;
        try {
            var u = new URL(normalized);
            // Require a dotted host (or localhost) so "https://foo" is rejected.
            valid = (u.protocol === 'http:' || u.protocol === 'https:') &&
                    (/\./.test(u.hostname) || u.hostname === 'localhost');
        } catch (e) {
            valid = false;
        }

        if (!valid) {
            var msg = 'Please enter a valid URL (e.g. https://example.com/contact).';
            if ($error.length) {
                $error.text(msg);
            } else {
                showImproveSEONotification('warning', 'Invalid Call to Action URL', msg, null);
            }
            return false;
        }

        $input.val(normalized); // write the normalized value back so the server stores it clean
        return true;
    };
</script>

<script>
    document.querySelectorAll('.style_imgae_gereater_radio input[type="radio"]').forEach(input => {
        input.addEventListener('change', function () {
            // Remove active class from all labels
            document.querySelectorAll('.style_imgae_gereater_radio').forEach(label => {
                label.classList.remove('active');
            });

            // Add active class to the parent label of the checked input
            if (this.checked) {
                this.closest('.style_imgae_gereater_radio').classList.add('active');
            }
        });
    });

</script>
<script>
    document.querySelectorAll('.style_imgae_gereater_radio input[type="radio"]').forEach(input => {
        input.addEventListener('change', function () {
            // Remove active class from all labels
            document.querySelectorAll('.style_imgae_gereater_radio').forEach(label => {
                label.classList.remove('active');
            });

            // Add active class to the parent label of the checked input
            if (this.checked) {
                this.closest('.style_imgae_gereater_radio').classList.add('active');
            }
        });
    });

</script>
<script>
    document.querySelectorAll('.style_schedule_radio input[type="radio"]').forEach(input => {
        input.addEventListener('change', function () {
            // Remove active class from all labels
            document.querySelectorAll('.style_schedule_radio').forEach(label => {
                label.classList.remove('active');
            });

            // Add active class to the parent label of the checked input
            if (this.checked) {
                this.closest('.style_schedule_radio').classList.add('active');
            }
        });
    });
</script>
<script>
    // Select all radio buttons with the name "assigning_authors"
    document.querySelectorAll('input[name="assigning_authors"]').forEach(input => {
        input.addEventListener('change', function () {
            // Remove schdule_active class from all labels
            document.querySelectorAll('.seo-form-field_multi label').forEach(label => {
                label.classList.remove('schdule_active');
            });

            // Add schdule_active class to the parent label of the checked input
            if (this.checked) {
                this.closest('label').classList.add('schdule_active');
            }
        });
    });
</script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        document.getElementById("checkbox_need").addEventListener("change", function () {
            const label = document.querySelector(".step_one_approve_button");
            const labelText = label.querySelector(".label-text");
            const icon = label.querySelector(".icon");
            const titleArea = document.getElementById('maintitlearea');

            if (this.checked) {
                // Validate that the AI generated title is not empty before allowing approve
                if (!titleArea || titleArea.value.trim() === "") {
                    showImproveSEONotification(
                        'warning',
                        'Empty Title',
                        'AI generated title cannot be empty. Please generate a title first.',
                        null
                    );
                    this.checked = false;
                    // Reset label state
                    label.classList.remove("approve_active");
                    labelText.textContent = 'Approve';
                    icon.style.display = 'none';
                    // Highlight the textarea and focus it
                    if (titleArea) {
                        titleArea.style.border = '2px solid red';
                        titleArea.focus();
                    }
                    return;
                } else {
                    // Clear any prior error styling if present
                    titleArea.style.border = '1px solid #D2D2D2';
                }

                label.classList.add("approve_active");
                labelText.textContent = 'Approved';
                icon.style.display = 'block'; // Show the icon
            } else {
                label.classList.remove("approve_active");
                labelText.textContent = 'Approve';
                icon.style.display = 'none'; // Hide the icon
            }
        });
    });

    document.addEventListener("DOMContentLoaded", function () {
        const radioButtons = document.querySelectorAll('.show_hide_content_in_bulk_part_3');
        const aiImageElement = document.querySelector('#ai-image-generating');

        radioButtons.forEach(radio => {
            radio.addEventListener('change', function () {
                if (this.checked) {
                    aiImageElement.style.visibility = "visible";
                } else {
                    aiImageElement.style.visibility = "hidden";
                }
            });
        });
    });
    
    // Bulk Category Management
    jQuery(document).ready(function($) {
        // Handle category selection styling
        $('.bulk-category-item input[type="checkbox"]').on('change', function() {
            const label = $(this).closest('.bulk-category-item');
            if ($(this).is(':checked')) {
                label.css({
                    'background': '#1C7293',
                    'color': 'white',
                    'border': '2px solid #1C7293'
                });
            } else {
                label.css({
                    'background': 'white',
                    'color': '#333',
                    'border': '2px solid #1C7293'
                });
            }
        });
        
        // Initialize checked categories styling
        $('.bulk-category-item input[type="checkbox"]:checked').each(function() {
            $(this).closest('.bulk-category-item').css({
                'background': '#1C7293',
                'color': 'white',
                'border': '2px solid #1C7293'
            });
        });
        
        // Add new category
        $('#add_category_bulk_btn').on('click', function() {
            const categoryName = $('#new_category_name_bulk').val().trim();
            const messageEl = $('#category_add_message_bulk');
            
            if (!categoryName) {
                messageEl.text('Please enter a category name').css('color', '#dc3232');
                return;
            }
            
            // Send AJAX request to create category
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'create_bulk_category',
                    cat_name: categoryName,
                    nonce: '<?php echo esc_js( wp_create_nonce("create_category_nonce") ); ?>'
                },
                beforeSend: function() {
                    $('#add_category_bulk_btn').prop('disabled', true).text('Adding...');
                },
                success: function(response) {
                    if (response.success) {
                        // Add new category to the list - using CSS class like pre-existing categories
                        const newCategoryHtml = '<label class="bulk-category-item" style="background: #1C7293; color: white;">' +
                            '<input type="checkbox" name="cats[]" value="' + response.data.term_id + '" checked>' +
                            '<span>' + response.data.name + '</span>' +
                        '</label>';
                        
                        $('#bulk-category-list').append(newCategoryHtml);
                        
                        // Re-bind event handler for new checkbox
                        $('#bulk-category-list .bulk-category-item:last input[type="checkbox"]').on('change', function() {
                            const label = $(this).closest('.bulk-category-item');
                            if ($(this).is(':checked')) {
                                label.css({
                                    'background': '#1C7293',
                                    'color': 'white'
                                });
                            } else {
                                label.css({
                                    'background': 'white',
                                    'color': '#333'
                                });
                            }
                        });
                        
                        $('#new_category_name_bulk').val('');
                        messageEl.text('Category added successfully!').css('color', '#46b450');
                        
                        setTimeout(function() {
                            messageEl.text('');
                        }, 3000);
                    } else {
                        messageEl.text(response.data || 'Error creating category').css('color', '#dc3232');
                    }
                },
                error: function() {
                    messageEl.text('Error creating category. Please try again.').css('color', '#dc3232');
                },
                complete: function() {
                    $('#add_category_bulk_btn').prop('disabled', false).text('Add Category');
                }
            });
        });
        
        // Allow Enter key to add category
        $('#new_category_name_bulk').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                $('#add_category_bulk_btn').click();
            }
        });

        // ── Single post modal — category checkbox styling ──
        $(document).on('change', '#single-modal-category-list input[type="checkbox"]', function() {
            var label = $(this).closest('.bulk-category-item');
            if ($(this).is(':checked')) {
                label.css({ background: '#1C7293', color: 'white', borderColor: '#1C7293' });
            } else {
                label.css({ background: '', color: '', borderColor: '' });
            }
        });

        // ── Single post modal — create new category ──
        $('#add_category_single_btn').on('click', function() {
            var categoryName = $('#new_category_name_single').val().trim();
            var messageEl    = $('#category_add_message_single');
            if (!categoryName) {
                messageEl.text('Please enter a category name').css('color', '#dc3232');
                return;
            }
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'create_bulk_category',
                    cat_name: categoryName,
                    nonce: '<?php echo esc_js( wp_create_nonce("create_category_nonce") ); ?>'
                },
                beforeSend: function() {
                    $('#add_category_single_btn').prop('disabled', true).text('Adding...');
                },
                success: function(response) {
                    if (response.success) {
                        var newHtml = '<label class="bulk-category-item" style="background:#1C7293;color:white;">' +
                            '<input type="checkbox" name="modal_single_cats[]" value="' + response.data.term_id + '" checked ' +
                            'data-new-cat="1" data-cat-name="' + $('<div>').text(response.data.name).html() + '">' +
                            '<span>' + $('<div>').text(response.data.name).html() + '</span>' +
                        '</label>';
                        $('#single-modal-category-list').append(newHtml);

                        // Also add it to the project form's Categories sidebar as a real,
                        // checked checkbox — the sidebar is rendered from get_categories() at
                        // page load, so a category created afterwards would otherwise be missing
                        // there and not carried over to the saved project. This makes a new
                        // category behave exactly like a pre-existing one.
                        try {
                            var firstSidebarCat = document.querySelector('#main_form input[name="cats[]"]');
                            var sidebarContainer = firstSidebarCat ? firstSidebarCat.closest('.inside') : null;
                            if (sidebarContainer &&
                                !sidebarContainer.querySelector('input[name="cats[]"][value="' + response.data.term_id + '"]')) {
                                var safeName = $('<div>').text(response.data.name).html();
                                $(sidebarContainer).append(
                                    "<div class='input-group cta-check m-0'><span>" +
                                    "<input checked id='" + response.data.term_id + "' type='checkbox' value='" +
                                    response.data.term_id + "' name='cats[]'>" +
                                    "<label for='" + response.data.term_id + "'>" + safeName + "</label></span></div>"
                                );
                            }
                        } catch (e) { /* sidebar not present on this page — modal selection still applies */ }

                        $('#new_category_name_single').val('');
                        messageEl.text('Category added!').css('color', '#46b450');
                        setTimeout(function() { messageEl.text(''); }, 3000);
                    } else {
                        messageEl.text(response.data || 'Error creating category').css('color', '#dc3232');
                    }
                },
                error: function() {
                    messageEl.text('Error creating category. Please try again.').css('color', '#dc3232');
                },
                complete: function() {
                    $('#add_category_single_btn').prop('disabled', false).text('Add Category');
                }
            });
        });

        $('#new_category_name_single').on('keypress', function(e) {
            if (e.which === 13) { e.preventDefault(); $('#add_category_single_btn').click(); }
        });
    });
</script>
<script>

    jQuery(document).ready(function () {
        jQuery('#keyword_list_name').on('change', function () {
            var selectedOption = jQuery(this).val();
            
            // Back on the "Select a Keyword List" placeholder: there is no list to load, and
            // asking the server for list_id '' only produced a "Load Failed" error.
            if (!selectedOption) {
                jQuery('#keyword_list_container').hide();
                jQuery('#keyword_list').val('').trigger('input');
                jQuery('#keywordcounts').text('0');
                return;
            }

            if (selectedOption == 'create_new_project' || selectedOption == 'none') {
                jQuery('#keyword_list_container').hide();
                jQuery('#create_keyword_container').toggle(selectedOption == 'create_new_project');
                return;
            }
            
            // Show container immediately
            jQuery('#keyword_list_container').show();
            jQuery('#create_keyword_container').hide();
            
            // Try to load from cached PHP data first
            var allKeywords = <?php echo json_encode($all_keywords); ?>;
            
            if (allKeywords[selectedOption]) {
                // Data exists in cache - use it immediately
                var keywordCount = allKeywords[selectedOption].split('\n').filter(function (k) { return k.trim() !== ''; }).length;

                jQuery('#keywordcounts').text(keywordCount);
                jQuery('#keywordtime').text(window.formatEstimatedTime(keywordCount));
                jQuery('#keyword_list').val(allKeywords[selectedOption]);
                // Search-data line under the keywords (keyword-wizard.js); the per-list
                // metrics map is cached in the page next to the keywords.
                var allMetrics = <?php echo wp_json_encode( isset( $all_metrics ) && is_array( $all_metrics ) ? $all_metrics : new stdClass() ); ?>;
                if (window.iseoKeywordWizard && typeof window.iseoKeywordWizard.bulkSummary === 'function') {
                    window.iseoKeywordWizard.bulkSummary(allKeywords[selectedOption], allMetrics[selectedOption] || null);
                }
            } else {
                // Data not in cache (newly created list) - fetch from server
                jQuery('#keyword_list').val('Loading keywords...');
                jQuery.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'get_keyword_list_data',
                        nonce: '<?php echo esc_js( wp_create_nonce( 'improveseo_ajax' ) ); ?>',
                        list_id: selectedOption
                    },
                    success: function(response) {
                        if (response.success) {
                            jQuery('#keywordcounts').text(response.data.count);
                            jQuery('#keywordtime').text(window.formatEstimatedTime(response.data.count));
                            jQuery('#keyword_list').val(response.data.keywords);
                            
                            // Cache it for next time
                            allKeywords[selectedOption] = response.data.keywords;
                            if (window.iseoKeywordWizard && typeof window.iseoKeywordWizard.bulkSummary === 'function') {
                                window.iseoKeywordWizard.bulkSummary(response.data.keywords, response.data.metrics || null);
                            }
                        } else {
                            jQuery('#keyword_list').val('');
                            showImproveSEONotification(
                                'error',
                                'Load Failed',
                                'Failed to load keywords. Please try again.',
                                null
                            );
                        }
                    },
                    error: function() {
                        jQuery('#keyword_list').val('');
                        showImproveSEONotification(
                            'error',
                            'Load Failed',
                            'An error occurred while loading keywords.',
                            null
                        );
                    }
                });
            }
        });

        // Arrived from Keyword Lists' "Create Bulk Project From Keyword List" icon: the list is
        // already selected server-side (see $preselected_list_id in modules/GenerateAIpopup.php),
        // but selecting in markup fires no change event. Run the same load a manual pick does,
        // so the keywords, count, time estimate and cost preview are filled in too. An empty
        // value is the placeholder — a plain visit — and is left alone.
        if (jQuery('#keyword_list_name').val()) {
            jQuery('#keyword_list_name').trigger('change');
        }
    });

</script>
<?php // ImproveSEONotification, showImproveSEONotification and ImproveSEOLoading are defined by
      // assets/js/iseo-popups.js (enqueued on every admin screen) as wrappers over iseoModal. ?>
<script>
  document.addEventListener("DOMContentLoaded", function () {
    const seedInput = document.getElementById("seed_keyword");
    const seedSelect = document.getElementById("seed_select");
    const toneSelect = document.getElementById("cotnt_type");
    const reloadBtn = document.getElementById("reload");
    const approveCheckbox = document.getElementById("checkbox_need");
    const approveLabel = document.querySelector(".step_one_approve_button");

    const controls = [
      { el: seedSelect, type: "select" },
      { el: toneSelect, type: "select" },
      { el: reloadBtn, type: "button" },
    ];

    function hasSeed() {
      return (seedInput?.value || "").trim().length > 0;
    }

    function applyDisabledUI(disabled) {
      const targets = [seedSelect, toneSelect, reloadBtn, approveLabel];
      targets.forEach((t) => {
        if (!t) return;
        if (disabled) {
          t.classList.add("is-disabled");
          t.setAttribute("aria-disabled", "true");
        } else {
          t.classList.remove("is-disabled");
          t.removeAttribute("aria-disabled");
        }
      });
    }

    function guardEvent(e) {
      if (!hasSeed()) {
        e.preventDefault();
        e.stopPropagation();
        // Show styled notification instead of alert
        ImproveSEONotification.warning(
          'Please enter a seed keyword before selecting title type or tone of voice.',
          'Seed Keyword Required'
        );
        seedInput?.focus();
        return true;
      }
      return false;
    }

    // Attach guards
    controls.forEach(({ el, type }) => {
      if (!el) return;
      if (type === "select") {
        el.addEventListener("mousedown", guardEvent, true);
        el.addEventListener("keydown", function (e) {
          // Block opening with keyboard (Space/Arrow) if no seed
          if ([" ", "ArrowDown", "Enter"].includes(e.key)) {
            guardEvent(e);
          }
        }, true);
      } else if (type === "button") {
        el.addEventListener("click", guardEvent, true);
      }
    });

    if (approveLabel) {
      // Guard label click
      approveLabel.addEventListener("click", function (e) {
        if (guardEvent(e)) return;
      }, true);
    }
    if (approveCheckbox) {
      // Guard checkbox change
      approveCheckbox.addEventListener("change", function (e) {
        if (!hasSeed()) {
          e.preventDefault();
          e.stopPropagation();
          // Show styled notification instead of alert
          ImproveSEONotification.warning(
            'Please enter a seed keyword before approving.',
            'Seed Keyword Required'
          );
          this.checked = false;
          seedInput?.focus();
        }
      }, true);
    }

    // Update UI on seed input changes
    seedInput?.addEventListener("input", function () {
      applyDisabledUI(!hasSeed());
    });

    // Initialize state
    applyDisabledUI(!hasSeed());
  });
</script>
<?php
// ── Regenerate: optional custom-instruction dialog ───────────────────────────
// Shown before a regeneration of either the article or the cover image. The user can add a
// free-text steer for that one run, or Skip to regenerate exactly as before.
//
// The instruction is untrusted input. It is NOT sanitised here — client-side stripping would be
// trivially bypassable and would give false assurance; the server sanitises it and, more
// importantly, contains it structurally by placing it in a delimited, subordinate block of the
// user prompt (see services/generation-history.ts). This markup only collects it.
//
// One dialog serves both buttons: iseoRegenerateDialog.open() takes the callback to run once the
// user chooses, so content and image share the identical flow.
?>
<div id="iseo-regen-modal" class="improveseo-regen-modal" aria-hidden="true" role="dialog"
     aria-modal="true" aria-labelledby="iseo-regen-title" style="display:none;">
    <div class="improveseo-regen-backdrop" data-iseo-regen-dismiss></div>
    <div class="improveseo-regen-panel" role="document">
        <h2 class="improveseo-regen-title" id="iseo-regen-title">Regenerate</h2>
        <p class="improveseo-regen-lead" id="iseo-regen-lead">
            Add any instructions for this regeneration, or skip to regenerate with your current settings.
        </p>
        <label class="improveseo-regen-label" for="iseo-regen-instruction">
            Custom instructions <span class="improveseo-regen-optional">(optional)</span>
        </label>
        <textarea id="iseo-regen-instruction" class="improveseo-regen-textarea" rows="5"
                  maxlength="2000"
                  placeholder="For example: focus on pricing for small businesses, keep the tone plainer, and mention our 10-year guarantee."></textarea>
        <div class="improveseo-regen-count"><span id="iseo-regen-count">0</span> / 2000</div>
        <p class="improveseo-regen-note" id="iseo-regen-cost"></p>
        <div class="improveseo-regen-actions">
            <button type="button" class="improveseo-regen-btn improveseo-regen-btn--ghost"
                    id="iseo-regen-cancel">Cancel</button>
            <button type="button" class="improveseo-regen-btn improveseo-regen-btn--ghost"
                    id="iseo-regen-skip">Skip</button>
            <button type="button" class="improveseo-regen-btn improveseo-regen-btn--primary"
                    id="iseo-regen-submit">Regenerate</button>
        </div>
    </div>
</div>

<style>
/* Scoped to .improveseo-regen-* so nothing here can reach WP core admin, Astra or Elementor.
   It has a textarea, so it cannot be one of the shared iseoModal popups — but it uses the same
   look as them (assets/css/iseo-popups.css): navy overlay, white 14px card, Poppins, navy title,
   muted body text, and 40px / 8px-radius buttons — teal primary turning navy on hover, white
   secondary with a navy border. */
.improveseo-regen-modal { position: fixed; inset: 0; z-index: 160000; display: flex;
    align-items: center; justify-content: center; padding: 24px 16px;
    font-family: "Poppins", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
.improveseo-regen-backdrop { position: absolute; inset: 0; background: rgba(11, 19, 43, .5); }
.improveseo-regen-panel { position: relative; width: min(560px, calc(100vw - 32px));
    max-height: calc(100vh - 48px); overflow-y: auto; background: #fff; border: 1px solid #E6EBF2;
    border-radius: 14px; box-shadow: 0 24px 48px rgba(11, 19, 43, .18); padding: 32px 28px 24px;
    box-sizing: border-box; color: #0B132B; }
.improveseo-regen-title { margin: 0 0 8px; padding: 0; font-family: inherit; font-size: 18px;
    font-weight: 600; line-height: 26px; color: #0B132B; text-transform: none; }
.improveseo-regen-lead { margin: 0 0 18px; font-family: inherit; font-size: 14px; line-height: 22px;
    color: #5C6B7A; }
.improveseo-regen-label { display: block; font-family: inherit; font-size: 13px; font-weight: 600;
    color: #0B132B; margin-bottom: 6px; }
.improveseo-regen-optional { font-weight: 400; color: #8A96A3; }
.improveseo-regen-textarea { width: 100%; box-sizing: border-box; border: 1px solid #E6EBF2;
    border-radius: 8px; padding: 10px 12px; font-size: 14px; line-height: 1.6; resize: vertical;
    font-family: inherit; color: #0B132B; }
.improveseo-regen-textarea:focus { outline: none; border-color: #1C7293;
    box-shadow: 0 0 0 1px #1C7293; }
.improveseo-regen-count { text-align: right; font-size: 12px; color: #8A96A3; margin-top: 6px; }
.improveseo-regen-note { margin: 10px 0 0; font-size: 13px; color: #5C6B7A; min-height: 18px; }
.improveseo-regen-actions { display: flex; gap: 8px; justify-content: flex-end; flex-wrap: wrap;
    margin-top: 24px; }
.improveseo-regen-btn { display: inline-flex; align-items: center; justify-content: center;
    flex-shrink: 0; white-space: nowrap; height: 40px; min-height: 40px;
    margin: 0; padding: 0 20px; line-height: 1; box-sizing: border-box; border-radius: 8px;
    font-family: inherit; font-size: 14px; font-weight: 600; cursor: pointer; box-shadow: none;
    border: 1px solid #0B132B; background: #fff; color: #0B132B;
    transition: background-color .15s ease, border-color .15s ease, color .15s ease; }
.improveseo-regen-btn--ghost:hover { background: #F1F4F8; border-color: #0B132B; color: #0B132B; }
.improveseo-regen-btn--primary { background: #1C7293; border-color: #1C7293; color: #fff; }
.improveseo-regen-btn--primary:hover { background: #0B132B; border-color: #0B132B; color: #fff; }
.improveseo-regen-btn:focus { outline: none; }
.improveseo-regen-btn:focus-visible { box-shadow: 0 0 0 2px #fff, 0 0 0 4px #1C7293; }
@media (max-width: 600px) {
    .improveseo-regen-panel { padding: 24px 18px 18px; }
    .improveseo-regen-actions .improveseo-regen-btn { flex: 1 1 auto; }
}
</style>

<script>
/**
 * Regenerate dialog. One instance, reused by the article and image regenerate buttons.
 *
 * open({ title, lead, cost, onConfirm }) — onConfirm(instruction) runs on both Submit and Skip;
 * Skip simply passes an empty string. Cancel closes without regenerating, so a misclick on
 * "Regenerate" never spends a credit.
 */
window.iseoRegenerateDialog = (function () {
    var $modal, $text, $count, $cost, $title, $lead, pending = null, bound = false;

    function els() {
        if (!$modal || !$modal.length) {
            $modal = jQuery('#iseo-regen-modal');
            $text  = jQuery('#iseo-regen-instruction');
            $count = jQuery('#iseo-regen-count');
            $cost  = jQuery('#iseo-regen-cost');
            $title = jQuery('#iseo-regen-title');
            $lead  = jQuery('#iseo-regen-lead');
            bind();
        }
        return $modal;
    }

    /**
     * Handlers are bound DIRECTLY to the dialog, not delegated from document.
     *
     * They used to be document-delegated, which stopped working the moment the isolation guard
     * below was added — the guard deliberately prevents these events reaching document, so a
     * delegated handler would never fire. Binding here keeps both properties: nothing escapes to
     * the page, and the dialog's own controls still work.
     */
    function bind() {
        if (bound || !$modal.length) return;
        bound = true;

        // ── Input isolation ──────────────────────────────────────────────────────────────
        // The reported bug: the textarea could not be typed into.
        //
        // This dialog renders as a top-level sibling of the wizard modal. Bootstrap's modal
        // installs a document-level `focusin` trap (_enforceFocus) that pulls focus back to the
        // modal whenever focus lands on anything the modal does not contain — which is precisely
        // this dialog. The caret is stolen on every keystroke, so nothing can be typed. Bootstrap
        // is not enqueued by this plugin, but the site runs Elementor / Astra / Element Pack, and
        // any of them can load it in wp-admin; jQuery-Modal and Select2 install similar global
        // key handlers.
        //
        // Stopping these events at the dialog root means no document-level listener — from this
        // plugin or any other — ever sees them, so none can steal focus or swallow a keystroke.
        // Scoped to the dialog, so nothing else on the page is affected.
        $modal.on('focusin focusout keydown keypress keyup input mousedown touchstart', function (e) {
            e.stopPropagation();
        });

        // Escape closes. Bound HERE rather than on document, because the guard above stops the
        // event before document would see it.
        $modal.on('keydown', function (e) {
            if (e.key === 'Escape' || e.keyCode === 27) {
                e.preventDefault();
                close();
            }
        });

        $text.on('input', function () { $count.text(String(jQuery(this).val().length)); });
        jQuery('#iseo-regen-submit').on('click', function () { finish(jQuery.trim($text.val() || '')); });
        jQuery('#iseo-regen-skip').on('click', function () { finish(''); });
        jQuery('#iseo-regen-cancel').on('click', function () { close(); });
        $modal.find('[data-iseo-regen-dismiss]').on('click', function () { close(); });

        // Clicking the panel must never reach the backdrop's dismiss handler.
        $modal.find('.improveseo-regen-panel').on('click', function (e) { e.stopPropagation(); });
    }

    function close() {
        els().hide().attr('aria-hidden', 'true');
        pending = null;
    }

    function finish(instruction) {
        var cb = pending;
        close();
        // Cleared on the way out so an instruction can never carry into the NEXT regeneration —
        // the user would have no way of telling it was still attached.
        $text.val('');
        $count.text('0');
        if (typeof cb === 'function') cb(instruction);
    }

    function open(opts) {
        opts = opts || {};
        els();

        // Re-parent to <body> before showing.
        //
        // As rendered, this markup sits wherever the popup template was included, which can be
        // inside a container that is position/transform/overflow-scoped — enough to clip a
        // position:fixed dialog or to put it inside another component's focus scope. Moving it to
        // body puts it in the top-level stacking context and outside every such scope. Done once;
        // after the first open it is already there.
        if ($modal.parent()[0] !== document.body) {
            $modal.appendTo(document.body);
        }

        pending = opts.onConfirm;
        $title.text(opts.title || 'Regenerate');
        $lead.text(opts.lead || 'Add any instructions for this regeneration, or skip to regenerate with your current settings.');
        $cost.text(opts.cost || '');
        $text.val('');
        $count.text('0');
        $modal.show().attr('aria-hidden', 'false');

        // Focus after paint so the caret lands in the textarea rather than the dialog container.
        window.setTimeout(function () { $text.trigger('focus'); }, 0);
    }

    return { open: open, close: close };
})();
</script>

<script>
/* Keep field tooltips inside the wizard panel.
   A field bubble (.iseo-info-tip-bubble--field) opens rightward from its ⓘ icon at a
   fixed 330px. Where an icon lands near the panel's right edge depends on the screen
   width, so on a smaller desktop some bubbles ran past the panel and were clipped by
   the modal (which hides horizontal overflow). Just before one opens, measure it and
   anchor it to its right-hand side instead (the existing --end variant) when the
   leftward-opening default wouldn't fit. Bubbles authored as --end are left alone. */
(function () {
    var MODALS = '#exampleModal1, #exampleModal2';

    function fit(tip) {
        var bubble = tip.querySelector('.iseo-info-tip-bubble--field');
        if (!bubble || bubble.hasAttribute('data-iseo-authored-end')) { return; }
        if (bubble.classList.contains('iseo-info-tip-bubble--end') && !bubble.hasAttribute('data-iseo-auto-end')) {
            bubble.setAttribute('data-iseo-authored-end', '');
            return;
        }

        var panel = tip.closest('.improveseo-bulk-ai, .improveseo-bulk-ai_multi') || tip.closest(MODALS);
        if (!panel) { return; }

        // Measure the default (rightward) placement, then decide.
        bubble.classList.remove('iseo-info-tip-bubble--end');
        var limit = panel.getBoundingClientRect().right - 8;
        var overflows = bubble.getBoundingClientRect().right > limit;

        bubble.classList.toggle('iseo-info-tip-bubble--end', overflows);
        bubble.toggleAttribute('data-iseo-auto-end', overflows);
    }

    function onEnter(e) {
        var tip = e.target && e.target.closest ? e.target.closest('.iseo-info-tip') : null;
        if (tip && tip.closest(MODALS)) { fit(tip); }
    }

    // Capture phase: runs before :hover/:focus reveal the bubble, so it never flashes
    // in the clipped position first.
    document.addEventListener('mouseover', onEnter, true);
    document.addEventListener('focusin', onEnter, true);
})();
</script>
