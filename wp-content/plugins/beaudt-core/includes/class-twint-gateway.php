<?php
/**
 * Paiement TWINT manuel (entre particuliers), pour le lancement.
 *
 * La commande passe « En attente » ; la cliente reçoit le numéro TWINT, le montant et la
 * référence à indiquer. L'administratrice passe la commande « En cours » à réception.
 * Aucun appel à une API TWINT : rien n'est automatique, et rien n'est simulé.
 */
defined('ABSPATH') || exit;

class Beaudt_Twint_Gateway extends WC_Payment_Gateway
{
    public string $twint_phone = '';
    public string $twint_name = '';
    public string $instructions = '';
    public string $twint_qr = '';

    public function __construct()
    {
        $this->id                 = 'beaudt_twint';
        $this->method_title       = __('TWINT (manuel)', 'beaudt-core');
        $this->method_description = __('La cliente paie par TWINT au numéro indiqué avec la référence de commande. Validation manuelle à réception.', 'beaudt-core');
        $this->has_fields         = false;
        $this->supports           = ['products'];

        $this->init_form_fields();
        $this->init_settings();

        $this->title        = (string) $this->get_option('title');
        $this->description  = (string) $this->get_option('description');
        $this->twint_phone  = (string) $this->get_option('twint_phone');
        $this->twint_name   = (string) $this->get_option('twint_name');
        $this->instructions = (string) $this->get_option('instructions');
        $this->twint_qr     = (string) $this->get_option('twint_qr');

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
        add_action('woocommerce_thankyou_' . $this->id, [$this, 'thankyou_page']);
        add_action('woocommerce_email_before_order_table', [$this, 'email_instructions'], 10, 3);
    }

    public function init_form_fields(): void
    {
        $this->form_fields = [
            'enabled' => [
                'title'   => __('Activer', 'beaudt-core'),
                'type'    => 'checkbox',
                'label'   => __('Activer le paiement TWINT manuel', 'beaudt-core'),
                'default' => 'no',
            ],
            'title' => [
                'title'   => __('Titre', 'beaudt-core'),
                'type'    => 'text',
                'default' => __('TWINT', 'beaudt-core'),
            ],
            'description' => [
                'title'   => __('Description au paiement', 'beaudt-core'),
                'type'    => 'textarea',
                'default' => __('Après la commande, tu reçois le numéro TWINT et la référence à indiquer. Ta commande part en fabrication dès réception du paiement.', 'beaudt-core'),
            ],
            'twint_phone' => [
                'title'       => __('Numéro TWINT', 'beaudt-core'),
                'type'        => 'text',
                'description' => __('Numéro de téléphone lié au compte TWINT, ex. 079 123 45 67.', 'beaudt-core'),
                'default'     => '',
            ],
            'twint_name' => [
                'title'   => __('Nom affiché du bénéficiaire', 'beaudt-core'),
                'type'    => 'text',
                'default' => '',
            ],
            'twint_qr' => [
                'title'       => __('Image du code QR TWINT', 'beaudt-core'),
                'type'        => 'text',
                'description' => __('Facultatif. Adresse d’une image de la médiathèque (capture du code QR personnel de l’app TWINT), affichée à côté du numéro.', 'beaudt-core'),
                'default'     => '',
            ],
            'instructions' => [
                'title'   => __('Instructions complémentaires', 'beaudt-core'),
                'type'    => 'textarea',
                'default' => __('Sans paiement sous 3 jours, la commande est annulée.', 'beaudt-core'),
            ],
        ];
    }

    public function is_available(): bool
    {
        // Masqué tant que le numéro n'est pas renseigné, et uniquement en CHF.
        return parent::is_available()
            && $this->twint_phone !== ''
            && get_woocommerce_currency() === 'CHF';
    }

    public function process_payment($order_id): array
    {
        $order = wc_get_order($order_id);
        if (!$order) {
            return ['result' => 'failure'];
        }

        $order->update_status('on-hold', __('En attente du paiement TWINT manuel.', 'beaudt-core'));
        wc_maybe_reduce_stock_levels($order_id);
        WC()->cart->empty_cart();

        return [
            'result'   => 'success',
            'redirect' => $this->get_return_url($order),
        ];
    }

    public function thankyou_page($order_id): void
    {
        $order = wc_get_order($order_id);
        if ($order) {
            echo wp_kses_post($this->instructions_html($order));
        }
    }

    public function email_instructions($order, $sent_to_admin, $plain_text = false): void
    {
        if ($sent_to_admin || !$order instanceof WC_Order) {
            return;
        }
        if ($order->get_payment_method() !== $this->id || !$order->has_status('on-hold')) {
            return;
        }
        if ($plain_text) {
            echo esc_html(wp_strip_all_tags($this->instructions_html($order))) . "\n\n";
        } else {
            echo wp_kses_post($this->instructions_html($order));
        }
    }

    private function instructions_html(WC_Order $order): string
    {
        $html  = '<div class="beaudt-payment-instructions">';
        $html .= '<p><strong>' . esc_html__('Paiement par TWINT', 'beaudt-core') . '</strong></p>';
        $html .= '<p>' . sprintf(
            /* translators: 1: montant, 2: numéro TWINT, 3: nom */
            esc_html__('Envoie %1$s par TWINT au %2$s (%3$s).', 'beaudt-core'),
            '<strong>' . wp_kses_post(wc_price($order->get_total(), ['currency' => $order->get_currency()])) . '</strong>',
            '<strong>' . esc_html($this->twint_phone) . '</strong>',
            esc_html($this->twint_name)
        ) . '</p>';
        $html .= '<p>' . sprintf(
            /* translators: %s: référence de commande */
            esc_html__('Indique la référence %s dans le message du paiement.', 'beaudt-core'),
            '<strong>' . esc_html(self::reference($order)) . '</strong>'
        ) . '</p>';
        if ($this->twint_qr !== '') {
            $html .= '<p class="beaudt-twint-qr"><img src="' . esc_url($this->twint_qr) . '" alt="' . esc_attr__('Code QR TWINT', 'beaudt-core') . '" width="220" style="max-width:220px;height:auto;border-radius:12px"><br><small>'
                . esc_html__('Sur ordinateur, scanne ce code avec l’app TWINT. Sur ton téléphone, utilise plutôt le numéro.', 'beaudt-core') . '</small></p>';
        }
        if ($this->instructions !== '') {
            $html .= wpautop(wptexturize(esc_html($this->instructions)));
        }
        $html .= '</div>';
        return $html;
    }

    /** Référence courte et lisible, ex. « BDT-1042 ». */
    public static function reference(WC_Order $order): string
    {
        return 'BDT-' . $order->get_order_number();
    }
}
