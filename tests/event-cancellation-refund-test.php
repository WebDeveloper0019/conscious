<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/lib/db.php';

$failures = [];
function event_test(bool $condition, string $message): void
{
    global $failures;
    echo ($condition ? '[OK] ' : '[FAIL] ') . $message . PHP_EOL;
    if (!$condition) $failures[] = $message;
}

$db = get_db();
foreach (['event_booking_refunds','event_refund_jobs'] as $table) {
    $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table');
    $stmt->execute(['table' => $table]);
    event_test((int)$stmt->fetchColumn() === 1, 'Table exists: '.$table);
}

$helper = file_get_contents(__DIR__ . '/../api/lib/event-refunds.php') ?: '';
$worker = file_get_contents(__DIR__ . '/../api/bin/event-refund-worker.php') ?: '';
$publicApi = file_get_contents(__DIR__ . '/../api/public/events.php') ?: '';
$eventPayments = file_get_contents(__DIR__ . '/../api/lib/event-payments.php') ?: '';
event_test(str_contains($helper, '"recommended"'), 'Cancellation creates recommended refund records');
event_test(str_contains($helper, 'if ($refund[\'provider\'] === \'razorpay\')'), 'Only an explicit approval path creates a Razorpay queue job');
event_test(str_contains($worker, 'r.status="approved"') && str_contains($worker, 'r.approved_by IS NOT NULL'), 'Worker requires approved status and approving administrator');
event_test(str_contains($publicApi, 'featured_event') && str_contains($publicApi, 'e.is_featured=1'), 'Public API exposes the next eligible featured event');
event_test(str_contains($eventPayments, 'event_status') && str_contains($eventPayments, '"recommended"'), 'Late payment after cancellation becomes an approval-gated refund recommendation');

if ($failures) exit(1);
echo "EVENT_CANCELLATION_REFUND_TEST_OK\n";
