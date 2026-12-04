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

// Aperçu de partage (WhatsApp, Instagram, Facebook) et description pour Google.
// Sur une fiche produit : photo et texte court du produit ; ailleurs : image de partage du thème.
add_action('wp_head', function () {
    $title = wp_get_document_title();
    $desc  = 'Press On Nails peints à la main par Tiphaine à Belfaux. Réutilisables, sur mesure, livraison offerte en Suisse.';
    $image = get_theme_file_uri('assets/images/partage.jpg');
    $type  = 'website';
    if (function_exists('is_product') && is_product()) {
        $product = wc_get_product(get_queried_object_id());
        if ($product) {
            $short = wp_strip_all_tags($product->get_short_description());
            $desc  = $short !== '' ? $short : $desc;
            $img   = wp_get_attachment_image_url($product->get_image_id(), 'large');
            $image = $img ?: $image;
            $type  = 'product';
        }
    } elseif (is_singular() && has_excerpt()) {
        $desc = wp_strip_all_tags(get_the_excerpt());
    }
    $url = is_singular() ? get_permalink() : home_url(add_query_arg([], $GLOBALS['wp']->request ?? ''));
    $tags = [
        ['name', 'description', $desc],
        ['property', 'og:locale', 'fr_CH'],
        ['property', 'og:type', $type],
        ['property', 'og:site_name', get_bloginfo('name')],
        ['property', 'og:title', $title],
        ['property', 'og:description', $desc],
        ['property', 'og:url', $url],
        ['property', 'og:image', $image],
        ['name', 'twitter:card', 'summary_large_image'],
    ];
    foreach ($tags as [$attr, $key, $value]) {
        printf('<meta %s="%s" content="%s">' . "\n", $attr, esc_attr($key), esc_attr($value));
    }
    // Icône d'onglet : le logo rond, tant qu'aucune icône n'est choisie dans l'admin.
    if (!has_site_icon()) {
        printf('<link rel="icon" href="%s" type="image/webp">' . "\n", esc_url(get_theme_file_uri('assets/images/logo.webp')));
    }
}, 5);

// WooCommerce insère automatiquement son bloc « Compte client » dans l'en-tête des thèmes en blocs ;
// connecté, il affiche l'avatar. Le thème a déjà sa propre icône de compte : on retire le bloc ajouté.
add_filter('hooked_block_types', function ($hooked, $position, $anchor, $context) {
    return array_values(array_diff($hooked, ['woocommerce/customer-account']));
}, 20, 4);
