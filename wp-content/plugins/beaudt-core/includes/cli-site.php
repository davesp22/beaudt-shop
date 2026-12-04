<?php
/**
 * Mise en place du site : pages en français, adresses propres, réglages suisses, nettoyage.
 *   wp beaudt site setup              (sans risque à relancer)
 *   wp beaudt site setup --reset-pages (réécrit le contenu des pages créées par cette commande)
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
        if (!array_filter($locations, fn($l) => ($l['name'] ?? '') === 'Institut Beaud’t')) {
            $locations[] = ['name' => 'Institut Beaud’t', 'address' => $address,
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
                    '<strong>Réception</strong> : envoi par la poste ou retrait à l’institut à Belfaux.',
                ])
                . $this->todo('prix de départ et délai habituel d’un set sur mesure.')
                . $this->button('Écrire sur WhatsApp', $wa, true)],
            'guide-des-tailles' => ['Guide des tailles',
                $this->p('Des ongles bien ajustés tiennent mieux et sont plus confortables. Il faut une taille pour chacun de tes dix ongles.')
                . $this->h('Mesurer avec du ruban adhésif')
                . $this->ul([
                    'Colle un morceau de ruban adhésif transparent sur l’ongle.',
                    'Marque au stylo les deux bords de l’ongle, à l’endroit le plus large.',
                    'Décolle le ruban, pose-le sur une règle et note la largeur en millimètres.',
                    'Recommence pour chaque doigt, main gauche et main droite.',
                ])
                . $this->h('Le kit de tailles')
                . $this->p('Tu peux aussi commander un kit de tailles : tu essaies les ongles et tu notes ceux qui couvrent ton ongle d’un bord à l’autre sans déborder.')
                . $this->todo('correspondance entre millimètres et tailles 0 à 11 selon les formes utilisées, et lien vers le kit de tailles.')
                . $this->h('Enregistre tes tailles')
                . $this->p('Une fois connues, enregistre-les dans <a href="/mon-compte/mes-tailles/">Mon compte › Mes tailles</a> : elles seront utilisées pour toutes tes commandes.')],
            'a-propos' => ['À propos',
                $this->p('Beaud’t, c’est l’onglerie de Tiphaine Beaud à Belfaux, à dix minutes de Fribourg. Chaque set de Press On Nails est peint à la main à l’atelier.')
                . $this->todo('l’histoire de Tiphaine, sa formation, ce qui rend ses sets uniques, une photo d’elle ou de l’atelier.')],
            'contact' => ['Contact',
                $this->p('Une question sur une commande, une taille ou un set sur mesure ? Le plus simple est de m’écrire sur WhatsApp ou Instagram.')
                . $this->ul([
                    '<a href="https://wa.me/41791264831" target="_blank" rel="noreferrer noopener">WhatsApp : +41 79 126 48 31</a>',
                    '<a href="https://www.instagram.com/beaudt_institut/" target="_blank" rel="noreferrer noopener">Instagram : @beaudt_institut</a>',
                    'Institut et retrait des commandes : Rte de Lossy 18A, 1782 Belfaux (<a href="https://www.google.com/maps/search/?api=1&amp;query=Rte+de+Lossy+18A+1782+Belfaux" target="_blank" rel="noreferrer noopener">voir sur la carte</a>)',
                    'Ouvert du lundi au samedi ; retrait des commandes sur rendez-vous par WhatsApp',
                ])],
            'l-institut' => ['L’institut',
                $this->p('Avant les Press On Nails, il y a l’institut : Tiphaine t’accueille à Belfaux, à dix minutes de Fribourg, pour des prestations soignées en onglerie et beauté du regard.')
                . $this->h('Prestations')
                . $this->ul([
                    '<strong>Ongles gel et semi-permanent</strong> : pose complète, rallongement ou gainage sur ongles naturels.',
                    '<strong>Nail art et déco</strong> : french, strass, effets chrome ou dessins à main levée.',
                    '<strong>Cils et regard</strong> : rehaussement et teinture de cils.',
                ])
                . $this->h('Tarifs')
                . $this->table([
                    ['Prestation', 'Standard', 'Étudiant'],
                    ['Pose complète (naturel)', '60.-', '55.-'],
                    ['Pose complète rallongement', '65.-', '60.-'],
                    ['Remplissage', '60.-', '55.-'],
                    ['Dépose gel', '35.-', '30.-'],
                    ['Vernis semi-permanent', '50.-', '45.-'],
                    ['Dépose semi-permanent', '25.-', '25.-'],
                    ['Rehaussement de cils', '55.-', ''],
                    ['Teinture de cils', '35.-', ''],
                    ['Rehaussement + teinture de cils', '65.-', ''],
                    ['Rehaussement + soins de cils', '65.-', ''],
                ])
                . $this->p('Nail art par ongle : french 1.-, stickers 0.50 (4 offerts), strass, chrome ou or 0.50, effet pull 0.50, strass full ou nail art simple 1.50, nail art élaboré sur demande. Plus de 3 ongles cassés = prix d’une pose complète. Remplissage toutes les 3 à 4 semaines. Tarif étudiant ou apprenti sur présentation d’une carte valide.')
                . $this->todo('vérifier que ces tarifs (repris de l’ancien site) sont toujours à jour.')
                . $this->h('Prendre rendez-vous')
                . $this->p('Écris-moi sur WhatsApp ou Instagram en précisant la prestation souhaitée. Ouvert du lundi au samedi, Rte de Lossy 18A, 1782 Belfaux. Paiement en espèces ou TWINT sur place.')
                . $this->button('Prendre rendez-vous sur WhatsApp', 'https://wa.me/41791264831?text=' . rawurlencode('Bonjour, je souhaite prendre rendez-vous pour…'), true)],
            'livraison-et-retours' => ['Livraison et retours',
                $this->h('Livraison')
                . $this->p('La livraison par La Poste est offerte partout en Suisse. Tu peux aussi retirer ta commande gratuitement à l’institut à Belfaux, et y payer en espèces.')
                . $this->todo('délai d’acheminement habituel de La Poste et envoi suivi ou non.')
                . $this->h('Délais de fabrication')
                . $this->p('Chaque set est fabriqué à la main après réception du paiement. Le délai est indiqué sur chaque produit.')
                . $this->h('Retours')
                . $this->todo('conditions de retour et d’échange, en particulier pour les sets sur mesure et pour des raisons d’hygiène.')],
            'conditions-generales-de-vente' => ['Conditions générales de vente',
                $this->todo('conditions générales de vente (commande, prix, paiement TWINT, QR-facture ou espèces au retrait, fabrication, livraison, retours, garantie, droit applicable). À faire relire avant l’ouverture.')],
            'mentions-legales' => ['Mentions légales',
                $this->h('Éditeur du site')
                . $this->p('Beaud’t, Tiphaine Beaud<br>Rte de Lossy 18A, 1782 Belfaux, Suisse<br>Téléphone : +41 79 126 48 31<br>E-mail : tiphaine.beaud@hotmail.ch')
                . $this->h('Hébergement')
                . $this->p('Serveur Synology auto-hébergé, Rte de Lossy 18A, 1782 Belfaux, Suisse.')
                . $this->h('Propriété intellectuelle')
                . $this->p('Les textes, photos et créations présentés sur ce site sont protégés par le droit d’auteur. Toute reproduction sans autorisation est interdite.')],
        ];
    }

    private function privacy_content(): string
    {
        return $this->p('Cette page explique quelles données sont collectées sur la boutique et pourquoi.')
            . $this->ul([
                'Commandes : nom, adresses, e-mail et téléphone servent uniquement à traiter et livrer ta commande.',
                'Tailles d’ongles : enregistrées dans ton compte seulement si tu y consens ; tu peux les effacer à tout moment dans Mon compte › Mes tailles.',
                'Paiement : TWINT, QR-facture ou espèces au retrait ; aucune donnée bancaire n’est saisie sur le site.',
                'Aucun outil publicitaire ni de mesure d’audience tiers.',
            ])
            . $this->todo('durée de conservation, cookies techniques de la boutique (panier, session), droits d’accès et de suppression selon la LPD suisse, contact.');
    }
}

WP_CLI::add_command('beaudt site', Beaudt_Site_Command::class);
