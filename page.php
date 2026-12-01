<?php
/**
 * Default Page Template
 *
 * Displays standard WordPress pages with dynamically linked custom views if matched by slug.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

// Route specific seeded Turkish page slugs to their dedicated templates if they aren't using page-{slug}.php automatically.
$ls_page_routes = array(
    'giris-yap'            => '/page-giris.php',
    'kayit-ol'             => '/page-kayit.php',
    'uye-paneli'           => '/page-uye-paneli.php',
    'pt-paketler'          => '/page-pt-paketler.php',
    'antrenorler'          => '/page-antrenorler.php',
    'salonlar-ve-kiralama' => '/page-salonlar.php',
    'mac-bul'              => '/page-mac-bul.php',
    'uyelik-planlari'      => '/page-uyelik-planlari.php',
);
foreach ( $ls_page_routes as $ls_slug => $ls_tpl ) {
    if ( is_page( $ls_slug ) && file_exists( LS_THEME_DIR . $ls_tpl ) ) {
        include LS_THEME_DIR . $ls_tpl;
        return;
    }
}

get_header();
?>

<section class="ls-section">
    <div class="ls-container">
        <?php
        if ( have_posts() ) :
            while ( have_posts() ) :
                the_post();
                ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class( 'ls-glass-panel' ); ?> style="padding: clamp(2rem, 4vw, 3rem); display: flex; flex-direction: column; gap: 1.5rem;">
                    <header class="ls-flex-col ls-gap-xs">
                        <span class="ls-badge ls-badge--accent">LEGENDARY SPORTS</span>
                        <h1><?php the_title(); ?></h1>
                    </header>
                    <div class="ls-page-content ls-flex-col ls-gap-md">
                        <?php the_content(); ?>
                    </div>
                </article>
                <?php
            endwhile;
        endif;
        ?>
    </div>
</section>

<?php
get_footer();
