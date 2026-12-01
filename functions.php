<?php
/**
 * Legendary Sports Theme Functions and Definitions
 *
 * Modular loader requiring files from /inc/ and configuring core WordPress hooks.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

define( 'LS_THEME_VERSION', '1.0.0' );
define( 'LS_THEME_DIR', get_template_directory() );
define( 'LS_THEME_URI', get_template_directory_uri() );

/**
 * Configure theme defaults and register support for WordPress features.
 */
function ls_theme_setup() {
    load_theme_textdomain( 'legendary-sports', LS_THEME_DIR . '/languages' );

    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support(
        'html5',
        array(
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'style',
            'script',
        )
    );

    register_nav_menus(
        array(
            'primary' => 'Ana Navigasyon Menüsü',
            'footer'  => 'Alt Bilgi (Footer) Menüsü',
        )
    );
}
add_action( 'after_setup_theme', 'ls_theme_setup' );

/**
 * Hide the WordPress Admin Bar for non-admin members (`!manage_options`)
 * so regular members experience a clean app-like interface.
 */
function ls_hide_admin_bar_for_members() {
    if ( ! current_user_can( 'manage_options' ) && ! is_admin() ) {
        show_admin_bar( false );
    }
}
add_action( 'after_setup_theme', 'ls_hide_admin_bar_for_members' );

function ls_filter_show_admin_bar( $show ) {
    return current_user_can( 'manage_options' ) ? $show : false;
}
add_filter( 'show_admin_bar', 'ls_filter_show_admin_bar', 99 );

/**
 * Enqueue Google Fonts (Plus Jakarta Sans & Inter with latin-ext for Turkish support),
 * theme stylesheet, and modular scripts.
 */
function ls_enqueue_assets() {
    wp_enqueue_style(
        'ls-google-fonts',
        'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap&subset=latin-ext',
        array(),
        null
    );

    wp_enqueue_style(
        'ls-main-style',
        get_stylesheet_uri(),
        array( 'ls-google-fonts' ),
        file_exists( LS_THEME_DIR . '/style.css' ) ? (string) filemtime( LS_THEME_DIR . '/style.css' ) : LS_THEME_VERSION
    );

    if ( file_exists( LS_THEME_DIR . '/assets/css/home.css' ) ) {
        wp_enqueue_style(
            'ls-home-style',
            LS_THEME_URI . '/assets/css/home.css',
            array( 'ls-main-style' ),
            (string) filemtime( LS_THEME_DIR . '/assets/css/home.css' )
        );
    }

    $ls_appearance        = function_exists( 'ls_get_appearance_settings' ) ? ls_get_appearance_settings() : array();
    $ls_enable_map_3d     = function_exists( 'ls_is_feature_enabled' ) ? ls_is_feature_enabled( 'facility_map_3d' ) : true;
    $ls_enable_studio_3d  = function_exists( 'ls_is_feature_enabled' ) ? ls_is_feature_enabled( 'court_studio_3d' ) : true;
    $ls_enable_spotlight  = function_exists( 'ls_is_feature_enabled' ) ? ls_is_feature_enabled( 'spotlight_search' ) : true;
    $ls_enable_voice      = function_exists( 'ls_is_feature_enabled' ) ? ls_is_feature_enabled( 'voice_reader' ) : true;

    if ( file_exists( LS_THEME_DIR . '/assets/js/accessibility.js' ) ) {
        wp_enqueue_script(
            'ls-accessibility',
            LS_THEME_URI . '/assets/js/accessibility.js',
            array(),
            (string) filemtime( LS_THEME_DIR . '/assets/js/accessibility.js' ),
            true
        );

        wp_localize_script(
            'ls-accessibility',
            'lsA11yConfig',
            array(
                'voiceReaderEnabled' => $ls_enable_voice,
            )
        );
    }

    if ( file_exists( LS_THEME_DIR . '/assets/js/home.js' ) ) {
        wp_enqueue_script(
            'ls-home-script',
            LS_THEME_URI . '/assets/js/home.js',
            array(),
            (string) filemtime( LS_THEME_DIR . '/assets/js/home.js' ),
            true
        );

        wp_localize_script(
            'ls-home-script',
            'lsAjax',
            array(
                'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
                'nonce'        => wp_create_nonce( 'ls_booking_nonce' ),
                'isLoggedIn'   => is_user_logged_in(),
                'loginUrl'     => ls_get_page_url( 'giris-yap' ),
                'registerUrl'  => ls_get_page_url( 'kayit-ol' ),
                'dashboardUrl' => ls_get_page_url( 'uye-paneli' ),
                'todayDate'    => current_time( 'Y-m-d' ),
            )
        );
    }

    // Load Smart Notification Center, 2-Hour Reminder Engine & Apple Spotlight (Ctrl+K) globally.
    if ( file_exists( LS_THEME_DIR . '/assets/js/notifications.js' ) ) {
        wp_enqueue_script(
            'ls-notifications',
            LS_THEME_URI . '/assets/js/notifications.js',
            array(),
            (string) filemtime( LS_THEME_DIR . '/assets/js/notifications.js' ),
            true
        );

        wp_localize_script(
            'ls-notifications',
            'lsNotifData',
            array(
                'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
                'nonce'            => wp_create_nonce( 'ls_booking_nonce' ),
                'isLoggedIn'       => is_user_logged_in(),
                'spotlightEnabled' => $ls_enable_spotlight,
                'spotlightIndex'   => ( $ls_enable_spotlight && function_exists( 'ls_get_spotlight_index' ) ) ? ls_get_spotlight_index() : array(),
            )
        );
    }

    // Load Pro Calorie, Macro & Health Lab + Live Occupancy script on Homepage.
    if ( ( is_front_page() || is_home() ) && file_exists( LS_THEME_DIR . '/assets/js/health-lab.js' ) ) {
        wp_enqueue_script(
            'ls-health-lab',
            LS_THEME_URI . '/assets/js/health-lab.js',
            array(),
            (string) filemtime( LS_THEME_DIR . '/assets/js/health-lab.js' ),
            true
        );

        wp_localize_script(
            'ls-health-lab',
            'lsOccupancyConfig',
            array(
                'mode'   => isset( $ls_appearance['occupancy_mode'] ) ? (string) $ls_appearance['occupancy_mode'] : 'auto',
                'values' => isset( $ls_appearance['occupancy_values'] ) && is_array( $ls_appearance['occupancy_values'] ) ? $ls_appearance['occupancy_values'] : array(),
            )
        );
    }

    $ls_is_front          = is_front_page() || is_home();
    $ls_is_salon_screen   = is_page( 'salonlar-ve-kiralama' ) || is_post_type_archive( 'salon' ) || is_singular( 'salon' );
    $ls_needs_3d_studio   = $ls_enable_studio_3d && ( $ls_is_front || $ls_is_salon_screen );
    $ls_needs_3d_map      = $ls_enable_map_3d && $ls_is_front;
    $ls_needs_three_js    = $ls_needs_3d_studio || $ls_needs_3d_map;

    // Load offline Three.js r128 vendor bundle only when an active 3D feature needs it.
    if ( $ls_needs_three_js && file_exists( LS_THEME_DIR . '/assets/js/vendor/three.min.js' ) ) {
        wp_enqueue_script(
            'three-js',
            LS_THEME_URI . '/assets/js/vendor/three.min.js',
            array(),
            (string) filemtime( LS_THEME_DIR . '/assets/js/vendor/three.min.js' ),
            true
        );
    }

    // Load 3D Court Studio Modal assets on Front Page and Courts/Halls pages when enabled.
    if ( $ls_needs_3d_studio ) {
        if ( file_exists( LS_THEME_DIR . '/assets/css/court-studio-3d.css' ) ) {
            wp_enqueue_style(
                'ls-court-studio-3d-style',
                LS_THEME_URI . '/assets/css/court-studio-3d.css',
                array( 'ls-main-style' ),
                (string) filemtime( LS_THEME_DIR . '/assets/css/court-studio-3d.css' )
            );
        }

        if ( file_exists( LS_THEME_DIR . '/assets/js/court-studio-3d.js' ) ) {
            wp_enqueue_script(
                'ls-court-studio-3d',
                LS_THEME_URI . '/assets/js/court-studio-3d.js',
                array( 'three-js' ),
                (string) filemtime( LS_THEME_DIR . '/assets/js/court-studio-3d.js' ),
                true
            );
        }
    }

    // Load 2D-to-3D Facility Map assets on front page / home page when enabled.
    if ( $ls_needs_3d_map ) {
        if ( file_exists( LS_THEME_DIR . '/assets/css/facility-map-3d.css' ) ) {
            wp_enqueue_style(
                'ls-facility-map-3d-style',
                LS_THEME_URI . '/assets/css/facility-map-3d.css',
                array( 'ls-main-style' ),
                (string) filemtime( LS_THEME_DIR . '/assets/css/facility-map-3d.css' )
            );
        }

        if ( file_exists( LS_THEME_DIR . '/assets/js/facility-map-3d.js' ) ) {
            $ls_map_deps = array( 'three-js' );
            if ( $ls_needs_3d_studio ) {
                $ls_map_deps[] = 'ls-court-studio-3d';
            }

            wp_enqueue_script(
                'ls-facility-map-3d',
                LS_THEME_URI . '/assets/js/facility-map-3d.js',
                $ls_map_deps,
                (string) filemtime( LS_THEME_DIR . '/assets/js/facility-map-3d.js' ),
                true
            );

            wp_localize_script(
                'ls-facility-map-3d',
                'lsMapData',
                ls_get_localized_3d_map_data()
            );
        }
    }

    // Load Member Dashboard 3D Tilt & Client-Side QR Generator on Üye Paneli.
    if ( is_page( 'uye-paneli' ) && file_exists( LS_THEME_DIR . '/assets/js/member-dashboard.js' ) ) {
        wp_enqueue_script(
            'ls-member-dashboard',
            LS_THEME_URI . '/assets/js/member-dashboard.js',
            array( 'ls-home-script' ),
            (string) filemtime( LS_THEME_DIR . '/assets/js/member-dashboard.js' ),
            true
        );
    }

    // Load "Rakip & Takım Bul" Matchmaking & Auto Price Splitting script on Maç Bul.
    if ( is_page( 'mac-bul' ) && file_exists( LS_THEME_DIR . '/assets/js/matchmaking.js' ) ) {
        wp_enqueue_script(
            'ls-matchmaking',
            LS_THEME_URI . '/assets/js/matchmaking.js',
            array( 'ls-home-script' ),
            (string) filemtime( LS_THEME_DIR . '/assets/js/matchmaking.js' ),
            true
        );

        wp_localize_script(
            'ls-matchmaking',
            'lsMatchData',
            array(
                'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
                'nonce'      => wp_create_nonce( 'ls_matchmaking_nonce' ),
                'isLoggedIn' => is_user_logged_in(),
                'isAdmin'    => current_user_can( 'manage_options' ),
                'loginUrl'   => ls_get_page_url( 'giris-yap' ),
            )
        );
    }

    // Load Interactive Star Ratings & Reviews script on Single Trainer & Single Court templates.
    if ( ( is_singular( 'antrenor' ) || is_singular( 'salon' ) ) && file_exists( LS_THEME_DIR . '/assets/js/reviews.js' ) ) {
        wp_enqueue_script(
            'ls-reviews',
            LS_THEME_URI . '/assets/js/reviews.js',
            array( 'ls-home-script' ),
            (string) filemtime( LS_THEME_DIR . '/assets/js/reviews.js' ),
            true
        );

        wp_localize_script(
            'ls-reviews',
            'lsReviewData',
            array(
                'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
                'nonce'      => wp_create_nonce( 'ls_review_nonce' ),
                'isLoggedIn' => is_user_logged_in(),
            )
        );
    }
}
add_action( 'wp_enqueue_scripts', 'ls_enqueue_assets' );

/**
 * Resolve exact `salon` CPT posts to each 3D Facility Map zone by matching
 * exact title/slug + `spor_dali` + `konum_tipi` so tooltip, drawer, and
 * `page-salonlar.php` always share the exact same DB post_id, title, price, and capacity.
 *
 * @param array<int, array<string, mixed>> $courts_list Localized `salon` CPT items.
 * @return array<string, array<string, mixed>> Map of 3D zone code => court item.
 */
function ls_resolve_3d_map_zone_courts( $courts_list ) {
    $zone_rules = array(
        'acik_futbol'     => array(
            'konum_tipi'    => 'acik',
            'spor_dali'     => 'futbol',
            'exact_titles'  => array( 'Açık Futbol Sahası (Pro Hibrit Çim)', 'Açık Futbol Sahası' ),
            'slug_keywords' => array( 'acik-futbol-sahasi', 'pro-hibrit-cim' ),
            'title_tokens'  => array( 'açık futbol', 'hibrit çim' ),
            'index'         => 0,
        ),
        'acik_tenis'      => array(
            'konum_tipi'    => 'acik',
            'spor_dali'     => 'tenis',
            'exact_titles'  => array( 'Açık Tenis Kortu (Grand Slam Akrilik)', 'Açık Tenis Kortu' ),
            'slug_keywords' => array( 'acik-tenis-kortu', 'grand-slam' ),
            'title_tokens'  => array( 'açık tenis', 'grand slam' ),
            'index'         => 0,
        ),
        'acik_voleybol'   => array(
            'konum_tipi'    => 'acik',
            'spor_dali'     => 'voleybol',
            'exact_titles'  => array( 'Açık Voleybol Sahası (Olimpik Sentetik & Kum)', 'Açık Voleybol Sahası' ),
            'slug_keywords' => array( 'acik-voleybol-sahasi' ),
            'title_tokens'  => array( 'açık voleybol', 'voleybol sahası' ),
            'index'         => 0,
        ),
        'acik_yuzme'      => array(
            'konum_tipi'    => 'acik',
            'spor_dali'     => 'yuzme',
            'exact_titles'  => array( 'Açık Olimpik Yüzme Havuzu (Isıtmalı 50m)', 'Açık Olimpik Yüzme Havuzu' ),
            'slug_keywords' => array( 'acik-olimpik-yuzme-havuzu', 'isitmali-50m' ),
            'title_tokens'  => array( 'açık olimpik yüzme', 'ısıtmalı 50m' ),
            'index'         => 0,
        ),
        'kat1_futbol'     => array(
            'konum_tipi'    => 'kat_1',
            'spor_dali'     => 'futbol',
            'exact_titles'  => array( 'Kapalı Futbol Sahası (1. Kat İklimlendirmeli Arena)', 'Kapalı Futbol Sahası' ),
            'slug_keywords' => array( 'kapali-futbol-sahasi' ),
            'title_tokens'  => array( 'kapalı futbol' ),
            'index'         => 0,
        ),
        'kat1_basket_a'   => array(
            'konum_tipi'    => 'kat_1',
            'spor_dali'     => 'basketbol',
            'exact_titles'  => array( 'Kapalı Basketbol Sahası A (FIBA Ana Parke)', 'Kapalı Basketbol Sahası A' ),
            'slug_keywords' => array( 'kapali-basketbol-sahasi-a', 'fiba-ana-parke' ),
            'title_tokens'  => array( 'basketbol sahası a', 'ana parke' ),
            'index'         => 0,
        ),
        'kat1_basket_b'   => array(
            'konum_tipi'    => 'kat_1',
            'spor_dali'     => 'basketbol',
            'exact_titles'  => array( 'Kapalı Basketbol Sahası B (Performans & 3x3 Parkesi)', 'Kapalı Basketbol Sahası B' ),
            'slug_keywords' => array( 'kapali-basketbol-sahasi-b', '3x3-parkesi' ),
            'title_tokens'  => array( 'basketbol sahası b', '3x3' ),
            'index'         => 1,
        ),
        'kat1_tenis'      => array(
            'konum_tipi'    => 'kat_1',
            'spor_dali'     => 'tenis',
            'exact_titles'  => array( 'Kapalı Tenis Kortu (1. Kat Akustik Kort)', 'Kapalı Tenis Kortu' ),
            'slug_keywords' => array( 'kapali-tenis-kortu' ),
            'title_tokens'  => array( 'kapalı tenis' ),
            'index'         => 0,
        ),
        'kat1_boks'       => array(
            'konum_tipi'    => 'kat_1',
            'spor_dali'     => 'boks',
            'exact_titles'  => array( 'Profesyonel Boks Ringi & Dövüş Sanatları Stüdyosu', 'Profesyonel Boks Ringi' ),
            'slug_keywords' => array( 'profesyonel-boks-ringi', 'boks-ringi' ),
            'title_tokens'  => array( 'boks ringi', 'boks' ),
            'index'         => 0,
        ),
        'kat1_yuzme'      => array(
            'konum_tipi'    => 'kat_1',
            'spor_dali'     => 'yuzme',
            'exact_titles'  => array( 'Kapalı Yarı Olimpik Yüzme Havuzu (1. Kat Termal Konfor)', 'Kapalı Yarı Olimpik Yüzme Havuzu' ),
            'slug_keywords' => array( 'kapali-yari-olimpik-yuzme-havuzu' ),
            'title_tokens'  => array( 'kapalı yarı olimpik', 'termal konfor' ),
            'index'         => 0,
        ),
        'kat2_fitness'    => array(
            'konum_tipi'    => 'kat_2',
            'spor_dali'     => 'fitness',
            'exact_titles'  => array( 'Panoramik Fitness & Gym Salonu (2. Kat VIP Performans)', 'Panoramik Fitness & Gym Salonu' ),
            'slug_keywords' => array( 'panoramik-fitness-gym-salonu', 'panoramik-fitness' ),
            'title_tokens'  => array( 'panoramik fitness', 'fitness & gym' ),
            'index'         => 0,
        ),
        'kat2_masatenisi' => array(
            'konum_tipi'    => 'kat_2',
            'spor_dali'     => 'masa_tenisi',
            'exact_titles'  => array( 'Turnuva Masa Tenisi Alanı (2. Kat Kulüp Salonu)', 'Turnuva Masa Tenisi Alanı' ),
            'slug_keywords' => array( 'turnuva-masa-tenisi-alani', 'masa-tenisi' ),
            'title_tokens'  => array( 'masa tenisi' ),
            'index'         => 0,
        ),
    );

    $resolved = array();
    $used_ids = array();

    foreach ( $zone_rules as $zone_code => $rule ) {
        $best_court = null;
        $best_score = -1;

        foreach ( $courts_list as $court ) {
            $cid          = (int) ( $court['id'] ?? 0 );
            $c_title_norm = mb_strtolower( trim( (string) ( $court['title'] ?? '' ) ), 'UTF-8' );
            $c_slug_norm  = strtolower( trim( (string) ( $court['slug'] ?? '' ) ) );
            $same_loc     = ( (string) ( $court['konum_tipi'] ?? '' ) === $rule['konum_tipi'] );
            $same_sport   = ( (string) ( $court['spor_dali'] ?? '' ) === $rule['spor_dali'] );

            $title_exact = false;
            foreach ( $rule['exact_titles'] as $et ) {
                if ( $c_title_norm === mb_strtolower( $et, 'UTF-8' ) ) {
                    $title_exact = true;
                    break;
                }
            }

            $slug_match = false;
            foreach ( $rule['slug_keywords'] as $sk ) {
                if ( '' !== $c_slug_norm && false !== strpos( $c_slug_norm, $sk ) ) {
                    $slug_match = true;
                    break;
                }
            }

            $token_match = false;
            foreach ( $rule['title_tokens'] as $tk ) {
                if ( false !== mb_strpos( $c_title_norm, mb_strtolower( $tk, 'UTF-8' ), 0, 'UTF-8' ) ) {
                    $token_match = true;
                    break;
                }
            }

            $score = 0;
            if ( $same_loc && $same_sport && $title_exact ) {
                $score = 100;
            } elseif ( $same_loc && $same_sport && $slug_match ) {
                $score = 92;
            } elseif ( $same_loc && $same_sport && $token_match ) {
                $score = 84;
            } elseif ( $title_exact || $slug_match ) {
                $score = 72;
            } elseif ( $same_loc && $same_sport ) {
                $score = in_array( $cid, $used_ids, true ) ? 20 : 40;
            }

            if ( $score > $best_score && $score > 0 ) {
                $best_score = $score;
                $best_court = $court;
            }
        }

        // Handle multi-court same-branch fallback cleanly when no title/slug matched.
        if ( null !== $best_court && $best_score <= 40 ) {
            $branch_pool = array_values(
                array_filter(
                    $courts_list,
                    static function ( $c ) use ( $rule ) {
                        return (string) ( $c['konum_tipi'] ?? '' ) === $rule['konum_tipi']
                            && (string) ( $c['spor_dali'] ?? '' ) === $rule['spor_dali'];
                    }
                )
            );
            if ( ! empty( $branch_pool ) ) {
                $idx        = min( (int) $rule['index'], count( $branch_pool ) - 1 );
                $best_court = $branch_pool[ $idx ];
            }
        }

        if ( null !== $best_court ) {
            $resolved[ $zone_code ] = $best_court;
            if ( ! empty( $best_court['id'] ) ) {
                $used_ids[] = (int) $best_court['id'];
            }
        }
    }

    return $resolved;
}

/**
 * Prepare localized court, trainer, and slot payload for the 3D facility map.
 *
 * @return array
 */
function ls_get_localized_3d_map_data() {
    $courts_raw = get_posts(
        array(
            'post_type'      => 'salon',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'menu_order ID',
            'order'          => 'ASC',
        )
    );

    $trainers_raw = get_posts(
        array(
            'post_type'      => 'antrenor',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'ID',
            'order'          => 'ASC',
        )
    );

    $trainers_list = array();
    foreach ( $trainers_raw as $tr ) {
        $spor_dali       = get_post_meta( $tr->ID, 'spor_dali', true ) ?: 'fitness';
        $trainers_list[] = array(
            'id'            => (int) $tr->ID,
            'title'         => html_entity_decode( get_the_title( $tr->ID ), ENT_QUOTES, 'UTF-8' ),
            'spor_dali'     => $spor_dali,
            'spor_label'    => html_entity_decode( function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( $spor_dali ) : $spor_dali, ENT_QUOTES, 'UTF-8' ),
            'uzmanlik'      => html_entity_decode( (string) get_post_meta( $tr->ID, 'uzmanlik', true ), ENT_QUOTES, 'UTF-8' ),
            'deneyim_yili'  => (int) get_post_meta( $tr->ID, 'deneyim_yili', true ) ?: 10,
            'musait_gunler' => html_entity_decode( (string) get_post_meta( $tr->ID, 'musait_gunler', true ), ENT_QUOTES, 'UTF-8' ),
            'image'         => function_exists( 'ls_get_trainer_image' ) ? ls_get_trainer_image( $tr->ID ) : '',
            'permalink'     => get_permalink( $tr->ID ),
        );
    }

    $courts_list = array();
    foreach ( $courts_raw as $c ) {
        $konum_tipi    = get_post_meta( $c->ID, 'konum_tipi', true ) ?: 'acik';
        $spor_dali     = get_post_meta( $c->ID, 'spor_dali', true ) ?: 'futbol';
        $saatlik_ucret = (int) get_post_meta( $c->ID, 'saatlik_ucret', true ) ?: 1200;
        $kapasite      = html_entity_decode( (string) ( get_post_meta( $c->ID, 'kapasite', true ) ?: 'Standart Kapasite' ), ENT_QUOTES, 'UTF-8' );
        $zemin_tipi    = html_entity_decode( (string) ( get_post_meta( $c->ID, 'zemin_tipi', true ) ?: 'Olimpik Zemin' ), ENT_QUOTES, 'UTF-8' );
        $ozellik_raw   = html_entity_decode( (string) get_post_meta( $c->ID, 'ozellikler', true ), ENT_QUOTES, 'UTF-8' );

        $courts_list[] = array(
            'id'            => (int) $c->ID,
            'post_id'       => (int) $c->ID,
            'slug'          => (string) $c->post_name,
            'title'         => html_entity_decode( get_the_title( $c->ID ), ENT_QUOTES, 'UTF-8' ),
            'konum_tipi'    => $konum_tipi,
            'alan_tipi'     => $konum_tipi,
            'konum_label'   => html_entity_decode( function_exists( 'ls_get_location_label' ) ? ls_get_location_label( $konum_tipi ) : $konum_tipi, ENT_QUOTES, 'UTF-8' ),
            'spor_dali'     => $spor_dali,
            'spor_label'    => html_entity_decode( function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( $spor_dali ) : $spor_dali, ENT_QUOTES, 'UTF-8' ),
            'saatlik_ucret' => $saatlik_ucret,
            'price'         => $saatlik_ucret,
            'kapasite'      => $kapasite,
            'capacity'      => $kapasite,
            'zemin_tipi'    => $zemin_tipi,
            'ozellikler'    => array_values( array_filter( array_map( 'trim', explode( "\n", $ozellik_raw ) ) ) ),
            'image'         => function_exists( 'ls_get_salon_image' ) ? ls_get_salon_image( $c->ID ) : '',
            'permalink'     => get_permalink( $c->ID ),
        );
    }

    $zone_courts = ls_resolve_3d_map_zone_courts( $courts_list );

    return array(
        'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
        'nonce'         => wp_create_nonce( 'ls_booking_nonce' ),
        'isLoggedIn'    => is_user_logged_in(),
        'loginUrl'      => ls_get_page_url( 'giris-yap' ),
        'dashboardUrl'  => ls_get_page_url( 'uye-paneli' ),
        'todayDate'     => current_time( 'Y-m-d' ),
        'tomorrowDate'  => gmdate( 'Y-m-d', strtotime( '+1 day' ) ),
        'timeSlots'     => function_exists( 'ls_get_daily_time_slots' ) ? ls_get_daily_time_slots() : array(),
        'amenityImages' => array(
            'soyunma' => function_exists( 'ls_get_amenity_image' ) ? ls_get_amenity_image( 'soyunma' ) : '',
            'dus'     => function_exists( 'ls_get_amenity_image' ) ? ls_get_amenity_image( 'dus' ) : '',
            'otopark' => function_exists( 'ls_get_amenity_image' ) ? ls_get_amenity_image( 'otopark' ) : '',
            'kafe'    => function_exists( 'ls_get_amenity_image' ) ? ls_get_amenity_image( 'kafe' ) : '',
            'hero'    => function_exists( 'ls_get_hero_image' ) ? ls_get_hero_image() : '',
        ),
        'courts'        => $courts_list,
        'zoneCourts'    => $zone_courts,
        'trainers'      => $trainers_list,
    );
}

/**
 * Render the reusable Turkish 3D Court Studio Modal on Homepage and Courts/Halls views.
 */
function ls_render_court_studio_modal() {
    if ( function_exists( 'ls_is_feature_enabled' ) && ! ls_is_feature_enabled( 'court_studio_3d' ) ) {
        return;
    }
    if ( ! ( is_front_page() || is_home() || is_page( 'salonlar-ve-kiralama' ) || is_post_type_archive( 'salon' ) || is_singular( 'salon' ) ) ) {
        return;
    }
    ?>
    <div
        id="ls-court-studio-modal"
        class="ls-studio-backdrop"
        role="dialog"
        aria-modal="true"
        aria-labelledby="ls-studio-title"
        aria-hidden="true"
    >
        <div class="ls-studio-dialog">
            <!-- Top Studio Header & Camera Presets -->
            <header class="ls-studio-header">
                <div class="ls-studio-title-group">
                    <div class="ls-flex-wrap" style="gap: 0.45rem;">
                        <span id="ls-studio-location-badge" class="ls-badge ls-badge--accent">Açık Alan</span>
                        <span id="ls-studio-sport-badge" class="ls-badge">Futbol</span>
                    </div>
                    <h2 id="ls-studio-title" class="ls-studio-heading">3D Saha İnceleme Stüdyosu</h2>
                </div>

                <div class="ls-studio-controls" role="toolbar" aria-label="3D Kamera Açıları ve Aydınlatma">
                    <button type="button" class="ls-studio-pill is-active" data-studio-preset="overview">Genel Açı</button>
                    <button type="button" class="ls-studio-pill" data-studio-preset="courtside">Saha İçi Görünüm</button>
                    <button type="button" class="ls-studio-pill" data-studio-preset="top">Üstten Bakış</button>
                    <button type="button" class="ls-studio-pill" id="ls-studio-light-btn" aria-pressed="false">Gece / Gündüz Işığı</button>
                    <button type="button" class="ls-studio-pill is-active" id="ls-studio-autorotate-btn" aria-pressed="true">Otomatik Döndür</button>
                    <button type="button" class="ls-studio-close" id="ls-studio-close-btn" aria-label="3D Stüdyoyu Kapat">✕</button>
                </div>
            </header>

            <!-- 3D Diorama Viewport -->
            <div class="ls-studio-stage">
                <div id="ls-studio-canvas-mount" class="ls-studio-canvas-mount"></div>
                <div class="ls-studio-hint" aria-hidden="true">
                    <span>Sürükle: 360° Döndür • Tekerlek: Yakınlaştır</span>
                </div>
            </div>

            <!-- Bottom Glass Details & Booking Bar -->
            <footer class="ls-studio-footer">
                <div class="ls-studio-specs">
                    <div class="ls-studio-spec">
                        <span class="ls-studio-spec__label">SAHA / SALON</span>
                        <strong id="ls-studio-footer-name" class="ls-studio-spec__val">—</strong>
                    </div>
                    <div class="ls-studio-spec">
                        <span class="ls-studio-spec__label">KAPASİTE</span>
                        <strong id="ls-studio-footer-capacity" class="ls-studio-spec__val">—</strong>
                    </div>
                    <div class="ls-studio-spec">
                        <span class="ls-studio-spec__label">SAATLİK ÜCRET</span>
                        <strong id="ls-studio-footer-price" class="ls-studio-spec__val ls-studio-spec__val--accent">—</strong>
                    </div>
                </div>

                <div class="ls-studio-actions">
                    <button type="button" id="ls-studio-reserve-btn" class="ls-btn ls-btn--primary ls-btn--lg">
                        Bu Sahayı Rezerve Et
                    </button>
                </div>
            </footer>
        </div>
    </div>
    <?php
}
add_action( 'wp_footer', 'ls_render_court_studio_modal', 15 );

/**
 * Render the global Apple Spotlight Quick Search Palette (`Ctrl + K`) in footer.
 */
function ls_render_spotlight_modal() {
    if ( function_exists( 'ls_is_feature_enabled' ) && ! ls_is_feature_enabled( 'spotlight_search' ) ) {
        return;
    }
    ?>
    <div
        id="ls-spotlight-modal"
        class="ls-spotlight-backdrop"
        role="dialog"
        aria-modal="true"
        aria-label="Hızlı Arama (Spotlight)"
        aria-hidden="true"
    >
        <div class="ls-spotlight-dialog">
            <div class="ls-spotlight-searchbar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input
                    type="search"
                    id="ls-spotlight-input"
                    class="ls-spotlight-input"
                    placeholder="Saha, antrenör, PT paketi veya Kalori Lab ara..."
                    autocomplete="off"
                    aria-label="Hızlı Arama Girdisi"
                >
                <kbd class="ls-kbd">ESC</kbd>
            </div>
            <div id="ls-spotlight-results" class="ls-spotlight-results" role="listbox" aria-label="Arama Sonuçları"></div>
            <div class="ls-spotlight-footer" aria-hidden="true">
                <span>↑↓ Gezin • Enter Seç • Esc Kapat</span>
                <span>Legendary Sports Spotlight</span>
            </div>
        </div>
    </div>
    <?php
}
add_action( 'wp_footer', 'ls_render_spotlight_modal', 18 );

/**
 * Render the branded Mandatory Login Prompt Modal for logged-out visitors.
 * Displays direct "Giriş Yap" and "Kayıt Ol" buttons with `?redirect_to=` return URL.
 */
function ls_render_mandatory_login_modal() {
    if ( is_user_logged_in() ) {
        return;
    }

    $current_url   = ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . ( $_SERVER['REQUEST_URI'] ?? '/' );
    $login_link    = add_query_arg( 'redirect_to', rawurlencode( $current_url ), ls_get_page_url( 'giris-yap' ) );
    $register_link = add_query_arg( 'redirect_to', rawurlencode( $current_url ), ls_get_page_url( 'kayit-ol' ) );
    ?>
    <div
        id="ls-login-required-modal"
        class="ls-modal-backdrop"
        role="dialog"
        aria-modal="true"
        aria-labelledby="ls-lr-title"
        aria-hidden="true"
    >
        <div class="ls-modal-dialog ls-glass-panel" style="max-width: 480px;">
            <div class="ls-flex-between" style="padding-bottom: 0.85rem; border-bottom: 1px solid var(--ls-border-subtle);">
                <span class="ls-badge ls-badge--accent">ÜYELİK GEREKLİ</span>
                <button type="button" id="ls-lr-close-btn" class="ls-modal-close" aria-label="Pencereyi Kapat">✕</button>
            </div>

            <div class="ls-flex-col ls-gap-xs">
                <h2 id="ls-lr-title" class="ls-heading-3">Bu işlem için üye girişi yapmanız gerekmektedir.</h2>
                <p id="ls-lr-desc" style="font-size: 0.92rem; color: var(--ls-secondary);">
                    Rezervasyon, PT randevusu, üyelik aktivasyonu ve maç katılımı için lütfen üye girişi yapın veya ücretsiz hesabınızı oluşturun. Giriş sonrası otomatik olarak bu sayfaya döneceksiniz.
                </p>
            </div>

            <div class="ls-grid-2" style="gap: 0.85rem; padding-top: 0.25rem;">
                <a id="ls-lr-login-link" href="<?php echo esc_url( $login_link ); ?>" class="ls-btn ls-btn--primary ls-btn--lg ls-btn--full">
                    Giriş Yap
                </a>
                <a id="ls-lr-register-link" href="<?php echo esc_url( $register_link ); ?>" class="ls-btn ls-btn--secondary ls-btn--lg ls-btn--full">
                    Kayıt Ol
                </a>
            </div>
        </div>
    </div>
    <?php
}
add_action( 'wp_footer', 'ls_render_mandatory_login_modal', 17 );

/**
 * Helper to retrieve permalink of a seeded Turkish page by slug.
 *
 * @param string $slug Page slug.
 * @return string URL.
 */
function ls_get_page_url( $slug ) {
    $page = get_page_by_path( $slug );
    if ( $page instanceof WP_Post ) {
        return get_permalink( $page->ID );
    }
    return home_url( '/' . trim( $slug, '/' ) . '/' );
}

/**
 * Load modular theme architecture files from /inc/.
 */
$ls_inc_modules = array(
    '/inc/database.php',
    '/inc/cpt.php',
    '/inc/wp-admin-panel.php',
    '/inc/qr-turnstile.php',
    '/inc/matchmaking.php',
    '/inc/leaderboard.php',
    '/inc/reviews.php',
    '/inc/media-helper.php',
    '/inc/email-notifications.php',
    '/inc/seeder.php',
    '/inc/auth.php',
    '/inc/ajax-bookings.php',
    '/inc/notifications.php',
    '/inc/accessibility.php',
);

foreach ( $ls_inc_modules as $ls_module ) {
    $ls_module_path = LS_THEME_DIR . $ls_module;
    if ( file_exists( $ls_module_path ) ) {
        require_once $ls_module_path;
    }
}

/**
 * Run Database Creation and Auto-Seeder on theme switch OR first request if not initialized yet.
 */
function ls_initialize_theme_system() {
    if ( function_exists( 'ls_create_custom_tables' ) ) {
        ls_create_custom_tables();
    }
    if ( function_exists( 'ls_maybe_seed_demo_data' ) ) {
        ls_maybe_seed_demo_data();
    }
}
add_action( 'after_switch_theme', 'ls_initialize_theme_system' );
add_action( 'init', 'ls_initialize_theme_system', 20 );
