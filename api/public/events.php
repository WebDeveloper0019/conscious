<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/helpers.php';
send_cors_headers();
$db = get_db();
$db->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);

function public_event_types(PDO $db): array
{
    $sql = 'SELECT t.id,t.name,t.slug,t.description,t.icon_class,t.sort_order,t.show_in_primary_filters,
                   COUNT(e.id) AS event_count
            FROM event_types t
            LEFT JOIN events e ON e.event_type_id=t.id AND e.status="published" AND e.ends_at>=UTC_TIMESTAMP()
            WHERE t.is_active=1
            GROUP BY t.id
            ORDER BY t.show_in_primary_filters DESC,t.sort_order,t.name';
    return $db->query($sql)->fetchAll();
}

if (trim((string)($_GET['resource'] ?? '')) === 'types') {
    json_response(200, ['success' => true, 'types' => public_event_types($db)]);
}

$id = trim((string)($_GET['id'] ?? ''));
if ($id !== '') {
    $stmt = $db->prepare(
        'SELECT e.*,h.display_name AS host_name,
                COALESCE(t.name,e.event_type) AS event_type_name,
                COALESCE(t.slug,e.event_type) AS event_type_slug,
                (SELECT f.id FROM event_media em
                 JOIN file_assets f ON f.id=em.file_asset_id
                 WHERE em.event_id=e.id AND f.visibility="public" AND f.scan_status IN ("clean","bypassed") AND f.deleted_at IS NULL
                 ORDER BY em.sort_order LIMIT 1) AS primary_file_asset_id
         FROM events e
         JOIN event_hosts h ON h.id=e.host_id
         LEFT JOIN event_types t ON t.id=e.event_type_id
         WHERE e.id=:id AND e.status="published"'
    );
    $stmt->execute(['id' => $id]);
    $event = $stmt->fetch();
    if (!$event) {
        json_response(404, ['success' => false, 'message' => 'Event not found.']);
    }
    unset($event['online_url_encrypted'],$event['vendor_stall_price'],$event['vendor_stall_capacity']);
    $tickets = $db->prepare(
        'SELECT id,name,description,price,capacity,sold_quantity,reserved_quantity,min_per_booking,max_per_booking,
                sales_start_at,sales_end_at,(capacity-sold_quantity-reserved_quantity) available_quantity
         FROM event_ticket_types WHERE event_id=:event AND status="active"'
    );
    $tickets->execute(['event' => $id]);
    $event['ticket_types'] = $tickets->fetchAll();
    $media = $db->prepare(
        'SELECT em.alt_text,em.sort_order,CONCAT("../files.php?id=",f.id) image_url
         FROM event_media em JOIN file_assets f ON f.id=em.file_asset_id
         WHERE em.event_id=:event AND f.visibility="public" AND f.scan_status IN ("clean","bypassed") AND f.deleted_at IS NULL
         ORDER BY em.sort_order,em.created_at'
    );
    $media->execute(['event' => $id]);
    $event['media'] = $media->fetchAll();
    $sessions = $db->prepare('SELECT title,description,speaker_name,venue_label,starts_at,ends_at FROM event_sessions WHERE event_id=:event ORDER BY starts_at,sort_order');
    $sessions->execute(['event' => $id]);
    $event['sessions'] = $sessions->fetchAll();
    $participants=$db->prepare('SELECT v.display_name,v.vendor_type participant_type,sp.store_name,sp.tagline,sp.description,sp.store_slug,sp.logo_file_id FROM event_vendor_applications a JOIN vendors v ON v.id=a.vendor_id LEFT JOIN vendor_store_profiles sp ON sp.vendor_id=v.id WHERE a.event_id=:event AND a.status="approved" AND a.allocated_at IS NOT NULL AND a.payment_status IN ("paid","not_required") ORDER BY COALESCE(sp.store_name,v.display_name)');
    $participants->execute(['event'=>$id]);$event['participants']=$participants->fetchAll();
    json_response(200, ['success' => true, 'event' => $event]);
}

$type = trim((string)($_GET['type'] ?? ''));
$search = trim((string)($_GET['search'] ?? ''));
$city = trim((string)($_GET['city'] ?? ''));
$venueType = trim((string)($_GET['venue_type'] ?? ''));
$price = trim((string)($_GET['price'] ?? ''));
$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo = trim((string)($_GET['date_to'] ?? ''));
$sort = trim((string)($_GET['sort'] ?? 'soonest'));
$page = max(1, (int)($_GET['page'] ?? 1));
$requestedPageSize = (int)($_GET['per_page'] ?? 6);
$pageSize = in_array($requestedPageSize, [6, 9, 12], true) ? $requestedPageSize : 6;
$offset = ($page - 1) * $pageSize;

$where = 'e.status="published" AND e.ends_at>=UTC_TIMESTAMP()';
$params = [];
if ($type !== '') {
    $where .= ' AND (t.slug=:type_slug OR (e.event_type_id IS NULL AND e.event_type=:legacy_type))';
    $params['type_slug'] = $type;
    $params['legacy_type'] = $type;
}
if ($search !== '') {
    $where .= ' AND (e.title LIKE :search OR e.short_description LIKE :search OR e.venue_name LIKE :search OR h.display_name LIKE :search)';
    $params['search'] = '%' . $search . '%';
}
if ($city !== '') {
    $where .= ' AND (e.venue_name LIKE :city OR JSON_UNQUOTE(JSON_EXTRACT(e.address_json,"$.city")) LIKE :city)';
    $params['city'] = '%' . $city . '%';
}
if (in_array($venueType, ['physical','online','hybrid'], true)) {
    $where .= ' AND e.venue_type=:venue_type';
    $params['venue_type'] = $venueType;
}
if ($dateFrom !== '' && strtotime($dateFrom) !== false) {
    $where .= ' AND e.starts_at>=:date_from';
    $params['date_from'] = gmdate('Y-m-d 00:00:00', strtotime($dateFrom));
}
if ($dateTo !== '' && strtotime($dateTo) !== false) {
    $where .= ' AND e.starts_at<=:date_to';
    $params['date_to'] = gmdate('Y-m-d 23:59:59', strtotime($dateTo));
}
if ($price === 'free') $where .= ' AND NOT EXISTS (SELECT 1 FROM event_ticket_types px WHERE px.event_id=e.id AND px.status="active" AND px.price>0)';
if ($price === 'paid') $where .= ' AND EXISTS (SELECT 1 FROM event_ticket_types px WHERE px.event_id=e.id AND px.status="active" AND px.price>0)';

$count = $db->prepare('SELECT COUNT(*) FROM events e JOIN event_hosts h ON h.id=e.host_id LEFT JOIN event_types t ON t.id=e.event_type_id WHERE ' . $where);
$count->execute($params);
$total = (int)$count->fetchColumn();
$totalPages = max(1, (int)ceil($total / $pageSize));
if ($page > $totalPages && $total > 0) {
    $page = $totalPages;
    $offset = ($page - 1) * $pageSize;
}

$orderBy = match ($sort) { 'newest' => 'e.published_at DESC,e.starts_at', 'price_low' => 'from_price ASC,e.starts_at', 'price_high' => 'from_price DESC,e.starts_at', default => 'e.is_featured DESC,e.starts_at' };
$sql = 'SELECT e.id,e.title,e.slug,e.short_description,e.venue_type,e.venue_name,e.starts_at,e.ends_at,e.timezone,e.is_featured,
               h.display_name AS host_name,COALESCE(t.name,e.event_type) AS event_type_name,
               COALESCE(t.slug,e.event_type) AS event_type_slug,COALESCE(t.icon_class,"fa-calendar-days") AS event_type_icon,
               COALESCE(MIN(ticket.price),0) AS from_price,
               (SELECT CONCAT("../files.php?id=",f.id) FROM event_media em
                JOIN file_assets f ON f.id=em.file_asset_id
                WHERE em.event_id=e.id AND f.visibility="public" AND f.scan_status IN ("clean","bypassed") AND f.deleted_at IS NULL
                ORDER BY em.sort_order LIMIT 1) AS image_url
        FROM events e
        JOIN event_hosts h ON h.id=e.host_id
        LEFT JOIN event_types t ON t.id=e.event_type_id
        LEFT JOIN event_ticket_types ticket ON ticket.event_id=e.id AND ticket.status="active"
        WHERE ' . $where . '
        GROUP BY e.id
        ORDER BY ' . $orderBy . '
        LIMIT :page_size OFFSET :offset';
$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
}
$stmt->bindValue(':page_size', $pageSize, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$featuredStmt = $db->query(
    'SELECT e.id,e.title,e.slug,e.short_description,e.venue_type,e.venue_name,e.starts_at,e.ends_at,e.timezone,e.is_featured,
            COALESCE(t.name,e.event_type) AS event_type_name,COALESCE(t.slug,e.event_type) AS event_type_slug,
            COALESCE(MIN(ticket.price),0) AS from_price,
            JSON_UNQUOTE(JSON_EXTRACT(e.address_json,"$.city")) AS city,
            (SELECT CONCAT("../files.php?id=",f.id) FROM event_media em
             JOIN file_assets f ON f.id=em.file_asset_id
             WHERE em.event_id=e.id AND f.visibility="public" AND f.scan_status IN ("clean","bypassed") AND f.deleted_at IS NULL
             ORDER BY em.sort_order LIMIT 1) AS image_url
     FROM events e
     LEFT JOIN event_types t ON t.id=e.event_type_id
     LEFT JOIN event_ticket_types ticket ON ticket.event_id=e.id AND ticket.status="active"
     WHERE e.status="published" AND e.is_featured=1 AND e.ends_at>=UTC_TIMESTAMP()
     GROUP BY e.id ORDER BY e.starts_at LIMIT 1'
);
$featuredEvent = $featuredStmt->fetch() ?: null;

json_response(200, [
    'success' => true,
    'events' => $stmt->fetchAll(),
    'featured_event' => $featuredEvent,
    'types' => public_event_types($db),
    'pagination' => [
        'page' => $page,
        'per_page' => $pageSize,
        'total' => $total,
        'total_pages' => $totalPages,
        'has_previous' => $page > 1,
        'has_next' => $page < $totalPages,
    ],
]);
