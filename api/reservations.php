<?php
session_start();
require_once __DIR__ . '/../db.php';

$method = $_SERVER['REQUEST_METHOD'];

// ── GET — 전체 예약 목록 조회 ──────────────────────────────────────
if ($method === 'GET') {
    requireLogin();
    $db   = getDB();
    $rows = $db->query(
        'SELECT id, user_id, dong, ho, date, hour, bay, status,
                DATE_FORMAT(created_at, "%Y-%m-%dT%H:%i:%s") AS created_at
         FROM reservations
         ORDER BY date ASC, hour ASC'
    )->fetchAll();

    // id를 문자열로 통일 (JS에서 처리 편의)
    foreach ($rows as &$r) {
        $r['id']   = (string)$r['id'];
        $r['dong'] = (int)$r['dong'];
        $r['hour'] = (int)$r['hour'];
        $r['bay']  = (int)$r['bay'];
    }
    jsonOut($rows);
}

// ── POST — 예약 등록 ───────────────────────────────────────────────
if ($method === 'POST') {
    $user = requireLogin();
    $data = body();

    $date     = $data['date'] ?? '';
    $hour     = isset($data['hour'])     ? (int)$data['hour']     : -1;
    $bay      = isset($data['bay'])      ? (int)$data['bay']      : 0;
    $duration = isset($data['duration']) ? (int)$data['duration'] : 1;

    if (!$date || $hour < 0 || $hour > 23) jsonErr('입력값이 올바르지 않습니다.');
    if ($duration < 1 || $duration > 2)    jsonErr('이용 시간은 1~2시간만 가능합니다.');
    if ($duration === 2 && $hour + 1 > 22) jsonErr('마지막 시간대는 2시간 예약이 불가합니다.');

    // 과거 시간 체크
    $slotTime = new DateTime("{$date} " . str_pad($hour, 2, '0', STR_PAD_LEFT) . ":00:00");
    if ($slotTime <= new DateTime()) jsonErr('이미 지난 시간입니다.');

    $db = getDB();

    // 중복 예약 체크 (선택한 모든 시간대)
    $hours = $duration === 2 ? [$hour, $hour + 1] : [$hour];
    $dup   = $db->prepare(
        'SELECT id FROM reservations
         WHERE date = ? AND hour = ? AND bay = ? AND status = "active" LIMIT 1'
    );
    foreach ($hours as $h) {
        $dup->execute([$date, $h, $bay]);
        if ($dup->fetch()) jsonErr("{$h}시 타석이 이미 예약되어 있습니다.");
    }

    // 1일 2회 제한 (duration 고려)
    $cnt = $db->prepare(
        'SELECT COUNT(*) FROM reservations
         WHERE user_id = ? AND date = ? AND status = "active"'
    );
    $cnt->execute([$user['id'], $date]);
    $used = (int)$cnt->fetchColumn();
    if ($used + $duration > 2) {
        $remain = 2 - $used;
        if ($remain <= 0) jsonErr('하루 최대 2시간 예약 가능합니다.');
        jsonErr("오늘 {$remain}시간만 더 예약할 수 있습니다.");
    }

    $ins = $db->prepare(
        'INSERT INTO reservations (user_id, dong, ho, date, hour, bay, status)
         VALUES (?, ?, ?, ?, ?, ?, "active")'
    );
    $ids = [];
    foreach ($hours as $h) {
        $ins->execute([$user['id'], $user['dong'], $user['ho'], $date, $h, $bay]);
        $ids[] = (string)$db->lastInsertId();
    }

    jsonOut(['ok' => true, 'ids' => $ids], 201);
}

// ── PUT — 예약 취소 ────────────────────────────────────────────────
if ($method === 'PUT') {
    $user = requireLogin();
    $data = body();
    $id   = $data['id'] ?? '';

    if (!$id) jsonErr('id가 필요합니다.');

    $db   = getDB();
    $stmt = $db->prepare('SELECT user_id, status FROM reservations WHERE id = ?');
    $stmt->execute([$id]);
    $res  = $stmt->fetch();

    if (!$res) jsonErr('예약을 찾을 수 없습니다.', 404);

    // 본인 또는 관리자만 취소 가능
    if ($res['user_id'] !== $user['id'] && !$user['isAdmin']) {
        jsonErr('권한이 없습니다.', 403);
    }
    if ($res['status'] === 'cancelled') jsonErr('이미 취소된 예약입니다.');

    $db->prepare('UPDATE reservations SET status = "cancelled" WHERE id = ?')
       ->execute([$id]);

    jsonOut(['ok' => true]);
}

jsonErr('허용되지 않는 메서드입니다.', 405);
