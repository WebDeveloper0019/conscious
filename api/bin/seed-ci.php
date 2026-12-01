<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../lib/db.php';

if (APP_ENV !== 'local' || getenv('GITHUB_ACTIONS') !== 'true') {
    fwrite(STDERR, "CI fixtures may run only in GitHub Actions with APP_ENV=local.\n");
    exit(1);
}

$db = get_db();
$db->beginTransaction();
try {
    $adminId = '90000000-0000-4000-8000-000000000001';
    $admin = $db->prepare(
        'INSERT INTO admin_users (id,full_name,email,password_hash,status,created_at)
         VALUES (:id,"CI Super Admin","admin.demo@conscious.test",:password,"active",UTC_TIMESTAMP())
         ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),status="active",mfa_secret_encrypted=NULL'
    );
    $admin->execute(['id' => $adminId, 'password' => password_hash('DemoAdmin#2026!', PASSWORD_DEFAULT)]);
    $db->prepare(
        'INSERT IGNORE INTO principal_roles (principal_type,principal_id,role_id,granted_at)
         SELECT "admin",:admin,id,UTC_TIMESTAMP() FROM roles WHERE code="admin_super"'
    )->execute(['admin' => $adminId]);

    $hostId = '90000000-0000-4000-8000-000000000002';
    $eventId = '90000000-0000-4000-8000-000000000003';
    $ticketId = '90000000-0000-4000-8000-000000000004';
    $db->prepare(
        'INSERT INTO event_hosts (id,owner_type,owner_id,display_name,email,mobile,bio,verification_status,created_at)
         VALUES (:id,"platform",:owner,"Conscious India","events@conscious.test","9000000000","CI browser-test host","approved",UTC_TIMESTAMP())
         ON DUPLICATE KEY UPDATE display_name=VALUES(display_name),verification_status="approved"'
    )->execute(['id' => $hostId, 'owner' => $adminId]);
    $db->prepare(
        'INSERT INTO events
         (id,host_id,title,slug,event_type,event_type_id,short_description,description,cancellation_policy,venue_type,venue_name,address_json,timezone,starts_at,ends_at,booking_opens_at,booking_closes_at,vendor_application_closes_at,status,is_featured,participation_enabled,published_at,created_at)
         VALUES
         (:id,:host,"CI Featured Artisan Market","ci-featured-artisan-market","market",(SELECT id FROM event_types WHERE slug="market" LIMIT 1),"A future featured event for isolated browser tests.","Meet verified artisans and conscious brands.","Full refund when the platform cancels.","physical","CI Test Pavilion",JSON_OBJECT("city","Jaipur"),"Asia/Kolkata",DATE_ADD(UTC_TIMESTAMP(),INTERVAL 14 DAY),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 DAY),DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 DAY),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 13 DAY),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 10 DAY),"published",1,1,UTC_TIMESTAMP(),UTC_TIMESTAMP())
         ON DUPLICATE KEY UPDATE status="published",is_featured=1,starts_at=VALUES(starts_at),ends_at=VALUES(ends_at),booking_closes_at=VALUES(booking_closes_at)'
    )->execute(['id' => $eventId, 'host' => $hostId]);
    $db->prepare(
        'INSERT INTO event_ticket_types
         (id,event_id,name,description,price,capacity,reserved_quantity,sold_quantity,min_per_booking,max_per_booking,sales_start_at,sales_end_at,status,created_at)
         VALUES (:id,:event,"Visitor Pass","CI browser-test ticket",250,100,0,0,1,10,DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 DAY),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 13 DAY),"active",UTC_TIMESTAMP())
         ON DUPLICATE KEY UPDATE status="active",sales_end_at=VALUES(sales_end_at)'
    )->execute(['id' => $ticketId, 'event' => $eventId]);

    $db->commit();
    fwrite(STDOUT, "CI fixtures are ready.\n");
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    fwrite(STDERR, "CI fixture setup failed: {$error->getMessage()}\n");
    exit(1);
}
