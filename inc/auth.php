<?php
/**
 * Custom Turkish Authentication System
 *
 * Handles custom login, registration, logout, CSRF nonces, Turkish error messages,
 * and automatic template routing for Giriş Yap, Kayıt Ol, and Üye Paneli.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

$GLOBALS['ls_auth_error']   = '';
$GLOBALS['ls_auth_success'] = '';

/**
 * Generate a branded Turkish logout URL with CSRF nonce.
 *
 * @return string Logout URL.
 */
function ls_get_logout_url() {
    return wp_nonce_url(
        add_query_arg( 'ls_action', 'cikis_yap', home_url( '/' ) ),
        'ls_user_logout',
        'ls_logout_nonce'
    );
}

/**
 * Retrieve current auth error message if any.
 *
 * @return string
 */
function ls_get_auth_error() {
    return isset( $GLOBALS['ls_auth_error'] ) ? (string) $GLOBALS['ls_auth_error'] : '';
}

/**
 * Retrieve current auth success message if any.
 *
 * @return string
 */
function ls_get_auth_success() {
    return isset( $GLOBALS['ls_auth_success'] ) ? (string) $GLOBALS['ls_auth_success'] : '';
}

/**
 * Process custom Turkish Login, Registration, and Logout requests on `init`.
 */
function ls_handle_auth_requests() {
    // 1. Handle Custom Logout Request
    if ( isset( $_GET['ls_action'] ) && 'cikis_yap' === $_GET['ls_action'] ) {
        $nonce = isset( $_GET['ls_logout_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['ls_logout_nonce'] ) ) : '';
        if ( wp_verify_nonce( $nonce, 'ls_user_logout' ) ) {
            wp_logout();
            wp_safe_redirect( add_query_arg( 'cikis', 'basarili', ls_get_page_url( 'giris-yap' ) ) );
            exit;
        }
    }

    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['ls_auth_action'] ) ) {
        return;
    }

    $action = sanitize_text_field( wp_unslash( $_POST['ls_auth_action'] ) );

    // 2. Handle Custom Login Request
    if ( 'login' === $action ) {
        $nonce = isset( $_POST['ls_login_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ls_login_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'ls_user_login' ) ) {
            $GLOBALS['ls_auth_error'] = 'Güvenlik doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
            return;
        }

        $user_login    = isset( $_POST['user_login'] ) ? sanitize_text_field( wp_unslash( $_POST['user_login'] ) ) : '';
        $user_password = isset( $_POST['user_password'] ) ? (string) wp_unslash( $_POST['user_password'] ) : '';
        $remember      = ! empty( $_POST['remember'] );

        if ( '' === $user_login || '' === $user_password ) {
            $GLOBALS['ls_auth_error'] = 'Lütfen kullanıcı adı (veya e-posta) ve şifre alanlarını eksiksiz doldurun.';
            return;
        }

        // Support login via e-mail address or username.
        if ( is_email( $user_login ) ) {
            $user_obj = get_user_by( 'email', $user_login );
            if ( $user_obj instanceof WP_User ) {
                $user_login = $user_obj->user_login;
            }
        }

        $creds = array(
            'user_login'    => $user_login,
            'user_password' => $user_password,
            'remember'      => $remember,
        );

        $user = wp_signon( $creds, is_ssl() );

        if ( is_wp_error( $user ) ) {
            $GLOBALS['ls_auth_error'] = 'Girdiğiniz kullanıcı adı/e-posta veya şifre hatalı. Lütfen bilgilerinizi kontrol edin.';
            return;
        }

        wp_set_current_user( $user->ID );
        $redirect_raw = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';
        $safe_target  = '' !== $redirect_raw ? wp_validate_redirect( $redirect_raw, '' ) : '';

        if ( '' !== $safe_target ) {
            wp_safe_redirect( $safe_target );
        } elseif ( user_can( $user, 'manage_options' ) ) {
            wp_safe_redirect( admin_url( 'admin.php?page=legendary-yonetim' ) );
        } else {
            wp_safe_redirect( add_query_arg( 'giris', 'basarili', ls_get_page_url( 'uye-paneli' ) ) );
        }
        exit;
    }

    // 3. Handle Custom Registration Request
    if ( 'register' === $action ) {
        $nonce = isset( $_POST['ls_register_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ls_register_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'ls_user_register' ) ) {
            $GLOBALS['ls_auth_error'] = 'Güvenlik doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
            return;
        }

        $full_name         = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
        $user_login        = isset( $_POST['user_login'] ) ? sanitize_user( wp_unslash( $_POST['user_login'] ), true ) : '';
        $user_email        = isset( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '';
        $phone             = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
        $favorite_sport    = isset( $_POST['favorite_sport'] ) ? sanitize_text_field( wp_unslash( $_POST['favorite_sport'] ) ) : 'futbol';
        $initial_plan_id   = isset( $_POST['initial_plan'] ) ? sanitize_text_field( wp_unslash( $_POST['initial_plan'] ) ) : 'aylik_standart';
        $user_pass         = isset( $_POST['user_pass'] ) ? (string) wp_unslash( $_POST['user_pass'] ) : '';
        $is_quick_register = ! empty( $_POST['ls_quick_register'] );
        $user_pass_confirm = isset( $_POST['user_pass_confirm'] ) ? (string) wp_unslash( $_POST['user_pass_confirm'] ) : ( $is_quick_register ? $user_pass : '' );

        if ( '' === $full_name || '' === $user_login || '' === $user_email || '' === $user_pass ) {
            $GLOBALS['ls_auth_error'] = 'Lütfen tüm zorunlu kayıt alanlarını (Ad Soyad, Kullanıcı Adı, E-Posta ve Şifre) doldurun.';
            return;
        }

        if ( ! is_email( $user_email ) ) {
            $GLOBALS['ls_auth_error'] = 'Lütfen geçerli bir e-posta adresi girin.';
            return;
        }

        if ( strlen( $user_pass ) < 6 ) {
            $GLOBALS['ls_auth_error'] = 'Güvenliğiniz için şifreniz en az 6 karakter uzunluğunda olmalıdır.';
            return;
        }

        if ( $user_pass !== $user_pass_confirm ) {
            $GLOBALS['ls_auth_error'] = 'Girdiğiniz şifreler birbiriyle eşleşmiyor. Lütfen kontrol edin.';
            return;
        }

        if ( username_exists( $user_login ) ) {
            $GLOBALS['ls_auth_error'] = 'Bu kullanıcı adı zaten kayıtlı. Lütfen farklı bir kullanıcı adı seçin.';
            return;
        }

        if ( email_exists( $user_email ) ) {
            $GLOBALS['ls_auth_error'] = 'Bu e-posta adresiyle kayıtlı bir üyelik zaten mevcut. Giriş yapmayı deneyebilirsiniz.';
            return;
        }

        $name_parts = explode( ' ', $full_name, 2 );
        $first_name = $name_parts[0];
        $last_name  = isset( $name_parts[1] ) ? $name_parts[1] : '';

        $user_id = wp_insert_user(
            array(
                'user_login'   => $user_login,
                'user_pass'    => $user_pass,
                'user_email'   => $user_email,
                'first_name'   => $first_name,
                'last_name'    => $last_name,
                'display_name' => $full_name,
                'role'         => 'subscriber',
            )
        );

        if ( is_wp_error( $user_id ) ) {
            $GLOBALS['ls_auth_error'] = 'Üyelik oluşturulurken bir hata meydana geldi: ' . $user_id->get_error_message();
            return;
        }

        update_user_meta( $user_id, 'ls_phone', $phone );
        update_user_meta( $user_id, 'ls_favorite_sport', $favorite_sport );

        // Automatically create the member's initial subscription and QR code token.
        if ( function_exists( 'ls_create_user_membership' ) && function_exists( 'ls_get_membership_plans_catalog' ) ) {
            $catalog       = ls_get_membership_plans_catalog();
            $selected_plan = $catalog[0];
            foreach ( $catalog as $plan ) {
                if ( $plan['id'] === $initial_plan_id ) {
                    $selected_plan = $plan;
                    break;
                }
            }

            $sport_label = function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( $favorite_sport ) : 'Tüm Branşlar';
            ls_create_user_membership(
                $user_id,
                $sport_label,
                $selected_plan['plan_name'],
                (int) $selected_plan['duration_months'],
                (float) $selected_plan['price']
            );
        }

        // Send branded Turkish Welcome Email automatically on new registration.
        if ( function_exists( 'ls_send_branded_email' ) ) {
            $welcome_body = sprintf(
                '<p>Merhaba <strong>%s</strong>,</p>
                <p><strong>Legendary Sports</strong> ailesine hoş geldiniz! Üyelik hesabınız ve size özel <strong>3B Dijital QR Üyelik Kartınız</strong> başarıyla oluşturuldu.</p>
                <p>Artık açık hava sahalarımızı ve iki katlı kapalı spor salonlarımızı online kiralayabilir, uzman antrenörlerimizle bireysel veya grupsal PT randevusu alabilirsiniz.</p>',
                esc_html( $full_name )
            );
            ls_send_branded_email(
                $user_email,
                'Legendary Sports Ailesine Hoş Geldiniz!',
                'Üyeliğiniz Başarıyla Oluşturuldu',
                $welcome_body,
                'Üye Paneline Git',
                ls_get_page_url( 'uye-paneli' )
            );
        }

        // Automatically authenticate the newly registered user.
        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id, true, is_ssl() );

        $redirect_raw = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';
        $safe_target  = '' !== $redirect_raw ? wp_validate_redirect( $redirect_raw, '' ) : '';

        if ( '' !== $safe_target ) {
            wp_safe_redirect( $safe_target );
        } else {
            wp_safe_redirect( add_query_arg( 'kayit', 'basarili', ls_get_page_url( 'uye-paneli' ) ) );
        }
        exit;
    }
}
add_action( 'init', 'ls_handle_auth_requests', 25 );

/**
 * Force custom page templates by slug even if page template meta was not manually set.
 *
 * @param string $template Current template path.
 * @return string Filtered template path.
 */
function ls_route_custom_page_templates( $template ) {
    $slug_map = array(
        'giris-yap'            => '/page-giris.php',
        'kayit-ol'             => '/page-kayit.php',
        'uye-paneli'           => '/page-uye-paneli.php',
        'pt-paketler'          => '/page-pt-paketler.php',
        'antrenorler'          => '/page-antrenorler.php',
        'salonlar-ve-kiralama' => '/page-salonlar.php',
        'mac-bul'              => '/page-mac-bul.php',
        'uyelik-planlari'      => '/page-uyelik-planlari.php',
    );

    foreach ( $slug_map as $slug => $rel_path ) {
        if ( is_page( $slug ) && file_exists( LS_THEME_DIR . $rel_path ) ) {
            return LS_THEME_DIR . $rel_path;
        }
    }

    if ( is_post_type_archive( 'antrenor' ) && file_exists( LS_THEME_DIR . '/page-antrenorler.php' ) ) {
        return LS_THEME_DIR . '/page-antrenorler.php';
    }
    if ( is_post_type_archive( 'salon' ) && file_exists( LS_THEME_DIR . '/page-salonlar.php' ) ) {
        return LS_THEME_DIR . '/page-salonlar.php';
    }
    if ( is_post_type_archive( 'pt_paket' ) && file_exists( LS_THEME_DIR . '/page-pt-paketler.php' ) ) {
        return LS_THEME_DIR . '/page-pt-paketler.php';
    }

    return $template;
}
add_filter( 'template_include', 'ls_route_custom_page_templates' );
