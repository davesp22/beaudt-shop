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
        'demo-fetes'       => 'Fêtes',
        'demo-nude-french' => 'Nude & French',
        'demo-couleurs'    => 'Couleurs d’été',
    ];

    // Photos réelles de sets de Tiphaine (thème Beaud't, assets/images). Prix et textes fictifs.
    private const PRODUCTS = [
        [
            'slug' => 'demo-christmas-spirit', 'name' => 'Christmas Spirit', 'price' => '55.00',
            'cat' => 'demo-fetes', 'photo' => 'set-christmas-spirit.webp', 'color' => [196, 120, 140],
            'attrs' => ['forme' => 'Amande', 'longueur' => 'Moyenne', 'couleur' => 'Rose', 'style' => 'Nail art'],
            'meta' => ['_beaudt_personnalisation' => 'collection', '_beaudt_delai' => '7 à 10 jours ouvrables',
                '_beaudt_materiaux' => 'À confirmer', '_beaudt_kit' => "10 ongles\nColle\nLime\nBâtonnet", '_beaudt_edition' => 'no'],
        ],
        [
            'slug' => 'demo-cherry', 'name' => 'Cherry', 'price' => '45.00',
            'cat' => 'demo-nude-french', 'photo' => 'set-cherry.webp', 'color' => [245, 238, 228],
            'attrs' => ['forme' => 'Carré', 'longueur' => 'Courte', 'couleur' => 'Blanc', 'style' => 'French'],
            'meta' => ['_beaudt_personnalisation' => 'couleur', '_beaudt_delai' => '5 à 7 jours ouvrables',
                '_beaudt_materiaux' => 'À confirmer', '_beaudt_kit' => "10 ongles\nColle\nLime", '_beaudt_edition' => 'no'],
        ],
        [
            'slug' => 'demo-elegance-fetes', 'name' => 'Élégance & Fêtes', 'price' => '49.00',
            'cat' => 'demo-fetes', 'photo' => 'set-elegance-fetes.webp', 'color' => [122, 46, 58],
            'attrs' => ['forme' => 'Coffin', 'longueur' => 'Longue', 'couleur' => 'Rouge', 'style' => 'Paillettes'],
            'meta' => ['_beaudt_personnalisation' => 'collection', '_beaudt_delai' => '7 à 10 jours ouvrables',
                '_beaudt_materiaux' => 'À confirmer', '_beaudt_kit' => "10 ongles\nColle\nLime\nPochette", '_beaudt_edition' => 'yes'],
        ],
        [
            'slug' => 'demo-summer-vibes', 'name' => 'Summer Vibes', 'price' => '45.00',
            'cat' => 'demo-couleurs', 'photo' => 'set-summer-vibes.webp', 'color' => [240, 110, 60],
            'attrs' => ['forme' => 'Amande', 'longueur' => 'Moyenne', 'couleur' => 'Orange', 'style' => 'Nail art'],
            'meta' => ['_beaudt_personnalisation' => 'collection', '_beaudt_delai' => '5 à 7 jours ouvrables',
                '_beaudt_materiaux' => 'À confirmer', '_beaudt_kit' => "10 ongles\nColle\nLime", '_beaudt_edition' => 'no'],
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

            $image = $this->photo($p['photo'], $p['name'], $id) ?: $this->placeholder($p['name'], $p['color'], $id);
            if ($image) {
                $product->set_image_id($image);
                $product->save();
            }
            WP_CLI::log("Créé : {$p['name']} (n° $id)" . ($image ? '' : ', sans image'));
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

    /** Copie une photo du thème Beaud't dans la médiathèque. */
    private function photo(string $file, string $label, int $parent): int
    {
        $source = get_theme_root() . '/beaudt/assets/images/' . $file;
        if (!is_readable($source)) {
            return 0;
        }
        $upload = wp_upload_bits('demo-' . $file, null, (string) file_get_contents($source));
        if (!empty($upload['error'])) {
            WP_CLI::warning($upload['error']);
            return 0;
        }
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $id = wp_insert_attachment([
            'post_mime_type' => wp_check_filetype($upload['file'])['type'] ?: 'image/webp',
            'post_title'     => '[DÉMO] ' . $label,
            'post_status'    => 'inherit',
        ], $upload['file'], $parent);
        if (is_wp_error($id) || !$id) {
            return 0;
        }
        wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $upload['file']));
        update_post_meta($id, '_wp_attachment_image_alt', 'Set de Press On Nails ' . $label);
        update_post_meta($id, self::META, 1);
        return (int) $id;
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
