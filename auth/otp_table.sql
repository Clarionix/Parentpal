-- Run this in phpMyAdmin to add OTP support
USE parentpal;

CREATE TABLE IF NOT EXISTS `otp_codes` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED  NOT NULL,
  `email`      VARCHAR(255)  NOT NULL,
  `otp_code`   VARCHAR(64)   NOT NULL COMMENT 'SHA-256 hash of the 6-digit OTP',
  `expires_at` DATETIME      NOT NULL,
  `created_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_otp_email` (`email`),
  KEY `idx_otp_user_id` (`user_id`),
  KEY `idx_otp_expires` (`expires_at`),
  CONSTRAINT `fk_otp_user_id`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='One-time password codes for email login verification';
