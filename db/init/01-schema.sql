-- =====================================================================
--  Anest Pre/Post Anesthetic Record — Database Schema
--  ไฟล์นี้ถูกรันอัตโนมัติโดย MySQL ตอนสร้าง container ครั้งแรก
--  (mount ไว้ที่ /docker-entrypoint-initdb.d/)
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- ---------------------------------------------------------------------
--  users — ผู้ใช้งานระบบ (พยาบาล / วิสัญญีแพทย์ / ผู้ดูแลระบบ)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT           NOT NULL AUTO_INCREMENT,
  `first_name`    VARCHAR(50)   NOT NULL,
  `last_name`     VARCHAR(50)   NOT NULL,
  `citizen_id`    VARCHAR(13)   NOT NULL  COMMENT 'เลขบัตรประชาชน ใช้เป็น username',
  `userid`        INT           DEFAULT NULL COMMENT 'รหัสผู้ใช้ฝั่งระบบ HIS ของโรงพยาบาล',
  `dob`           DATE          NOT NULL  COMMENT 'ใช้ยืนยันตัวตนตอนลืมรหัสผ่าน',
  `password_hash` VARCHAR(255)  NOT NULL,
  `created_at`    DATETIME      DEFAULT CURRENT_TIMESTAMP,
  `is_active`     TINYINT(1)    DEFAULT 1,
  `is_approved`   TINYINT(1)    NOT NULL DEFAULT 0 COMMENT 'ต้องให้ admin อนุมัติก่อนจึงเข้าระบบได้',
  `is_admin`      TINYINT(1)    DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_citizen_id` (`citizen_id`),
  KEY `ix_users_pending` (`is_approved`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
--  data_anes — บันทึกประเมินผู้ป่วยก่อน/หลังระงับความรู้สึก
--
--  แต่ละแถวเก็บข้อมูลสองชั้น:
--    json_data_PRE / json_data_POST  = คำตอบทุกช่องแบบดิบ ใช้โหลดกลับมาแก้ไข
--    pre_text / post_text            = ข้อความที่จัดรูปแบบแล้ว ใช้พิมพ์และส่งเข้า HIS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `data_anes` (
  `id`                 INT          NOT NULL AUTO_INCREMENT,

  -- ข้อมูลผู้ป่วย
  `hn`                 VARCHAR(255) NOT NULL COMMENT 'Hospital Number',
  `an`                 VARCHAR(20)  DEFAULT NULL COMMENT 'Admission Number',
  `name`               VARCHAR(100) DEFAULT NULL,
  `lastname`           VARCHAR(100) DEFAULT NULL,
  `age`                INT          DEFAULT NULL,
  `ward`               VARCHAR(100) DEFAULT NULL,

  -- ข้อมูลอ้างอิงระบบ HIS (จำเป็นตอนส่งข้อมูลกลับเข้าโรงพยาบาล)
  `flag_type`          CHAR(1)      DEFAULT NULL COMMENT 'I = ผู้ป่วยใน, O = ผู้ป่วยนอก',
  `locationid`         INT          DEFAULT NULL COMMENT 'รหัส ward/หน่วยบริการ',
  `patvisitid`         INT          DEFAULT NULL,
  `patregid`           INT          DEFAULT NULL,
  `visitdate`          DATETIME     DEFAULT NULL,

  -- ฝั่ง Pre Anesthetic
  `pre_text`           TEXT         DEFAULT NULL COMMENT 'ข้อความสรุปพร้อมพิมพ์/ส่ง',
  `pre_text_wait`      TEXT         DEFAULT NULL COMMENT 'ฉบับร่าง ยังไม่ยืนยัน',
  `json_data_PRE`      LONGTEXT     DEFAULT NULL,
  `pre_approve`        VARCHAR(255) DEFAULT NULL COMMENT 'NULL = รอส่ง, "import success" = ส่งเข้า HIS แล้ว',

  -- ฝั่ง Post Anesthetic
  `post_text`          TEXT         DEFAULT NULL,
  `post_text_wait`     TEXT         DEFAULT NULL,
  `json_data_POST`     LONGTEXT     DEFAULT NULL,
  `post_approve`       VARCHAR(255) DEFAULT NULL,

  -- metadata
  `created_at`         DATETIME     DEFAULT CURRENT_TIMESTAMP,
  `created_by_user_id` INT          DEFAULT NULL,
  `updated_at`         DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by_user_id` INT          DEFAULT NULL,
  `free_text`          VARCHAR(255) DEFAULT NULL,

  PRIMARY KEY (`id`),
  KEY `ix_anes_hn`         (`hn`),
  KEY `ix_anes_created_at` (`created_at`),
  KEY `ix_anes_pre_state`  (`pre_approve`),
  KEY `ix_anes_post_state` (`post_approve`),
  KEY `fk_anes_updated_by` (`updated_by_user_id`),
  CONSTRAINT `fk_anes_updated_by`
    FOREIGN KEY (`updated_by_user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
