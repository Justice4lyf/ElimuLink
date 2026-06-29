<?php
require_once __DIR__ . '/php/functions.php';
$__page = 'Contact Us';

$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Simulated only — store nothing, send nothing
    $sent = true;
}
include __DIR__ . '/php/header.php';
?>
<section class="page-banner">
    <div class="page-banner-inner">
        <h1>Contact Us</h1>
        <p>We'd love to hear from you.</p>
    </div>
</section>

<section class="container">
    <div class="grid grid-2">
        <div class="card">
            <h2>Get in Touch</h2>
            <p>📞 <strong>Phone:</strong> +255 700 000 000</p>
            <p>✉️ <strong>Email:</strong> info@elimulink.co.tz</p>
            <p>📍 <strong>Address:</strong> Dar es Salaam, Tanzania</p>
            <p>🕒 <strong>Hours:</strong> Mon–Fri, 8:00 AM – 5:00 PM</p>
            <div class="alert alert-info mt-2">
                This is a demo. The contact form below is <strong>simulated</strong> — no email is actually sent.
            </div>
        </div>

        <div class="card">
            <h2>Send a Message</h2>
            <?php if ($sent): ?>
                <div class="alert alert-success" data-auto>✅ Thank you! Your message has been received (simulated).</div>
            <?php endif; ?>
            <form method="post">
                <div class="form-group">
                    <label for="name">Your Name</label>
                    <input id="name" name="name" required placeholder="e.g. Grace Mwinyi">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" required placeholder="you@example.com">
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input id="phone" name="phone" placeholder="+255 ...">
                    </div>
                </div>
                <div class="form-group">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" required placeholder="How can we help?"></textarea>
                </div>
                <button class="btn" type="submit">Send Message</button>
            </form>
        </div>
    </div>
</section>
<?php include __DIR__ . '/php/footer.php'; ?>
