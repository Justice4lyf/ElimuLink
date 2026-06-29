<?php
require_once __DIR__ . '/php/functions.php';
$__page = 'About Us';
include __DIR__ . '/php/header.php';
?>
<section class="page-banner">
    <div class="page-banner-inner">
        <h1>About ElimuLink</h1>
        <p>Connecting parents and schools across Tanzania.</p>
    </div>
</section>

<section class="container">
    <div class="grid grid-2">
        <div class="card">
            <h2>Our Mission</h2>
            <p>To help parents in Tanzania monitor their children's <strong>exam results, attendance,
               and behavior</strong> — especially parents who work far from their children.</p>
            <p class="muted">Many parents travel for work and rarely get timely updates about their child's
               schooling. ElimuLink closes that gap with a simple, accessible platform.</p>
        </div>
        <div class="card">
            <h2>What We Offer</h2>
            <ul>
                <li>📊 Real-time view of exam results and grades</li>
                <li>📅 Daily attendance tracking</li>
                <li>🙂 Behavior and discipline reports</li>
                <li>📣 School news and upcoming events</li>
                <li>📱 USSD access for basic phones (coming soon)</li>
            </ul>
        </div>
    </div>

    <div class="card mt-3">
        <h2>Why ElimuLink?</h2>
        <div class="grid grid-3 mt-2">
            <div><h4>🎯 Simple</h4><p class="muted">Built for everyday parents — clean tables and easy charts, no jargon.</p></div>
            <div><h4>🔒 Trusted</h4><p class="muted">Works hand-in-hand with registered schools and education partners.</p></div>
            <div><h4>🌍 Accessible</h4><p class="muted">Web today, USSD for basic phones tomorrow — reach every parent.</p></div>
        </div>
    </div>

    <div class="card mt-3">
        <h2>Organizations Involved</h2>
        <div class="org-grid mt-2">
            <div class="org"><div class="org-logo">🏛️</div><strong>Ministry of Education</strong></div>
            <div class="org"><div class="org-logo">📚</div><strong>Tanzania Institute of Education</strong></div>
            <div class="org"><div class="org-logo">🤝</div><strong>Local Education NGOs</strong></div>
            <div class="org"><div class="org-logo">🎓</div><strong>School Boards Association</strong></div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/php/footer.php'; ?>
