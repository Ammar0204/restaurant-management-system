<?php
/**
 * Customer Website HTML Header
 *
 * Expected optional variables before requiring this file:
 * - $pageTitle (string)
 * - $pageDescription (string)
 * - $activeNav (string: home|menu|about|contact|cart|account)
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
init_session();

$pageTitle = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' | ' . APP_NAME
    : APP_NAME . ' — ' . APP_TAGLINE;
$pageDescription = $pageDescription ?? 'Order freshly prepared Sri Lankan Fried Rice, Kottu, Gourmet Burgers, and Tropical Juices online from Spice Garden.';
$activeNav = $activeNav ?? '';
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <title><?= e($pageTitle) ?></title>

    <!-- Google Fonts: Playfair Display & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">

    <!-- Spice Garden Stylesheets -->
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/responsive.css')) ?>">
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>

<?php if (!empty($flashes)): ?>
    <div class="container flash-stack" aria-live="polite">
        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                <i class="fa-solid <?= match ($flash['type']) {
                    'success' => 'fa-circle-check',
                    'error'   => 'fa-circle-exclamation',
                    'warning' => 'fa-triangle-exclamation',
                    default   => 'fa-circle-info',
                } ?>"></i>
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="alert-close" aria-label="Dismiss notification">&times;</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<main id="main-content">

