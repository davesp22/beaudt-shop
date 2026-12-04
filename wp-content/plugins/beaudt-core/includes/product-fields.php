<?php
/**
 * Champs produit propres aux Press On Nails, dans l'onglet « Général » de la fiche produit,
 * affichés sur la page produit. Les attributs (forme, longueur, couleur, style) sont des
 * attributs WooCommerce globaux créés à l'activation, filtrables dans la boutique.
 */
defined('ABSPATH') || exit;

function beaudt_product_fields(): array
{
    return [
        '_beaudt_personnalisation' => ['label' => __('Niveau de personnalisation', 'beaudt-core'), 'type' => 'select', 'options' => [
            '' => '—',
            'collection' => __('Modèle de la collection', 'beaudt-core'),
            'couleur' => __('Couleur au choix', 'beaudt-core'),
            'sur-mesure' => __('Création sur mesure', 'beaudt-core'),
        ]],
        '_beaudt_delai'     => ['label' => __('Délai de fabrication', 'beaudt-core'), 'type' => 'text', 'placeholder' => __('ex. 5 à 7 jours ouvrables', 'beaudt-core')],
        '_beaudt_materiaux' => ['label' => __('Matériaux', 'beaudt-core'), 'type' => 'text', 'placeholder' => __('à compléter par Tiphaine', 'beaudt-core')],
        '_beaudt_kit'       => ['label' => __('Contenu du kit', 'beaudt-core'), 'type' => 'textarea', 'placeholder' => __('ex. 10 ongles, colle, lime, bâtonnet', 'beaudt-core')],
        '_beaudt_edition'   => ['label' => __('Édition limitée', 'beaudt-core'), 'type' => 'checkbox'],
    ];
}

add_action('woocommerce_product_options_general_product_data', function () {
    echo '<div class="options_group">';
    foreach (beaudt_product_fields() as $key => $f) {
        $args = ['id' => $key, 'label' => $f['label'], 'placeholder' => $f['placeholder'] ?? ''];
        match ($f['type']) {
            'select'   => woocommerce_wp_select($args + ['options' => $f['options']]),
            'textarea' => woocommerce_wp_textarea_input($args),
            'checkbox' => woocommerce_wp_checkbox($args),
            default    => woocommerce_wp_text_input($args),
        };
    }
    echo '</div>';
});

add_action('woocommerce_admin_process_product_object', function (WC_Product $product) {
    foreach (beaudt_product_fields() as $key => $f) {
        $raw = isset($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
        $val = match ($f['type']) {
            'checkbox' => $raw ? 'yes' : 'no',
            'textarea' => sanitize_textarea_field($raw),
            'select'   => array_key_exists($raw, $f['options']) ? $raw : '',
            default    => sanitize_text_field($raw),
        };
        $product->update_meta_data($key, $val);
    }
});

// Badge « Édition limitée » sur la page produit et dans les listes.
$beaudt_badge = function () {
    global $product;
    if ($product instanceof WC_Product && $product->get_meta('_beaudt_edition') === 'yes') {
        echo '<span class="beaudt-badge">' . esc_html__('Édition limitée', 'beaudt-core') . '</span>';
    }
};
add_action('woocommerce_single_product_summary', $beaudt_badge, 4);
add_action('woocommerce_before_shop_loop_item_title', $beaudt_badge, 11);

// Infos de fabrication dans l'onglet « Informations complémentaires ».
add_action('woocommerce_product_additional_information', function (WC_Product $product) {
    $rows = [];
    foreach (beaudt_product_fields() as $key => $f) {
        $val = $product->get_meta($key);
        if ($val === '' || $val === 'no' || $f['type'] === 'checkbox') {
            continue;
        }
        if ($f['type'] === 'select') {
            $val = $f['options'][$val] ?? $val;
        }
        $rows[] = '<tr><th>' . esc_html($f['label']) . '</th><td>' . nl2br(esc_html($val)) . '</td></tr>';
    }
    if ($rows) {
        echo '<table class="woocommerce-product-attributes shop_attributes beaudt-fabrication">' . implode('', $rows) . '</table>';
    }
}, 5);

/** Crée les attributs globaux et leurs premières valeurs s'ils n'existent pas encore. */
function beaudt_install_attributes(): void
{
    if (!function_exists('wc_create_attribute')) {
        return;
    }
    $attributes = [
        'forme'    => ['Forme', ['Amande', 'Ovale', 'Carré', 'Coffin', 'Stiletto']],
        'longueur' => ['Longueur', ['Courte', 'Moyenne', 'Longue']],
        'couleur'  => ['Couleur', []],
        'style'    => ['Style', ['Nude', 'French', 'Chrome', 'Nail art', 'Paillettes']],
    ];
    $existing = wp_list_pluck(wc_get_attribute_taxonomies(), 'attribute_name');
    foreach ($attributes as $slug => [$label, $terms]) {
        if (!in_array($slug, $existing, true)) {
            wc_create_attribute(['name' => $label, 'slug' => $slug, 'type' => 'select', 'has_archives' => false]);
        }
        $taxonomy = wc_attribute_taxonomy_name($slug);
        if (!taxonomy_exists($taxonomy)) {
            register_taxonomy($taxonomy, 'product');
        }
        foreach ($terms as $term) {
            if (!term_exists($term, $taxonomy)) {
                wp_insert_term($term, $taxonomy);
            }
        }
    }
}

// Encart de réassurance sous le bouton « Ajouter au panier ».
add_action('woocommerce_single_product_summary', function () {
    global $product;
    if (!$product instanceof WC_Product) {
        return;
    }
    $delai = (string) $product->get_meta('_beaudt_delai');
    $items = [
        __('Peint à la main à l’atelier, à Belfaux', 'beaudt-core'),
        $delai !== '' ? sprintf(__('Fabrication : %s', 'beaudt-core'), $delai) : '',
        __('Livraison offerte en Suisse (La Poste) ou retrait gratuit à Belfaux', 'beaudt-core'),
        __('Paiement par TWINT, QR-facture ou espèces au retrait', 'beaudt-core'),
        sprintf(__('Tes tailles : <a href="%s">guide des tailles</a>', 'beaudt-core'), esc_url(home_url('/guide-des-tailles/'))),
    ];
    echo '<ul class="beaudt-trust">';
    foreach (array_filter($items) as $item) {
        echo '<li>' . wp_kses($item, ['a' => ['href' => []]]) . '</li>';
    }
    echo '</ul>';
}, 35);
