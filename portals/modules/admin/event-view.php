<?php
$eventId = isset($_GET['id']) ? trim((string) $_GET['id']) : '';
$pageTitle = 'Event Record';
$pageSubtitle = 'Inspect the complete event, commercial activity and review history';
$activePage = 'events';
$adminPageScript = 'assets/js/event-view-live.js?v=20261130-1';
require __DIR__ . '/layouts/head.php';
require __DIR__ . '/pages/event-view.php';
require __DIR__ . '/layouts/foot.php';
