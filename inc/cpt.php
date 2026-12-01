<?php
/**
 * Custom Post Types & Meta Boxes
 *
 * Registers `antrenor`, `salon`, and `pt_paket` CPTs with Turkish labels and secure meta boxes.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return standard Turkish sport branches supported across the facility.
 *
 * @return array<string, string>
 */
function ls_get_sport_branches() {
    return array(
        'futbol'      => 'Futbol',
        'basketbol'   => 'Basketbol',
        'tenis'       => 'Tenis',
        'voleybol'    => 'Voleybol',
        'yuzme'       => 'Yüzme',
        'boks'        => 'Boks',
        'fitness'     => 'Fitness & Gym',
        'masa_tenisi' => 'Masa Tenisi',
    );
}

/**
 * Return architectural facility location types in Turkish.
 *
 * @return array<string, string>
 */
function ls_get_location_types() {
    return array(
        'acik'  => 'Açık Alan Kampüsü',
        'kat_1' => 'Ana Bina — 1. Kat (Kapalı Salonlar)',
        'kat_2' => 'Ana Bina — 2. Kat (Fitness & Kulüp)',
    );
}

/**
 * Return human-readable Turkish label for a sport branch key.
 *
 * @param string $key Sport key.
 * @return string Turkish label.
 */
function ls_get_sport_label( $key ) {
    $branches = ls_get_sport_branches();
    return isset( $branches[ $key ] ) ? $branches[ $key ] : $key;
}

/**
 * Return human-readable Turkish label for a location type key.
 *
 * @param string $key Location key.
 * @return string Turkish label.
 */
function ls_get_location_label( $key ) {
    $locations = ls_get_location_types();
    return isset( $locations[ $key ] ) ? $locations[ $key ] : $key;
}

/**
 * Register `antrenor`, `salon`, and `pt_paket` Custom Post Types.
 */
function ls_register_custom_post_types() {
    // 1. Antrenör (Trainers)
    register_post_type(
        'antrenor',
        array(
            'labels'       => array(
                'name'               => 'Antrenörler',
                'singular_name'      => 'Antrenör',
                'menu_name'          => 'Antrenörler',
                'add_new'            => 'Yeni Antrenör Ekle',
                'add_new_item'       => 'Yeni Antrenör Profili Ekle',
                'edit_item'          => 'Antrenör Profilini Düzenle',
                'new_item'           => 'Yeni Antrenör',
                'view_item'          => 'Antrenörü Görüntüle',
                'search_items'       => 'Antrenör Ara',
                'not_found'          => 'Antrenör bulunamadı',
                'not_found_in_trash' => 'Çöp kutusunda antrenör bulunamadı',
            ),
            'public'       => true,
            'has_archive'  => true,
            'rewrite'      => array( 'slug' => 'antrenor' ),
            'menu_icon'    => 'dashicons-groups',
            'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
            'show_in_rest' => true,
        )
    );

    // 2. Salon ve Sahalar (Courts & Halls)
    register_post_type(
        'salon',
        array(
            'labels'       => array(
                'name'               => 'Salonlar ve Sahalar',
                'singular_name'      => 'Salon / Saha',
                'menu_name'          => 'Salon & Sahalar',
                'add_new'            => 'Yeni Saha / Salon Ekle',
                'add_new_item'       => 'Yeni Spor Sahası veya Salonu Ekle',
                'edit_item'          => 'Saha / Salon Bilgilerini Düzenle',
                'new_item'           => 'Yeni Saha / Salon',
                'view_item'          => 'Saha / Salonu Görüntüle',
                'search_items'       => 'Saha veya Salon Ara',
                'not_found'          => 'Saha veya salon bulunamadı',
                'not_found_in_trash' => 'Çöp kutusunda saha veya salon bulunamadı',
            ),
            'public'       => true,
            'has_archive'  => true,
            'rewrite'      => array( 'slug' => 'salon' ),
            'menu_icon'    => 'dashicons-building',
            'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
            'show_in_rest' => true,
        )
    );

    // 3. PT Paketleri (Personal Training Packages)
    register_post_type(
        'pt_paket',
        array(
            'labels'       => array(
                'name'               => 'PT Paketleri',
                'singular_name'      => 'PT Paketi',
                'menu_name'          => 'PT Paketleri',
                'add_new'            => 'Yeni PT Paketi Ekle',
                'add_new_item'       => 'Yeni PT Eğitim Paketi Ekle',
                'edit_item'          => 'PT Paketini Düzenle',
                'new_item'           => 'Yeni PT Paketi',
                'view_item'          => 'PT Paketini Görüntüle',
                'search_items'       => 'PT Paketi Ara',
                'not_found'          => 'PT paketi bulunamadı',
                'not_found_in_trash' => 'Çöp kutusunda PT paketi bulunamadı',
            ),
            'public'       => true,
            'has_archive'  => true,
            'rewrite'      => array( 'slug' => 'pt-paketi' ),
            'menu_icon'    => 'dashicons-awards',
            'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
            'show_in_rest' => true,
        )
    );
}
add_action( 'init', 'ls_register_custom_post_types' );

/**
 * Register Meta Boxes for all 3 Custom Post Types.
 */
function ls_register_meta_boxes() {
    add_meta_box(
        'ls_antrenor_meta',
        'Antrenör Uzmanlık, Özgeçmiş, Sertifika ve Takvim Bilgileri',
        'ls_render_antrenor_meta_box',
        'antrenor',
        'normal',
        'high'
    );

    add_meta_box(
        'ls_salon_meta',
        'Saha / Salon Mimari Konum, Ücret ve Kapasite Bilgileri',
        'ls_render_salon_meta_box',
        'salon',
        'normal',
        'high'
    );

    add_meta_box(
        'ls_pt_paket_meta',
        'PT Paketi Antrenman Tipi, Seans, Fiyat ve Kapsam Bilgileri',
        'ls_render_pt_paket_meta_box',
        'pt_paket',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'ls_register_meta_boxes' );

/**
 * Render Meta Box for `antrenor` CPT.
 *
 * @param WP_Post $post Current post object.
 */
function ls_render_antrenor_meta_box( $post ) {
    wp_nonce_field( 'ls_save_antrenor_meta', 'ls_antrenor_nonce' );

    $spor_dali     = get_post_meta( $post->ID, 'spor_dali', true );
    $uzmanlik      = get_post_meta( $post->ID, 'uzmanlik', true );
    $ozgecmis      = get_post_meta( $post->ID, 'ozgecmis', true );
    $sertifikalar  = get_post_meta( $post->ID, 'sertifikalar', true );
    $musait_gunler = get_post_meta( $post->ID, 'musait_gunler', true );
    $deneyim_yili  = get_post_meta( $post->ID, 'deneyim_yili', true );
    $branches      = ls_get_sport_branches();
    ?>
    <table class="form-table" role="presentation">
        <tr>
            <th><label for="ls_antrenor_spor_dali">Ana Spor Branşı</label></th>
            <td>
                <select name="spor_dali" id="ls_antrenor_spor_dali" class="regular-text">
                    <?php foreach ( $branches as $key => $label ) : ?>
                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $spor_dali, $key ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        <tr>
            <th><label for="ls_antrenor_uzmanlik">Uzmanlık Alanı</label></th>
            <td>
                <input type="text" name="uzmanlik" id="ls_antrenor_uzmanlik" value="<?php echo esc_attr( $uzmanlik ); ?>" class="large-text" placeholder="Örn: UEFA A Lisanslı Taktik & Atletik Performans Koçu">
            </td>
        </tr>
        <tr>
            <th><label for="ls_antrenor_deneyim">Deneyim (Yıl)</label></th>
            <td>
                <input type="number" name="deneyim_yili" id="ls_antrenor_deneyim" value="<?php echo esc_attr( $deneyim_yili ? $deneyim_yili : 8 ); ?>" class="small-text" min="1" max="50">
            </td>
        </tr>
        <tr>
            <th><label for="ls_antrenor_ozgecmis">Özgeçmiş (Bio / CV)</label></th>
            <td>
                <textarea name="ozgecmis" id="ls_antrenor_ozgecmis" rows="4" class="large-text"><?php echo esc_textarea( $ozgecmis ); ?></textarea>
            </td>
        </tr>
        <tr>
            <th><label for="ls_antrenor_sertifikalar">Sertifika ve Belgeler (Her satıra bir belge)</label></th>
            <td>
                <textarea name="sertifikalar" id="ls_antrenor_sertifikalar" rows="4" class="large-text" placeholder="UEFA A Antrenörlük Lisansı&#10;TFF Atletik Performans Uzmanlığı Belgesi"><?php echo esc_textarea( $sertifikalar ); ?></textarea>
            </td>
        </tr>
        <tr>
            <th><label for="ls_antrenor_musait_gunler">Müsait Günler ve Saatler</label></th>
            <td>
                <input type="text" name="musait_gunler" id="ls_antrenor_musait_gunler" value="<?php echo esc_attr( $musait_gunler ); ?>" class="large-text" placeholder="Pazartesi, Çarşamba, Cuma, Cumartesi (09:00 - 21:00)">
            </td>
        </tr>
    </table>
    <?php
}

/**
 * Render Meta Box for `salon` CPT.
 *
 * @param WP_Post $post Current post object.
 */
function ls_render_salon_meta_box( $post ) {
    wp_nonce_field( 'ls_save_salon_meta', 'ls_salon_nonce' );

    $konum_tipi    = get_post_meta( $post->ID, 'konum_tipi', true );
    $spor_dali     = get_post_meta( $post->ID, 'spor_dali', true );
    $saatlik_ucret = get_post_meta( $post->ID, 'saatlik_ucret', true );
    $kapasite      = get_post_meta( $post->ID, 'kapasite', true );
    $ozellikler    = get_post_meta( $post->ID, 'ozellikler', true );
    $zemin_tipi    = get_post_meta( $post->ID, 'zemin_tipi', true );

    $locations = ls_get_location_types();
    $branches  = ls_get_sport_branches();
    ?>
    <table class="form-table" role="presentation">
        <tr>
            <th><label for="ls_salon_konum_tipi">Mimari Konum / Kat</label></th>
            <td>
                <select name="konum_tipi" id="ls_salon_konum_tipi" class="regular-text">
                    <?php foreach ( $locations as $key => $label ) : ?>
                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $konum_tipi, $key ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        <tr>
            <th><label for="ls_salon_spor_dali">Spor Branşı</label></th>
            <td>
                <select name="spor_dali" id="ls_salon_spor_dali" class="regular-text">
                    <?php foreach ( $branches as $key => $label ) : ?>
                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $spor_dali, $key ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        <tr>
            <th><label for="ls_salon_saatlik_ucret">Saatlik Kiralama Ücreti (TL)</label></th>
            <td>
                <input type="number" name="saatlik_ucret" id="ls_salon_saatlik_ucret" value="<?php echo esc_attr( $saatlik_ucret ); ?>" class="regular-text" min="0" step="50">
            </td>
        </tr>
        <tr>
            <th><label for="ls_salon_kapasite">Kapasite (Kişi / Oyuncu)</label></th>
            <td>
                <input type="text" name="kapasite" id="ls_salon_kapasite" value="<?php echo esc_attr( $kapasite ); ?>" class="regular-text" placeholder="Örn: 14 Oyuncu (7v7)">
            </td>
        </tr>
        <tr>
            <th><label for="ls_salon_zemin_tipi">Zemin &amp; Mimari Standart</label></th>
            <td>
                <input type="text" name="zemin_tipi" id="ls_salon_zemin_tipi" value="<?php echo esc_attr( $zemin_tipi ); ?>" class="large-text" placeholder="Örn: FIFA Quality Pro Hibrit Çim & LED Projektör">
            </td>
        </tr>
        <tr>
            <th><label for="ls_salon_ozellikler">Saha / Salon Özellikleri (Virgül veya satır ile ayırın)</label></th>
            <td>
                <textarea name="ozellikler" id="ls_salon_ozellikler" rows="4" class="large-text"><?php echo esc_textarea( $ozellikler ); ?></textarea>
            </td>
        </tr>
    </table>
    <?php
}

/**
 * Render Meta Box for `pt_paket` CPT.
 *
 * @param WP_Post $post Current post object.
 */
function ls_render_pt_paket_meta_box( $post ) {
    wp_nonce_field( 'ls_save_pt_paket_meta', 'ls_pt_paket_nonce' );

    $antrenman_tipi = get_post_meta( $post->ID, 'antrenman_tipi', true );
    $spor_dali      = get_post_meta( $post->ID, 'spor_dali', true );
    $fiyat          = get_post_meta( $post->ID, 'fiyat', true );
    $seans_sayisi   = get_post_meta( $post->ID, 'seans_sayisi', true );
    $gunler         = get_post_meta( $post->ID, 'gunler', true );
    $kapsam_icerik  = get_post_meta( $post->ID, 'kapsam_icerik', true );
    $seans_suresi   = get_post_meta( $post->ID, 'seans_suresi', true );
    $branches       = ls_get_sport_branches();
    ?>
    <table class="form-table" role="presentation">
        <tr>
            <th><label for="ls_pt_antrenman_tipi">Antrenman Tipi</label></th>
            <td>
                <select name="antrenman_tipi" id="ls_pt_antrenman_tipi" class="regular-text">
                    <option value="bireysel" <?php selected( $antrenman_tipi, 'bireysel' ); ?>>Bireysel Antrenman (1-on-1 Özel PT)</option>
                    <option value="grupsal" <?php selected( $antrenman_tipi, 'grupsal' ); ?>>Grupsal Antrenman (Küçük Grup Akademisi)</option>
                </select>
            </td>
        </tr>
        <tr>
            <th><label for="ls_pt_spor_dali">İlgili Spor Branşı</label></th>
            <td>
                <select name="spor_dali" id="ls_pt_spor_dali" class="regular-text">
                    <option value="tum_branslar" <?php selected( $spor_dali, 'tum_branslar' ); ?>>Tüm Spor Branşları (Seçmeli)</option>
                    <?php foreach ( $branches as $key => $label ) : ?>
                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $spor_dali, $key ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        <tr>
            <th><label for="ls_pt_fiyat">Paket Toplam Ücreti (TL)</label></th>
            <td>
                <input type="number" name="fiyat" id="ls_pt_fiyat" value="<?php echo esc_attr( $fiyat ); ?>" class="regular-text" min="0" step="100">
            </td>
        </tr>
        <tr>
            <th><label for="ls_pt_seans_sayisi">Toplam Seans Sayısı</label></th>
            <td>
                <input type="number" name="seans_sayisi" id="ls_pt_seans_sayisi" value="<?php echo esc_attr( $seans_sayisi ); ?>" class="small-text" min="1" max="100">
            </td>
        </tr>
        <tr>
            <th><label for="ls_pt_seans_suresi">Seans Süresi</label></th>
            <td>
                <input type="text" name="seans_suresi" id="ls_pt_seans_suresi" value="<?php echo esc_attr( $seans_suresi ? $seans_suresi : '60 Dakika' ); ?>" class="regular-text">
            </td>
        </tr>
        <tr>
            <th><label for="ls_pt_gunler">Antrenman Günleri ve Programı</label></th>
            <td>
                <input type="text" name="gunler" id="ls_pt_gunler" value="<?php echo esc_attr( $gunler ); ?>" class="large-text" placeholder="Örn: Haftada 3 Gün (Pazartesi - Çarşamba - Cuma)">
            </td>
        </tr>
        <tr>
            <th><label for="ls_pt_kapsam_icerik">Eğitim Kapsamı ve İçeriği (Her satıra bir madde)</label></th>
            <td>
                <textarea name="kapsam_icerik" id="ls_pt_kapsam_icerik" rows="5" class="large-text"><?php echo esc_textarea( $kapsam_icerik ); ?></textarea>
            </td>
        </tr>
    </table>
    <?php
}

/**
 * Save Custom Meta Box fields securely on post save.
 *
 * @param int $post_id Post ID.
 */
function ls_save_custom_meta_boxes( $post_id ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    // 1. Save Antrenör Meta
    if ( isset( $_POST['ls_antrenor_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ls_antrenor_nonce'] ) ), 'ls_save_antrenor_meta' ) ) {
        $text_fields = array( 'spor_dali', 'uzmanlik', 'musait_gunler' );
        foreach ( $text_fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_post_meta( $post_id, $field, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) );
            }
        }
        if ( isset( $_POST['deneyim_yili'] ) ) {
            update_post_meta( $post_id, 'deneyim_yili', absint( $_POST['deneyim_yili'] ) );
        }
        $textarea_fields = array( 'ozgecmis', 'sertifikalar' );
        foreach ( $textarea_fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_post_meta( $post_id, $field, sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) ) );
            }
        }
    }

    // 2. Save Salon Meta
    if ( isset( $_POST['ls_salon_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ls_salon_nonce'] ) ), 'ls_save_salon_meta' ) ) {
        $text_fields = array( 'konum_tipi', 'spor_dali', 'kapasite', 'zemin_tipi' );
        foreach ( $text_fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_post_meta( $post_id, $field, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) );
            }
        }
        if ( isset( $_POST['saatlik_ucret'] ) ) {
            update_post_meta( $post_id, 'saatlik_ucret', absint( $_POST['saatlik_ucret'] ) );
        }
        if ( isset( $_POST['ozellikler'] ) ) {
            update_post_meta( $post_id, 'ozellikler', sanitize_textarea_field( wp_unslash( $_POST['ozellikler'] ) ) );
        }
    }

    // 3. Save PT Paket Meta
    if ( isset( $_POST['ls_pt_paket_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ls_pt_paket_nonce'] ) ), 'ls_save_pt_paket_meta' ) ) {
        $text_fields = array( 'antrenman_tipi', 'spor_dali', 'gunler', 'seans_suresi' );
        foreach ( $text_fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_post_meta( $post_id, $field, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) );
            }
        }
        if ( isset( $_POST['fiyat'] ) ) {
            update_post_meta( $post_id, 'fiyat', absint( $_POST['fiyat'] ) );
        }
        if ( isset( $_POST['seans_sayisi'] ) ) {
            update_post_meta( $post_id, 'seans_sayisi', absint( $_POST['seans_sayisi'] ) );
        }
        if ( isset( $_POST['kapsam_icerik'] ) ) {
            update_post_meta( $post_id, 'kapsam_icerik', sanitize_textarea_field( wp_unslash( $_POST['kapsam_icerik'] ) ) );
        }
    }
}
add_action( 'save_post', 'ls_save_custom_meta_boxes' );
