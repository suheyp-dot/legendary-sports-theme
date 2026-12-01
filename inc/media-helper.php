<?php
/**
 * Local Media & Image Resolution Helper (`/inc/media-helper.php`)
 *
 * Automatically resolves high-resolution local offline images for Hero, Trainers,
 * Courts/Salons, and Facility Amenities, safely encoding spaces (e.g. `spor salonu`).
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

/**
 * Build a space-safe theme asset URL with cache-busting filemtime.
 *
 * @param string $rel Relative path inside theme starting with `/`.
 * @return string Encoded URL.
 */
function ls_theme_asset_url( $rel ) {
    $base = str_replace( ' ', '%20', get_template_directory_uri() );
    $url  = $base . $rel;
    $abs  = LS_THEME_DIR . $rel;
    if ( file_exists( $abs ) && filesize( $abs ) > 0 ) {
        $url .= '?v=' . filemtime( $abs );
    }
    return $url;
}

/**
 * Normalize a Turkish/slug sport key to match local image filenames.
 *
 * @param string $spor_dali Sport branch key.
 * @return string Normalized filename token.
 */
function ls_normalize_sport_image_key( $spor_dali ) {
    $key = strtolower( trim( (string) $spor_dali ) );
    $map = array(
        'futbol'      => 'futbol',
        'basketbol'   => 'basketbol',
        'tenis'       => 'tenis',
        'voleybol'    => 'voleybol',
        'yuzme'       => 'yuzme',
        'boks'        => 'boks',
        'fitness'     => 'fitness',
        'masa_tenisi' => 'masa-tenisi',
        'masa-tenisi' => 'masa-tenisi',
    );
    return isset( $map[ $key ] ) ? $map[ $key ] : 'fitness';
}

/**
 * Return local Hero Club background image URL.
 *
 * @return string Image URL.
 */
function ls_get_hero_image() {
    return ls_theme_asset_url( '/assets/images/hero/hero-club.jpg' );
}

/**
 * Resolve Trainer portrait image URL (Featured Image -> local sport-matched portrait).
 *
 * @param int $post_id Trainer post ID.
 * @return string Image URL.
 */
function ls_get_trainer_image( $post_id ) {
    $post_id = absint( $post_id );
    if ( $post_id > 0 ) {
        $thumb = get_the_post_thumbnail_url( $post_id, 'large' );
        if ( $thumb ) {
            return str_replace( ' ', '%20', $thumb );
        }
        $spor_dali = get_post_meta( $post_id, 'spor_dali', true );
    } else {
        $spor_dali = 'fitness';
    }

    $slug = ls_normalize_sport_image_key( $spor_dali );
    $rel  = '/assets/images/trainers/trainer-' . $slug . '.jpg';
    if ( file_exists( LS_THEME_DIR . $rel ) && filesize( LS_THEME_DIR . $rel ) > 15000 ) {
        return ls_theme_asset_url( $rel );
    }

    return ls_theme_asset_url( '/assets/images/trainers/trainer-futbol.jpg' );
}

/**
 * Resolve Salon / Court photo URL (Featured Image -> local sport-matched court image).
 *
 * @param int $post_id Salon post ID.
 * @return string Image URL.
 */
function ls_get_salon_image( $post_id ) {
    $post_id = absint( $post_id );
    if ( $post_id > 0 ) {
        $thumb = get_the_post_thumbnail_url( $post_id, 'large' );
        if ( $thumb ) {
            return str_replace( ' ', '%20', $thumb );
        }
        $spor_dali = get_post_meta( $post_id, 'spor_dali', true );
    } else {
        $spor_dali = 'futbol';
    }

    $slug = ls_normalize_sport_image_key( $spor_dali );
    $rel  = '/assets/images/salons/salon-' . $slug . '.jpg';
    if ( file_exists( LS_THEME_DIR . $rel ) && filesize( LS_THEME_DIR . $rel ) > 15000 ) {
        return ls_theme_asset_url( $rel );
    }

    return ls_theme_asset_url( '/assets/images/salons/salon-futbol.jpg' );
}

/**
 * Resolve Facility Amenity image URL by slug (`soyunma`, `dus`, `otopark`, `kafe`).
 *
 * @param string $slug Amenity slug.
 * @return string Image URL.
 */
function ls_get_amenity_image( $slug ) {
    $allowed = array( 'soyunma', 'dus', 'otopark', 'kafe' );
    $clean   = strtolower( trim( (string) $slug ) );
    if ( ! in_array( $clean, $allowed, true ) ) {
        $clean = 'kafe';
    }

    $rel = '/assets/images/amenities/amenity-' . $clean . '.jpg';
    if ( file_exists( LS_THEME_DIR . $rel ) && filesize( LS_THEME_DIR . $rel ) > 15000 ) {
        return ls_theme_asset_url( $rel );
    }

    return ls_theme_asset_url( '/assets/images/hero/hero-club.jpg' );
}
