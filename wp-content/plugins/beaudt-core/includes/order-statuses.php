<?php
/**
 * Statuts de fabrication : En fabrication → Prête → Expédiée, chacun avec un email à la cliente.
 * « Prête » sert aussi au retrait sur place à Belfaux.
 */
defined('ABSPATH') || exit;

function beaudt_custom_statuses(): array
{
    return [
        'wc-en-fabrication' => [
            'label'   => __('En fabrication', 'beaudt-core'),
            'subject' => __('Tes ongles sont en fabrication', 'beaudt-core'),
            'message' => __('Bonne nouvelle : ton paiement est bien reçu et tes ongles sont en cours de fabrication, à la main. On te prévient dès qu\'ils sont prêts.', 'beaudt-core'),
        ],
        'wc-prete' => [
            'label'   => __('Prête', 'beaudt-core'),
            'subject' => __('Ta commande est prête', 'beaudt-core'),
            'message' => __('Ta commande est prête. Si tu as choisi le retrait sur place, tu peux passer la chercher à l\'institut ; sinon elle part très bientôt par la poste.', 'beaudt-core'),
        ],
        'wc-expediee' => [
            'label'   => __('Expédiée', 'beaudt-core'),
            'subject' => __('Ta commande est en route', 'beaudt-core'),
            'message' => __('Ta commande vient de partir par la poste. Le numéro de suivi figure dans les notes de la commande, s\'il y en a un.', 'beaudt-core'),
        ],
    ];
}

add_action('init', function () {
    foreach (beaudt_custom_statuses() as $slug => $status) {
        register_post_status($slug, [
            'label'                     => $status['label'],
            'public'                    => false,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            /* translators: %s: nombre de commandes */
            'label_count'               => _n_noop($status['label'] . ' <span class="count">(%s)</span>', $status['label'] . ' <span class="count">(%s)</span>', 'beaudt-core'),
        ]);
    }
});

// Ajoute les statuts après « En cours » dans la liste WooCommerce.
add_filter('wc_order_statuses', function (array $statuses): array {
    $out = [];
    foreach ($statuses as $key => $label) {
        $out[$key] = $label;
        if ($key === 'wc-processing') {
            foreach (beaudt_custom_statuses() as $slug => $status) {
                $out[$slug] = $status['label'];
            }
        }
    }
    return $out;
});

// Les commandes dans ces statuts restent payées (rapports, téléchargements, compte cliente).
add_filter('woocommerce_order_is_paid_statuses', function (array $statuses): array {
    return array_merge($statuses, ['en-fabrication', 'prete', 'expediee']);
});

// Actions groupées dans la liste des commandes (stockage classique et HPOS).
$beaudt_bulk = function (array $actions): array {
    foreach (beaudt_custom_statuses() as $slug => $status) {
        /* translators: %s: statut */
        $actions['mark_' . substr($slug, 3)] = sprintf(__('Passer en « %s »', 'beaudt-core'), $status['label']);
    }
    return $actions;
};
add_filter('bulk_actions-edit-shop_order', $beaudt_bulk, 20);
add_filter('bulk_actions-woocommerce_page_wc-orders', $beaudt_bulk, 20);

// Email à la cliente à chaque passage dans un de ces statuts.
foreach (['en-fabrication', 'prete', 'expediee'] as $beaudt_status) {
    add_action('woocommerce_order_status_' . $beaudt_status, function ($order_id) use ($beaudt_status) {
        $order    = wc_get_order($order_id);
        $statuses = beaudt_custom_statuses();
        $status   = $statuses['wc-' . $beaudt_status] ?? null;
        if (!$order || !$status || !$order->get_billing_email()) {
            return;
        }
        $mailer  = WC()->mailer();
        $heading = $status['subject'];
        $body    = '<p>' . sprintf(
            /* translators: %s: prénom */
            esc_html__('Bonjour %s,', 'beaudt-core'),
            esc_html($order->get_billing_first_name())
        ) . '</p>';
        $body .= '<p>' . esc_html($status['message']) . '</p>';
        $body .= '<p>' . sprintf(
            /* translators: %s: numéro de commande */
            esc_html__('Commande n° %s', 'beaudt-core'),
            esc_html($order->get_order_number())
        ) . ' · <a href="' . esc_url($order->get_view_order_url()) . '">' . esc_html__('Voir ma commande', 'beaudt-core') . '</a></p>';

        $sent = $mailer->send(
            $order->get_billing_email(),
            $status['subject'],
            $mailer->wrap_message($heading, $body)
        );
        $order->add_order_note($sent
            ? sprintf(__('Email « %s » envoyé à la cliente.', 'beaudt-core'), $status['label'])
            : sprintf(__('Échec de l\'envoi de l\'email « %s ».', 'beaudt-core'), $status['label']));
    });
}

// Couleurs des pastilles de statut dans l'admin.
add_action('admin_head', function () {
    echo '<style>
        .order-status.status-en-fabrication{background:#f3e9d8;color:#6b4e27}
        .order-status.status-prete{background:#e6efe1;color:#3d5a2e}
        .order-status.status-expediee{background:#e3ebf3;color:#2e4a66}
    </style>';
});
