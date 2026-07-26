<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'Contact | Croulex Concierge';
$success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $name = clean($_POST['name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $subject = clean($_POST['subject'] ?? '');
    $message = clean($_POST['message'] ?? '');

    if (strlen($name) < 2) $errors[] = 'Name is required.';
    if (!isValidEmail($email)) $errors[] = 'Valid email is required.';
    if (strlen($subject) < 3) $errors[] = 'Subject is required.';
    if (strlen($message) < 10) $errors[] = 'Message must be at least 10 characters.';

    if (empty($errors)) {
        $stmt = db()->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $subject, $message]);
        $success = true;
        setFlash('success', 'Your message has been sent. Our concierge team will respond shortly.');
        redirect(APP_URL . '/contact.php');
    }
}

require_once INCLUDES_PATH . '/header.php';
?>
<section class="section-padding">
    <div class="container">
        <h1 class="section-title" data-aos="fade-up">Contact Concierge</h1>
        <div class="section-divider" data-aos="fade-up"></div>
        <p class="section-subtitle" data-aos="fade-up">Our private client advisors are at your service.</p>

        <div class="row g-5 justify-content-center">
            <div class="col-lg-6" data-aos="fade-up">
                <div class="glass-card">
                    <?php if ($errors): ?>
                        <div class="alert alert-danger" style="background:rgba(231,76,60,0.15);color:#e74c3c;">
                            <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
                        </div>
                    <?php endif; ?>
                    <form method="POST">
                        <?= csrfField() ?>
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" class="form-control" required value="<?= e($_POST['name'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <input type="text" name="subject" class="form-control" required value="<?= e($_POST['subject'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea name="message" class="form-control" rows="5" required><?= e($_POST['message'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-gold w-100">Send Message</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-4" data-aos="fade-up" data-aos-delay="100">
                <div class="glass-card">
                    <h5 class="text-gold mb-3">Client Services</h5>
                    <p class="text-secondary"><i class="fas fa-phone-alt text-gold me-2"></i>+1 800 CROULEX</p>
                    <p class="text-secondary"><i class="fas fa-envelope text-gold me-2"></i>concierge@croulex.com</p>
                    <p class="text-secondary"><i class="fas fa-map-marker-alt text-gold me-2"></i>Geneva · New York · Dubai</p>
                    <hr style="border-color: var(--border-subtle);">
                    <p class="text-secondary small">Monday – Saturday<br>09:00 – 20:00 local time</p>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require_once INCLUDES_PATH . '/footer.php'; ?>
