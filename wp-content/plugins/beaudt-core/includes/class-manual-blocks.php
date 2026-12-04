<?php
/**
 * Déclare les paiements manuels (TWINT, QR-facture) au checkout en blocs de WooCommerce.
 */
defined('ABSPATH') || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class Beaudt_Manual_Blocks extends AbstractPaymentMethodType
{
    public function __construct(string $gateway_id)
    {
        $this->name = $gateway_id;
    }

    public function initialize(): void
    {
        $this->settings = get_option('woocommerce_' . $this->name . '_settings', []);
    }

    public function is_active(): bool
    {
        $gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : [];
        return isset($gateways[$this->name]) && $gateways[$this->name]->is_available();
    }

    public function get_payment_method_script_handles(): array
    {
        wp_register_script(
            'beaudt-manual-payments',
            BEAUDT_CORE_URL . 'assets/js/manual-payments-blocks.js',
            ['wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities'],
            BEAUDT_CORE_VERSION,
            true
        );
        return ['beaudt-manual-payments'];
    }

    public function get_payment_method_data(): array
    {
        return [
            'title'       => $this->get_setting('title', ''),
            'description' => $this->get_setting('description', ''),
            'supports'    => ['products'],
        ];
    }
}
