<?php
/**
 * Plugin Name:       Ready Software Slider
 * Plugin URI:        https://www.linkedin.com/in/tanvir1407/
 * Description:       Showcases "Ready To go Software" with a default card design (Inlined CSS).
 * Version:           4.0.0
 * Author:            MD Tanvir
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}


function rss_register_software_cpt_v4() {
    $labels = array(
        'name'          => _x( 'Software Slides', 'Post type general name', 'rss-slider' ),
        'singular_name' => _x( 'Software Slide', 'Post type singular name', 'rss-slider' ),
        'menu_name'     => _x( 'Software Slider', 'Admin Menu text', 'rss-slider' ),
        'add_new'       => __( 'Add New Slide', 'rss-slider' ),
        'add_new_item'  => __( 'Add New Software Slide', 'rss-slider' ),
        'edit_item'     => __( 'Edit Slide', 'rss-slider' ),
        'all_items'     => __( 'All Slides', 'rss-slider' ),
    );
    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => false,
        'rewrite'            => false,
        'capability_type'    => 'post',
        'has_archive'        => false,
        'hierarchical'       => false,
        'menu_position'      => 20,
        'show_in_rest'       => true,
        'supports'           => array( 'title', 'editor', 'thumbnail' ), 
        'menu_icon'          => 'dashicons-slides',
    );
    register_post_type( 'software_slide', $args );
}
add_action( 'init', 'rss_register_software_cpt_v4' );

function rss_add_button_metabox_v4() {
    add_meta_box( 'rss_button_link', 'Slide Button Settings', 'rss_button_metabox_html_v4', 'software_slide', 'side', 'default' );
}
add_action( 'add_meta_boxes', 'rss_add_button_metabox_v4' );

function rss_button_metabox_html_v4( $post ) {
    wp_nonce_field( 'rss_save_button_data', 'rss_button_nonce' );
    $btn_text = get_post_meta( $post->ID, '_rss_btn_text', true );
    $btn_link = get_post_meta( $post->ID, '_rss_btn_link', true );
    // New: simple comma-separated tags (stored as array in meta)
    $tags      = get_post_meta( $post->ID, '_rss_tags', true );
    if ( is_array( $tags ) ) {
        $tags_val = implode( ', ', array_map( 'sanitize_text_field', $tags ) );
    } else {
        $tags_val = is_string( $tags ) ? $tags : '';
    }
    ?>
    <p><label for="rss_btn_text_field"><strong>Button Text:</strong></label><br>
        <input type="text" id="rss_btn_text_field" name="rss_btn_text" value="<?php echo esc_attr( $btn_text ); ?>" class="widefat">
    </p>
    <p><label for="rss_btn_link_field"><strong>Button Link (URL):</strong></label><br>
        <input type="url" id="rss_btn_link_field" name="rss_btn_link" value="<?php echo esc_attr( $btn_link ); ?>" class="widefat">
    </p>
    <p><label for="rss_tags_field"><strong><?php esc_html_e( 'Tags (comma separated, max 3)', 'rss-slider' ); ?>:</strong></label><br>
        <input type="text" id="rss_tags_field" name="rss_tags" value="<?php echo esc_attr( $tags_val ); ?>" class="widefat" placeholder="SaaS, HR, AI">
        <span class="description"><?php esc_html_e( 'Add up to 3 short tags that appear on the card.', 'rss-slider' ); ?></span>
    </p>
    <?php
}

function rss_save_button_data_v4( $post_id ) {
    if ( ! isset( $_POST['rss_button_nonce'] ) || ! wp_verify_nonce( $_POST['rss_button_nonce'], 'rss_save_button_data' ) ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;
    if ( wp_is_post_autosave( $post_id ) ) return;

    if ( isset( $_POST['rss_btn_text'] ) ) {
        update_post_meta( $post_id, '_rss_btn_text', sanitize_text_field( $_POST['rss_btn_text'] ) );
    }
    if ( isset( $_POST['rss_btn_link'] ) ) {
        update_post_meta( $post_id, '_rss_btn_link', sanitize_url( $_POST['rss_btn_link'] ) );
    }
    // Save tags (limit to 3)
    if ( isset( $_POST['rss_tags'] ) ) {
        $raw  = wp_unslash( $_POST['rss_tags'] );
        $bits = array_filter( array_map( 'trim', explode( ',', (string) $raw ) ) );
        $bits = array_map( 'sanitize_text_field', $bits );
        $bits = array_slice( $bits, 0, 3 );
        update_post_meta( $post_id, '_rss_tags', $bits );
    }
}
add_action( 'save_post_software_slide', 'rss_save_button_data_v4' );


// ৪. JS ফাইল এনকিউ করা (CSS ফাইল এনকিউ বাদ)
function rss_enqueue_scripts_v4() {
    // Splide CSS (CDN)
    wp_enqueue_style( 'splide-css', 'https://cdn.jsdelivr.net/npm/@splidejs/splide@4.1.4/dist/css/splide.min.css' );
    
    // Splide JS (CDN)
    wp_enqueue_script( 'splide-js', 'https://cdn.jsdelivr.net/npm/@splidejs/splide@4.1.4/dist/js/splide.min.js', array(), '4.1.4', true );
    
    // আমাদের কাস্টম JS
    wp_enqueue_script( 'rss-main-js', plugin_dir_url( __FILE__ ) . 'js/rss-main.js', array( 'splide-js' ), '4.0.0', true );
}
add_action( 'wp_enqueue_scripts', 'rss_enqueue_scripts_v4' );


// ***** নতুন ধাপ (V4) *****
// ৫. CSS কোড সরাসরি হেডে (Head) ইনলাইন করা
function rss_inline_slider_styles_v4() {

    ?>
    <style type="text/css" id="rss-inline-styles">
        /* --- স্লাইডার র‍্যাপার এবং অ্যারো --- */
        .rss-slider-wrapper {
          position: relative;
                    padding-top: 0; 
          margin-bottom: 2rem;
          max-width: 100%;
                    /* design variables with sensible fallbacks */
                    --rss-card-bg: var(--wp--preset--color--base, #ffffff);
                    --rss-card-text: var(--wp--preset--color--contrast, #111111);
                    --rss-card-padding: 24px;
                    --rss-card-radius: 12px;
                    --rss-card-height: auto; /* fixed height if set e.g., 220px */
                    --rss-card-border: 1px solid #e5e7eb; /* toggle via color/width */
                    --rss-img-size: 80px; /* square size */
                    --rss-gap: 1.5rem; /* Splide gap mirror */
                    --rss-btn-bg: var(--wp--preset--color--primary, #1a73e8);
                    --rss-arrow-bg: #ffffff !important; /* white background */
                    --rss-arrow-color: #9ca3af !important; /* gray icon color */
                    --rss-arrow-size: 57px !important; /* button size */
                    --rss-arrow-shadow: 0 6px 16px rgba(0,0,0,.08);
        }
                .rss-slider { 
                    position: relative; 
                    padding: calc(var(--rss-arrow-size, 44px) + 12px) 0 12px !important; /* space for arrows above */
                }
                .rss-slider .splide__arrows { 
                    position: absolute !important; 
                    top: 0 !important; 
                    right: 0 !important; 
                    display: flex !important; 
                    gap: 8px !important; 
                    pointer-events: auto !important; 
                    z-index: 10 !important; 
                }
                .rss-slider .splide__arrow {
                    pointer-events: all;
                    position: static !important; /* positioned by the flex container */
                    background: var(--rss-arrow-bg) !important;
                    border: 1px solid rgba(0,0,0,.08) !important;
                    border-radius: 999px;
                    width: var(--rss-arrow-size) !important;
                    height: var(--rss-arrow-size) !important;
                    box-shadow: var(--rss-arrow-shadow) !important;
                    opacity: 1 !important;
                    display: inline-flex !important;
                    align-items: center !important;
                    justify-content: center !important;
                    transition: transform .15s ease, background-color .2s ease, box-shadow .2s ease, opacity .2s ease;
                    color: var(--rss-arrow-color, #9ca3af) !important; /* ensure currentColor is gray */
                }
                .rss-slider .splide__arrow--prev, 
                .rss-slider .splide__arrow--next { left: auto; right: auto; translate(90, 0)}
                .rss-slider .splide__arrow:disabled { opacity: 1; box-shadow: none; display: inline-flex !important; }
                .rss-slider .splide__arrow svg { 
                    width: 18px !important; 
                    height: 18px !important; 
                    color: var(--rss-arrow-color, #9ca3af) !important; 
                    fill: var(--rss-arrow-color, #9ca3af) !important; 
                    stroke: var(--rss-arrow-color, #9ca3af) !important; 
                }
                /* Rotate the NEXT arrow icon 180deg */
                .rss-slider .splide__arrow--next svg { 
                    transform: rotate(180deg) !important; 
                }

        /* --- ডিফল্ট কার্ড ডিজাইন --- */
        .rss-card {
          display: flex;
          align-items: center;
                    background: var(--rss-card-bg);
                    color: var(--rss-card-text);
                    border: var(--rss-card-border);
                    border-radius: var(--rss-card-radius);
                    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
                    padding: var(--rss-card-padding);
                    height: var(--rss-card-height);
          box-sizing: border-box; 
        }
        .rss-card-image-wrapper {
          flex-shrink: 0; 
                    margin-right: 1rem; 
        }
        .rss-card-image-wrapper img {
                    width: var(--rss-img-size);
                    height: var(--rss-img-size);
          object-fit: contain;
          border-radius: 4px;
        }
        .rss-card-content-wrapper {
          flex-grow: 1;
          min-width: 0;
        }
        .rss-card-title {
          font-size: 1.25rem;
          font-weight: 600;
          margin-top: 0;
          margin-bottom: 0.5rem;
        }
        .rss-card-description {
          font-size: 0.9rem;
          color: #555;
          line-height: 1.5;
          margin-bottom: 1rem;
        }
        .rss-card-description p { margin-top: 0; margin-bottom: 0; }
                .rss-card-button {
                    display: inline-block;
                    background-color: var(--rss-btn-bg, var(--wp--preset--color--primary, #1a73e8));
                    color: #ffffff;
                    padding: 10px 16px;
                    border-radius: 6px;
                    text-decoration: none;
                    font-size: 0.9rem;
                    font-weight: 600;
                    transition: filter .2s ease, transform .12s ease;
                }
                .rss-card-button:hover { filter: brightness(0.92); color: #ffffff; transform: translateY(-1px); }

        /* --- tags --- */
        .rss-card-tags { 
            display: flex; 
            flex-wrap: wrap; 
            gap: 8px; 
            margin: 0 0 10px 0; 
            padding: 0; 
            list-style: none; 
        }
        .rss-tag { 
            background: var(--rss-tag-bg, #eef6ff); 
            color: var(--rss-tag-text, #1a73e8); 
            border: 1px solid rgba(26,115,232,.15);
            font-size: 12px; 
            line-height: 1; 
            padding: 6px 10px; 
            border-radius: 999px; 
            white-space: nowrap;
        }

        /* --- রেসপন্সিভ ডিজাইন --- */
        /* @media (max-width: 768px) {
          .rss-card {
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
          }
          .rss-card-image-wrapper {
            margin-right: 0;
            margin-bottom: 1rem;
          }
        } */
    </style>
    <?php
}
add_action( 'wp_head', 'rss_inline_slider_styles_v4' );


// ৬. স্লাইডার শর্টকোড (আগের মতোই)
function rss_slider_shortcode_v4( $atts ) {

    // New responsive attributes: desktop/tablet/mobile per page
    $atts = shortcode_atts(
        array(
            // Defaults as requested: xl 4, lg/md 3, sm 2, mobile 1
            'per_page'         => '4',
            'gap'              => '',          // if empty, use global setting or CSS var
            'per_page_desktop' => '',          // optional override
            'per_page_tablet'  => '',          // optional override
            'per_page_mobile'  => '',          // optional override
        ),
        $atts,
        'software_slider'
    );
    $args = array(
        'post_type'      => 'software_slide',
        'posts_per_page' => -1,
        'orderby'        => 'menu_order',
        'order'          => 'ASC',
    );
    $software_query = new WP_Query( $args );
    // Global design settings
    $btn_color       = get_option( 'rss_slider_button_color', '' );
    $card_bg         = get_option( 'rss_slider_card_bg', '' );
    $card_text       = get_option( 'rss_slider_card_text', '' );
    $card_padding    = get_option( 'rss_slider_card_padding', '' ); // e.g., 24px
    $card_radius     = get_option( 'rss_slider_card_radius', '' );  // e.g., 12px
    $card_height     = get_option( 'rss_slider_card_height', '' );  // e.g., 220px or auto
    $img_size        = get_option( 'rss_slider_img_size', '' );     // e.g., 80px
    $gap_setting     = get_option( 'rss_slider_gap', '' );          // e.g., 1.5rem
    $arrow_bg        = get_option( 'rss_slider_arrow_bg', '' );
    $arrow_color     = get_option( 'rss_slider_arrow_color', '' );
    $arrow_size      = get_option( 'rss_slider_arrow_size', '' );   // e.g., 44px

    // Build inline CSS variables style string
    $inline_vars = array();
    if ( $btn_color )   $inline_vars[] = '--rss-btn-bg:' . esc_attr( $btn_color );
    if ( $card_bg )     $inline_vars[] = '--rss-card-bg:' . esc_attr( $card_bg );
    if ( $card_text )   $inline_vars[] = '--rss-card-text:' . esc_attr( $card_text );
    if ( $card_padding )$inline_vars[] = '--rss-card-padding:' . esc_attr( $card_padding );
    if ( $card_radius ) $inline_vars[] = '--rss-card-radius:' . esc_attr( $card_radius );
    if ( $card_height ) $inline_vars[] = '--rss-card-height:' . esc_attr( $card_height );
    if ( $img_size )    $inline_vars[] = '--rss-img-size:' . esc_attr( $img_size );
    if ( $arrow_bg )    $inline_vars[] = '--rss-arrow-bg:' . esc_attr( $arrow_bg );
    if ( $arrow_color ) $inline_vars[] = '--rss-arrow-color:' . esc_attr( $arrow_color );
    if ( $arrow_size )  $inline_vars[] = '--rss-arrow-size:' . esc_attr( $arrow_size );

    $style_attr = $inline_vars ? 'style="' . implode( ';', $inline_vars ) . '"' : '';
    ob_start();
    if ( $software_query->have_posts() ) :
    ?>
    <div class="rss-slider-wrapper" <?php echo $style_attr; ?>>
            <section 
                class="splide rss-slider" 
                aria-label="Ready Software Slider" 
        data-per-page="<?php echo esc_attr( $atts['per_page'] ); ?>"
        data-gap="<?php echo esc_attr( $atts['gap'] ? $atts['gap'] : ( $gap_setting ? $gap_setting : '' ) ); ?>"
                data-auto-width="false"
                data-per-page-desktop="<?php echo esc_attr( $atts['per_page_desktop'] ); ?>"
                data-per-page-tablet="<?php echo esc_attr( $atts['per_page_tablet'] ); ?>"
                data-per-page-mobile="<?php echo esc_attr( $atts['per_page_mobile'] ); ?>"
            >
                 <div class="splide__arrows">
                    <button class="splide__arrow splide__arrow--prev">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-chevron-right" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z"/></svg>
                    </button>
                    <button class="splide__arrow splide__arrow--next">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-chevron-left" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0z"/></svg>
                    </button>
                    
                </div>
                <div class="splide__track">
                    <ul class="splide__list">
                        <?php while ( $software_query->have_posts() ) : $software_query->the_post(); 
                            $btn_text = get_post_meta( get_the_ID(), '_rss_btn_text', true );
                            $btn_link = get_post_meta( get_the_ID(), '_rss_btn_link', true );
                            $tags     = get_post_meta( get_the_ID(), '_rss_tags', true );
                            if ( is_string( $tags ) ) { $tags = array_filter( array_map( 'trim', explode( ',', $tags ) ) ); }
                            if ( ! is_array( $tags ) ) { $tags = array(); }
                            $tags = array_slice( array_map( 'esc_html', $tags ), 0, 3 );
                        ?>
                            <li class="splide__slide">
                                <div class="rss-card">
                                    
                                    <?php if ( has_post_thumbnail() ) : ?>
                                        <div class="rss-card-image-wrapper">
                                            <?php the_post_thumbnail( 'medium' ); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="rss-card-content-wrapper">
                                        
                                        <h3 class="rss-card-title"><?php the_title(); ?></h3>
                                        <?php if ( ! empty( $tags ) ) : ?>
                                            <ul class="rss-card-tags">
                                                <?php foreach ( $tags as $tg ) : ?>
                                                    <li class="rss-tag"><?php echo $tg; ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                        <div class="rss-card-description">
                                            <?php the_content(); ?>
                                        </div>
                                        <?php if ( ! empty( $btn_text ) && ! empty( $btn_link ) ) : ?>
                                            <a href="<?php echo esc_url( $btn_link ); ?>" class="rss-card-button">
                                                <?php echo esc_html( $btn_text ); ?>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
               
            </section>
        </div>
    <?php
    endif;
    wp_reset_postdata();
    return ob_get_clean();
}
add_shortcode( 'software_slider', 'rss_slider_shortcode_v4' );


function rss_activate_plugin_v4() {
    rss_register_software_cpt_v4();
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'rss_activate_plugin_v4' );


// ==== Admin: Custom "Add New Software Slide" page (form-based) ====
// Adds a custom submenu page for adding slides via a simple form,
// removes the default CPT Add New link, and redirects to our form.

// Add submenu under the CPT and remove default Add New
function rss_register_add_new_submenu_v4() {
    // Add our custom Add New page as submenu
    add_submenu_page(
        'edit.php?post_type=software_slide',
        __( 'Add New Software Slide', 'rss-slider' ),
        __( 'Add New Software Slide', 'rss-slider' ),
        'edit_posts',
        'rss-add-software-slide',
        'rss_render_add_slide_page_v4',
    );

    // Remove default Add New submenu to avoid confusion
    remove_submenu_page( 'edit.php?post_type=software_slide', 'post-new.php?post_type=software_slide' );
}
add_action( 'admin_menu', 'rss_register_add_new_submenu_v4', 100 );

// Redirect default Add New URL to our custom form
function rss_redirect_default_add_new_v4() {
    if ( ! is_admin() ) return;

    global $pagenow;
    if (
        'post-new.php' === $pagenow &&
        isset( $_GET['post_type'] ) && 'software_slide' === $_GET['post_type'] &&
        current_user_can( 'edit_posts' )
    ) {
        wp_safe_redirect( admin_url( 'edit.php?post_type=software_slide&page=rss-add-software-slide' ) );
        exit;
    }
}
add_action( 'admin_init', 'rss_redirect_default_add_new_v4' );

// Handle form submission: create the Software Slide post
function rss_handle_add_software_slide_v4() {
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_die( __( 'You do not have permission to perform this action.', 'rss-slider' ) );
    }

    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
    if ( ! isset( $_POST['rss_add_slide_nonce'] ) || ! wp_verify_nonce( $_POST['rss_add_slide_nonce'], 'rss_add_slide_action' ) ) {
        wp_die( __( 'Security check failed.', 'rss-slider' ) );
    }

    // Gather and sanitize
    $title       = isset( $_POST['rss_title'] ) ? sanitize_text_field( wp_unslash( $_POST['rss_title'] ) ) : '';
    $description = isset( $_POST['rss_description'] ) ? wp_kses_post( wp_unslash( $_POST['rss_description'] ) ) : '';
    $image_id    = isset( $_POST['rss_image_id'] ) ? absint( $_POST['rss_image_id'] ) : 0;
    $btn_text    = isset( $_POST['rss_btn_text'] ) ? sanitize_text_field( wp_unslash( $_POST['rss_btn_text'] ) ) : '';
    $btn_link    = isset( $_POST['rss_btn_link'] ) ? esc_url_raw( wp_unslash( $_POST['rss_btn_link'] ) ) : '';
    $tags_raw    = isset( $_POST['rss_tags'] ) ? wp_unslash( $_POST['rss_tags'] ) : '';

    if ( empty( $title ) ) {
        wp_safe_redirect( admin_url( 'edit.php?post_type=software_slide&page=rss-add-software-slide&rss_err=missing_title' ) );
        exit;
    }

    $post_id = wp_insert_post( array(
        'post_type'    => 'software_slide',
        'post_title'   => $title,
        'post_content' => $description,
        'post_status'  => 'publish',
    ), true );

    if ( is_wp_error( $post_id ) || 0 === $post_id ) {
        wp_safe_redirect( admin_url( 'edit.php?post_type=software_slide&page=rss-add-software-slide&rss_err=save_failed' ) );
        exit;
    }

    if ( $image_id ) {
        set_post_thumbnail( $post_id, $image_id );
    }

    // Save button meta if provided
    if ( ! empty( $btn_text ) ) {
        update_post_meta( $post_id, '_rss_btn_text', $btn_text );
    }
    if ( ! empty( $btn_link ) ) {
        update_post_meta( $post_id, '_rss_btn_link', $btn_link );
    }

    // Save tags
    if ( ! empty( $tags_raw ) ) {
        $bits = array_filter( array_map( 'trim', explode( ',', (string) $tags_raw ) ) );
        $bits = array_map( 'sanitize_text_field', $bits );
        $bits = array_slice( $bits, 0, 3 );
        update_post_meta( $post_id, '_rss_tags', $bits );
    }

    // Redirect to list with success notice
    wp_safe_redirect( admin_url( 'edit.php?post_type=software_slide&rss_new=1' ) );
    exit;
}
add_action( 'admin_post_rss_add_software_slide', 'rss_handle_add_software_slide_v4' );

// Success/error admin notices
function rss_admin_notices_v4() {
    if ( ! is_admin() ) return;

    if ( isset( $_GET['rss_new'] ) && '1' === $_GET['rss_new'] ) {
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Software Slide created successfully.', 'rss-slider' ) . '</p></div>';
    }
    if ( isset( $_GET['rss_err'] ) ) {
        $err = sanitize_key( wp_unslash( $_GET['rss_err'] ) );
        $msg = '';
        if ( 'missing_title' === $err ) {
            $msg = __( 'Please provide a title.', 'rss-slider' );
        } elseif ( 'save_failed' === $err ) {
            $msg = __( 'Failed to save the slide. Please try again.', 'rss-slider' );
        }
        if ( $msg ) {
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
        }
    }
}
add_action( 'admin_notices', 'rss_admin_notices_v4' );

// Render the custom Add New form page
function rss_render_add_slide_page_v4() {
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_die( __( 'You do not have permission to access this page.', 'rss-slider' ) );
    }

    // Ensure media modal is available
    wp_enqueue_media();

    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Add New Software Slide', 'rss-slider' ); ?></h1>

        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'rss_add_slide_action', 'rss_add_slide_nonce' ); ?>
            <input type="hidden" name="action" value="rss_add_software_slide" />

            <table class="form-table" role="presentation">
                <tbody>
                    <tr>
                        <th scope="row"><label for="rss_title"><?php esc_html_e( 'Title', 'rss-slider' ); ?></label></th>
                        <td>
                            <input name="rss_title" id="rss_title" type="text" class="regular-text" required />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="rss_description"><?php esc_html_e( 'Description', 'rss-slider' ); ?></label></th>
                        <td>
                            <?php
                            wp_editor( '', 'rss_description', array(
                                'textarea_name' => 'rss_description',
                                'textarea_rows' => 8,
                                'media_buttons' => false,
                            ) );
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Image', 'rss-slider' ); ?></th>
                        <td>
                            <div style="margin-bottom:8px;">
                                <img id="rss-image-preview" src="" alt="" style="max-width:150px;height:auto;display:none;border:1px solid #ddd;padding:4px;" />
                            </div>
                            <input type="hidden" name="rss_image_id" id="rss_image_id" value="" />
                            <button type="button" class="button" id="rss-select-image"><?php esc_html_e( 'Select Image', 'rss-slider' ); ?></button>
                            <button type="button" class="button" id="rss-remove-image" style="margin-left:6px;display:none;">
                                <?php esc_html_e( 'Remove', 'rss-slider' ); ?>
                            </button>
                            <p class="description"><?php esc_html_e( 'Choose a featured image for this slide.', 'rss-slider' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="rss_btn_text"><?php esc_html_e( 'Button Text (optional)', 'rss-slider' ); ?></label></th>
                        <td>
                            <input name="rss_btn_text" id="rss_btn_text" type="text" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="rss_btn_link"><?php esc_html_e( 'Button Link (URL, optional)', 'rss-slider' ); ?></label></th>
                        <td>
                            <input name="rss_btn_link" id="rss_btn_link" type="url" class="regular-text code" placeholder="https://" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="rss_tags"><?php esc_html_e( 'Tags (comma separated)', 'rss-slider' ); ?></label></th>
                        <td>
                            <input name="rss_tags" id="rss_tags" type="text" class="regular-text" placeholder="SaaS, HR, AI" />
                            <p class="description"><?php esc_html_e( 'Add up to 3 short tags for this slide.', 'rss-slider' ); ?></p>
                        </td>
                    </tr>
                </tbody>
            </table>

            <?php submit_button( __( 'Create Slide', 'rss-slider' ) ); ?>
        </form>
    </div>

    <script>
    (function($){
        let frame;
        const $preview = $('#rss-image-preview');
        const $field   = $('#rss_image_id');
        const $remove  = $('#rss-remove-image');

        function setImage(attachment){
            if(!attachment) return;
            $field.val(attachment.id);
            const url = (attachment.sizes && (attachment.sizes.medium || attachment.sizes.thumbnail)) ?
                (attachment.sizes.medium ? attachment.sizes.medium.url : attachment.sizes.thumbnail.url) : attachment.url;
            $preview.attr('src', url).show();
            $remove.show();
        }

        $('#rss-select-image').on('click', function(e){
            e.preventDefault();
            if(frame){ frame.open(); return; }
            frame = wp.media({
                title: '<?php echo esc_js( __( 'Select or Upload Image', 'rss-slider' ) ); ?>',
                button: { text: '<?php echo esc_js( __( 'Use this image', 'rss-slider' ) ); ?>' },
                multiple: false
            });
            frame.on('select', function(){
                const attachment = frame.state().get('selection').first().toJSON();
                setImage(attachment);
            });
            frame.open();
        });

        $remove.on('click', function(){
            $field.val('');
            $preview.hide().attr('src','');
            $remove.hide();
        });
    })(jQuery);
    </script>
    <?php
}

// ==== Settings: Global controls for slider UI ====
// Settings submenu to control button color (defaults to theme primary via CSS variable)
function rss_slider_settings_menu_v4() {
    add_submenu_page(
        'edit.php?post_type=software_slide',
        __( 'Slider Settings', 'rss-slider' ),
        __( 'Settings', 'rss-slider' ),
        'manage_options',
        'rss-slider-settings',
        'rss_render_slider_settings_v4'
    );
}
add_action( 'admin_menu', 'rss_slider_settings_menu_v4' );

function rss_render_slider_settings_v4() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'You do not have permission to access this page.', 'rss-slider' ) );
    }

    $btn_color    = get_option( 'rss_slider_button_color', '' );
    $card_bg      = get_option( 'rss_slider_card_bg', '' );
    $card_text    = get_option( 'rss_slider_card_text', '' );
    $card_padding = get_option( 'rss_slider_card_padding', '' );
    $card_radius  = get_option( 'rss_slider_card_radius', '' );
    $card_height  = get_option( 'rss_slider_card_height', '' );
    $img_size     = get_option( 'rss_slider_img_size', '' );
    $gap_setting  = get_option( 'rss_slider_gap', '' );
    $arrow_bg     = get_option( 'rss_slider_arrow_bg', '' );
    $arrow_color  = get_option( 'rss_slider_arrow_color', '' );
    $arrow_size   = get_option( 'rss_slider_arrow_size', '' );
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Slider Settings', 'rss-slider' ); ?></h1>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'rss_save_slider_settings', 'rss_slider_settings_nonce' ); ?>
            <input type="hidden" name="action" value="rss_save_slider_settings" />

            <table class="form-table" role="presentation">
                <tbody>
                    <tr>
                        <th scope="row"><label for="rss_slider_button_color"><?php esc_html_e( 'Button Color', 'rss-slider' ); ?></label></th>
                        <td>
                            <input type="text" id="rss_slider_button_color" name="rss_slider_button_color" value="<?php echo esc_attr( $btn_color ); ?>" class="regular-text" />
                            <p class="description"><?php esc_html_e( 'Leave empty to use the site’s primary color. Otherwise pick a custom color.', 'rss-slider' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="rss_slider_card_bg"><?php esc_html_e( 'Card Background', 'rss-slider' ); ?></label></th>
                        <td>
                            <input type="text" id="rss_slider_card_bg" name="rss_slider_card_bg" value="<?php echo esc_attr( $card_bg ); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="rss_slider_card_text"><?php esc_html_e( 'Card Text Color', 'rss-slider' ); ?></label></th>
                        <td>
                            <input type="text" id="rss_slider_card_text" name="rss_slider_card_text" value="<?php echo esc_attr( $card_text ); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="rss_slider_card_padding"><?php esc_html_e( 'Card Padding (e.g., 24px)', 'rss-slider' ); ?></label></th>
                        <td>
                            <input type="text" id="rss_slider_card_padding" name="rss_slider_card_padding" value="<?php echo esc_attr( $card_padding ); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="rss_slider_card_radius"><?php esc_html_e( 'Card Border Radius (e.g., 12px)', 'rss-slider' ); ?></label></th>
                        <td>
                            <input type="text" id="rss_slider_card_radius" name="rss_slider_card_radius" value="<?php echo esc_attr( $card_radius ); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="rss_slider_card_height"><?php esc_html_e( 'Card Height (e.g., 220px or auto)', 'rss-slider' ); ?></label></th>
                        <td>
                            <input type="text" id="rss_slider_card_height" name="rss_slider_card_height" value="<?php echo esc_attr( $card_height ); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="rss_slider_img_size"><?php esc_html_e( 'Image Size (square, e.g., 80px)', 'rss-slider' ); ?></label></th>
                        <td>
                            <input type="text" id="rss_slider_img_size" name="rss_slider_img_size" value="<?php echo esc_attr( $img_size ); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="rss_slider_gap"><?php esc_html_e( 'Card Gap (e.g., 1.5rem)', 'rss-slider' ); ?></label></th>
                        <td>
                            <input type="text" id="rss_slider_gap" name="rss_slider_gap" value="<?php echo esc_attr( $gap_setting ); ?>" class="regular-text" />
                            <p class="description"><?php esc_html_e( 'Controls spacing between slides. Shortcode gap attribute overrides this.', 'rss-slider' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Arrows', 'rss-slider' ); ?></th>
                        <td>
                            <fieldset>
                                <label for="rss_slider_arrow_bg" style="display:block;margin-bottom:8px;">
                                    <?php esc_html_e( 'Arrow Background', 'rss-slider' ); ?>
                                </label>
                                <input type="text" id="rss_slider_arrow_bg" name="rss_slider_arrow_bg" value="<?php echo esc_attr( $arrow_bg ); ?>" class="regular-text" />

                                <label for="rss_slider_arrow_color" style="display:block;margin:12px 0 8px;">
                                    <?php esc_html_e( 'Arrow Icon Color', 'rss-slider' ); ?>
                                </label>
                                <input type="text" id="rss_slider_arrow_color" name="rss_slider_arrow_color" value="<?php echo esc_attr( $arrow_color ); ?>" class="regular-text" />

                                <label for="rss_slider_arrow_size" style="display:block;margin:12px 0 8px;">
                                    <?php esc_html_e( 'Arrow Button Size (e.g., 44px)', 'rss-slider' ); ?>
                                </label>
                                <input type="text" id="rss_slider_arrow_size" name="rss_slider_arrow_size" value="<?php echo esc_attr( $arrow_size ); ?>" class="regular-text" />
                            </fieldset>
                        </td>
                    </tr>
                </tbody>
            </table>

            <?php submit_button( __( 'Save Settings', 'rss-slider' ) ); ?>
        </form>
    </div>

    <script>
    (function($){
        // Initialize WP color picker on the input
        $('#rss_slider_button_color, #rss_slider_card_bg, #rss_slider_card_text, #rss_slider_arrow_bg, #rss_slider_arrow_color').wpColorPicker({
            defaultColor: '',
            palettes: true,
            hide: false,
            change: function(event, ui){}
        });
    })(jQuery);
    </script>
    <?php
}

function rss_save_slider_settings_v4() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'You do not have permission to perform this action.', 'rss-slider' ) );
    }

    if ( ! isset( $_POST['rss_slider_settings_nonce'] ) || ! wp_verify_nonce( $_POST['rss_slider_settings_nonce'], 'rss_save_slider_settings' ) ) {
        wp_die( __( 'Security check failed.', 'rss-slider' ) );
    }

    $color = isset( $_POST['rss_slider_button_color'] ) ? sanitize_text_field( wp_unslash( $_POST['rss_slider_button_color'] ) ) : '';
    $color = sanitize_hex_color( $color ); // Returns null if invalid
    if ( empty( $color ) ) { delete_option( 'rss_slider_button_color' ); } else { update_option( 'rss_slider_button_color', $color ); }

    // Card design fields
    $card_bg      = isset( $_POST['rss_slider_card_bg'] ) ? sanitize_text_field( wp_unslash( $_POST['rss_slider_card_bg'] ) ) : '';
    $card_bg      = sanitize_hex_color( $card_bg );
    $card_text    = isset( $_POST['rss_slider_card_text'] ) ? sanitize_text_field( wp_unslash( $_POST['rss_slider_card_text'] ) ) : '';
    $card_text    = sanitize_hex_color( $card_text );
    $card_padding = isset( $_POST['rss_slider_card_padding'] ) ? sanitize_text_field( wp_unslash( $_POST['rss_slider_card_padding'] ) ) : '';
    $card_radius  = isset( $_POST['rss_slider_card_radius'] ) ? sanitize_text_field( wp_unslash( $_POST['rss_slider_card_radius'] ) ) : '';
    $card_height  = isset( $_POST['rss_slider_card_height'] ) ? sanitize_text_field( wp_unslash( $_POST['rss_slider_card_height'] ) ) : '';
    $img_size     = isset( $_POST['rss_slider_img_size'] ) ? sanitize_text_field( wp_unslash( $_POST['rss_slider_img_size'] ) ) : '';
    $gap_setting  = isset( $_POST['rss_slider_gap'] ) ? sanitize_text_field( wp_unslash( $_POST['rss_slider_gap'] ) ) : '';
    $arrow_bg     = isset( $_POST['rss_slider_arrow_bg'] ) ? sanitize_text_field( wp_unslash( $_POST['rss_slider_arrow_bg'] ) ) : '';
    $arrow_bg     = sanitize_hex_color( $arrow_bg );
    $arrow_color  = isset( $_POST['rss_slider_arrow_color'] ) ? sanitize_text_field( wp_unslash( $_POST['rss_slider_arrow_color'] ) ) : '';
    $arrow_color  = sanitize_hex_color( $arrow_color );
    $arrow_size   = isset( $_POST['rss_slider_arrow_size'] ) ? sanitize_text_field( wp_unslash( $_POST['rss_slider_arrow_size'] ) ) : '';

    // Save or delete based on value presence
    $pairs = array(
        'rss_slider_card_bg'     => $card_bg,
        'rss_slider_card_text'   => $card_text,
        'rss_slider_card_padding'=> $card_padding,
        'rss_slider_card_radius' => $card_radius,
        'rss_slider_card_height' => $card_height,
        'rss_slider_img_size'    => $img_size,
        'rss_slider_gap'         => $gap_setting,
        'rss_slider_arrow_bg'    => $arrow_bg,
        'rss_slider_arrow_color' => $arrow_color,
        'rss_slider_arrow_size'  => $arrow_size,
    );
    foreach ( $pairs as $key => $val ) {
        if ( '' === $val || null === $val ) {
            delete_option( $key );
        } else {
            update_option( $key, $val );
        }
    }

    wp_safe_redirect( admin_url( 'edit.php?post_type=software_slide&page=rss-slider-settings&updated=1' ) );
    exit;
}
add_action( 'admin_post_rss_save_slider_settings', 'rss_save_slider_settings_v4' );

// Enqueue color picker assets on our settings page only
function rss_slider_admin_assets_v4( $hook ) {
    if ( ! is_admin() ) return;
    if ( isset( $_GET['page'] ) && 'rss-slider-settings' === $_GET['page'] ) {
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );
    }
}
add_action( 'admin_enqueue_scripts', 'rss_slider_admin_assets_v4' );
