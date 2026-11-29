# Warehouse export

The [Warehouse Export plugin](plugins.md#warehouse-export-plugin) sends each order to the warehouse when it enters **Processing**.
Locally, the warehouse is a mock API in `warehouse-mock/index.php`.

## How an export runs

1. When an order enters **Processing**, the plugin queues an Action Scheduler job in the `warehouse-export` group.
   Cash on delivery orders enter Processing at checkout, so they are queued when the order is placed.
   Pending payment, On hold, and other statuses do not queue an export.
2. The `scheduler` service runs due export jobs every 15 seconds with `wp action-scheduler run`.
   WP-Cron cannot reach `http://localhost:8097` from inside the container, so the store relies on this service.
3. The job sends the order to `http://warehouse:8080/orders`.
   Set the `WAREHOUSE_EXPORT_URL` environment variable on the `wordpress` and `scheduler` services to use another endpoint.
4. A connection error, a timeout, or an HTTP 408, 429, or 5xx response is temporary.
   The plugin retries up to 5 attempts in total, 1, 2, 4, and 8 minutes after the previous failure.
5. Any other error, or a temporary error on the fifth attempt, is final.
   The export then shows **Failed** with the last error, and the order gets a note.

Checkout never waits for the warehouse, so an order is placed even when the warehouse is down.

Before each request, the job checks the order status.
If the order was cancelled while its export was queued or retrying, the export shows **Skipped**, the order gets a note, and no request is sent.

Every request for an order carries the same `Idempotency-Key` header, built from a store ID created at plugin activation and the order ID.
The warehouse stores one receipt per key and returns the original warehouse order ID for a repeated request.
A retry after a lost response therefore does not create a second warehouse order.

Moving an order out of Processing and back does not restart a queued, retrying, or exported export.
Moving a **Failed** or **Skipped** order back into Processing starts a new export with the same key.

## Request

```http
POST /orders
Content-Type: application/json
Idempotency-Key: 6f1c2a9e-0d4b-4f57-9a43-1f2f6f0e2b1d:27

{"reference":"27","fulfilment":"delivery","items":[{"sku":"house-espresso-250","quantity":1},{"sku":"colombia-huila-250","quantity":2}]}
```

- `reference` is the WooCommerce order number.
- `fulfilment` is `pickup` for Local pickup and `delivery` for every other shipping method.
- `items` lists each line item with its SKU and quantity.
  A variation sends its own SKU, for example `house-espresso-250`.
  An item without a SKU fails the export without a retry.

The mock answers `201` with `{"external_id":"WH-000004","replayed":false}` for a new order.
It answers `200` with the original ID and `"replayed":true` for a repeated key with the same order.
It answers `409` for a repeated key with a different order, and `422` for an invalid order.

## Order screen

Open the order in **WooCommerce > Orders**.
Below **Customer**, **Warehouse export** shows one of these states:

| State | Meaning |
| --- | --- |
| Not queued | The order has not entered Processing. |
| Queued | The first attempt is waiting for the scheduler. |
| Retrying after attempt N of 5 | A temporary error occurred, and the next attempt is scheduled. **Last error** shows the error. |
| Exported | The warehouse accepted the order. **Warehouse order ID** shows the ID, and the order has a note with it. |
| Failed after N of 5 attempts | The export stopped. **Last error** shows the reason, and the order has a note with it. |
| Skipped because the order was cancelled | The order was cancelled before the export was sent. No warehouse order exists. |

**WooCommerce > Status > Scheduled Actions**, filtered by the `warehouse_export_send_order` hook, lists each attempt.

## Work with the mock

`make up` starts the mock with the store.
It listens on `127.0.0.1:8098` and keeps receipts in the `warehouse` Docker volume, so receipts survive `make stop` and `make up`.

List the receipts:

```sh
curl -s http://127.0.0.1:8098/receipts
```

Simulate an outage, then recover:

```sh
docker compose stop warehouse
docker compose start warehouse
```

Make the next requests fail with HTTP 503 without storing a receipt:

```sh
curl -s -X POST http://127.0.0.1:8098/faults -d '{"mode":"unavailable","count":5}'
```

Store the next order but answer HTTP 503, as if the response were lost:

```sh
curl -s -X POST http://127.0.0.1:8098/faults -d '{"mode":"lost-response","count":1}'
```

Clear armed faults:

```sh
curl -s -X DELETE http://127.0.0.1:8098/faults
```

Replay a request by sending the `order` and `idempotency_key` of a receipt back to `/orders`:

```sh
curl -s -X POST http://127.0.0.1:8098/orders \
  -H 'Idempotency-Key: <idempotency_key>' \
  -d '<order JSON>'
```

The response has the receipt's original `external_id` and `"replayed":true`, and `/receipts` keeps the same count.

## Check the export

Run these checks after the guest orders in [Checkout validation](checkout-validation.md).

1. Open each guest order and check that **Warehouse export** is **Exported** with a **Warehouse order ID**.
2. Check that `/receipts` has one receipt per order, with the expected SKUs, quantities, and `fulfilment`.
   An order with the [gift promotion](plugins.md#gift-promotion-plugin) also lists `ethiopia-sidamo-250` with quantity 1 for the free bag.
3. Create an order in **WooCommerce > Orders > Add order** with status **Pending payment**, and check that it shows **Not queued**.
4. Run `docker compose stop warehouse`, place a guest order, and check that checkout completes and the order shows **Retrying after attempt 1 of 5**.
   Run `docker compose start warehouse` and check that the order shows **Exported** within about two minutes.
5. Arm a `lost-response` fault and place a guest order.
   After the retry, check that the order's **Warehouse order ID** matches its only receipt.
6. Replay that receipt and check that the mock returns the same ID and the receipt count does not change.
7. Arm 5 `unavailable` faults and move an order to **Processing**.
   After about 15 minutes, check that it shows **Failed after 5 of 5 attempts**.
8. Arm 1 `unavailable` fault, move an order to **Processing**, and cancel it once it shows **Retrying**.
   After the next attempt, check that it shows **Skipped because the order was cancelled** and that `/receipts` has no receipt for it.
