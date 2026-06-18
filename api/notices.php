<?php
session_start();
require_once __DIR__ . '/../db.php';

$method = $_SERVER['REQUEST_METHOD'];

// ── GET — 공지 목록 ────────────────────────────────────────────────
if ($method === 'GET') {
    requireLogin();
    $rows = getDB()->query(
        'SELECT id, title, body, DATE_FORMAT(date, "%Y-%m-%d") AS date
         FROM notices ORDER BY created_at DESC'
    )->fetchAll();

    foreach ($rows as &$r) $r['id'] = (string)$r['id'];
    jsonOut($rows);
}

// ── POST — 공지 등록 (관리자) ──────────────────────────────────────
if ($method === 'POST') {
    requireAdmin();
    $data  = body();
    $title = trim($data['title'] ?? '');
    $body  = trim($data['body']  ?? '');

    if (!$title || !$body) jsonErr('제목과 내용을 입력해주세요.');

    $db  = getDB();
    $db->prepare('INSERT INTO notices (title, body, date) VALUES (?, ?, CURDATE())')
       ->execute([$title, $body]);

    jsonOut(['ok' => true, 'id' => (string)$db->lastInsertId()], 201);
}

// ── DELETE — 공지 삭제 (관리자) ────────────────────────────────────
if ($method === 'DELETE') {
    requireAdmin();
    $data = body();
    $id   = $data['id'] ?? '';

    if (!$id) jsonErr('id가 필요합니다.');

    $stmt = getDB()->prepare('DELETE FROM notices WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) jsonErr('공지를 찾을 수 없습니다.', 404);

    jsonOut(['ok' => true]);
}

jsonErr('허용되지 않는 메서드입니다.', 405);
