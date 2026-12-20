<?php
/**
 * Shared Application Helpers
 *
 * Reusable utilities for escaping output (XSS defense), currency formatting,
 * flash notifications, input validation, authoritative server-side cart math,
 * and secure food image uploads.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';

/**
 * Escape output safely for HTML contexts (XSS prevention).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Format an amount in Sri Lankan Rupees (LKR).
 */
function format_lkr(float|int|string $amount): string
{
    return 'LKR ' . number_format((float) $amount, 2);
}

/**
 * Safe redirect helper.
 */
function redirect(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}

/* =========================================================================
 * FLASH MESSAGES
 * ========================================================================= */

function set_flash(string $type, string $message): void
{
    init_session();
    $_SESSION['flashes'][] = [
        'type'    => $type, // success | error | warning | info
        'message' => $message,
    ];
}

function get_flashes(): array
{
    init_session();
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return is_array($flashes) ? $flashes : [];
}

/* =========================================================================
 * INPUT VALIDATION & SLUGS
 * ========================================================================= */

function is_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($email) <= 120;
}

/**
 * Accept Sri Lankan & international phone numbers (e.g., 0771234567, +94771234567, 011-2345678).
 */
function is_valid_phone(string $phone): bool
{
    $clean = preg_replace('/[\s\-\(\)]/', '', $phone) ?? '';
    return (bool) preg_match('/^\+?[0-9]{9,15}$/', $clean);
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'item-' . bin2hex(random_bytes(3));
}

/**
 * Generate a unique slug for `categories` or `menu_items`.
 */
function generate_unique_slug(PDO $pdo, string $table, string $text, ?int $excludeId = null): string
{
    $allowedTables = ['categories', 'menu_items'];
    if (!in_array($table, $allowedTables, true)) {
        throw new InvalidArgumentException('Invalid table for slug generation.');
    }

    $base = slugify($text);
    $slug = $base;
    $counter = 2;

    while (true) {
        if ($excludeId !== null) {
            $stmt = $pdo->prepare("SELECT id FROM {$table} WHERE slug = :slug AND id != :id LIMIT 1");
            $stmt->execute([':slug' => $slug, ':id' => $excludeId]);
        } else {
            $stmt = $pdo->prepare("SELECT id FROM {$table} WHERE slug = :slug LIMIT 1");
            $stmt->execute([':slug' => $slug]);
        }

        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $counter;
        $counter++;
    }
}

/**
 * Generate a unique human-friendly order number (e.g., SG-20261220-4821).
 */
function generate_order_number(PDO $pdo): string
{
    $datePart = date('Ymd');
    for ($attempt = 0; $attempt < 15; $attempt++) {
        $candidate = sprintf('SG-%s-%04d', $datePart, random_int(1000, 9999));
        $stmt = $pdo->prepare('SELECT id FROM orders WHERE order_number = :num LIMIT 1');
        $stmt->execute([':num' => $candidate]);
        if (!$stmt->fetch()) {
            return $candidate;
        }
    }
    return 'SG-' . $datePart . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/* =========================================================================
 * ORDER & PAYMENT STATUS METADATA
 * ========================================================================= */

function all_order_statuses(): array
{
    return [
        'pending'          => ['label' => 'Pending',          'badge' => 'badge-warning', 'icon' => 'fa-clock',           'step' => 1],
        'confirmed'        => ['label' => 'Confirmed',        'badge' => 'badge-info',    'icon' => 'fa-check-circle',    'step' => 2],
        'preparing'        => ['label' => 'Preparing',        'badge' => 'badge-primary', 'icon' => 'fa-fire-burner',     'step' => 3],
        'ready'            => ['label' => 'Ready',            'badge' => 'badge-accent',  'icon' => 'fa-bell-concierge',  'step' => 4],
        'out_for_delivery' => ['label' => 'Out for Delivery', 'badge' => 'badge-info',    'icon' => 'fa-motorcycle',      'step' => 5],
        'delivered'        => ['label' => 'Delivered',        'badge' => 'badge-success', 'icon' => 'fa-box-open',        'step' => 6],
        'cancelled'        => ['label' => 'Cancelled',        'badge' => 'badge-danger',  'icon' => 'fa-circle-xmark',    'step' => 0],
    ];
}

function order_status_meta(string $status): array
{
    $all = all_order_statuses();
    return $all[$status] ?? ['label' => ucfirst($status), 'badge' => 'badge-secondary', 'icon' => 'fa-circle', 'step' => 0];
}

function payment_status_meta(string $status): array
{
    return match ($status) {
        'paid'     => ['label' => 'Paid',     'badge' => 'badge-success'],
        'refunded' => ['label' => 'Refunded', 'badge' => 'badge-info'],
        default    => ['label' => 'Unpaid (Cash on Delivery)', 'badge' => 'badge-warning'],
    };
}

function payment_method_label(string $method): string
{
    return match ($method) {
        'card_on_delivery' => 'Card on Delivery',
        'pay_at_counter'   => 'Pay at Counter',
        default            => 'Cash on Delivery',
    };
}

/* =========================================================================
 * SHOPPING CART & SERVER-SIDE ORDER CALCULATIONS
 * Always validates prices and availability directly against MySQL!
 * ========================================================================= */

/**
 * Return raw cart array: [menu_item_id => quantity].
 */
function get_cart_raw(): array
{
    init_session();
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

function get_cart_count(): int
{
    $total = 0;
    foreach (get_cart_raw() as $qty) {
        $total += max(0, (int) $qty);
    }
    return $total;
}

/**
 * Hydrate session cart with real database records & compute authoritative totals.
 */
function calculate_cart_summary(PDO $pdo, ?array $rawCart = null): array
{
    $raw = $rawCart ?? get_cart_raw();
    $cleanIds = [];
    foreach ($raw as $id => $qty) {
        $itemId = (int) $id;
        $quantity = (int) $qty;
        if ($itemId > 0 && $quantity > 0) {
            $cleanIds[$itemId] = min($quantity, 50); // sensible per-item cap
        }
    }

    if (empty($cleanIds)) {
        return [
            'items'           => [],
            'item_count'      => 0,
            'subtotal'        => 0.00,
            'delivery_fee'    => 0.00,
            'total'           => 0.00,
            'free_delivery'   => false,
            'removed_notices' => [],
        ];
    }

    $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT m.id, m.name, m.slug, m.price, m.image, m.is_available, c.name AS category_name
         FROM menu_items m
         INNER JOIN categories c ON c.id = m.category_id
         WHERE m.id IN ({$placeholders})"
    );
    $stmt->execute(array_keys($cleanIds));
    $dbRows = $stmt->fetchAll();

    $byId = [];
    foreach ($dbRows as $row) {
        $byId[(int) $row['id']] = $row;
    }

    $items = [];
    $removedNotices = [];
    $subtotal = 0.00;
    $itemCount = 0;

    foreach ($cleanIds as $itemId => $qty) {
        if (!isset($byId[$itemId])) {
            unset($_SESSION['cart'][$itemId]);
            $removedNotices[] = 'A discontinued item was removed from your cart.';
            continue;
        }

        $row = $byId[$itemId];
        if ((int) $row['is_available'] !== 1) {
            unset($_SESSION['cart'][$itemId]);
            $removedNotices[] = $row['name'] . ' is currently unavailable and was removed from your cart.';
            continue;
        }

        $unitPrice = round((float) $row['price'], 2);
        $lineTotal = round($unitPrice * $qty, 2);
        $subtotal = round($subtotal + $lineTotal, 2);
        $itemCount += $qty;

        $items[] = [
            'id'            => (int) $row['id'],
            'name'          => $row['name'],
            'slug'          => $row['slug'],
            'category_name' => $row['category_name'],
            'unit_price'    => $unitPrice,
            'quantity'      => $qty,
            'line_total'    => $lineTotal,
            'image'         => $row['image'],
            'image_url'     => food_image_url($row['image']),
        ];
    }

    $freeDelivery = $subtotal >= FREE_DELIVERY_THRESHOLD_LKR;
    $deliveryFee  = ($subtotal > 0 && !$freeDelivery) ? DELIVERY_FEE_LKR : 0.00;
    $total        = round($subtotal + $deliveryFee, 2);

    return [
        'items'           => $items,
        'item_count'      => $itemCount,
        'subtotal'        => $subtotal,
        'delivery_fee'    => $deliveryFee,
        'total'           => $total,
        'free_delivery'   => $freeDelivery,
        'removed_notices' => $removedNotices,
    ];
}

/* =========================================================================
 * SECURE FOOD IMAGE HANDLING
 * Validates MIME type, real image content, size, and generates safe filename.
 * ========================================================================= */

function food_image_url(?string $imagePath): string
{
    if ($imagePath !== null && $imagePath !== '') {
        $normalized = ltrim(str_replace('\\', '/', $imagePath), '/');
        $fullPath = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        if (is_file($fullPath)) {
            return app_url($normalized);
        }
    }
    return app_url('assets/images/food-placeholder.svg');
}

/**
 * Validate and store an uploaded food image safely in uploads/food/.
 *
 * @return array{ok: bool, path?: string, error?: string}
 */
function validate_and_save_food_image(array $file): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Invalid file upload request.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE   => 'Uploaded image exceeds the server size limit.',
            UPLOAD_ERR_FORM_SIZE  => 'Uploaded image exceeds the form size limit.',
            UPLOAD_ERR_PARTIAL    => 'Image upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_FILE    => 'No image file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temporary upload folder is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write uploaded image to disk.',
        ];
        return ['ok' => false, 'error' => $messages[$file['error']] ?? 'Image upload failed.'];
    }

    if ((int) $file['size'] <= 0 || (int) $file['size'] > FOOD_UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'error' => 'Image must be smaller than 2 MB.'];
    }

    $tmpPath = (string) $file['tmp_name'];
    if (!is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => 'Invalid uploaded file source.'];
    }

    // 1. Inspect real MIME type from file bytes (never trust $_FILES['type'])
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = (string) $finfo->file($tmpPath);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!array_key_exists($mimeType, $allowedMimes)) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, and WEBP images are allowed.'];
    }

    // 2. Verify actual image dimensions & integrity
    $imageInfo = @getimagesize($tmpPath);
    if ($imageInfo === false || $imageInfo[0] < 50 || $imageInfo[1] < 50) {
        return ['ok' => false, 'error' => 'Uploaded file is not a valid image (minimum 50×50 px).'];
    }

    if (!is_dir(FOOD_UPLOAD_DIR) && !mkdir(FOOD_UPLOAD_DIR, 0755, true)) {
        return ['ok' => false, 'error' => 'Could not prepare the uploads/food directory.'];
    }

    // 3. Generate a random non-executable filename
    $extension = $allowedMimes[$mimeType];
    $safeFilename = 'food_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
    $destination = FOOD_UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeFilename;

    if (!move_uploaded_file($tmpPath, $destination)) {
        return ['ok' => false, 'error' => 'Could not save the uploaded image. Check folder permissions.'];
    }

    return [
        'ok'   => true,
        'path' => 'uploads/food/' . $safeFilename,
    ];
}

/**
 * Safely delete an admin-uploaded image inside uploads/food/ only.
 */
function delete_uploaded_food_image(?string $relativePath): void
{
    if ($relativePath === null || $relativePath === '') {
        return;
    }

    $normalized = ltrim(str_replace('\\', '/', $relativePath), '/');
    if (!str_starts_with($normalized, 'uploads/food/')) {
        return; // Protect seeded assets/images/food/* from deletion
    }

    $target = realpath(ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized));
    $uploadRoot = realpath(FOOD_UPLOAD_DIR);

    if ($target !== false && $uploadRoot !== false && str_starts_with($target, $uploadRoot . DIRECTORY_SEPARATOR) && is_file($target)) {
        @unlink($target);
    }
}

