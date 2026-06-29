<?php
require_once __DIR__ . '/php/functions.php';
$__page = 'Schools';

$search = trim($_GET['q'] ?? '');
$region = trim($_GET['region'] ?? '');

$sql = 'SELECT * FROM schools WHERE 1=1';
$types = ''; $params = [];
if ($search !== '') { $sql .= ' AND name LIKE ?'; $types .= 's'; $params[] = "%$search%"; }
if ($region !== '') { $sql .= ' AND region = ?'; $types .= 's'; $params[] = $region; }
$sql .= ' ORDER BY name';
$schools = fetch_all($sql, $types, $params);

$regions = fetch_all('SELECT DISTINCT region FROM schools ORDER BY region');

include __DIR__ . '/php/header.php';
?>
<section class="container">
    <div class="flex-between">
        <div>
            <h1>Registered Schools</h1>
            <p class="muted">All registered schools in the system — no login needed to view.</p>
        </div>
    </div>

    <form class="card mt-2" method="get" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
        <div class="form-group" style="flex:1;min-width:200px;margin:0;">
            <label for="q">Search school</label>
            <input id="q" name="q" value="<?= e($search) ?>" placeholder="School name...">
        </div>
        <div class="form-group" style="min-width:180px;margin:0;">
            <label for="region">Region</label>
            <select id="region" name="region">
                <option value="">All Regions</option>
                <?php foreach ($regions as $r): ?>
                    <option value="<?= e($r['region']) ?>" <?= $region === $r['region'] ? 'selected' : '' ?>>
                        <?= e($r['region']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn" type="submit">Filter</button>
    </form>

    <div class="mt-3">
        <?php if (!$schools): ?>
            <div class="card text-center muted">No schools match your search.</div>
        <?php endif; ?>
        <?php foreach ($schools as $s): ?>
            <?php $simg = school_image_url($s['name']); ?>
            <div class="school-row">
                <div class="school-logo">
                    <?php if ($simg): ?>
                        <img src="<?= e($simg) ?>" alt="<?= e($s['name']) ?>">
                    <?php else: ?>🏫<?php endif; ?>
                </div>
                <div class="school-meta">
                    <h4 class="mb-0"><?= e($s['name']) ?></h4>
                    <span class="muted"><?= e($s['region']) ?></span><br>
                    <span class="muted">📞 <?= e($s['phone']) ?> · ✉️ <?= e($s['email']) ?></span>
                </div>
                <span class="badge badge-purple">Registered</span>
            </div>
        <?php endforeach; ?>
    </div>

    <p class="muted mt-2">Showing <?= count($schools) ?> school(s).</p>
</section>
<?php include __DIR__ . '/php/footer.php'; ?>
