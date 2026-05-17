-- =============================================================
-- ParentPal Maternal System - Complete Database Schema
-- File: parentpal.sql
-- Description: Full database schema with tables, indexes,
--              foreign keys, seed data, and admin account.
-- Engine: InnoDB | Charset: utf8mb4
-- =============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+00:00';

-- -------------------------------------------------------------
-- Create & select database
-- -------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `parentpal`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `parentpal`;

-- =============================================================
-- TABLE 1: users
-- =============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`                    INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `first_name`            VARCHAR(100)      NOT NULL,
  `middle_name`           VARCHAR(100)      DEFAULT NULL,
  `last_name`             VARCHAR(100)      NOT NULL,
  `email`                 VARCHAR(255)      NOT NULL,
  `password_hash`         VARCHAR(255)      DEFAULT NULL COMMENT 'bcrypt hash',
  `role`                  ENUM(
                            'Mother',
                            'ASW-THCBH',
                            'Newborn',
                            'Midwife II',
                            'Midwife III',
                            'Midwife',
                            'Medical Technologist'
                          )                 NOT NULL DEFAULT 'Mother',
  `status`                ENUM(
                            'pending',
                            'active',
                            'rejected',
                            'suspended'
                          )                 NOT NULL DEFAULT 'pending',
  `prc_id`                VARCHAR(100)      DEFAULT NULL,
  `professional_doc_path` VARCHAR(500)      DEFAULT NULL,
  `rejection_reason`      TEXT              DEFAULT NULL,
  `google_id`             VARCHAR(255)      DEFAULT NULL,
  `profile_picture`       VARCHAR(500)      DEFAULT NULL,
  `cover_photo`           VARCHAR(500)      DEFAULT NULL,
  `bio`                   TEXT              DEFAULT NULL,
  `username`              VARCHAR(100)      DEFAULT NULL,
  `phone`                 VARCHAR(30)       DEFAULT NULL,
  `birthday`              DATE              DEFAULT NULL,
  `age`                   TINYINT UNSIGNED  DEFAULT NULL,
  `gender`                VARCHAR(30)       DEFAULT NULL,
  `location`              VARCHAR(255)      DEFAULT NULL,
  `qr_code_path`          VARCHAR(500)      DEFAULT NULL,
  `created_at`            DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`            DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email`     (`email`),
  UNIQUE KEY `uq_users_username`  (`username`),
  UNIQUE KEY `uq_users_google_id` (`google_id`),
  KEY `idx_users_role`   (`role`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='System users including mothers, midwives, and admin staff';

-- =============================================================
-- TABLE 2: login_attempts
-- =============================================================
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`          INT UNSIGNED  DEFAULT NULL COMMENT 'NULL if user not found',
  `email_attempted`  VARCHAR(255)  NOT NULL,
  `ip_address`       VARCHAR(45)   NOT NULL COMMENT 'Supports IPv6',
  `success`          TINYINT(1)    NOT NULL DEFAULT 0,
  `attempted_at`     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_la_user_id`        (`user_id`),
  KEY `idx_la_email`          (`email_attempted`),
  KEY `idx_la_ip`             (`ip_address`),
  KEY `idx_la_attempted_at`   (`attempted_at`),
  CONSTRAINT `fk_la_user_id`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tracks login attempts for security auditing';

-- =============================================================
-- TABLE 3: admin_activity_logs
-- =============================================================
CREATE TABLE IF NOT EXISTS `admin_activity_logs` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `admin_id`    INT UNSIGNED  NOT NULL,
  `action`      VARCHAR(255)  NOT NULL,
  `target_type` VARCHAR(100)  DEFAULT NULL COMMENT 'e.g. user, record, schedule',
  `target_id`   INT UNSIGNED  DEFAULT NULL,
  `details`     TEXT          DEFAULT NULL,
  `ip_address`  VARCHAR(45)   DEFAULT NULL,
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_aal_admin_id`   (`admin_id`),
  KEY `idx_aal_action`     (`action`),
  KEY `idx_aal_created_at` (`created_at`),
  CONSTRAINT `fk_aal_admin_id`
    FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Audit log for all admin/staff actions';

-- =============================================================
-- TABLE 4: sessions
-- =============================================================
CREATE TABLE IF NOT EXISTS `sessions` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`       INT UNSIGNED  NOT NULL,
  `session_token` VARCHAR(512)  NOT NULL,
  `ip_address`    VARCHAR(45)   DEFAULT NULL,
  `user_agent`    TEXT          DEFAULT NULL,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at`    DATETIME      NOT NULL,
  `is_active`     TINYINT(1)    NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sessions_token`  (`session_token`(255)),
  KEY `idx_sessions_user_id`      (`user_id`),
  KEY `idx_sessions_expires_at`   (`expires_at`),
  KEY `idx_sessions_is_active`    (`is_active`),
  CONSTRAINT `fk_sessions_user_id`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Active user sessions';

-- =============================================================
-- TABLE 5: newborns
-- =============================================================
CREATE TABLE IF NOT EXISTS `newborns` (
  `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `mother_id`       INT UNSIGNED    NOT NULL,
  `unique_key`      VARCHAR(100)    NOT NULL COMMENT 'System-generated unique identifier',
  `first_name`      VARCHAR(100)    NOT NULL,
  `last_name`       VARCHAR(100)    NOT NULL,
  `sex`             VARCHAR(20)     DEFAULT NULL,
  `birthday`        DATE            DEFAULT NULL,
  `blood_type`      VARCHAR(10)     DEFAULT NULL,
  `birth_weight`    DECIMAL(6,3)    DEFAULT NULL COMMENT 'Weight in kilograms',
  `apgar_score_1min` TINYINT UNSIGNED DEFAULT NULL,
  `apgar_score_5min` TINYINT UNSIGNED DEFAULT NULL,
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_newborns_unique_key` (`unique_key`),
  KEY `idx_newborns_mother_id` (`mother_id`),
  CONSTRAINT `fk_newborns_mother_id`
    FOREIGN KEY (`mother_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Newborn patient records linked to their mother';

-- =============================================================
-- TABLE 6: clinical_care_records
-- =============================================================
CREATE TABLE IF NOT EXISTS `clinical_care_records` (
  `id`                        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `mother_id`                 INT UNSIGNED  NOT NULL,
  `newborn_id`                INT UNSIGNED  DEFAULT NULL,
  `family_case_number`        VARCHAR(100)  DEFAULT NULL,
  `philhealth_member`         VARCHAR(100)  DEFAULT NULL,
  `patient_name`              VARCHAR(255)  DEFAULT NULL,
  `sex`                       VARCHAR(20)   DEFAULT NULL,
  `age`                       TINYINT UNSIGNED DEFAULT NULL,
  `birthday`                  DATE          DEFAULT NULL,
  `status`                    VARCHAR(100)  DEFAULT NULL,
  `blood_type`                VARCHAR(10)   DEFAULT NULL,
  `place_of_birth`            VARCHAR(255)  DEFAULT NULL,
  `occupation`                VARCHAR(150)  DEFAULT NULL,
  `religion`                  VARCHAR(100)  DEFAULT NULL,
  `complete_address`          TEXT          DEFAULT NULL,
  `cellphone`                 VARCHAR(30)   DEFAULT NULL,
  `father_name`               VARCHAR(255)  DEFAULT NULL,
  `mother_maiden_name`        VARCHAR(255)  DEFAULT NULL,
  `spouse_name`               VARCHAR(255)  DEFAULT NULL,
  `spouse_age`                TINYINT UNSIGNED DEFAULT NULL,
  `spouse_birthday`           DATE          DEFAULT NULL,
  `spouse_education`          VARCHAR(150)  DEFAULT NULL,
  `spouse_occupation`         VARCHAR(150)  DEFAULT NULL,
  `chief_complaints`          TEXT          DEFAULT NULL,
  `admitting_diagnosis_mother`  TEXT        DEFAULT NULL,
  `admitting_diagnosis_newborn` TEXT        DEFAULT NULL,
  `admission_date_mother`     DATETIME      DEFAULT NULL,
  `admission_date_newborn`    DATETIME      DEFAULT NULL,
  `attendant_midwife`         VARCHAR(255)  DEFAULT NULL,
  `final_diagnosis_mother`    TEXT          DEFAULT NULL,
  `final_diagnosis_newborn`   TEXT          DEFAULT NULL,
  `result`                    VARCHAR(255)  DEFAULT NULL,
  `reason_for_referral`       TEXT          DEFAULT NULL,
  `date_left_facility`        DATETIME      DEFAULT NULL,
  `transport_method`          VARCHAR(150)  DEFAULT NULL,
  `discharge_date`            DATETIME      DEFAULT NULL,
  `discharged_by`             VARCHAR(255)  DEFAULT NULL,
  `verification_status`       ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
  `verified_by`               INT UNSIGNED  DEFAULT NULL,
  `verification_notes`        TEXT          DEFAULT NULL,
  `created_at`                DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`                DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ccr_mother_id`           (`mother_id`),
  KEY `idx_ccr_newborn_id`          (`newborn_id`),
  KEY `idx_ccr_verified_by`         (`verified_by`),
  KEY `idx_ccr_verification_status` (`verification_status`),
  KEY `idx_ccr_family_case_number`  (`family_case_number`),
  CONSTRAINT `fk_ccr_mother_id`
    FOREIGN KEY (`mother_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ccr_newborn_id`
    FOREIGN KEY (`newborn_id`) REFERENCES `newborns` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ccr_verified_by`
    FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Core clinical care records for mother and newborn';

-- =============================================================
-- TABLE 7: clinical_care_documents
-- =============================================================
CREATE TABLE IF NOT EXISTS `clinical_care_documents` (
  `id`                      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `clinical_care_record_id` INT UNSIGNED  NOT NULL,
  `document_path`           VARCHAR(500)  NOT NULL,
  `document_type`           VARCHAR(100)  DEFAULT NULL COMMENT 'e.g. lab_result, consent_form, discharge_summary',
  `uploaded_at`             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ccd_record_id` (`clinical_care_record_id`),
  CONSTRAINT `fk_ccd_record_id`
    FOREIGN KEY (`clinical_care_record_id`) REFERENCES `clinical_care_records` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Supporting documents attached to clinical care records';

-- =============================================================
-- TABLE 8: history_physical_examination
-- =============================================================
CREATE TABLE IF NOT EXISTS `history_physical_examination` (
  `id`                      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `clinical_care_record_id` INT UNSIGNED  NOT NULL,
  `lmp`                     DATE          DEFAULT NULL COMMENT 'Last Menstrual Period',
  `edc`                     DATE          DEFAULT NULL COMMENT 'Estimated Date of Confinement',
  `aog`                     VARCHAR(50)   DEFAULT NULL COMMENT 'Age of Gestation',
  `gravida`                 TINYINT UNSIGNED DEFAULT NULL,
  `para`                    TINYINT UNSIGNED DEFAULT NULL,
  `abortus`                 TINYINT UNSIGNED DEFAULT NULL,
  `weight`                  DECIMAL(6,2)  DEFAULT NULL COMMENT 'kg',
  `blood_pressure`          VARCHAR(20)   DEFAULT NULL,
  `fundal_height`           DECIMAL(5,2)  DEFAULT NULL COMMENT 'cm',
  `fetal_heart_tone`        VARCHAR(50)   DEFAULT NULL,
  `waist_circumference`     DECIMAL(5,2)  DEFAULT NULL COMMENT 'cm',
  `internal_examination`    TEXT          DEFAULT NULL,
  `presentation`            VARCHAR(100)  DEFAULT NULL,
  `temperature`             DECIMAL(4,1)  DEFAULT NULL COMMENT 'Celsius',
  `discharges`              TEXT          DEFAULT NULL,
  `bow`                     VARCHAR(100)  DEFAULT NULL COMMENT 'Bag of Waters',
  `skin_exam`               TEXT          DEFAULT NULL,
  `conjunctiva_exam`        TEXT          DEFAULT NULL,
  `neck_exam`               TEXT          DEFAULT NULL,
  `breast_exam`             TEXT          DEFAULT NULL,
  `abdomen_exam`            TEXT          DEFAULT NULL,
  `extremities_exam`        TEXT          DEFAULT NULL,
  `perineum`                TEXT          DEFAULT NULL,
  `vagina`                  TEXT          DEFAULT NULL,
  `cervix_details`          TEXT          DEFAULT NULL,
  `admitting_diagnosis`     TEXT          DEFAULT NULL,
  `attending_physician`     VARCHAR(255)  DEFAULT NULL,
  `history_narrative`       TEXT          DEFAULT NULL,
  `created_at`              DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`              DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hpe_record_id` (`clinical_care_record_id`),
  CONSTRAINT `fk_hpe_record_id`
    FOREIGN KEY (`clinical_care_record_id`) REFERENCES `clinical_care_records` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='History and physical examination data per clinical care record';

-- =============================================================
-- TABLE 9: vital_signs_records
-- =============================================================
CREATE TABLE IF NOT EXISTS `vital_signs_records` (
  `id`                      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `mother_id`               INT UNSIGNED  NOT NULL,
  `newborn_id`              INT UNSIGNED  DEFAULT NULL,
  `recorded_by`             INT UNSIGNED  NOT NULL,
  `record_type`             ENUM('mother','newborn') NOT NULL DEFAULT 'mother',
  `date_recorded`           DATE          NOT NULL,
  `time_recorded`           TIME          DEFAULT NULL,
  `blood_pressure`          VARCHAR(20)   DEFAULT NULL,
  `pulse_rate`              SMALLINT UNSIGNED DEFAULT NULL COMMENT 'bpm',
  `respiratory_rate`        SMALLINT UNSIGNED DEFAULT NULL COMMENT 'breaths/min',
  `temperature`             DECIMAL(4,1)  DEFAULT NULL COMMENT 'Celsius',
  `urine`                   VARCHAR(100)  DEFAULT NULL,
  `vaginal_bleeding`        VARCHAR(100)  DEFAULT NULL,
  `uterus_status`           VARCHAR(150)  DEFAULT NULL,
  `stool`                   VARCHAR(100)  DEFAULT NULL,
  `consent_given`           TINYINT(1)    DEFAULT 0,
  `consent_guardian_name`   VARCHAR(255)  DEFAULT NULL,
  `consent_guardian_age`    TINYINT UNSIGNED DEFAULT NULL,
  `consent_guardian_sex`    VARCHAR(20)   DEFAULT NULL,
  `consent_guardian_relation` VARCHAR(100) DEFAULT NULL,
  `created_at`              DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`              DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vsr_mother_id`     (`mother_id`),
  KEY `idx_vsr_newborn_id`    (`newborn_id`),
  KEY `idx_vsr_recorded_by`   (`recorded_by`),
  KEY `idx_vsr_date_recorded` (`date_recorded`),
  KEY `idx_vsr_record_type`   (`record_type`),
  CONSTRAINT `fk_vsr_mother_id`
    FOREIGN KEY (`mother_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_vsr_newborn_id`
    FOREIGN KEY (`newborn_id`) REFERENCES `newborns` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_vsr_recorded_by`
    FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Vital signs monitoring records for mothers and newborns';

-- =============================================================
-- TABLE 10: maternal_examination_records
-- =============================================================
CREATE TABLE IF NOT EXISTS `maternal_examination_records` (
  `id`                  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `mother_id`           INT UNSIGNED  NOT NULL,
  `recorded_by`         INT UNSIGNED  NOT NULL,
  `bed_no`              VARCHAR(20)   DEFAULT NULL,
  `civil_status`        VARCHAR(50)   DEFAULT NULL,
  `complete_address`    TEXT          DEFAULT NULL,
  `aog`                 VARCHAR(50)   DEFAULT NULL COMMENT 'Age of Gestation',
  `admitting_midwife`   VARCHAR(255)  DEFAULT NULL,
  `obstetric_history`   TEXT          DEFAULT NULL,
  `monitoring_data`     JSON          DEFAULT NULL COMMENT 'Structured labor monitoring data',
  `baby_name`           VARCHAR(255)  DEFAULT NULL,
  `baby_sex`            VARCHAR(20)   DEFAULT NULL,
  `baby_monitoring_data` JSON         DEFAULT NULL COMMENT 'Newborn monitoring data',
  `created_at`          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mer_mother_id`   (`mother_id`),
  KEY `idx_mer_recorded_by` (`recorded_by`),
  CONSTRAINT `fk_mer_mother_id`
    FOREIGN KEY (`mother_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_mer_recorded_by`
    FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Maternal labor and delivery examination records';

-- =============================================================
-- TABLE 11: newborn_physical_examination
-- =============================================================
CREATE TABLE IF NOT EXISTS `newborn_physical_examination` (
  `id`                      INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `newborn_id`              INT UNSIGNED    NOT NULL,
  `mother_id`               INT UNSIGNED    NOT NULL,
  `recorded_by`             INT UNSIGNED    NOT NULL,
  `baby_name`               VARCHAR(255)    DEFAULT NULL,
  `bed_no`                  VARCHAR(20)     DEFAULT NULL,
  `sex`                     VARCHAR(20)     DEFAULT NULL,
  `delivery_date`           DATE            DEFAULT NULL,
  `delivery_time`           TIME            DEFAULT NULL,
  `time_out`                TIME            DEFAULT NULL,
  `placenta_type`           VARCHAR(100)    DEFAULT NULL,
  `estimated_blood_loss`    DECIMAL(7,2)    DEFAULT NULL COMMENT 'mL',
  `apgar_1min`              TINYINT UNSIGNED DEFAULT NULL,
  `apgar_5min`              TINYINT UNSIGNED DEFAULT NULL,
  `head_circumference`      DECIMAL(5,2)    DEFAULT NULL COMMENT 'cm',
  `chest_circumference`     DECIMAL(5,2)    DEFAULT NULL COMMENT 'cm',
  `abdomen_circumference`   DECIMAL(5,2)    DEFAULT NULL COMMENT 'cm',
  `length`                  DECIMAL(5,2)    DEFAULT NULL COMMENT 'cm',
  `weight`                  DECIMAL(6,3)    DEFAULT NULL COMMENT 'kg',
  `essential_newborn_care`  JSON            DEFAULT NULL COMMENT 'ENC checklist data',
  `attending_midwife`       VARCHAR(255)    DEFAULT NULL,
  `vital_signs_log`         JSON            DEFAULT NULL COMMENT 'Time-series vital signs',
  `created_at`              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_npe_newborn_id`   (`newborn_id`),
  KEY `idx_npe_mother_id`    (`mother_id`),
  KEY `idx_npe_recorded_by`  (`recorded_by`),
  CONSTRAINT `fk_npe_newborn_id`
    FOREIGN KEY (`newborn_id`) REFERENCES `newborns` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_npe_mother_id`
    FOREIGN KEY (`mother_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_npe_recorded_by`
    FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Physical examination records for newborns at birth';

-- =============================================================
-- TABLE 12: ballard_scores
-- =============================================================
CREATE TABLE IF NOT EXISTS `ballard_scores` (
  `id`                        INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `newborn_physical_exam_id`  INT UNSIGNED    NOT NULL,
  -- Neuromuscular maturity scores (0-5 scale each)
  `posture_score`             TINYINT         DEFAULT NULL,
  `square_window_score`       TINYINT         DEFAULT NULL,
  `arm_recoil_score`          TINYINT         DEFAULT NULL,
  `popliteal_angle_score`     TINYINT         DEFAULT NULL,
  `scarf_sign_score`          TINYINT         DEFAULT NULL,
  `heel_to_ear_score`         TINYINT         DEFAULT NULL,
  `total_neuromuscular`       TINYINT         DEFAULT NULL,
  -- Physical maturity scores
  `skin_score`                TINYINT         DEFAULT NULL,
  `lanugo_score`              TINYINT         DEFAULT NULL,
  `plantar_surface_score`     TINYINT         DEFAULT NULL,
  `breast_score`              TINYINT         DEFAULT NULL,
  `eye_ear_score`             TINYINT         DEFAULT NULL,
  `genitals_score`            TINYINT         DEFAULT NULL,
  `total_physical`            TINYINT         DEFAULT NULL,
  -- Totals & gestational age
  `total_score`               TINYINT         DEFAULT NULL,
  `gestational_weeks`         DECIMAL(4,1)    DEFAULT NULL,
  -- Birth info
  `birth_date`                DATE            DEFAULT NULL,
  `birth_time`                TIME            DEFAULT NULL,
  `gest_age_by_maturity`      VARCHAR(50)     DEFAULT NULL,
  -- Exam info
  `exam_date`                 DATE            DEFAULT NULL,
  `exam_time`                 TIME            DEFAULT NULL,
  `age_at_exam_hours`         DECIMAL(6,2)    DEFAULT NULL,
  `examiner_name`             VARCHAR(255)    DEFAULT NULL,
  `created_at`                DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bs_exam_id` (`newborn_physical_exam_id`),
  CONSTRAINT `fk_bs_exam_id`
    FOREIGN KEY (`newborn_physical_exam_id`) REFERENCES `newborn_physical_examination` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Ballard Score gestational age assessment for newborns';

-- =============================================================
-- TABLE 13: newborn_clinical_charts
-- =============================================================
CREATE TABLE IF NOT EXISTS `newborn_clinical_charts` (
  `id`                    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `newborn_id`            INT UNSIGNED  NOT NULL,
  `mother_id`             INT UNSIGNED  NOT NULL,
  `baby_case_number`      VARCHAR(100)  DEFAULT NULL,
  `complete_address`      TEXT          DEFAULT NULL,
  `date_admitted`         DATETIME      DEFAULT NULL,
  `date_of_birth`         DATE          DEFAULT NULL,
  `time_of_birth`         TIME          DEFAULT NULL,
  `admitting_diagnosis`   TEXT          DEFAULT NULL,
  `length`                DECIMAL(5,2)  DEFAULT NULL COMMENT 'cm',
  `head_circumference`    DECIMAL(5,2)  DEFAULT NULL COMMENT 'cm',
  `chest_circumference`   DECIMAL(5,2)  DEFAULT NULL COMMENT 'cm',
  `abdomen_circumference` DECIMAL(5,2)  DEFAULT NULL COMMENT 'cm',
  `temperature_log`       JSON          DEFAULT NULL COMMENT 'Time-series temperature readings',
  `vital_signs_log`       JSON          DEFAULT NULL COMMENT 'Time-series vital signs',
  `final_diagnosis`       TEXT          DEFAULT NULL,
  `attending_midwife`     VARCHAR(255)  DEFAULT NULL,
  `created_at`            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ncc_newborn_id`       (`newborn_id`),
  KEY `idx_ncc_mother_id`        (`mother_id`),
  KEY `idx_ncc_baby_case_number` (`baby_case_number`),
  CONSTRAINT `fk_ncc_newborn_id`
    FOREIGN KEY (`newborn_id`) REFERENCES `newborns` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ncc_mother_id`
    FOREIGN KEY (`mother_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Clinical chart records for newborn inpatient care';

-- =============================================================
-- TABLE 14: lab_results
-- =============================================================
CREATE TABLE IF NOT EXISTS `lab_results` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `newborn_id`    INT UNSIGNED  NOT NULL,
  `mother_id`     INT UNSIGNED  NOT NULL,
  `recorded_by`   INT UNSIGNED  NOT NULL,
  `test_type`     VARCHAR(150)  NOT NULL COMMENT 'e.g. CBC, NBS, Urinalysis',
  `test_date`     DATE          NOT NULL,
  `results_data`  JSON          DEFAULT NULL COMMENT 'Structured test result values',
  `interpretation` TEXT         DEFAULT NULL,
  `document_path` VARCHAR(500)  DEFAULT NULL,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lr_newborn_id`   (`newborn_id`),
  KEY `idx_lr_mother_id`    (`mother_id`),
  KEY `idx_lr_recorded_by`  (`recorded_by`),
  KEY `idx_lr_test_type`    (`test_type`),
  KEY `idx_lr_test_date`    (`test_date`),
  CONSTRAINT `fk_lr_newborn_id`
    FOREIGN KEY (`newborn_id`) REFERENCES `newborns` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_lr_mother_id`
    FOREIGN KEY (`mother_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_lr_recorded_by`
    FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Laboratory test results for mothers and newborns';

-- =============================================================
-- TABLE 15: schedule_records
-- =============================================================
CREATE TABLE IF NOT EXISTS `schedule_records` (
  `id`                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `mother_id`         INT UNSIGNED  NOT NULL,
  `newborn_id`        INT UNSIGNED  DEFAULT NULL,
  `scheduled_by`      INT UNSIGNED  NOT NULL,
  `appointment_date`  DATE          NOT NULL,
  `appointment_time`  TIME          DEFAULT NULL,
  `appointment_type`  VARCHAR(150)  NOT NULL COMMENT 'e.g. prenatal, postnatal, immunization',
  `notes`             TEXT          DEFAULT NULL,
  `status`            ENUM(
                        'scheduled',
                        'completed',
                        'cancelled',
                        'rescheduled'
                      )             NOT NULL DEFAULT 'scheduled',
  `created_at`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sr_mother_id`        (`mother_id`),
  KEY `idx_sr_newborn_id`       (`newborn_id`),
  KEY `idx_sr_scheduled_by`     (`scheduled_by`),
  KEY `idx_sr_appointment_date` (`appointment_date`),
  KEY `idx_sr_status`           (`status`),
  CONSTRAINT `fk_sr_mother_id`
    FOREIGN KEY (`mother_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sr_newborn_id`
    FOREIGN KEY (`newborn_id`) REFERENCES `newborns` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sr_scheduled_by`
    FOREIGN KEY (`scheduled_by`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Appointment and schedule records for mothers and newborns';

-- =============================================================
-- TABLE 16: data_classifications
-- =============================================================
CREATE TABLE IF NOT EXISTS `data_classifications` (
  `id`                   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `table_name`           VARCHAR(100)  NOT NULL,
  `field_name`           VARCHAR(100)  NOT NULL,
  `classification_level` ENUM(
                           'public',
                           'internal',
                           'confidential',
                           'restricted'
                         )             NOT NULL DEFAULT 'internal',
  `created_at`           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dc_table_field` (`table_name`, `field_name`),
  KEY `idx_dc_table_name`           (`table_name`),
  KEY `idx_dc_classification_level` (`classification_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Data classification registry for privacy and compliance';

-- =============================================================
-- TABLE 17: password_reset_tokens
-- =============================================================
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED  NOT NULL,
  `token_hash`  VARCHAR(255)  NOT NULL COMMENT 'SHA-256 hash of the reset token',
  `expires_at`  DATETIME      NOT NULL,
  `used`        TINYINT(1)    NOT NULL DEFAULT 0,
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_prt_token_hash` (`token_hash`),
  KEY `idx_prt_user_id`    (`user_id`),
  KEY `idx_prt_expires_at` (`expires_at`),
  CONSTRAINT `fk_prt_user_id`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Secure password reset tokens';

-- =============================================================
-- RE-ENABLE FOREIGN KEY CHECKS
-- =============================================================
SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================
-- SEED DATA: Default Admin / ASW-THCBH Account
-- Password: Admin@123
-- bcrypt hash generated with cost factor 12:
--   $2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
-- NOTE: Replace this hash with a freshly generated bcrypt hash
--       before deploying to production.
-- =============================================================
INSERT INTO `users` (
  `first_name`,
  `middle_name`,
  `last_name`,
  `email`,
  `password_hash`,
  `role`,
  `status`,
  `username`,
  `created_at`,
  `updated_at`
) VALUES (
  'System',
  NULL,
  'Administrator',
  'admin@parentpal.com',
  -- bcrypt hash of 'Admin@123' (cost=12) — regenerate before production use
  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  'ASW-THCBH',
  'active',
  'admin',
  NOW(),
  NOW()
);

-- =============================================================
-- SEED DATA: data_classifications
-- Classifies sensitive fields across all tables
-- Levels: public | internal | confidential | restricted
-- =============================================================
INSERT INTO `data_classifications` (`table_name`, `field_name`, `classification_level`) VALUES

-- users table
('users', 'id',                    'internal'),
('users', 'first_name',            'internal'),
('users', 'middle_name',           'internal'),
('users', 'last_name',             'internal'),
('users', 'email',                 'confidential'),
('users', 'password_hash',         'restricted'),
('users', 'role',                  'internal'),
('users', 'status',                'internal'),
('users', 'prc_id',                'confidential'),
('users', 'professional_doc_path', 'confidential'),
('users', 'rejection_reason',      'internal'),
('users', 'google_id',             'restricted'),
('users', 'profile_picture',       'public'),
('users', 'cover_photo',           'public'),
('users', 'bio',                   'public'),
('users', 'username',              'public'),
('users', 'phone',                 'confidential'),
('users', 'birthday',              'confidential'),
('users', 'age',                   'internal'),
('users', 'gender',                'internal'),
('users', 'location',              'internal'),
('users', 'qr_code_path',          'confidential'),

-- login_attempts table
('login_attempts', 'email_attempted', 'confidential'),
('login_attempts', 'ip_address',      'confidential'),
('login_attempts', 'success',         'internal'),

-- sessions table
('sessions', 'session_token', 'restricted'),
('sessions', 'ip_address',    'confidential'),
('sessions', 'user_agent',    'internal'),

-- newborns table
('newborns', 'unique_key',      'confidential'),
('newborns', 'first_name',      'internal'),
('newborns', 'last_name',       'internal'),
('newborns', 'sex',             'internal'),
('newborns', 'birthday',        'confidential'),
('newborns', 'blood_type',      'confidential'),
('newborns', 'birth_weight',    'confidential'),
('newborns', 'apgar_score_1min','confidential'),
('newborns', 'apgar_score_5min','confidential'),

-- clinical_care_records table
('clinical_care_records', 'family_case_number',          'confidential'),
('clinical_care_records', 'philhealth_member',           'confidential'),
('clinical_care_records', 'patient_name',                'confidential'),
('clinical_care_records', 'birthday',                    'confidential'),
('clinical_care_records', 'blood_type',                  'confidential'),
('clinical_care_records', 'complete_address',            'confidential'),
('clinical_care_records', 'cellphone',                   'confidential'),
('clinical_care_records', 'father_name',                 'confidential'),
('clinical_care_records', 'mother_maiden_name',          'confidential'),
('clinical_care_records', 'spouse_name',                 'confidential'),
('clinical_care_records', 'chief_complaints',            'restricted'),
('clinical_care_records', 'admitting_diagnosis_mother',  'restricted'),
('clinical_care_records', 'admitting_diagnosis_newborn', 'restricted'),
('clinical_care_records', 'final_diagnosis_mother',      'restricted'),
('clinical_care_records', 'final_diagnosis_newborn',     'restricted'),
('clinical_care_records', 'reason_for_referral',         'restricted'),
('clinical_care_records', 'verification_notes',          'confidential'),

-- history_physical_examination table
('history_physical_examination', 'lmp',                  'restricted'),
('history_physical_examination', 'edc',                  'restricted'),
('history_physical_examination', 'internal_examination', 'restricted'),
('history_physical_examination', 'admitting_diagnosis',  'restricted'),
('history_physical_examination', 'history_narrative',    'restricted'),

-- vital_signs_records table
('vital_signs_records', 'blood_pressure',          'confidential'),
('vital_signs_records', 'temperature',             'confidential'),
('vital_signs_records', 'vaginal_bleeding',        'restricted'),
('vital_signs_records', 'consent_guardian_name',   'confidential'),

-- lab_results table
('lab_results', 'results_data',    'restricted'),
('lab_results', 'interpretation',  'restricted'),
('lab_results', 'document_path',   'restricted'),

-- ballard_scores table
('ballard_scores', 'total_score',         'confidential'),
('ballard_scores', 'gestational_weeks',   'confidential'),

-- newborn_clinical_charts table
('newborn_clinical_charts', 'admitting_diagnosis', 'restricted'),
('newborn_clinical_charts', 'final_diagnosis',     'restricted'),
('newborn_clinical_charts', 'temperature_log',     'confidential'),
('newborn_clinical_charts', 'vital_signs_log',     'confidential'),

-- schedule_records table
('schedule_records', 'appointment_date', 'internal'),
('schedule_records', 'appointment_type', 'internal'),
('schedule_records', 'notes',            'confidential'),

-- password_reset_tokens table
('password_reset_tokens', 'token_hash', 'restricted');

-- =============================================================
-- END OF parentpal.sql
-- ParentPal Maternal System Database
-- =============================================================


-- =============================================================
-- TABLE 18: otp_codes (Email OTP for login)
-- =============================================================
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


-- =============================================================
-- TABLE 19: register_otp (Email verification during registration)
-- =============================================================
CREATE TABLE IF NOT EXISTS `register_otp` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `email`      VARCHAR(255)  NOT NULL,
  `otp_code`   VARCHAR(64)   NOT NULL COMMENT 'SHA-256 hash of the 6-digit OTP',
  `expires_at` DATETIME      NOT NULL,
  `created_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reg_otp_email` (`email`),
  KEY `idx_reg_otp_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='OTP codes for email verification during registration';
