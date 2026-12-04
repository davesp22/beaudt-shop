<?php
/**
 * Thème enfant Beaud't (base Twenty Twenty-Five).
 * Charte et polices locales : theme.json. Ajustements fins : assets/css/beaudt.css.
 */
defined('ABSPATH') || exit;

add_action('wp_enqueue_scripts', function () {
    $path = get_stylesheet_directory() . '/assets/css/beaudt.css';
    wp_enqueue_style(
        'beaudt',
        get_stylesheet_directory_uri() . '/assets/css/beaudt.css',
        [],
        file_exists($path) ? (string) filemtime($path) : null
    );
    $js = get_stylesheet_directory() . '/assets/js/beaudt.js';
    wp_enqueue_script(
        'beaudt',
        get_stylesheet_directory_uri() . '/assets/js/beaudt.js',
        [],
        file_exists($js) ? (string) filemtime($js) : null,
        ['in_footer' => true, 'strategy' => 'defer']
    );
});

// Classe « js » posée tout de suite : les animations ne cachent rien si JavaScript est coupé.
add_action('wp_head', function () {
    echo "<script>document.documentElement.classList.add('js');</script>\n";
}, 0);

// Précharge les deux polices les plus utilisées (titre + texte courant).
add_action('wp_head', function () {
    $base = get_stylesheet_directory_uri() . '/assets/fonts/';
    foreach (['playfair-display-latin-var.woff2', 'poppins-latin-400.woff2'] as $font) {
        printf(
            '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
            esc_url($base . $font)
        );
    }
}, 1);

// Retire les emojis WordPress (script inutile, chargé sur chaque page).
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
