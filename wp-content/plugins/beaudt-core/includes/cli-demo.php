<?php
/**
 * Données de démonstration, pour tester la boutique sans vrais produits.
 *   wp beaudt demo create   (sans risque à relancer : rien n'est créé deux fois)
 *   wp beaudt demo delete   (supprime uniquement ce qui a été créé par « create »)
 * Tout est marqué par la méta _beaudt_demo et le préfixe « [DÉMO] ».
 */
defined('ABSPATH') || exit;

class Beaudt_Demo_Command
{
    private const META = '_beaudt_demo';

    private const COLLECTIONS = [
        'demo-nude'      => 'Collection Nude',
        'demo-fetes'     => 'Collection Fêtes',
        'demo-sur-mesure'=> 'Sur mesure',
    ];

    private const PRODUCTS = [
        [
            'slug' => 'demo-amande-rose-poudre', 'name' => 'Amande rose poudré', 'price' => '39.00',
            'cat' => 'demo-nude', 'color' => [233, 196, 190],
            'attrs' => ['forme' => 'Amande', 'longueur' => 'Moyenne', 'couleur' => 'Rose poudré', 'style' => 'Nude'],
            'meta' => ['_beaudt_personnalisation' => 'collection', '_beaudt_delai' => '5 à 7 jours ouvrables',
                '_beaudt_materiaux' => 'Gel (à confirmer)', '_beaudt_kit' => "10 ongles\nColle\nLime\nBâtonnet", '_beaudt_edition' => 'no'],
        ],
        [
            'slug' => 'demo-french-chic', 'name' => 'French chic', 'price' => '42.00',
            'cat' => 'demo-nude', 'color' => [245, 238, 228],
            'attrs' => ['forme' => 'Carré', 'longueur' => 'Courte', 'couleur' => 'Blanc nacré', 'style' => 'French'],
            'meta' => ['_beaudt_personnalisation' => 'couleur', '_beaudt_delai' => '5 à 7 jours ouvrables',
                '_beaudt_materiaux' => 'Gel (à confirmer)', '_beaudt_kit' => "10 ongles\nColle\nLime", '_beaudt_edition' => 'no'],
        ],
        [
            'slug' => 'demo-nuit-doree', 'name' => 'Nuit dorée', 'price' => '49.00',
            'cat' => 'demo-fetes', 'color' => [197, 154, 90],
            'attrs' => ['forme' => 'Coffin', 'longueur' => 'Longue', 'couleur' => 'Doré', 'style' => 'Paillettes'],
            'meta' => ['_beaudt_personnalisation' => 'collection', '_beaudt_delai' => '7 à 10 jours ouvrables',
                '_beaudt_materiaux' => 'Gel et paillettes (à confirmer)', '_beaudt_kit' => "10 ongles\nColle\nLime\nPochette", '_beaudt_edition' => 'yes'],
        ],
        [
            'slug' => 'demo-creation-sur-mesure', 'name' => 'Création sur mesure', 'price' => '65.00',
            'cat' => 'demo-sur-mesure', 'color' => [122, 46, 58],
            'attrs' => ['forme' => 'Stiletto', 'longueur' => 'Longue', 'couleur' => 'Bordeaux', 'style' => 'Nail art'],
            'meta' => ['_beaudt_personnalisation' => 'sur-mesure', '_beaudt_delai' => '10 à 14 jours ouvrables',
                '_beaudt_materiaux' => 'Selon le design (à confirmer)', '_beaudt_kit' => "10 ongles\nColle\nLime\nPochette", '_beaudt_edition' => 'no'],
        ],
    ];

    /**
     * Crée les collections, les attributs et 4 produits de démonstration.
     *
     * @subcommand create
     */
    public function create($args, $assoc): void
    {
        beaudt_install_attributes();

        $cats = [];
        foreach (self::COLLECTIONS as $slug => $name) {
            $term = get_term_by('slug', $slug, 'product_cat');
            if (!$term) {
                $res = wp_insert_term('[DÉMO] ' . $name, 'product_cat', ['slug' => $slug]);
                if (is_wp_error($res)) {
                    WP_CLI::error($res->get_error_message());
                }
                update_term_meta($res['term_id'], self::META, 1);
                $cats[$slug] = (int) $res['term_id'];
            } else {
                $cats[$slug] = (int) $term->term_id;
            }
        }

        foreach (self::PRODUCTS as $p) {
            if (get_page_by_path($p['slug'], OBJECT, 'product')) {
                WP_CLI::log("Déjà présent : {$p['name']}");
                continue;
            }
            $product = new WC_Product_Simple();
            $product->set_name('[DÉMO] ' . $p['name']);
            $product->set_slug($p['slug']);
            $product->set_status('publish');
            $product->set_regular_price($p['price']);
            $product->set_short_description('Produit de démonstration pour tester la boutique. Ne pas commander.');
            $product->set_description("Produit factice créé par « wp beaudt demo create ». Photos, textes et prix sont provisoires.");
            $product->set_category_ids([$cats[$p['cat']]]);
            $product->set_manage_stock(true);
            $product->set_stock_quantity(5);
            $product->set_attributes($this->attributes($p['attrs']));
            foreach ($p['meta'] as $k => $v) {
                $product->update_meta_data($k, $v);
            }
            $product->update_meta_data(self::META, 1);
            $id = $product->save();

            $image = $this->placeholder($p['name'], $p['color'], $id);
            if ($image) {
                $product->set_image_id($image);
                $product->save();
            }
            WP_CLI::log("Créé : {$p['name']} (n° $id)" . ($image ? '' : ', sans image (GD absent)'));
        }
        // Photo de chaque collection : celle de son premier produit de démo.
        foreach ($cats as $term_id) {
            if (get_term_meta($term_id, 'thumbnail_id', true)) {
                continue;
            }
            $first = wc_get_products(['limit' => 1, 'status' => 'publish', 'return' => 'objects',
                'category' => [get_term($term_id)->slug], 'meta_key' => self::META, 'meta_value' => 1]);
            if ($first && $first[0]->get_image_id()) {
                update_term_meta($term_id, 'thumbnail_id', $first[0]->get_image_id());
            }
        }
        WP_CLI::success('Démo prête. Pour tout supprimer : wp beaudt demo delete');
    }

    /**
     * Supprime les produits, images et collections de démonstration.
     *
     * @subcommand delete
     */
    public function delete($args, $assoc): void
    {
        $count = 0;
        $ids = get_posts(['post_type' => ['product', 'attachment'], 'post_status' => 'any', 'numberposts' => -1,
            'fields' => 'ids', 'meta_key' => self::META]);
        foreach ($ids as $id) {
            if (get_post_type($id) === 'attachment') {
                wp_delete_attachment($id, true);
            } else {
                $product = wc_get_product($id);
                $product ? $product->delete(true) : wp_delete_post($id, true);
            }
            $count++;
        }
        $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'meta_key' => self::META]);
        foreach (is_array($terms) ? $terms : [] as $term) {
            wp_delete_term($term->term_id, 'product_cat');
            $count++;
        }
        WP_CLI::success("$count éléments de démo supprimés. Les attributs Forme, Longueur, Couleur et Style sont conservés.");
    }

    private function attributes(array $values): array
    {
        $out = [];
        foreach ($values as $slug => $value) {
            $taxonomy = wc_attribute_taxonomy_name($slug);
            $term = term_exists($value, $taxonomy) ?: wp_insert_term($value, $taxonomy);
            if (is_wp_error($term)) {
                continue;
            }
            $attr = new WC_Product_Attribute();
            $attr->set_id(wc_attribute_taxonomy_id_by_name($slug));
            $attr->set_name($taxonomy);
            $attr->set_options([(int) $term['term_id']]);
            $attr->set_visible(true);
            $attr->set_variation(false);
            $out[] = $attr;
        }
        return $out;
    }

    /** Image carrée unie avec le nom et « DÉMO », générée avec GD. */
    private function placeholder(string $label, array $rgb, int $parent): int
    {
        if (!function_exists('imagecreatetruecolor')) {
            return 0;
        }
        $size = 1200;
        $img  = imagecreatetruecolor($size, $size);
        imagefill($img, 0, 0, imagecolorallocate($img, ...$rgb));
        $dark = array_sum($rgb) < 450;
        $text = strtoupper(remove_accents($label));
        foreach ([[$text, 0.45], ['DEMO', 0.55]] as [$line, $y]) {
            // Police intégrée de GD agrandie : pas de fichier de police nécessaire.
            $w = imagefontwidth(5) * strlen($line);
            $h = imagefontheight(5);
            $tmp = imagecreatetruecolor($w, $h);
            imagefill($tmp, 0, 0, imagecolorallocate($tmp, ...$rgb));
            imagestring($tmp, 5, 0, 0, $line, $dark ? imagecolorallocate($tmp, 255, 255, 255) : imagecolorallocate($tmp, 74, 59, 50));
            $scale = min(6, (int) floor(($size * 0.8) / $w));
            imagecopyresized($img, $tmp, (int) (($size - $w * $scale) / 2), (int) ($size * $y), 0, 0, $w * $scale, $h * $scale, $w, $h);
            imagedestroy($tmp);
        }
        $upload = wp_upload_dir();
        $file = trailingslashit($upload['path']) . sanitize_file_name('demo-' . $label . '.jpg');
        imagejpeg($img, $file, 85);
        imagedestroy($img);

        require_once ABSPATH . 'wp-admin/includes/image.php';
        $id = wp_insert_attachment([
            'post_mime_type' => 'image/jpeg',
            'post_title'     => '[DÉMO] ' . $label,
            'post_status'    => 'inherit',
        ], $file, $parent);
        if (is_wp_error($id) || !$id) {
            return 0;
        }
        wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $file));
        update_post_meta($id, '_wp_attachment_image_alt', 'Image de démonstration : ' . $label);
        update_post_meta($id, self::META, 1);
        return (int) $id;
    }
}

WP_CLI::add_command('beaudt demo', Beaudt_Demo_Command::class);
