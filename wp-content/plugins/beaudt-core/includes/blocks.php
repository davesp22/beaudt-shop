<?php
/**
 * Bloc serveur « beaudt/woo » : affiche une liste WooCommerce (produits, collections)
 * dans les modèles du thème. Les shortcodes posés directement dans un modèle de thème
 * ne sont pas interprétés par WordPress ; ce bloc les exécute côté serveur, à chaque affichage.
 *   <!-- wp:beaudt/woo {"shortcode":"products limit=4 columns=4 orderby=date order=DESC"} /-->
 * Seuls les shortcodes de liste WooCommerce sont acceptés.
 */
defined('ABSPATH') || exit;

add_action('init', function () {
    register_block_type('beaudt/woo', [
        'api_version'     => 3,
        'title'           => 'Liste WooCommerce Beaud’t',
        'category'        => 'woocommerce',
        'attributes'      => ['shortcode' => ['type' => 'string', 'default' => '']],
        'render_callback' => function (array $attributes): string {
            $code = trim((string) ($attributes['shortcode'] ?? ''));
            $tag  = strtok($code, ' ');
            if (!in_array($tag, ['products', 'product_categories', 'product_category', 'sale_products', 'featured_products'], true)) {
                return '';
            }
            return '<div class="beaudt-woo">' . do_shortcode('[' . $code . ']') . '</div>';
        },
    ]);
});
