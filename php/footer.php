</main>
<?php if (($__layout ?? 'public') === 'public'): ?>
<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-col">
            <a class="brand" href="index.php" style="margin-bottom:.5rem;">
                <img src="assets/images/logo_dark.png" alt="ElimuLink" class="brand-logo">
                <span class="brand-text" style="color:#fff;">Elimu<span class="brand-accent">Link</span></span>
            </a>
            <p>Connect. Track. Succeed.</p>
            <p class="muted">Helping parents in Tanzania monitor their child's progress — even from far away.</p>
        </div>
        <div class="footer-col">
            <h4>Quick Links</h4>
            <a href="index.php">Home</a>
            <a href="about.php">About Us</a>
            <a href="schools.php">Schools</a>
            <a href="contact.php">Contact</a>
        </div>
        <div class="footer-col">
            <h4>Login</h4>
            <a href="login.php?role=parent">Parent Login</a>
            <a href="login.php?role=school">School Login</a>
            <a href="login.php?role=admin">Admin Login</a>
        </div>
        <div class="footer-col">
            <h4>Contact</h4>
            <p class="muted">📞 +255 700 000 000</p>
            <p class="muted">✉️ info@elimulink.co.tz</p>
            <p class="muted">📍 Dar es Salaam, Tanzania</p>
        </div>
    </div>
    <div class="footer-bottom">
        &copy; <?= date('Y') ?> ElimuLink. Demo project for XAMPP. &middot;
        <span class="muted">USSD service coming soon — for now, use web.</span>
    </div>
</footer>
<?php endif; ?>
<script src="js/main.js"></script>
</body>
</html>
