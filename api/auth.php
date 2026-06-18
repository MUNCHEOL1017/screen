<?php
session_start();
require_once __DIR__ . '/../db.php';

$method = $_SERVER['REQUEST_METHOD'];
$data   = body();
$action = $data['action'] ?? '';

// ── POST /api/auth.php ──────────────────────────────────────────────
if ($method === 'POST') {

    // 로그인
    if ($action === 'login') {
        $dong = trim($data['dong'] ?? '');
        $ho   = trim($data['ho']   ?? '');
        $pw   = $data['pw']        ?? '';

        if (!$dong || !$ho || $pw === '') jsonErr('입력값이 올바르지 않습니다.');

        $userId  = "{$dong}-{$ho}";
        $isAdmin = ($userId === ADMIN_USER_ID && $pw === ADMIN_PW);

        if (!$isAdmin) {
            // DB에 저장된 비밀번호 확인 (없으면 기본값 0000)
            $db   = getDB();
            $stmt = $db->prepare('SELECT pw FROM passwords WHERE user_id = ?');
            $stmt->execute([$userId]);
            $row  = $stmt->fetch();
            $expected = $row ? $row['pw'] : DEFAULT_PW;

            if ($pw !== $expected) jsonErr('비밀번호가 올바르지 않습니다.');
        }

        $_SESSION['user'] = [
            'id'      => $userId,
            'dong'    => (int)$dong,
            'ho'      => $ho,
            'isAdmin' => $isAdmin,
        ];

        jsonOut(['ok' => true, 'user' => $_SESSION['user']]);
    }

    // 로그아웃
    if ($action === 'logout') {
        session_destroy();
        jsonOut(['ok' => true]);
    }

    // 비밀번호 변경 (본인)
    if ($action === 'change_pw') {
        $user   = requireLogin();
        $curPw  = $data['current_pw'] ?? '';
        $newPw  = $data['new_pw']     ?? '';

        if (strlen($newPw) < 4) jsonErr('비밀번호는 4자리 이상이어야 합니다.');

        $db   = getDB();
        $stmt = $db->prepare('SELECT pw FROM passwords WHERE user_id = ?');
        $stmt->execute([$user['id']]);
        $row      = $stmt->fetch();
        $expected = $row ? $row['pw'] : DEFAULT_PW;

        if ($curPw !== $expected) jsonErr('현재 비밀번호가 올바르지 않습니다.');

        $db->prepare('INSERT INTO passwords (user_id, pw) VALUES (?, ?)
                      ON DUPLICATE KEY UPDATE pw = VALUES(pw)')
           ->execute([$user['id'], $newPw]);

        jsonOut(['ok' => true]);
    }

    // 비밀번호 초기화 (관리자)
    if ($action === 'reset_pw') {
        requireAdmin();
        $targetId = $data['user_id'] ?? '';
        if (!$targetId) jsonErr('user_id가 필요합니다.');

        getDB()->prepare('DELETE FROM passwords WHERE user_id = ?')
               ->execute([$targetId]);

        jsonOut(['ok' => true]);
    }

    jsonErr('알 수 없는 action입니다.');
}

jsonErr('허용되지 않는 메서드입니다.', 405);
