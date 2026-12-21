<?php
/**
 * Mise en place du site : pages en français, adresses propres, réglages suisses, nettoyage.
 *   wp beaudt site setup              (sans risque à relancer)
 *   wp beaudt site setup --reset-pages (réécrit le contenu des pages créées par cette commande)
 *   wp beaudt site legal              (publie seulement les pages légales et la case CGV)
 * Ne touche jamais au contenu d'une page que tu as créée ou modifiée toi-même,
 * et met le contenu par défaut de WordPress à la corbeille (récupérable), sans le supprimer.
 */
defined('ABSPATH') || exit;

class Beaudt_Site_Command
{
    private const META = '_beaudt_setup';

    /**
     * Configure les pages, le menu, les adresses et les réglages de la boutique.
     *
     * ## OPTIONS
     *
     * [--reset-pages]
     * : Réécrit le contenu des pages créées par cette commande (pas celui des autres pages).
     *
     * @subcommand setup
     */
    public function setup($args, $assoc): void
    {
        $reset = !empty($assoc['reset-pages']);

        $this->settings();
        $this->woocommerce_pages();
        $front = 0;
        foreach ($this->pages() as $slug => [$title, $content]) {
            $id = $this->upsert_page($slug, $title, $content, $reset);
            if ($slug === 'accueil') {
                $front = $id;
            }
        }
        if ($front) {
            update_option('show_on_front', 'page');
            update_option('page_on_front', $front);
            update_option('page_for_posts', 0);
        }
        $this->privacy_page($reset);
        $this->pickup_and_cash();
        $this->cleanup();

        WP_CLI::runcommand('rewrite flush', ['launch' => true, 'exit_error' => false]);
        // Redis garde en cache la liste des modèles du thème : on la vide pour voir l'accueil à jour.
        wp_cache_flush();
        WP_CLI::success('Site en place. Ouvre la page d’accueil pour vérifier.');
    }

    /**
     * Publie les pages légales (CGV, confidentialité, livraison et retours), sans toucher aux autres pages.
     * L'ancien texte reste dans les révisions de chaque page. Ajoute la case CGV à la commande.
     *
     * @subcommand legal
     */
    public function legal(): void
    {
        $pages = $this->pages();
        foreach (['conditions-generales-de-vente', 'livraison-et-retours'] as $slug) {
            [$title, $content] = $pages[$slug];
            $id = $this->publish_page($slug, $title, $content);
            if ($slug === 'conditions-generales-de-vente' && $id) {
                update_option('woocommerce_terms_page_id', $id);
            }
        }
        $id = $this->publish_page('politique-de-confidentialite', 'Politique de confidentialité', $this->privacy_content());
        if ($id) {
            update_option('wp_page_for_privacy_policy', $id);
        }
        // Le suivi de provenance des commandes pose des cookies de mesure : la page dit qu'il n'y en a pas.
        update_option('woocommerce_feature_order_attribution_enabled', 'no');
        $this->terms_checkbox();
        wp_cache_flush();
        WP_CLI::success('Pages légales publiées.');
    }

    private function publish_page(string $slug, string $title, string $content): int
    {
        $page = get_page_by_path($slug, OBJECT, 'page');
        if (!$page) {
            return $this->upsert_page($slug, $title, $content, false);
        }
        // wp_update_post attend un contenu échappé.
        $id = wp_update_post(wp_slash(['ID' => $page->ID, 'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish']), true);
        if (is_wp_error($id)) {
            WP_CLI::warning("$title : " . $id->get_error_message());
            return 0;
        }
        WP_CLI::log("Page mise à jour : $title");
        return (int) $id;
    }

    /** Case obligatoire « J'ai lu les CGV » dans la page de commande en blocs. */
    private function terms_checkbox(): void
    {
        $page = get_post(wc_get_page_id('checkout'));
        $plain = '<!-- wp:woocommerce/checkout-terms-block -->';
        if ($page && str_contains($page->post_content, $plain)) {
            $content = str_replace($plain, '<!-- wp:woocommerce/checkout-terms-block {"checkbox":true} -->', $page->post_content);
            wp_update_post(wp_slash(['ID' => $page->ID, 'post_content' => $content]));
            WP_CLI::log('Case CGV ajoutée à la page de commande.');
        } elseif (!$page || !str_contains($page->post_content, '"checkbox":true')) {
            WP_CLI::warning('Case CGV non ajoutée : ouvre Pages > Commande et coche l’option du bloc « Conditions ».');
        }
    }

    private function settings(): void
    {
        $options = [
            'blogdescription'                     => 'Press On Nails peints à la main · Belfaux',
            'timezone_string'                     => 'Europe/Zurich',
            'date_format'                         => 'j F Y',
            'time_format'                         => 'H:i',
            'start_of_week'                       => 1,
            'permalink_structure'                 => '/%postname%/',
            'default_comment_status'              => 'closed',
            'default_ping_status'                 => 'closed',
            'woocommerce_currency'                => 'CHF',
            'woocommerce_currency_pos'            => 'left_space',
            'woocommerce_price_thousand_sep'      => '’',
            'woocommerce_price_decimal_sep'       => '.',
            'woocommerce_price_num_decimals'      => 2,
            'woocommerce_default_country'         => 'CH:FR',
            'woocommerce_specific_allowed_countries' => ['CH'],
            'woocommerce_allowed_countries'       => 'specific',
            'woocommerce_ship_to_countries'       => '',
            'woocommerce_enable_reviews'          => 'no',
            // Le site n'est joignable que sur le réseau local : le mode « Bientôt disponible »
            // de WooCommerce masquerait le panier et la commande aux visiteurs non connectés.
            'woocommerce_coming_soon'             => 'no',
            // Adresses du compte cliente et du paiement en français
            'woocommerce_myaccount_orders_endpoint'          => 'commandes',
            'woocommerce_myaccount_view_order_endpoint'      => 'commande',
            'woocommerce_myaccount_downloads_endpoint'       => 'telechargements',
            'woocommerce_myaccount_edit_account_endpoint'    => 'mes-informations',
            'woocommerce_myaccount_edit_address_endpoint'    => 'adresses',
            'woocommerce_myaccount_payment_methods_endpoint' => 'moyens-de-paiement',
            'woocommerce_myaccount_lost_password_endpoint'   => 'mot-de-passe-oublie',
            'woocommerce_logout_endpoint'                    => 'deconnexion',
            'woocommerce_checkout_pay_endpoint'              => 'payer',
            'woocommerce_checkout_order_received_endpoint'   => 'confirmation',
            'woocommerce_myaccount_add_payment_method_endpoint' => 'ajouter-moyen-de-paiement',
        ];
        foreach ($options as $key => $value) {
            update_option($key, $value);
        }
        update_option('woocommerce_permalinks', [
            'product_base'           => 'produit',
            'category_base'          => 'collection',
            'tag_base'               => 'etiquette',
            'attribute_base'         => '',
            'use_verbose_page_rules' => false,
        ]);
        WP_CLI::log('Réglages : CHF, Suisse, fuseau Europe/Zurich, adresses en français.');
    }

    /** Renomme les pages WooCommerce (Shop, Cart…) en français, sans toucher à leur contenu. */
    private function woocommerce_pages(): void
    {
        $map = [
            'woocommerce_shop_page_id'      => ['Boutique', 'boutique'],
            'woocommerce_cart_page_id'      => ['Panier', 'panier'],
            'woocommerce_checkout_page_id'  => ['Commande', 'commande'],
            'woocommerce_myaccount_page_id' => ['Mon compte', 'mon-compte'],
            'woocommerce_terms_page_id'     => null,
        ];
        foreach ($map as $option => $target) {
            $id = (int) get_option($option);
            if (!$target || !$id || !get_post($id)) {
                continue;
            }
            wp_update_post(['ID' => $id, 'post_title' => $target[0], 'post_name' => $target[1], 'post_status' => 'publish']);
        }
        WP_CLI::log('Pages WooCommerce : Boutique, Panier, Commande, Mon compte.');
    }

    private function upsert_page(string $slug, string $title, string $content, bool $reset): int
    {
        $page = get_page_by_path($slug, OBJECT, 'page');
        if (!$page) {
            $id = wp_insert_post([
                'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug,
                'post_title' => $title, 'post_content' => $content, 'comment_status' => 'closed',
            ], true);
            if (is_wp_error($id)) {
                WP_CLI::warning("$title : " . $id->get_error_message());
                return 0;
            }
            update_post_meta($id, self::META, 1);
            WP_CLI::log("Page créée : $title (/$slug/)");
            return (int) $id;
        }
        if ($reset && get_post_meta($page->ID, self::META, true)) {
            wp_update_post(['ID' => $page->ID, 'post_title' => $title, 'post_content' => $content]);
            WP_CLI::log("Page réécrite : $title");
        }
        return (int) $page->ID;
    }

    /** Page de confidentialité de WordPress : adresse propre ; contenu remplacé seulement s'il est encore celui par défaut. */
    private function privacy_page(bool $reset): void
    {
        $id = (int) get_option('wp_page_for_privacy_policy');
        $page = $id ? get_post($id) : null;
        $content = $this->privacy_content();
        if (!$page) {
            $id = $this->upsert_page('politique-de-confidentialite', 'Politique de confidentialité', $content, $reset);
            update_option('wp_page_for_privacy_policy', $id);
            return;
        }
        $data = ['ID' => $id, 'post_name' => 'politique-de-confidentialite', 'post_title' => 'Politique de confidentialité'];
        if ($page->post_status === 'draft' || ($reset && get_post_meta($id, self::META, true))) {
            $data['post_content'] = $content;
            $data['post_status'] = 'publish';
            update_post_meta($id, self::META, 1);
        }
        wp_update_post($data);
    }

    /**
     * Retrait gratuit à Belfaux et paiement en espèces, réservé au retrait.
     * Utilise « Paiement à la livraison » de WooCommerce, renommé. Les envois postaux
     * (tarifs encore inconnus) sont à ajouter dans WooCommerce > Réglages > Expédition.
     */
    private function pickup_and_cash(): void
    {
        $address = ['address_1' => 'Rte de Lossy 18A', 'city' => 'Belfaux', 'postcode' => '1782', 'state' => 'FR', 'country' => 'CH'];

        // Retrait du checkout en blocs (méthode « pickup_location »)
        update_option('woocommerce_pickup_location_settings', array_merge(
            (array) get_option('woocommerce_pickup_location_settings', []),
            ['enabled' => 'yes', 'title' => 'Retrait à Belfaux', 'tax_status' => 'none', 'cost' => '']
        ));
        $locations = (array) get_option('pickup_location_pickup_locations', []);
        if (!array_filter($locations, fn($l) => ($l['address']['address_1'] ?? '') === $address['address_1'])) {
            $locations[] = ['name' => 'Beaud’t, Belfaux', 'address' => $address,
                'details' => 'Retrait gratuit, moment à convenir par WhatsApp quand ta commande est prête.', 'enabled' => true];
            update_option('pickup_location_pickup_locations', array_values($locations));
        }

        // Retrait du checkout classique : méthode dans une zone « Suisse »
        $zone = null;
        foreach (WC_Shipping_Zones::get_zones() as $z) {
            if ($z['zone_name'] === 'Suisse') {
                $zone = new WC_Shipping_Zone($z['id']);
            }
        }
        if (!$zone) {
            $zone = new WC_Shipping_Zone();
            $zone->set_zone_name('Suisse');
            $zone->add_location('CH', 'country');
            $zone->save();
        }
        $has_pickup = false;
        foreach ($zone->get_shipping_methods() as $method) {
            $has_pickup = $has_pickup || $method->id === 'local_pickup';
        }
        if (!$has_pickup) {
            $instance = $zone->add_shipping_method('local_pickup');
            update_option("woocommerce_local_pickup_{$instance}_settings", ['title' => 'Retrait gratuit à Belfaux', 'tax_status' => 'none', 'cost' => '']);
        }

        // Livraison offerte en Suisse (les 7 CHF d'envoi sont compris dans le prix des sets)
        $has_free = false;
        foreach ($zone->get_shipping_methods() as $method) {
            $has_free = $has_free || $method->id === 'free_shipping';
        }
        if (!$has_free) {
            $instance = $zone->add_shipping_method('free_shipping');
            update_option("woocommerce_free_shipping_{$instance}_settings", ['title' => 'Livraison offerte en Suisse (La Poste)', 'requires' => '', 'min_amount' => '0', 'ignore_discounts' => 'no']);
        }

        // Espèces, uniquement avec le retrait sur place
        update_option('woocommerce_cod_settings', array_merge((array) get_option('woocommerce_cod_settings', []), [
            'enabled'            => 'yes',
            'title'              => 'Espèces au retrait à Belfaux',
            'description'        => 'Tu paies en espèces quand tu viens chercher ta commande à Belfaux.',
            'instructions'       => 'Ta commande est enregistrée. Tu paieras en espèces au retrait à Belfaux ; on convient du moment par WhatsApp.',
            'enable_for_methods' => ['local_pickup', 'pickup_location'],
            'enable_for_virtual' => 'no',
        ]));
        WP_CLI::log('Livraison offerte en Suisse, retrait gratuit à Belfaux et espèces au retrait activés.');
    }

    /** Met à la corbeille l'article, la page et le commentaire d'exemple de WordPress. */
    private function cleanup(): void
    {
        foreach ([['bonjour-tout-le-monde', 'post'], ['hello-world', 'post'], ['page-d-exemple', 'page'], ['sample-page', 'page']] as [$slug, $type]) {
            $post = get_page_by_path($slug, OBJECT, $type);
            if ($post && $post->post_status !== 'trash') {
                wp_trash_post($post->ID);
                WP_CLI::log("Corbeille : {$post->post_title}");
            }
        }
        foreach (get_comments(['comment_author_email' => 'wapuu@wordpress.example', 'status' => 'all']) as $comment) {
            wp_trash_comment($comment->comment_ID);
        }
    }

    private function todo(string $text): string
    {
        return "<!-- wp:paragraph {\"className\":\"beaudt-todo\"} -->\n<p class=\"beaudt-todo\">À compléter : " . esc_html($text) . "</p>\n<!-- /wp:paragraph -->\n\n";
    }

    private function p(string $html): string
    {
        return "<!-- wp:paragraph -->\n<p>$html</p>\n<!-- /wp:paragraph -->\n\n";
    }

    private function h(string $text, int $level = 2): string
    {
        $attrs = $level === 2 ? '' : " {\"level\":$level}";
        return "<!-- wp:heading$attrs -->\n<h$level class=\"wp-block-heading\">$text</h$level>\n<!-- /wp:heading -->\n\n";
    }

    private function ul(array $items): string
    {
        $li = '';
        foreach ($items as $item) {
            $li .= "<!-- wp:list-item -->\n<li>$item</li>\n<!-- /wp:list-item -->\n\n";
        }
        return "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . rtrim($li) . "</ul>\n<!-- /wp:list -->\n\n";
    }

    private function table(array $rows): string
    {
        $head = array_shift($rows);
        $html = '<thead><tr><th>' . implode('</th><th>', $head) . '</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr><td>' . implode('</td><td>', $row) . '</td></tr>';
        }
        return "<!-- wp:table {\"className\":\"beaudt-price-table\"} -->\n<figure class=\"wp-block-table beaudt-price-table\"><table class=\"has-fixed-layout\">$html</tbody></table></figure>\n<!-- /wp:table -->\n\n";
    }

    private function button(string $label, string $url, bool $external = false): string
    {
        $target = $external ? ' target="_blank" rel="noreferrer noopener"' : '';
        return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"$url\"$target>$label</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->\n\n";
    }

    private function measure_card(string $svg, string $title, string $intro, array $steps, string $badge = ''): string
    {
        $badge = $badge !== '' ? "<!-- wp:paragraph {\"className\":\"beaudt-measure-badge\"} -->\n<p class=\"beaudt-measure-badge\">$badge</p>\n<!-- /wp:paragraph -->\n\n" : '';
        $ol = '';
        foreach ($steps as $step) {
            $ol .= "<!-- wp:list-item -->\n<li>$step</li>\n<!-- /wp:list-item -->\n\n";
        }
        return "<!-- wp:column {\"className\":\"beaudt-measure-card\"} -->\n<div class=\"wp-block-column beaudt-measure-card\">$badge<!-- wp:html -->\n" . self::svg($svg) . "\n<!-- /wp:html -->\n\n"
            . $this->h($title, 3)
            . "<!-- wp:paragraph {\"className\":\"beaudt-measure-intro\"} -->\n<p class=\"beaudt-measure-intro\">$intro</p>\n<!-- /wp:paragraph -->\n\n"
            . "<!-- wp:list {\"ordered\":true} -->\n<ol class=\"wp-block-list\">" . rtrim($ol) . "</ol>\n<!-- /wp:list --></div>\n<!-- /wp:column -->\n\n";
    }

    /** Illustrations maison, au trait or et brun (aucune image reprise d'un autre site). */
    private static function svg(string $name): string
    {
        $finger = '<path d="M48 124V62a32 32 0 0 1 64 0v62" fill="#f7ebe0" stroke="#4a3b32" stroke-width="2"/>'
            . '<rect x="61" y="38" width="38" height="52" rx="19" fill="#fffaf3" stroke="#c59a5a" stroke-width="2.5"/>'
            . '<path d="M66 50q14-8 28 0" fill="none" stroke="#c59a5a" stroke-width="1.5" opacity=".5"/>';
        $open = '<svg class="beaudt-measure-svg" viewBox="0 0 160 124" role="img" xmlns="http://www.w3.org/2000/svg"><title>%s</title>';
        switch ($name) {
            case 'where':
                return sprintf($open, 'Mesurer la largeur de l’ongle à l’endroit le plus large')
                    . $finger
                    . '<path d="M58 66q22-9 44 0" fill="none" stroke="#c59a5a" stroke-width="3" stroke-linecap="round"/>'
                    . '<path d="M58 66l6-5M58 66l7 3M102 66l-6-5M102 66l-7 3" stroke="#c59a5a" stroke-width="2.5" stroke-linecap="round"/>'
                    . '<text x="80" y="22" text-anchor="middle" font-family="Poppins,sans-serif" font-size="11" fill="#4a3b32">largeur ✓</text>'
                    . '<path d="M124 40v48" stroke="#4a3b32" stroke-width="1.5" stroke-dasharray="3 3" opacity=".45"/>'
                    . '<text x="136" y="68" font-family="Poppins,sans-serif" font-size="10" fill="#4a3b32" opacity=".55">✗</text></svg>';
            case 'tape':
                return sprintf($open, 'Scotch posé sur l’ongle avec deux repères au stylo')
                    . $finger
                    . '<rect x="34" y="56" width="92" height="20" rx="2" fill="#c59a5a" fill-opacity=".16" stroke="#c59a5a" stroke-dasharray="4 3"/>'
                    . '<path d="M61 51v30M99 51v30" stroke="#4a3b32" stroke-width="2.5" stroke-linecap="round"/>'
                    . '<rect x="34" y="102" width="92" height="12" rx="2" fill="#fffaf3" stroke="#4a3b32" stroke-width="1"/>'
                    . '<path d="M42 102v5M50 102v4M58 102v5M66 102v4M74 102v5M82 102v4M90 102v5M98 102v4M106 102v5M114 102v4" stroke="#4a3b32" stroke-width="1"/></svg>';
            case 'soft':
                return sprintf($open, 'Mètre ruban souple qui suit la courbe de l’ongle')
                    . $finger
                    . '<path d="M30 76q50-26 100 0" fill="none" stroke="#e9d3a8" stroke-width="12" stroke-linecap="round"/>'
                    . '<path d="M30 76q50-26 100 0" fill="none" stroke="#4a3b32" stroke-width="5" stroke-dasharray="1 5" opacity=".7"/>'
                    . '<circle cx="61" cy="67" r="3" fill="#c59a5a"/><circle cx="99" cy="67" r="3" fill="#c59a5a"/></svg>';
            default:
                $caps = '';
                foreach ([0, 2, 4, 6, 8] as $i => $n) {
                    $w = 30 - $i * 3;
                    $x = 22 + $i * 25;
                    $caps .= '<rect x="' . $x . '" y="' . (40 + $i * 4) . '" width="' . $w . '" height="' . (46 - $i * 3) . '" rx="' . ($w / 2) . '" fill="#fffaf3" stroke="#c59a5a" stroke-width="2.5"/>'
                        . '<text x="' . ($x + $w / 2) . '" y="104" text-anchor="middle" font-family="Poppins,sans-serif" font-size="11" fill="#4a3b32">' . $n . '</text>';
                }
                return sprintf($open, 'Capsules du kit de tailles, numérotées') . $caps . '</svg>';
        }
    }

    private function pages(): array
    {
        $wa = 'https://wa.me/41791264831?text=' . rawurlencode('Bonjour, je souhaite un set de Press On Nails sur mesure');
        return [
            'accueil' => ['Accueil', ''],
            'sur-mesure' => ['Création sur mesure',
                $this->p('Tu as une idée précise, une photo d’inspiration ou un événement à venir ? Je crée ton set à la main, à tes tailles : forme, longueur, couleurs et nail art au choix.')
                . $this->h('Comment ça se passe')
                . $this->ul([
                    '<strong>Tes tailles</strong> : suis le <a href="/guide-des-tailles/">guide des tailles</a> ou commande un kit de tailles.',
                    '<strong>Ton envie</strong> : envoie-moi une photo d’inspiration (Pinterest, Instagram) et tes préférences.',
                    '<strong>Ton set</strong> : je te confirme le prix et le délai, puis je le peins à la main.',
                    '<strong>Réception</strong> : livraison offerte par la poste ou retrait gratuit à Belfaux.',
                ])
                . $this->todo('prix de départ et délai habituel d’un set sur mesure.')
                . $this->button('Écrire sur WhatsApp', $wa, true)],
            'guide-des-tailles' => ['Guide des tailles',
                $this->p('Des ongles bien ajustés tiennent mieux, durent plus longtemps et sont plus confortables. Il te faut une taille pour chacun de tes dix ongles : deux minutes et un bout de scotch suffisent.')
                . $this->h('Ce qu’on mesure')
                . "<!-- wp:columns {\"verticalAlignment\":\"center\",\"className\":\"beaudt-measure-where\"} -->\n<div class=\"wp-block-columns are-vertically-aligned-center beaudt-measure-where\"><!-- wp:column {\"verticalAlignment\":\"center\",\"width\":\"40%\"} -->\n<div class=\"wp-block-column is-vertically-aligned-center\" style=\"flex-basis:40%\"><!-- wp:html -->\n" . self::svg('where') . "\n<!-- /wp:html --></div>\n<!-- /wp:column -->\n\n<!-- wp:column {\"verticalAlignment\":\"center\",\"width\":\"60%\"} -->\n<div class=\"wp-block-column is-vertically-aligned-center\" style=\"flex-basis:60%\">"
                . $this->ul([
                    '<strong>Seulement la largeur</strong> de l’ongle, d’un bord à l’autre. La longueur n’a pas d’importance.',
                    '<strong>À l’endroit le plus large</strong>, en général vers le milieu de l’ongle, un peu plus près de la base.',
                    '<strong>En suivant la courbe</strong> de l’ongle, pas en ligne droite par-dessus : c’est la courbe que la capsule devra épouser.',
                    '<strong>Sur ongles nus</strong> : retire le vernis semi-permanent ou le gel, qui ajoutent de l’épaisseur.',
                ])
                . "</div>\n<!-- /wp:column --></div>\n<!-- /wp:columns -->\n\n"
                . $this->h('Trois façons de mesurer')
                . "<!-- wp:columns {\"className\":\"beaudt-measure\"} -->\n<div class=\"wp-block-columns beaudt-measure\">"
                . $this->measure_card('tape', '1. Le scotch', 'La plus simple, avec ce que tu as à la maison.', [
                    'Colle un morceau de scotch transparent sur l’ongle, bien lisse.',
                    'Marque au stylo fin les deux bords, à l’endroit le plus large.',
                    'Décolle-le, pose-le à plat sur une règle et lis l’écart en millimètres.',
                ], 'Recommandée')
                . $this->measure_card('soft', '2. Le mètre ruban souple', 'Le mètre de couture, si tu en as un.', [
                    'Place le zéro sur un bord de l’ongle.',
                    'Fais suivre le ruban sur la courbe jusqu’à l’autre bord.',
                    'Lis la largeur en millimètres (1 cm = 10 mm).',
                ])
                . $this->measure_card('kit', '3. Le kit de tailles', 'Le plus précis : tu essaies de vraies capsules.', [
                    'Pose chaque capsule sur ton ongle sans la coller.',
                    'Garde celle qui couvre l’ongle d’un bord à l’autre sans déborder sur la peau.',
                    'Note son numéro pour chaque doigt.',
                ])
                . "</div>\n<!-- /wp:columns -->\n\n"
                . $this->h('Les petits secrets d’un bon ajustement', 3)
                . $this->ul([
                    'Mesure <strong>les deux mains</strong> : elles sont rarement identiques.',
                    'Pas de virgule : <strong>arrondis au millimètre supérieur</strong> (13,5 mm → 14 mm).',
                    '<strong>Entre deux tailles, prends la plus grande</strong> : une capsule un peu large se lime en deux secondes, une capsule trop étroite se décolle.',
                    'Un doute ? Écris-moi sur WhatsApp avec une photo de ta main à plat, je t’aide à choisir.',
                ])
                . $this->h('Note tes mesures', 3)
                . $this->table([
                    ['Doigt', 'Main gauche', 'Main droite'],
                    ['Pouce', '… mm', '… mm'],
                    ['Index', '… mm', '… mm'],
                    ['Majeur', '… mm', '… mm'],
                    ['Annulaire', '… mm', '… mm'],
                    ['Auriculaire', '… mm', '… mm'],
                ])
                . $this->todo('correspondance entre millimètres et tailles de capsules 0 à 9 (largeur de chaque taille du kit utilisé), et lien vers le kit de tailles.')
                . $this->h('Enregistre tes tailles')
                . $this->p('Une fois connues, enregistre-les dans <a href="/mon-compte/mes-tailles/">Mon compte › Mes tailles</a> : elles seront utilisées pour toutes tes commandes.')],
            'a-propos' => ['À propos',
                $this->p('Beaud’t, c’est l’atelier de Tiphaine Beaud à Belfaux, à dix minutes de Fribourg. Chaque set de Press On Nails est peint à la main à l’atelier.')
                . $this->todo('l’histoire de Tiphaine, sa formation, ce qui rend ses sets uniques, une photo d’elle ou de l’atelier.')],
            'contact' => ['Contact',
                $this->p('Une question sur une commande, une taille ou un set sur mesure ? Le plus simple est de m’écrire sur WhatsApp ou Instagram.')
                . $this->ul([
                    '<a href="https://wa.me/41791264831" target="_blank" rel="noreferrer noopener">WhatsApp : +41 79 126 48 31</a>',
                    '<a href="https://www.instagram.com/beaudt_institut/" target="_blank" rel="noreferrer noopener">Instagram : @beaudt_institut</a>',
                    'Atelier et retrait des commandes : Rte de Lossy 18A, 1782 Belfaux (<a href="https://www.google.com/maps/search/?api=1&amp;query=Rte+de+Lossy+18A+1782+Belfaux" target="_blank" rel="noreferrer noopener">voir sur la carte</a>)',
                    'Ouvert du lundi au samedi ; retrait des commandes sur rendez-vous par WhatsApp',
                ])],
            'beaute-du-regard' => ['Beauté du regard',
                $this->p('En plus de l’atelier Press On Nails, Tiphaine propose des soins du regard à Belfaux, à dix minutes de Fribourg : une courbure naturelle et un regard intense, sans mascara.')
                . "<!-- wp:html -->\n<div class=\"beaudt-gallery beaudt-gallery-2\"><figure><img src=\"/wp-content/themes/beaudt/assets/images/regard-1.webp\" alt=\"Rehaussement de cils, résultat en gros plan\" loading=\"lazy\"></figure><figure><img src=\"/wp-content/themes/beaudt/assets/images/regard-2.webp\" alt=\"Cils rehaussés et teintés\" loading=\"lazy\"></figure></div>\n<!-- /wp:html -->\n\n"
                . $this->h('Soins et tarifs')
                . $this->table([
                    ['Soin', 'Durée', 'Prix'],
                    ['Rehaussement de cils', 'env. 45 min à 1 h', 'CHF 55.-'],
                    ['Teinture de cils', 'env. 20 à 30 min', 'CHF 35.-'],
                    ['Rehaussement de cils + teinture', 'env. 1 h à 1 h 15', 'CHF 65.-'],
                    ['Rehaussement de cils + soin des cils', 'env. 1 h à 1 h 15', 'CHF 65.-'],
                ])
                . $this->p('Durées indicatives. Pour un résultat optimal, viens les yeux démaquillés, sans mascara ni crème.')
                . $this->h('Prendre rendez-vous')
                . $this->p('Écris-moi sur WhatsApp ou Instagram en précisant le soin souhaité. Ouvert du lundi au samedi, Rte de Lossy 18A, 1782 Belfaux. Paiement sur place par TWINT, en espèces ou par QR-facture.')
                . $this->button('Prendre rendez-vous sur WhatsApp', 'https://wa.me/41791264831?text=' . rawurlencode('Bonjour, je souhaite prendre rendez-vous pour un soin du regard'), true)],
            'livraison-et-retours' => ['Livraison et retours',
                $this->h('Livraison')
                . $this->p('La livraison par La Poste est offerte partout en Suisse. Tu peux aussi retirer ta commande gratuitement à Belfaux, et y payer en espèces.')
                . $this->todo('délai d’acheminement habituel de La Poste et envoi suivi ou non.')
                . $this->h('Délais de fabrication')
                . $this->p('Chaque set est fabriqué à la main après réception du paiement. Le délai est indiqué sur chaque produit.')
                . $this->h('Retours et échanges')
                . $this->p('Tu as changé d’avis ? Tu peux retourner ou échanger un set de la collection dans les <strong>14 jours</strong> suivant sa réception, à condition qu’il puisse être revendu : <strong>jamais posé ni collé</strong>, complet, dans son emballage d’origine intact.')
                . $this->ul([
                    '<strong>Préviens-moi d’abord</strong> par WhatsApp ou par e-mail, avec ton numéro de commande.',
                    '<strong>Retour par la poste</strong> : les frais de renvoi sont à ta charge. Envoie le colis bien protégé, idéalement avec suivi.',
                    '<strong>Retour gratuit</strong> : tu peux aussi le déposer à Belfaux, sur rendez-vous.',
                    '<strong>Remboursement</strong> sous 10 jours après réception et contrôle du set, par TWINT ou virement. Les frais d’envoi d’origine sont offerts et ne sont donc pas remboursés.',
                    '<strong>Échange</strong> contre un autre set ou une autre taille, selon disponibilité.',
                ])
                . $this->h('Ce qui ne peut pas être repris')
                . $this->ul([
                    'Les créations sur mesure et les sets préparés avec une taille par doigt.',
                    'Les sets posés, collés ou dont l’emballage a été ouvert, pour des raisons d’hygiène.',
                    'Les kits de tailles utilisés.',
                ])
                . $this->h('Colis abîmé ou erreur de ma part')
                . $this->p('Si ton set arrive abîmé ou ne correspond pas à ta commande, envoie-moi une photo, si possible dans les 48 heures : je le remplace ou te rembourse, et les frais de renvoi sont pour moi.')],
            'conditions-generales-de-vente' => ['Conditions générales de vente',
                $this->h('1. Qui vend')
                . $this->p('La boutique Beaud’t Nails est tenue par Tiphaine Beaud, Rte de Lossy 18A, 1782 Belfaux, Suisse. Contact : <a href="mailto:tiphaine.beaud@hotmail.com">tiphaine.beaud@hotmail.com</a> ou +41 79 126 48 31. Ces conditions s’appliquent à toute commande passée sur la boutique, livrée en Suisse ou retirée à Belfaux.')
                . $this->h('2. Produits')
                . $this->p('Chaque set est peint à la main. De légères différences avec les photos sont normales et ne sont pas des défauts. Les couleurs peuvent varier selon ton écran.')
                . $this->h('3. Prix')
                . $this->p('Les prix sont en francs suisses (CHF). La livraison par La Poste en Suisse est comprise. Le prix valable est celui affiché au moment de ta commande.')
                . $this->h('4. Commande')
                . $this->p('Tu choisis ton set, tu indiques ta taille d’ongles et tu valides ta commande. Tu reçois ensuite un e-mail de confirmation. Vérifie bien ta taille : le set est préparé selon ce que tu as indiqué. Si un set n’est plus disponible, je te préviens et te rembourse ce que tu as déjà payé.')
                . $this->h('5. Paiement')
                . $this->p('Tu peux payer par TWINT, par QR-facture, ou en espèces au retrait à Belfaux. Pour TWINT et la QR-facture, indique la référence de ta commande : la fabrication commence quand le paiement est reçu. Sans paiement dans les <strong>7 jours</strong>, la commande peut être annulée.')
                . $this->h('6. Fabrication et livraison')
                . $this->p('Le délai de fabrication est indiqué sur chaque produit ou convenu avec toi. Les envois se font uniquement en Suisse. Si un retard survient, je te préviens. Le retrait à Belfaux est gratuit, sur rendez-vous.')
                . $this->h('7. Retours et échanges')
                . $this->p('Tu peux retourner ou échanger un set de la collection dans les <strong>14 jours</strong> après sa réception, s’il n’a jamais été posé ni collé et si son emballage d’origine est intact. Les frais de renvoi sont à ta charge, ou tu le déposes gratuitement à Belfaux. Les créations sur mesure, les sets préparés avec une taille par doigt et les kits de tailles utilisés ne sont pas repris. Le détail est sur la page <a href="/livraison-et-retours/">Livraison et retours</a>.')
                . $this->h('8. Colis abîmé, erreur ou défaut')
                . $this->p('Si ton set arrive abîmé ou ne correspond pas à ta commande, envoie-moi une photo, si possible dans les 48 heures. Je le remplace ou te rembourse, et les frais de renvoi sont pour moi. La garantie légale de deux ans pour les défauts s’applique. Elle ne couvre pas l’usure normale ni une pose ou un retrait mal faits.')
                . $this->h('9. Pose et précautions')
                . $this->p('Suis les conseils de pose et de retrait. N’utilise pas les ongles ni la colle sur un ongle abîmé ou une peau irritée, ou si tu es allergique à l’un des composants. En cas de réaction, retire le set et consulte un médecin.')
                . $this->h('10. Données personnelles')
                . $this->p('L’usage de tes données est expliqué dans la <a href="/politique-de-confidentialite/">politique de confidentialité</a>.')
                . $this->h('11. Droit applicable')
                . $this->p('Le droit suisse s’applique. En cas de désaccord, écris-moi d’abord : on cherche une solution ensemble. Sinon, les tribunaux désignés par la loi sont compétents.')
                . $this->p('La version applicable est celle publiée au moment de ta commande.')],
            'mentions-legales' => ['Mentions légales',
                $this->h('Éditeur du site')
                . $this->p('Beaud’t, Tiphaine Beaud<br>Rte de Lossy 18A, 1782 Belfaux, Suisse<br>Téléphone : +41 79 126 48 31<br>E-mail : tiphaine.beaud@hotmail.com')
                . $this->h('Hébergement')
                . $this->p('Serveur Synology auto-hébergé, Rte de Lossy 18A, 1782 Belfaux, Suisse.')
                . $this->h('Propriété intellectuelle')
                . $this->p('Les textes, photos et créations présentés sur ce site sont protégés par le droit d’auteur. Toute reproduction sans autorisation est interdite.')],
        ];
    }

    private function privacy_content(): string
    {
        return $this->h('Responsable')
            . $this->p('Tiphaine Beaud, Rte de Lossy 18A, 1782 Belfaux, <a href="mailto:tiphaine.beaud@hotmail.com">tiphaine.beaud@hotmail.com</a>, est responsable de tes données. La loi fédérale sur la protection des données (LPD) s’applique.')
            . $this->h('Données utilisées et raisons')
            . $this->ul([
                '<strong>Nom, adresse, e-mail, téléphone, contenu de la commande</strong> : préparer et livrer ta commande, te répondre.',
                '<strong>Taille d’ongles donnée à la commande</strong> : préparer ton set.',
                '<strong>Tailles enregistrées dans ton compte, avec ton accord</strong> : les reprendre à ta prochaine commande. Tu peux les effacer dans Mon compte › Mes tailles.',
                '<strong>Référence et réception du paiement</strong> : vérifier que la commande est payée.',
                '<strong>Données techniques, comme l’adresse IP</strong> : faire fonctionner et protéger le site.',
            ])
            . $this->p('Aucune donnée bancaire n’est saisie sur le site.')
            . $this->h('Qui les reçoit')
            . $this->p('Tes données ne sont jamais vendues. La Poste reçoit ton nom et ton adresse pour la livraison. La banque ou TWINT traite ton paiement, et le fournisseur d’e-mail transmet les messages de commande. Si tu m’écris par WhatsApp ou Instagram, Meta traite aussi ton message selon ses propres règles, y compris à l’étranger.')
            . $this->h('Où et combien de temps')
            . $this->p('Le site est hébergé sur un serveur à Belfaux. Les commandes et pièces comptables sont gardées dix ans. Ton compte et tes tailles sont gardés jusqu’à ce que tu les supprimes ou me demandes de le faire.')
            . $this->h('Cookies')
            . $this->p('Le site utilise seulement les cookies nécessaires au panier, à la commande et à la connexion à ton compte. Il n’y a ni publicité ni mesure d’audience.')
            . $this->h('Tes droits')
            . $this->p('Tu peux demander quelles données j’ai sur toi, les faire corriger ou effacer, ou en recevoir une copie. Écris à <a href="mailto:tiphaine.beaud@hotmail.com">tiphaine.beaud@hotmail.com</a>. Certaines données de commande doivent être conservées par obligation légale. Tu peux aussi t’adresser au Préposé fédéral à la protection des données (PFPDT).')
            . $this->h('Sécurité')
            . $this->p('L’accès à l’administration est limité et protégé par mot de passe. La connexion au site est chiffrée.');
    }
}

WP_CLI::add_command('beaudt site', Beaudt_Site_Command::class);


/**
 * Coordonnées de paiement (TWINT et QR-facture), sans les écrire dans le code du dépôt.
 *   wp beaudt payments setup --name="…" --twint="079…" --iban="CH…" --address="…" --zip=… --city=… [--email=…]
 */
class Beaudt_Payments_Command
{
    /**
     * Active TWINT et la QR-facture avec les coordonnées de la bénéficiaire.
     *
     * ## OPTIONS
     *
     * --name=<name>
     * : Titulaire du compte et nom affiché pour TWINT.
     *
     * --twint=<phone>
     * : Numéro de téléphone lié à TWINT.
     *
     * --iban=<iban>
     * : IBAN suisse pour la QR-facture.
     *
     * --address=<address>
     * : Rue et numéro.
     *
     * --zip=<zip>
     * : NPA.
     *
     * --city=<city>
     * : Localité.
     *
     * [--email=<email>]
     * : Adresse qui reçoit les notifications de nouvelles commandes.
     *
     * [--twint-qr=<file>]
     * : Image (PNG ou JPG) du code QR TWINT, chemin dans le conteneur, ex. /var/www/html/wp-content/uploads/twint-qr.png.
     *
     * @subcommand setup
     */
    public function setup($args, $assoc): void
    {
        $iban = strtoupper(str_replace(' ', '', $assoc['iban']));
        if (!Beaudt_QRBill_Gateway::valid_iban($iban)) {
            WP_CLI::error('IBAN invalide.');
        }
        $digits = preg_replace('/\D/', '', $assoc['twint']);
        $phone  = strlen($digits) === 10 ? substr($digits, 0, 3) . ' ' . substr($digits, 3, 3) . ' ' . substr($digits, 6, 2) . ' ' . substr($digits, 8) : $assoc['twint'];

        update_option('woocommerce_beaudt_twint_settings', array_merge((array) get_option('woocommerce_beaudt_twint_settings', []), [
            'enabled' => 'yes', 'title' => 'TWINT', 'twint_phone' => $phone, 'twint_name' => $assoc['name'],
        ]));
        if (!empty($assoc['twint-qr'])) {
            $file = $assoc['twint-qr'];
            if (!is_readable($file) || !wp_check_filetype($file)['type'] || !str_starts_with(wp_check_filetype($file)['type'], 'image/')) {
                WP_CLI::error("Image introuvable ou invalide : $file");
            }
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $tmp = wp_tempnam($file);
            copy($file, $tmp);
            $id = media_handle_sideload(['name' => 'twint-qr.' . pathinfo($file, PATHINFO_EXTENSION), 'tmp_name' => $tmp], 0, 'Code QR TWINT');
            if (is_wp_error($id)) {
                WP_CLI::error($id->get_error_message());
            }
            $settings = (array) get_option('woocommerce_beaudt_twint_settings', []);
            $settings['twint_qr'] = wp_get_attachment_url($id);
            update_option('woocommerce_beaudt_twint_settings', $settings);
            WP_CLI::log('Code QR TWINT ajouté : ' . $settings['twint_qr']);
        }
        update_option('woocommerce_beaudt_qrbill_settings', array_merge((array) get_option('woocommerce_beaudt_qrbill_settings', []), [
            'enabled' => 'yes', 'title' => 'Virement (QR-facture)', 'iban' => $iban, 'creditor_name' => $assoc['name'],
            'creditor_address' => $assoc['address'], 'creditor_zip' => $assoc['zip'], 'creditor_city' => $assoc['city'],
        ]));
        WP_CLI::log("TWINT activé : $phone ({$assoc['name']}).");
        WP_CLI::log('QR-facture activée : ' . Beaudt_QRBill_Gateway::format_iban($iban) . (Beaudt_QRBill_Gateway::is_qr_iban($iban) ? ' (QR-IBAN)' : ' (référence RF)') . '.');

        if (!empty($assoc['email']) && is_email($assoc['email'])) {
            update_option('woocommerce_new_order_settings', array_merge((array) get_option('woocommerce_new_order_settings', []), ['enabled' => 'yes', 'recipient' => $assoc['email']]));
            update_option('woocommerce_email_from_name', get_bloginfo('name'));
            WP_CLI::log("Notifications de commande envoyées à {$assoc['email']}.");
        }
        WP_CLI::success('Paiements configurés. Fais une commande test pour vérifier.');
    }
}

WP_CLI::add_command('beaudt payments', Beaudt_Payments_Command::class);
