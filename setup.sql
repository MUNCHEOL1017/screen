-- =====================================================================
--  복수센트럴자이 스크린골프 예약 시스템 — DB 초기화
--  까페24 phpMyAdmin에서 이 파일 전체를 실행하세요
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+09:00';

-- 예약 테이블
CREATE TABLE IF NOT EXISTS `reservations` (
  `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `user_id`    VARCHAR(20)     NOT NULL COMMENT '동-호 (예: 101-0101)',
  `dong`       SMALLINT        NOT NULL,
  `ho`         VARCHAR(10)     NOT NULL,
  `date`       DATE            NOT NULL,
  `hour`       TINYINT         NOT NULL COMMENT '시작 시각 (0~23)',
  `bay`        TINYINT         NOT NULL DEFAULT 0 COMMENT '타석 인덱스',
  `status`     ENUM('active','cancelled') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_date`    (`date`),
  INDEX `idx_user`    (`user_id`),
  INDEX `idx_slot`    (`date`, `hour`, `bay`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 공지사항 테이블
CREATE TABLE IF NOT EXISTS `notices` (
  `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `title`      VARCHAR(200)    NOT NULL,
  `body`       TEXT            NOT NULL,
  `date`       DATE            NOT NULL,
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 비밀번호 테이블
CREATE TABLE IF NOT EXISTS `passwords` (
  `user_id`    VARCHAR(20)     NOT NULL,
  `pw`         VARCHAR(255)    NOT NULL,
  `updated_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 기본 공지사항
INSERT IGNORE INTO `notices` (`id`, `title`, `body`, `date`) VALUES
(1, '스크린골프장 이용 안내',
 '이용 시간: 오전 6시 ~ 오후 10시\n1인 하루 최대 2회 예약 가능\n이용 후 반드시 정리 정돈 부탁드립니다.',
 CURDATE()),
(2, '복수센트럴자이 입주민 전용',
 '본 예약 시스템은 복수센트럴자이아파트 입주민 전용입니다.\n최초 비밀번호는 0000입니다.',
 CURDATE());
