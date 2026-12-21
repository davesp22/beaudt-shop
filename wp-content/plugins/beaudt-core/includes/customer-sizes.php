<?php
/**
 * Tailles d'ongles de la cliente : onglet « Mes tailles » dans le compte, avec consentement.
 * Taille standard (XS à L) ou taille par doigt (0 = la plus large … 11 = la plus étroite).
 * Ces tailles s'affichent dans la commande pour la fabrication.
 */
defined('ABSPATH') || exit;

const BEAUDT_SIZES_META   = '_beaudt_nail_sizes';
const BEAUDT_CONSENT_META = '_beaudt_sizes_consent';
const BEAUDT_SIZE_FIELD    = 'beaudt/taille';
const BEAUDT_FINGERS_FIELD = 'beaudt/tailles-doigts';

function beaudt_fingers(): array
{
    return [
        'g_pouce' => __('Pouce gauche', 'beaudt-core'),
        'g_index' => __('Index gauche', 'beaudt-core'),
        'g_majeur' => __('Majeur gauche', 'beaudt-core'),
        'g_annulaire' => __('Annulaire gauche', 'beaudt-core'),
        'g_auriculaire' => __('Auriculaire gauche', 'beaudt-core'),
        'd_pouce' => __('Pouce droit', 'beaudt-core'),
        'd_index' => __('Index droit', 'beaudt-core'),
        'd_majeur' => __('Majeur droit', 'beaudt-core'),
        'd_annulaire' => __('Annulaire droit', 'beaudt-core'),
        'd_auriculaire' => __('Auriculaire droit', 'beaudt-core'),
    ];
}

function beaudt_standard_sizes(): array
{
    return ['' => '—', 'XS' => 'XS', 'S' => 'S', 'M' => 'M', 'L' => 'L'];
}

function beaudt_get_sizes(int $user_id): array
{
    $sizes = get_user_meta($user_id, BEAUDT_SIZES_META, true);
    return is_array($sizes) ? $sizes : [];
}

/** Résumé lisible, ex. « Standard M » ou « G : 3-6-5-7-9 · D : 3-6-5-7-9 ». */
function beaudt_sizes_summary(array $sizes): string
{
    if (!empty($sizes['standard'])) {
        return sprintf(__('Standard %s', 'beaudt-core'), $sizes['standard']);
    }
    $hand = function (string $p) use ($sizes): string {
        $vals = [];
        foreach (['pouce', 'index', 'majeur', 'annulaire', 'auriculaire'] as $f) {
            $vals[] = $sizes[$p . '_' . $f] ?? '?';
        }
        return implode('-', $vals);
    };
    if (count(array_filter($sizes, fn($v) => $v !== '' && $v !== null)) === 0) {
        return '';
    }
    return sprintf(__('G : %1$s · D : %2$s (pouce → auriculaire)', 'beaudt-core'), $hand('g'), $hand('d'));
}

add_action('init', function () {
    add_rewrite_endpoint('mes-tailles', EP_ROOT | EP_PAGES);
});

add_filter('woocommerce_get_query_vars', function (array $vars): array {
    $vars['mes-tailles'] = 'mes-tailles';
    return $vars;
});

add_filter('woocommerce_account_menu_items', function (array $items): array {
    $out = [];
    foreach ($items as $key => $label) {
        $out[$key] = $label;
        if ($key === 'orders') {
            $out['mes-tailles'] = __('Mes tailles', 'beaudt-core');
        }
    }
    return $out;
});

add_filter('woocommerce_endpoint_mes-tailles_title', fn() => __('Mes tailles', 'beaudt-core'));

add_action('woocommerce_account_mes-tailles_endpoint', function () {
    $user_id = get_current_user_id();
    $sizes   = beaudt_get_sizes($user_id);
    $consent = (bool) get_user_meta($user_id, BEAUDT_CONSENT_META, true);
    ?>
    <p><?php esc_html_e('Enregistre tes tailles une fois : elles seront utilisées pour fabriquer tes prochaines commandes. Tu peux les modifier ou les effacer à tout moment.', 'beaudt-core'); ?></p>
    <form method="post" class="beaudt-sizes-form">
        <?php wp_nonce_field('beaudt_save_sizes', 'beaudt_sizes_nonce'); ?>
        <p class="form-row">
            <label for="beaudt_standard"><?php esc_html_e('Taille standard (si tu ne connais pas tes tailles par doigt)', 'beaudt-core'); ?></label>
            <select name="beaudt_sizes[standard]" id="beaudt_standard">
                <?php foreach (beaudt_standard_sizes() as $value => $label) : ?>
                    <option value="<?php echo esc_attr($value); ?>" <?php selected($sizes['standard'] ?? '', $value); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p><strong><?php esc_html_e('Ou taille par doigt (0 = la plus large, 11 = la plus étroite)', 'beaudt-core'); ?></strong></p>
        <div class="beaudt-sizes-grid">
            <?php foreach (beaudt_fingers() as $key => $label) : ?>
                <p class="form-row">
                    <label for="beaudt_<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
                    <select name="beaudt_sizes[<?php echo esc_attr($key); ?>]" id="beaudt_<?php echo esc_attr($key); ?>">
                        <option value="">—</option>
                        <?php for ($i = 0; $i <= 11; $i++) : ?>
                            <option value="<?php echo $i; ?>" <?php selected((string) ($sizes[$key] ?? ''), (string) $i); ?>><?php echo $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </p>
            <?php endforeach; ?>
        </div>
        <p class="form-row">
            <label>
                <input type="checkbox" name="beaudt_sizes_consent" value="1" <?php checked($consent); ?> required>
                <?php esc_html_e('J\'accepte que mes tailles d\'ongles soient enregistrées dans mon compte pour la fabrication de mes commandes.', 'beaudt-core'); ?>
            </label>
        </p>
        <p>
            <button type="submit" name="beaudt_sizes_action" value="save" class="button"><?php esc_html_e('Enregistrer', 'beaudt-core'); ?></button>
            <?php if ($sizes) : ?>
                <button type="submit" name="beaudt_sizes_action" value="delete" class="button" formnovalidate><?php esc_html_e('Effacer mes tailles', 'beaudt-core'); ?></button>
            <?php endif; ?>
        </p>
    </form>
    <?php
});

add_action('template_redirect', function () {
    if (empty($_POST['beaudt_sizes_action']) || !is_user_logged_in()) {
        return;
    }
    if (!isset($_POST['beaudt_sizes_nonce']) || !wp_verify_nonce(sanitize_key($_POST['beaudt_sizes_nonce']), 'beaudt_save_sizes')) {
        return;
    }
    $user_id = get_current_user_id();
    $action  = sanitize_key($_POST['beaudt_sizes_action']);

    if ($action === 'delete') {
        delete_user_meta($user_id, BEAUDT_SIZES_META);
        delete_user_meta($user_id, BEAUDT_CONSENT_META);
        wc_add_notice(__('Tes tailles ont été effacées.', 'beaudt-core'));
    } elseif (empty($_POST['beaudt_sizes_consent'])) {
        wc_add_notice(__('Coche la case de consentement pour enregistrer tes tailles.', 'beaudt-core'), 'error');
        return;
    } else {
        $raw   = isset($_POST['beaudt_sizes']) && is_array($_POST['beaudt_sizes']) ? wp_unslash($_POST['beaudt_sizes']) : [];
        $clean = [];
        $std   = sanitize_text_field($raw['standard'] ?? '');
        $clean['standard'] = array_key_exists($std, beaudt_standard_sizes()) ? $std : '';
        foreach (array_keys(beaudt_fingers()) as $key) {
            $v = $raw[$key] ?? '';
            $clean[$key] = ($v !== '' && ctype_digit((string) $v) && (int) $v <= 11) ? (string) (int) $v : '';
        }
        update_user_meta($user_id, BEAUDT_SIZES_META, $clean);
        update_user_meta($user_id, BEAUDT_CONSENT_META, gmdate('c'));
        wc_add_notice(__('Tes tailles sont enregistrées.', 'beaudt-core'));
    }
    wp_safe_redirect(wc_get_account_endpoint_url('mes-tailles'));
    exit;
});

// Copie les tailles dans la commande au moment de l'achat (trace figée pour la fabrication).
add_action('woocommerce_checkout_order_created', function (WC_Order $order) {
    do_action('beaudt_copy_sizes', $order);
});
add_action('woocommerce_store_api_checkout_order_processed', function (WC_Order $order) {
    do_action('beaudt_copy_sizes', $order);
});
add_action('beaudt_copy_sizes', function (WC_Order $order) {
    if ($order->get_meta('_beaudt_sizes_summary')) {
        return;
    }
    $summary = beaudt_order_sizes_summary($order);
    if ($summary !== '') {
        $order->update_meta_data('_beaudt_sizes_summary', $summary);
        $order->save();
    }
});

/** Tailles d'une commande : d'abord la réponse donnée à la commande, sinon les tailles du compte. */
function beaudt_order_sizes_summary(WC_Order $order): string
{
    $choice  = (string) $order->get_meta('_wc_other/' . BEAUDT_SIZE_FIELD);
    $user_id = $order->get_customer_id();
    $account = $user_id && get_user_meta($user_id, BEAUDT_CONSENT_META, true)
        ? beaudt_sizes_summary(beaudt_get_sizes($user_id))
        : '';
    return match ($choice) {
        'XS', 'S', 'M', 'L' => sprintf(__('Standard %s', 'beaudt-core'), $choice),
        'doigts'  => (string) $order->get_meta('_wc_other/' . BEAUDT_FINGERS_FIELD),
        'inconnu' => __('à voir avec la cliente (elle ne connaît pas sa taille)', 'beaudt-core'),
        default   => $account,
    };
}

function beaudt_user_has_sizes(int $user_id): bool
{
    return $user_id && get_user_meta($user_id, BEAUDT_CONSENT_META, true)
        && beaudt_sizes_summary(beaudt_get_sizes($user_id)) !== '';
}

// Question « Ta taille d'ongles » sur la page de commande (checkout en blocs), avec ou sans compte.
add_action('woocommerce_init', function () {
    if (!function_exists('woocommerce_register_additional_checkout_field')) {
        return;
    }
    $options = [];
    // Hors boutique (admin, tâches planifiées), l'option reste connue pour afficher les anciennes commandes.
    if (is_admin() || wp_doing_cron() || beaudt_user_has_sizes(get_current_user_id())) {
        $options[] = ['value' => 'compte', 'label' => __('Mes tailles enregistrées dans mon compte', 'beaudt-core')];
    }
    foreach (array_filter(beaudt_standard_sizes(), fn($k) => $k !== '', ARRAY_FILTER_USE_KEY) as $value => $label) {
        $options[] = ['value' => $value, 'label' => $label];
    }
    $options[] = ['value' => 'doigts', 'label' => __('Je note la taille de chaque doigt', 'beaudt-core')];
    $options[] = ['value' => 'inconnu', 'label' => __('Je ne sais pas, contacte-moi', 'beaudt-core')];

    woocommerce_register_additional_checkout_field([
        'id'       => BEAUDT_SIZE_FIELD,
        'label'    => __('Taille d’ongles', 'beaudt-core'),
        'placeholder' => __('Choisis ta taille d’ongles', 'beaudt-core'),
        'location' => 'order',
        'type'     => 'select',
        'required' => true,
        'options'  => $options,
    ]);

    // Affiché et obligatoire seulement si la cliente veut noter ses dix tailles.
    $choice_is = fn(array $rule): array => [
        'type'       => 'object',
        'properties' => ['checkout' => ['type' => 'object', 'properties' => [
            'additional_fields' => ['type' => 'object', 'properties' => [BEAUDT_SIZE_FIELD => $rule], 'required' => [BEAUDT_SIZE_FIELD]],
        ]]],
    ];
    woocommerce_register_additional_checkout_field([
        'id'         => BEAUDT_FINGERS_FIELD,
        'label'      => __('Du pouce à l’auriculaire, gauche / droite', 'beaudt-core'),
        'location'   => 'order',
        'type'       => 'text',
        'attributes' => ['maxLength' => 80],
        'required'   => $choice_is(['const' => 'doigts']),
        'hidden'     => ['not' => $choice_is(['const' => 'doigts'])],
    ]);
});

// Cliente qui a déjà enregistré ses tailles : ce choix est présélectionné.
add_filter('woocommerce_get_default_value_for_' . BEAUDT_SIZE_FIELD, function ($value) {
    return $value ?: (beaudt_user_has_sizes(get_current_user_id()) ? 'compte' : $value);
});

// Affichage dans la fiche commande de l'admin.
add_action('woocommerce_admin_order_data_after_billing_address', function (WC_Order $order) {
    $summary = $order->get_meta('_beaudt_sizes_summary');
    if (!$summary) {
        $summary = beaudt_order_sizes_summary($order);
    }
    echo '<p><strong>' . esc_html__('Tailles d\'ongles :', 'beaudt-core') . '</strong><br>'
        . ($summary ? esc_html($summary) : esc_html__('non renseignées', 'beaudt-core')) . '</p>';
});
