<?php

/**
 * Local warehouse API mock for the Warehouse Export plugin.
 *
 * POST   /orders    Create a warehouse order. Requires an Idempotency-Key header.
 * GET    /receipts  List stored receipts.
 * POST   /faults    Arm a fault: {"mode": "unavailable" | "lost-response", "count": 1}.
 * DELETE /faults    Clear armed faults.
 */

const DB_PATH = '/data/warehouse.sqlite';

function respond(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($body, JSON_UNESCAPED_SLASHES), "\n";
}

function database(): PDO
{
    $db = new PDO('sqlite:' . DB_PATH, null, null, [ PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION ]);
    $db->exec('PRAGMA busy_timeout = 5000');
    $db->exec(
        'CREATE TABLE IF NOT EXISTS receipts (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			idempotency_key TEXT NOT NULL UNIQUE,
			payload TEXT NOT NULL,
			created_at TEXT NOT NULL
		)',
    );
    $db->exec('CREATE TABLE IF NOT EXISTS faults (mode TEXT PRIMARY KEY, remaining INTEGER NOT NULL)');
    return $db;
}

function external_id(int $receipt_id): string
{
    return sprintf('WH-%06d', $receipt_id);
}

function validation_error(mixed $order): ?string
{
    if (! is_array($order)) {
        return 'Body must be a JSON object.';
    }
    if (! is_string($order['reference'] ?? null) || '' === $order['reference']) {
        return 'reference is required.';
    }
    if (! in_array($order['fulfilment'] ?? null, [ 'delivery', 'pickup' ], true)) {
        return 'fulfilment must be delivery or pickup.';
    }
    if (! is_array($order['items'] ?? null) || ! array_is_list($order['items']) || ! $order['items']) {
        return 'items must be a non-empty list.';
    }
    foreach ($order['items'] as $item) {
        if (! is_string($item['sku'] ?? null) || '' === $item['sku'] || ! is_int($item['quantity'] ?? null) || $item['quantity'] < 1) {
            return 'Each item needs a sku and a positive integer quantity.';
        }
    }
    return null;
}

function take_fault(PDO $db): ?string
{
    $fault = $db->query('SELECT mode FROM faults WHERE remaining > 0 ORDER BY mode LIMIT 1')->fetchColumn();
    if (false === $fault) {
        return null;
    }
    $db->prepare('UPDATE faults SET remaining = remaining - 1 WHERE mode = ?')->execute([ $fault ]);
    return $fault;
}

function create_order(PDO $db): void
{
    $key = trim($_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '');
    if ('' === $key) {
        respond(400, [ 'error' => 'Idempotency-Key header is required.' ]);
        return;
    }

    $order = json_decode(file_get_contents('php://input'), true);
    $error = validation_error($order);
    if (null !== $error) {
        respond(422, [ 'error' => $error ]);
        return;
    }
    $payload = json_encode($order, JSON_UNESCAPED_SLASHES);

    // One write transaction covers the fault, the lookup, and the insert, so concurrent replays cannot create a second receipt.
    $db->exec('BEGIN IMMEDIATE');
    $fault = take_fault($db);
    if ('unavailable' === $fault) {
        $db->exec('COMMIT');
        respond(503, [ 'error' => 'Warehouse is temporarily unavailable.' ]);
        return;
    }

    $find = $db->prepare('SELECT id, payload FROM receipts WHERE idempotency_key = ?');
    $find->execute([ $key ]);
    $receipt = $find->fetch(PDO::FETCH_ASSOC);

    if ($receipt) {
        $db->exec('COMMIT');
        if ($receipt['payload'] !== $payload) {
            respond(409, [ 'error' => 'Idempotency-Key was already used with a different order.' ]);
            return;
        }
        respond(200, [ 'external_id' => external_id((int) $receipt['id']), 'replayed' => true ]);
        return;
    }

    $db->prepare('INSERT INTO receipts (idempotency_key, payload, created_at) VALUES (?, ?, ?)')
        ->execute([ $key, $payload, gmdate('c') ]);
    $receipt_id = (int) $db->lastInsertId();
    $db->exec('COMMIT');

    if ('lost-response' === $fault) {
        respond(503, [ 'error' => 'Simulated lost response after the receipt was stored.' ]);
        return;
    }
    respond(201, [ 'external_id' => external_id($receipt_id), 'replayed' => false ]);
}

function list_receipts(PDO $db): void
{
    $receipts = [];
    foreach ($db->query('SELECT * FROM receipts ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $receipts[] = [
            'external_id'     => external_id((int) $row['id']),
            'idempotency_key' => $row['idempotency_key'],
            'order'           => json_decode($row['payload'], true),
            'created_at'      => $row['created_at'],
        ];
    }
    respond(200, [ 'count' => count($receipts), 'receipts' => $receipts ]);
}

function arm_fault(PDO $db): void
{
    $fault = json_decode(file_get_contents('php://input'), true);
    $mode  = $fault['mode'] ?? null;
    $count = $fault['count'] ?? 1;
    if (! in_array($mode, [ 'unavailable', 'lost-response' ], true) || ! is_int($count) || $count < 1) {
        respond(422, [ 'error' => 'mode must be unavailable or lost-response, and count a positive integer.' ]);
        return;
    }
    $db->prepare('INSERT INTO faults (mode, remaining) VALUES (?, ?) ON CONFLICT (mode) DO UPDATE SET remaining = excluded.remaining')
        ->execute([ $mode, $count ]);
    respond(200, [ 'mode' => $mode, 'remaining' => $count ]);
}

function clear_faults(PDO $db): void
{
    $db->exec('DELETE FROM faults');
    respond(200, [ 'cleared' => true ]);
}

$db    = database();
$route = $_SERVER['REQUEST_METHOD'] . ' ' . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

match ($route) {
    'POST /orders'   => create_order($db),
    'GET /receipts'  => list_receipts($db),
    'POST /faults'   => arm_fault($db),
    'DELETE /faults' => clear_faults($db),
    default          => respond(404, [ 'error' => 'Not found.' ]),
};
