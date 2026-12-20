<?php
/**
 * Spice Garden — AJAX Shopping Cart API (/api/cart.php)
 *
 * Accepts CSRF-verified JSON POST requests for: add, update, remove, clear, get.
 * Never trusts client-side prices — always fetches authoritative prices and
 * availability from MySQL via calculate_cart_summary().
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json; charset=UTF-8');

init_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

if (!csrf_verify()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid security token. Please refresh the page.']);
    exit;
}

$rawBody = file_get_contents('php://input');
$data = json_decode($rawBody ?: '{}', true);
if (!is_array($data)) {
    $data = $_POST;
}

$action   = (string) ($data['action'] ?? '');
$itemId   = (int) ($data['item_id'] ?? 0);
$quantity = (int) ($data['quantity'] ?? 1);

$pdo = get_db();
$cart = get_cart_raw();
$message = '';

switch ($action) {
    case 'add':
        if ($itemId <= 0 || $quantity <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Invalid food item or quantity.']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT id, name, is_available FROM menu_items WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $itemId]);
        $item = $stmt->fetch();

        if (!$item || (int) $item['is_available'] !== 1) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'This dish is currently unavailable.']);
            exit;
        }

        $current = (int) ($cart[$itemId] ?? 0);
        $cart[$itemId] = min(50, $current + min(50, $quantity));
        $_SESSION['cart'] = $cart;
        $message = $item['name'] . ' added to your cart.';
        break;

    case 'update':
        if ($itemId <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Invalid food item.']);
            exit;
        }

        if ($quantity <= 0) {
            unset($cart[$itemId]);
            $message = 'Item removed from cart.';
        } else {
            $stmt = $pdo->prepare('SELECT id, is_available FROM menu_items WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $itemId]);
            $item = $stmt->fetch();

            if (!$item || (int) $item['is_available'] !== 1) {
                unset($cart[$itemId]);
                $_SESSION['cart'] = $cart;
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'This dish is no longer available.']);
                exit;
            }

            $cart[$itemId] = min(50, $quantity);
            $message = 'Cart updated.';
        }
        $_SESSION['cart'] = $cart;
        break;

    case 'remove':
        unset($cart[$itemId]);
        $_SESSION['cart'] = $cart;
        $message = 'Item removed from cart.';
        break;

    case 'clear':
        $_SESSION['cart'] = [];
        $message = 'Shopping cart cleared.';
        break;

    case 'get':
        $message = 'Cart loaded.';
        break;

    default:
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Unsupported cart action.']);
        exit;
}

$summary = calculate_cart_summary($pdo);

echo json_encode([
    'ok'      => true,
    'message' => $message,
    'cart'    => $summary,
]);

