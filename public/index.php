<?php
// Copyright 2026 Xilbi Sistemas de Informacion SL
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self'; script-src 'none'; connect-src 'none'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$pages = ['dashboard' => 'Overview', 'analytics' => 'Irrigation analytics', 'tasks' => 'Review tasks', 'settings' => 'Workspace', 'help' => 'Help'];
$page = $_GET['page'] ?? 'dashboard';
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!in_array($requestPath, ['/', '/index.php'], true) || !is_string($page) || !isset($pages[$page])) {
    http_response_code(404);
    $page = 'not-found';
}
$title = $pages[$page] ?? 'Page not found';
$loaded = load_report(dirname(__DIR__) . '/var/recommendations.json');
$report = $loaded['report'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="AgriNEXT public edition: local irrigation analytics and decision review.">
    <title><?= h($title) ?> · AgriNEXT</title>
    <link rel="stylesheet" href="assets/app.css">
    <link rel="icon" href="assets/agrinext.png" type="image/png">
</head>
<body>
<a class="skip-link" href="#content">Skip to content</a>
<aside class="sidebar">
    <a class="brand" href="./"><img src="assets/agrinext.png" alt="AgriNEXT" width="200" height="51"></a>
    <p class="edition">PUBLIC EDITION</p>
    <nav aria-label="Main navigation">
        <?php foreach ($pages as $key => $label): ?>
        <a href="?page=<?= h($key) ?>" <?= $page === $key ? 'aria-current="page"' : '' ?>><?= h($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-note">Local workspace<br>No connected services</div>
</aside>
<div class="main">
    <header class="topbar"><span>SMART FARMING</span><span class="pill">Offline analytics</span></header>
    <main id="content">
        <div class="page-heading"><span class="eyebrow">AgriNEXT</span><h1><?= h($title) ?></h1></div>
        <?php if ($loaded['error'] !== null): ?><div class="notice" role="alert"><?= h($loaded['error']) ?></div><?php endif; ?>
        <?php require dirname(__DIR__) . '/src/views/' . $page . '.php'; ?>
    </main>
    <footer>
        <div class="logos">
            <img src="assets/eu-funding.png" alt="Co-funded by the European Union" width="279" height="62">
            <img src="assets/sns-ju.png" alt="Smart Networks and Services Joint Undertaking (SNS JU)" width="140" height="48">
            <img src="assets/6g-path.png" alt="6G-PATH" width="75" height="54">
            <img src="assets/xilbi.png" alt="XILBI" width="132" height="40">
        </div>
        <div class="funding" aria-label="European Union funding acknowledgement and disclaimer">
            <p><?= h(AGRINEXT_FUNDING_ACKNOWLEDGEMENT) ?></p>
            <p><?= h(AGRINEXT_FUNDING_DISCLAIMER) ?></p>
        </div>
        <p>Copyright <?= AGRINEXT_COPYRIGHT_YEAR ?> Xilbi Sistemas de Informacion SL</p>
        <p>AgriNEXT <?= h(AGRINEXT_VERSION) ?> · Edition date <time datetime="<?= h(AGRINEXT_RELEASE_DATE) ?>"><?= (new DateTimeImmutable(AGRINEXT_RELEASE_DATE))->format('d/m/Y') ?></time></p>
    </footer>
</div>
</body>
</html>
