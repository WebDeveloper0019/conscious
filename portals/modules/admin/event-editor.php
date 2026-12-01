<?php
$eventId = isset($_GET['id']) ? trim((string) $_GET['id']) : '';
$eventMode = $eventId !== '' ? 'edit' : 'create';
$pageTitle = $eventMode === 'create' ? 'Create Event' : 'Edit Event';
$pageSubtitle = $eventMode === 'create' ? 'Build a complete event record before submitting it for review' : 'Update event details, media, ticket inventory and schedule';
$activePage = $eventMode === 'create' ? 'event-create' : 'events';
$adminPageScript = 'assets/js/event-editor-live.js?v=20261130-1';
require __DIR__ . '/layouts/head.php';
require __DIR__ . '/pages/event-editor.php';
require __DIR__ . '/layouts/foot.php';
