<?php
/**
 * Paiement par virement avec QR-facture suisse (gratuit, sans prestataire).
 *
 * La commande passe « En attente ». La page de confirmation et la page de commande affichent
 * la QR-facture (générée dans le navigateur par swissqrbill, MIT) ; l'email donne l'IBAN,
 * la référence et un lien vers cette page. L'administratrice valide à réception du virement.
 * Référence : QR-référence (27 chiffres) avec un QR-IBAN, sinon référence créancier RF (ISO 11649).
 */
defined('ABSPATH') || exit;

class Beaudt_QRBill_Gateway extends WC_Payment_Gateway
{
    public string $iban = '';
    public string $creditor_name = '';
    public string $creditor_address = '';
    public string $creditor_zip = '';
    public string $creditor_city = '';

    public function __construct()
    {
        $this->id                 = 'beaudt_qrbill';
        $this->method_title       = __('Virement / QR-facture', 'beaudt-core');
        $this->method_description = __('La cliente reçoit une QR-facture suisse à payer depuis son e-banking. Validation manuelle à réception.', 'beaudt-core');
        $this->has_fields         = false;
        $this->supports           = ['products'];

        $this->init_form_fields();
        $this->init_settings();

        $this->title            = (string) $this->get_option('title');
        $this->description      = (string) $this->get_option('description');
        $this->iban             = strtoupper(str_replace(' ', '', (string) $this->get_option('iban')));
        $this->creditor_name    = (string) $this->get_option('creditor_name');
        $this->creditor_address = (string) $this->get_option('creditor_address');
        $this->creditor_zip     = (string) $this->get_option('creditor_zip');
        $this->creditor_city    = (string) $this->get_option('creditor_city');

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
        add_action('woocommerce_email_before_order_table', [$this, 'email_instructions'], 10, 3);
    }

    public function init_form_fields(): void
    {
        $this->form_fields = [
            'enabled' => [
                'title' => __('Activer', 'beaudt-core'), 'type' => 'checkbox',
                'label' => __('Activer le paiement par QR-facture', 'beaudt-core'), 'default' => 'no',
            ],
            'title' => [
                'title' => __('Titre', 'beaudt-core'), 'type' => 'text',
                'default' => __('Virement (QR-facture)', 'beaudt-core'),
            ],
            'description' => [
                'title' => __('Description au paiement', 'beaudt-core'), 'type' => 'textarea',
                'default' => __('Tu reçois une QR-facture à payer depuis ton application bancaire. Ta commande part en fabrication dès réception du virement.', 'beaudt-core'),
            ],
            'iban' => [
                'title' => __('IBAN ou QR-IBAN', 'beaudt-core'), 'type' => 'text',
                'description' => __('Compte suisse (CH…) ou liechtensteinois (LI…). Un QR-IBAN utilise automatiquement une QR-référence.', 'beaudt-core'),
                'default' => '',
            ],
            'creditor_name'    => ['title' => __('Titulaire du compte', 'beaudt-core'), 'type' => 'text', 'default' => ''],
            'creditor_address' => ['title' => __('Rue et numéro', 'beaudt-core'), 'type' => 'text', 'default' => ''],
            'creditor_zip'     => ['title' => __('NPA', 'beaudt-core'), 'type' => 'text', 'default' => ''],
            'creditor_city'    => ['title' => __('Localité', 'beaudt-core'), 'type' => 'text', 'default' => ''],
        ];
    }

    public function process_admin_options()
    {
        $saved = parent::process_admin_options();
        $iban = strtoupper(str_replace(' ', '', (string) $this->get_option('iban')));
        if ($iban !== '' && !self::valid_iban($iban)) {
            WC_Admin_Settings::add_error(__('IBAN invalide : vérifie les chiffres (CH ou LI, 21 caractères).', 'beaudt-core'));
        }
        return $saved;
    }

    public function is_available(): bool
    {
        return parent::is_available()
            && self::valid_iban($this->iban)
            && $this->creditor_name !== '' && $this->creditor_zip !== '' && $this->creditor_city !== ''
            && get_woocommerce_currency() === 'CHF';
    }

    public function process_payment($order_id): array
    {
        $order = wc_get_order($order_id);
        if (!$order) {
            return ['result' => 'failure'];
        }
        $order->update_meta_data('_beaudt_qr_reference', self::reference_for($order, $this->iban));
        $order->update_status('on-hold', __('En attente du virement (QR-facture).', 'beaudt-core'));
        wc_maybe_reduce_stock_levels($order_id);
        WC()->cart->empty_cart();

        return ['result' => 'success', 'redirect' => $this->get_return_url($order)];
    }

    /** Données de la QR-facture, au format attendu par swissqrbill. */
    public function bill_data(WC_Order $order): array
    {
        $reference = $order->get_meta('_beaudt_qr_reference') ?: self::reference_for($order, $this->iban);
        $data = [
            'currency'  => 'CHF',
            'amount'    => round((float) $order->get_total(), 2),
            'reference' => $reference,
            'message'   => 'Commande ' . Beaudt_Twint_Gateway::reference($order),
            'creditor'  => [
                'account' => $this->iban, 'name' => $this->creditor_name, 'address' => $this->creditor_address,
                'zip' => $this->creditor_zip, 'city' => $this->creditor_city, 'country' => substr($this->iban, 0, 2),
            ],
        ];
        $name = trim($order->get_formatted_billing_full_name());
        if ($name !== '' && $order->get_billing_postcode() && $order->get_billing_city()) {
            $data['debtor'] = [
                'name' => mb_substr($name, 0, 70), 'address' => mb_substr($order->get_billing_address_1(), 0, 70),
                'zip' => $order->get_billing_postcode(), 'city' => $order->get_billing_city(),
                'country' => $order->get_billing_country() ?: 'CH',
            ];
        }
        return $data;
    }

    public function email_instructions($order, $sent_to_admin, $plain_text = false): void
    {
        if ($sent_to_admin || !$order instanceof WC_Order) {
            return;
        }
        if ($order->get_payment_method() !== $this->id || !$order->has_status('on-hold')) {
            return;
        }
        $bill = $this->bill_data($order);
        $lines = [
            __('Paiement par virement', 'beaudt-core'),
            sprintf(__('Montant : CHF %s', 'beaudt-core'), number_format($bill['amount'], 2, '.', '’')),
            sprintf(__('IBAN : %s', 'beaudt-core'), self::format_iban($this->iban)),
            sprintf(__('Titulaire : %1$s, %2$s, %3$s %4$s', 'beaudt-core'), $this->creditor_name, $this->creditor_address, $this->creditor_zip, $this->creditor_city),
            sprintf(__('Référence : %s', 'beaudt-core'), $bill['reference']),
        ];
        $url = $order->get_checkout_order_received_url();
        if ($plain_text) {
            echo esc_html(implode("\n", $lines)) . "\n" . esc_html__('QR-facture à scanner :', 'beaudt-core') . ' ' . esc_url($url) . "\n\n";
            return;
        }
        echo '<div class="beaudt-payment-instructions"><p><strong>' . esc_html(array_shift($lines)) . '</strong></p><p>'
            . implode('<br>', array_map('esc_html', $lines)) . '</p><p><a href="' . esc_url($url) . '">'
            . esc_html__('Afficher la QR-facture à scanner avec ton application bancaire', 'beaudt-core') . '</a></p></div>';
    }

    // ----- Références et IBAN -----

    public static function reference_for(WC_Order $order, string $iban): string
    {
        $number = preg_replace('/\D/', '', (string) $order->get_order_number()) ?: (string) $order->get_id();
        return self::is_qr_iban($iban) ? self::qr_reference($number) : self::creditor_reference('BDT' . $number);
    }

    /** QR-IBAN : identifiant d'institution (positions 5 à 9) entre 30000 et 31999. */
    public static function is_qr_iban(string $iban): bool
    {
        $iid = (int) substr($iban, 4, 5);
        return $iid >= 30000 && $iid <= 31999;
    }

    /** QR-référence : 26 chiffres + chiffre de contrôle modulo 10 récursif. */
    public static function qr_reference(string $digits): string
    {
        $d = str_pad(substr($digits, -26), 26, '0', STR_PAD_LEFT);
        $table = [0, 9, 4, 6, 8, 2, 7, 1, 3, 5];
        $carry = 0;
        foreach (str_split($d) as $c) {
            $carry = $table[($carry + (int) $c) % 10];
        }
        return $d . ((10 - $carry) % 10);
    }

    /** Référence créancier ISO 11649 : RF + 2 chiffres de contrôle + référence. */
    public static function creditor_reference(string $ref): string
    {
        $ref = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $ref));
        $check = 98 - self::mod97(self::to_digits($ref . 'RF00'));
        return 'RF' . str_pad((string) $check, 2, '0', STR_PAD_LEFT) . $ref;
    }

    public static function valid_iban(string $iban): bool
    {
        if (!preg_match('/^(CH|LI)\d{2}[0-9A-Z]{17}$/', $iban)) {
            return false;
        }
        return self::mod97(self::to_digits(substr($iban, 4) . substr($iban, 0, 4))) === 1;
    }

    public static function format_iban(string $iban): string
    {
        return trim(chunk_split($iban, 4, ' '));
    }

    private static function to_digits(string $s): string
    {
        $out = '';
        foreach (str_split($s) as $c) {
            $out .= ctype_alpha($c) ? (string) (ord($c) - 55) : $c;
        }
        return $out;
    }

    private static function mod97(string $digits): int
    {
        $r = 0;
        foreach (str_split($digits) as $c) {
            $r = ($r * 10 + (int) $c) % 97;
        }
        return $r;
    }
}

/** QR-facture sur la page de confirmation et dans « Mon compte › Commandes ». */
add_action('woocommerce_order_details_before_order_table', function (WC_Order $order) {
    if ($order->get_payment_method() !== 'beaudt_qrbill' || !$order->has_status(['on-hold', 'pending'])) {
        return;
    }
    $gateways = WC()->payment_gateways()->payment_gateways();
    $gateway  = $gateways['beaudt_qrbill'] ?? null;
    if (!$gateway instanceof Beaudt_QRBill_Gateway) {
        return;
    }
    $bill = $gateway->bill_data($order);
    wp_enqueue_script('beaudt-swissqrbill', BEAUDT_CORE_URL . 'assets/vendor/swissqrbill.min.js', [], '4.4.4', true);
    wp_enqueue_script('beaudt-qrbill', BEAUDT_CORE_URL . 'assets/js/qrbill.js', ['beaudt-swissqrbill'], BEAUDT_CORE_VERSION, true);
    ?>
    <section class="beaudt-payment-instructions beaudt-qrbill-box">
        <h2><?php esc_html_e('Paiement par QR-facture', 'beaudt-core'); ?></h2>
        <p><?php esc_html_e('Scanne le code avec ton application bancaire, ou saisis les informations ci-dessous à la main.', 'beaudt-core'); ?></p>
        <div class="beaudt-qrbill" data-bill="<?php echo esc_attr(wp_json_encode($bill)); ?>"></div>
        <p class="beaudt-qrbill-fallback">
            <?php echo esc_html__('IBAN', 'beaudt-core') . ' : <strong>' . esc_html(Beaudt_QRBill_Gateway::format_iban($bill['creditor']['account'])) . '</strong><br>'; ?>
            <?php echo esc_html__('Titulaire', 'beaudt-core') . ' : ' . esc_html($bill['creditor']['name'] . ', ' . $bill['creditor']['zip'] . ' ' . $bill['creditor']['city']) . '<br>'; ?>
            <?php echo esc_html__('Montant', 'beaudt-core') . ' : <strong>CHF ' . esc_html(number_format($bill['amount'], 2, '.', '’')) . '</strong><br>'; ?>
            <?php echo esc_html__('Référence', 'beaudt-core') . ' : <strong>' . esc_html($bill['reference']) . '</strong>'; ?>
        </p>
    </section>
    <?php
});
