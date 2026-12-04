<?php
/**
 * Déclare le paiement TWINT manuel au checkout en blocs de WooCommerce.
 */
defined('ABSPATH') || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class Beaudt_Twint_Blocks extends AbstractPaymentMethodType
{
    protected $name = 'beaudt_twint';

    public function initialize(): void
    {
        $this->settings = get_option('woocommerce_beaudt_twint_settings', []);
    }

    public function is_active(): bool
    {
        $gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : [];
        return isset($gateways['beaudt_twint']) && $gateways['beaudt_twint']->is_available();
    }

    public function get_payment_method_script_handles(): array
    {
        wp_register_script(
            'beaudt-twint-blocks',
            BEAUDT_CORE_URL . 'assets/js/twint-blocks.js',
            ['wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities'],
            BEAUDT_CORE_VERSION,
            true
        );
        return ['beaudt-twint-blocks'];
    }

    public function get_payment_method_data(): array
    {
        return [
            'title'       => $this->get_setting('title', 'TWINT'),
            'description' => $this->get_setting('description', ''),
            'supports'    => ['products'],
        ];
    }
}
