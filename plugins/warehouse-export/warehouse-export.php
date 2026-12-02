<?php
/**
 * Plugin Name: Warehouse Export
 * Description: Sends Processing orders to the warehouse API in the background and shows the export status on the order screen.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC tested up to: 11.2
 * Text Domain: warehouse-export
 */

defined('ABSPATH') || exit;

const WAREHOUSE_EXPORT_HOOK         = 'warehouse_export_send_order';
const WAREHOUSE_EXPORT_GROUP        = 'warehouse-export';
const WAREHOUSE_EXPORT_MAX_ATTEMPTS = 5;
const WAREHOUSE_EXPORT_STORE_OPTION = 'warehouse_export_store_id';
const WAREHOUSE_EXPORT_STATUS       = '_warehouse_export_status';
const WAREHOUSE_EXPORT_KEY          = '_warehouse_export_idempotency_key';
const WAREHOUSE_EXPORT_ATTEMPTS     = '_warehouse_export_attempts';
const WAREHOUSE_EXPORT_EXTERNAL_ID  = '_warehouse_export_external_id';
const WAREHOUSE_EXPORT_ERROR        = '_warehouse_export_error';

add_action(
    'before_woocommerce_init',
    static function (): void {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__);
    },
);

register_activation_hook(__FILE__, 'warehouse_export_store_id');

function warehouse_export_store_id(): string
{
    $store_id = get_option(WAREHOUSE_EXPORT_STORE_OPTION);
    if (! $store_id) {
        $store_id = wp_generate_uuid4();
        add_option(WAREHOUSE_EXPORT_STORE_OPTION, $store_id);
    }
    return $store_id;
}

function warehouse_export_endpoint(): string
{
    return getenv('WAREHOUSE_EXPORT_URL') ?: 'http://warehouse:8080/orders';
}

add_action('woocommerce_order_status_processing', 'warehouse_export_enqueue', 10, 2);

function warehouse_export_enqueue(int $order_id, WC_Order $order): void
{
    if (in_array($order->get_meta(WAREHOUSE_EXPORT_STATUS), [ 'queued', 'retrying', 'exported' ], true)) {
        return;
    }

    if (! $order->get_meta(WAREHOUSE_EXPORT_KEY)) {
        $order->update_meta_data(WAREHOUSE_EXPORT_KEY, warehouse_export_store_id() . ':' . $order_id);
    }
    $order->update_meta_data(WAREHOUSE_EXPORT_ATTEMPTS, 0);
    $order->delete_meta_data(WAREHOUSE_EXPORT_ERROR);
    warehouse_export_schedule($order, 1, time());
}

// The state is saved before the action exists, because a runner may start the action before this request ends.
// Each attempt gets its own arguments, because a unique action identical to the running one would be refused.
function warehouse_export_schedule(WC_Order $order, int $attempt, int $timestamp): void
{
    $status = 1 === $attempt ? 'queued' : 'retrying';
    $order->update_meta_data(WAREHOUSE_EXPORT_STATUS, $status);
    $order->save();

    $args = [ $order->get_id(), $attempt ];
    try {
        $action_id = as_schedule_single_action($timestamp, WAREHOUSE_EXPORT_HOOK, $args, WAREHOUSE_EXPORT_GROUP, true);
    } catch (Throwable $e) {
        $action_id = 0;
    }
    if ($action_id || as_has_scheduled_action(WAREHOUSE_EXPORT_HOOK, $args, WAREHOUSE_EXPORT_GROUP)) {
        return;
    }

    // Re-read the order so a state another process saved after ours, such as a finished export, is not overwritten.
    $current = wc_get_order($order->get_id());
    if ($current && $status === $current->get_meta(WAREHOUSE_EXPORT_STATUS) && $attempt - 1 === (int) $current->get_meta(WAREHOUSE_EXPORT_ATTEMPTS)) {
        warehouse_export_fail($current, sprintf('Could not queue export attempt %d.', $attempt));
        $current->save();
    }
}

function warehouse_export_fail(WC_Order $order, string $error): void
{
    $order->update_meta_data(WAREHOUSE_EXPORT_STATUS, 'failed');
    $order->update_meta_data(WAREHOUSE_EXPORT_ERROR, $error);
    $order->add_order_note('Warehouse export failed: ' . $error);
}

add_action(WAREHOUSE_EXPORT_HOOK, 'warehouse_export_send', 10, 2);

function warehouse_export_send(int $order_id, int $attempt): void
{
    $order = wc_get_order($order_id);
    if (! $order || ! in_array($order->get_meta(WAREHOUSE_EXPORT_STATUS), [ 'queued', 'retrying' ], true)) {
        return;
    }
    if ($order->has_status('cancelled')) {
        $order->update_meta_data(WAREHOUSE_EXPORT_STATUS, 'skipped');
        $order->add_order_note('Warehouse export skipped: the order was cancelled before it was sent.');
        $order->save();
        return;
    }
    $order->update_meta_data(WAREHOUSE_EXPORT_ATTEMPTS, $attempt);

    try {
        $payload = warehouse_export_payload($order);
    } catch (UnexpectedValueException $e) {
        warehouse_export_fail($order, $e->getMessage());
        $order->save();
        return;
    }

    $response = wp_remote_post(
        warehouse_export_endpoint(),
        [
            'timeout' => 10,
            'headers' => [
                'Content-Type'    => 'application/json',
                'Idempotency-Key' => $order->get_meta(WAREHOUSE_EXPORT_KEY),
            ],
            'body'    => wp_json_encode($payload),
        ],
    );
    $code        = (int) wp_remote_retrieve_response_code($response);
    $body        = json_decode(wp_remote_retrieve_body($response), true);
    $external_id = is_string($body['external_id'] ?? null) ? $body['external_id'] : '';

    if ($code >= 200 && $code < 300 && '' !== $external_id) {
        $order->update_meta_data(WAREHOUSE_EXPORT_STATUS, 'exported');
        $order->update_meta_data(WAREHOUSE_EXPORT_EXTERNAL_ID, $external_id);
        $order->delete_meta_data(WAREHOUSE_EXPORT_ERROR);
        $order->add_order_note(sprintf('Exported to the warehouse as %s.', $external_id));
        $order->save();
        return;
    }

    $error = is_wp_error($response)
        ? $response->get_error_message()
        : sprintf('HTTP %d: %s', $code, is_string($body['error'] ?? null) ? $body['error'] : 'unexpected response');
    $is_temporary = is_wp_error($response) || 408 === $code || 429 === $code || $code >= 500;

    if ($is_temporary && $attempt < WAREHOUSE_EXPORT_MAX_ATTEMPTS) {
        $order->update_meta_data(WAREHOUSE_EXPORT_ERROR, $error);
        warehouse_export_schedule($order, $attempt + 1, time() + MINUTE_IN_SECONDS * 2 ** ($attempt - 1));
        return;
    }
    warehouse_export_fail($order, $error);
    $order->save();
}

/**
 * @return array{reference: string, fulfilment: 'delivery'|'pickup', items: list<array{sku: string, quantity: int}>}
 * @throws UnexpectedValueException When an item has no SKU.
 */
function warehouse_export_payload(WC_Order $order): array
{
    $items = [];
    foreach ($order->get_items() as $item) {
        $product = $item->get_product();
        $sku     = $product ? $product->get_sku() : '';
        if ('' === $sku) {
            throw new UnexpectedValueException(sprintf('%s has no SKU.', $item->get_name()));
        }
        $items[] = [
            'sku'      => $sku,
            'quantity' => $item->get_quantity(),
        ];
    }

    $pickup_method_ids = \Automattic\WooCommerce\StoreApi\Utilities\LocalPickupUtils::get_local_pickup_method_ids();
    $fulfilment        = 'delivery';
    foreach ($order->get_shipping_methods() as $shipping_item) {
        if (in_array($shipping_item->get_method_id(), $pickup_method_ids, true)) {
            $fulfilment = 'pickup';
        }
    }

    return [
        'reference'  => $order->get_order_number(),
        'fulfilment' => $fulfilment,
        'items'      => $items,
    ];
}

add_action(
    'woocommerce_admin_order_data_after_order_details',
    static function (WC_Order $order): void {
        $attempts = (int) $order->get_meta(WAREHOUSE_EXPORT_ATTEMPTS);
        $status   = match ($order->get_meta(WAREHOUSE_EXPORT_STATUS)) {
            'queued'   => 'Queued',
            'retrying' => sprintf('Retrying after attempt %d of %d', $attempts, WAREHOUSE_EXPORT_MAX_ATTEMPTS),
            'exported' => 'Exported',
            'failed'   => sprintf('Failed after %d of %d attempts', $attempts, WAREHOUSE_EXPORT_MAX_ATTEMPTS),
            'skipped'  => 'Skipped because the order was cancelled',
            default    => 'Not queued',
        };
        $external_id = $order->get_meta(WAREHOUSE_EXPORT_EXTERNAL_ID);
        $error       = $order->get_meta(WAREHOUSE_EXPORT_ERROR);
        ?>
		<p class="form-field form-field-wide warehouse-export">
			<strong>Warehouse export:</strong> <?php echo esc_html($status); ?>
			<?php if ($external_id) : ?>
				<br>Warehouse order ID: <code><?php echo esc_html($external_id); ?></code>
			<?php endif; ?>
			<?php if ($error) : ?>
				<br>Last error: <?php echo esc_html($error); ?>
			<?php endif; ?>
		</p>
		<?php
    },
);
