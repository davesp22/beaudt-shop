<?php
/**
 * Plugin Name: Beaud't Core
 * Description: Fonctions métier de la boutique Beaud't Nails : paiement TWINT manuel, statuts de fabrication, tailles enregistrées dans le compte cliente.
 * Version: 0.2.0
 * Requires at least: 6.6
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: beaudt-core
 */
defined('ABSPATH') || exit;

define('BEAUDT_CORE_VERSION', '0.2.0');
define('BEAUDT_CORE_FILE', __FILE__);
define('BEAUDT_CORE_DIR', plugin_dir_path(__FILE__));
define('BEAUDT_CORE_URL', plugin_dir_url(__FILE__));

// Compatibilité déclarée avec le stockage des commandes HPOS et le checkout en blocs.
add_action('before_woocommerce_init', function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', BEAUDT_CORE_FILE, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', BEAUDT_CORE_FILE, true);
    }
});

add_action('plugins_loaded', function () {
    if (!class_exists('WooCommerce')) {
        return;
    }
    require_once BEAUDT_CORE_DIR . 'includes/order-statuses.php';
    require_once BEAUDT_CORE_DIR . 'includes/customer-sizes.php';
    require_once BEAUDT_CORE_DIR . 'includes/class-twint-gateway.php';
    require_once BEAUDT_CORE_DIR . 'includes/class-qrbill-gateway.php';
    require_once BEAUDT_CORE_DIR . 'includes/product-fields.php';
    require_once BEAUDT_CORE_DIR . 'includes/blocks.php';
    if (defined('WP_CLI') && WP_CLI) {
        require_once BEAUDT_CORE_DIR . 'includes/cli-demo.php';
        require_once BEAUDT_CORE_DIR . 'includes/cli-site.php';
    }

    // Attributs créés une seule fois par version de l'extension.
    if (get_option('beaudt_core_installed') !== BEAUDT_CORE_VERSION) {
        add_action('init', function () {
            beaudt_install_attributes();
            update_option('beaudt_core_installed', BEAUDT_CORE_VERSION);
        }, 20);
    }

    add_filter('woocommerce_payment_gateways', function (array $gateways): array {
        $gateways[] = Beaudt_Twint_Gateway::class;
        $gateways[] = Beaudt_QRBill_Gateway::class;
        return $gateways;
    });
}, 20);

// Paiements manuels dans le checkout en blocs (checkout par défaut de WooCommerce).
add_action('woocommerce_blocks_loaded', function () {
    if (!class_exists(\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType::class)) {
        return;
    }
    require_once BEAUDT_CORE_DIR . 'includes/class-manual-blocks.php';
    add_action('woocommerce_blocks_payment_method_type_registration', function ($registry) {
        $registry->register(new Beaudt_Manual_Blocks('beaudt_twint'));
        $registry->register(new Beaudt_Manual_Blocks('beaudt_qrbill'));
    });
});

// L'URL « Mes tailles » du compte cliente a besoin de règles de réécriture à jour.
register_activation_hook(__FILE__, function () {
    add_rewrite_endpoint('mes-tailles', EP_ROOT | EP_PAGES);
    flush_rewrite_rules();
});
register_deactivation_hook(__FILE__, 'flush_rewrite_rules');
