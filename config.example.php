<?php
// =====================================================================
//  config.php 설정 방법
//  1. 이 파일을 복사해서 config.php 로 이름 변경
//  2. 아래 값을 까페24 MySQL 관리 정보로 교체
//  3. config.php 는 .gitignore 에 포함되어 있으므로 커밋되지 않음
// =====================================================================
define('DB_HOST', 'localhost');
define('DB_NAME', '여기에_DB명');
define('DB_USER', '여기에_DB계정');
define('DB_PASS', '여기에_DB비밀번호');

define('ADMIN_USER_ID', '101-0101');
define('ADMIN_PW',      'admin');
define('DEFAULT_PW',    '0000');

date_default_timezone_set('Asia/Seoul');
