<?php
/**
 * Spice Garden — Contact Us Page
 * Validates input server-side, verifies CSRF token, and saves inquiries into `contact_messages`.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();
$errors = [];
$form = [
    'name'    => '',
    'email'   => '',
    'phone'   => '',
    'subject' => '',
    'message' => '',
];

// Pre-fill for logged-in customer
$customer = current_customer($pdo);
if ($customer && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $form['name']  = $customer['full_name'];
    $form['email'] = $customer['email'];
    $form['phone'] = $customer['phone'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('contact.php');

    $form['name']    = trim((string) ($_POST['name'] ?? ''));
    $form['email']   = trim((string) ($_POST['email'] ?? ''));
    $form['phone']   = trim((string) ($_POST['phone'] ?? ''));
    $form['subject'] = trim((string) ($_POST['subject'] ?? ''));
    $form['message'] = trim((string) ($_POST['message'] ?? ''));

    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 100) {
        $errors[] = 'Please enter your full name (2–100 characters).';
    }
    if (!is_valid_email($form['email'])) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($form['phone'] !== '' && !is_valid_phone($form['phone'])) {
        $errors[] = 'Please enter a valid Sri Lankan or international phone number.';
    }
    if (mb_strlen($form['subject']) < 3 || mb_strlen($form['subject']) > 150) {
        $errors[] = 'Please enter a subject (3–150 characters).';
    }
    if (mb_strlen($form['message']) < 10 || mb_strlen($form['message']) > 2000) {
        $errors[] = 'Please write a message of at least 10 characters.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO contact_messages (name, email, phone, subject, message)
             VALUES (:name, :email, :phone, :subject, :message)'
        );
        $stmt->execute([
            ':name'    => $form['name'],
            ':email'   => $form['email'],
            ':phone'   => $form['phone'] !== '' ? $form['phone'] : null,
            ':subject' => $form['subject'],
            ':message' => $form['message'],
        ]);

        set_flash('success', 'Thank you! Your message has been received by the Spice Garden team.');
        redirect('contact.php');
    }
}

$pageTitle = 'Contact Us';
$activeNav = 'contact';
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(app_url('index.php')) ?>">Home</a>
            <span>/</span>
            <span>Contact Us</span>
        </div>
        <h1>Contact Spice Garden</h1>
        <p>Questions about menu items, large group orders, or feedback? Send us a message anytime.</p>
    </div>
</section>

<section class="section">
    <div class="container contact-grid">
        <div class="contact-info-card">
            <span class="eyebrow" style="color: var(--accent);">Colombo Flagship</span>
            <h3>Get in Touch</h3>
            <p style="color: rgba(255,255,255,0.82);">Our hospitality desk is open daily from 10:30 AM to 11:00 PM for dine-in reservations, takeaway pickups, and delivery support.</p>
            <ul class="contact-list">
                <li>
                    <i class="fa-solid fa-location-dot"></i>
                    <div><strong>Location</strong><br><span style="opacity:0.86;">No. 48, Galle Road, Colombo 03, Sri Lanka</span></div>
                </li>
                <li>
                    <i class="fa-solid fa-phone"></i>
                    <div><strong>Phone</strong><br><span style="opacity:0.86;">+94 11 268 4500 &bull; +94 77 450 8822</span></div>
                </li>
                <li>
                    <i class="fa-solid fa-envelope"></i>
                    <div><strong>Email</strong><br><span style="opacity:0.86;">hello@spicegarden.lk</span></div>
                </li>
                <li>
                    <i class="fa-solid fa-clock"></i>
                    <div><strong>Hours</strong><br><span style="opacity:0.86;">Open Daily: 10:30 AM – 11:00 PM</span></div>
                </li>
            </ul>
        </div>

        <div class="card">
            <h2 style="margin-bottom: 18px;">Send a Message</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <div>
                        <?php foreach ($errors as $err): ?>
                            <div><?= e($err) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(app_url('contact.php')) ?>" novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="contactName" class="form-label">Full Name *</label>
                    <input type="text" id="contactName" name="name" class="form-control" required value="<?= e($form['name']) ?>" placeholder="e.g., Ammar Mohamed">
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="form-group">
                        <label for="contactEmail" class="form-label">Email Address *</label>
                        <input type="email" id="contactEmail" name="email" class="form-control" required value="<?= e($form['email']) ?>" placeholder="you@example.com">
                    </div>
                    <div class="form-group">
                        <label for="contactPhone" class="form-label">Phone Number</label>
                        <input type="tel" id="contactPhone" name="phone" class="form-control" value="<?= e($form['phone']) ?>" placeholder="077 123 4567">
                    </div>
                </div>

                <div class="form-group">
                    <label for="contactSubject" class="form-label">Subject *</label>
                    <input type="text" id="contactSubject" name="subject" class="form-control" required value="<?= e($form['subject']) ?>" placeholder="Order inquiry, catering, feedback...">
                </div>

                <div class="form-group">
                    <label for="contactMessage" class="form-label">Message *</label>
                    <textarea id="contactMessage" name="message" class="form-control" rows="5" required placeholder="How can we help you?"><?= e($form['message']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-paper-plane"></i> Send Message
                </button>
            </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

