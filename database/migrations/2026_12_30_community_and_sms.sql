-- Migration: community group chat, bulk SMS tables and permissions.
-- Safe to run on an existing Verdant Farm OS database (idempotent).
SET NAMES utf8mb4;
USE farm_system;

CREATE TABLE IF NOT EXISTS community_channels (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_community_channels_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS community_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  channel_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  body VARCHAR(2000) NOT NULL,
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  hidden_reason VARCHAR(255) NULL,
  hidden_by BIGINT UNSIGNED NULL,
  hidden_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_community_messages_channel FOREIGN KEY (channel_id) REFERENCES community_channels(id) ON DELETE CASCADE,
  CONSTRAINT fk_community_messages_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_community_messages_hidden_by FOREIGN KEY (hidden_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_community_messages_channel (channel_id, id),
  INDEX idx_community_messages_user (user_id),
  INDEX idx_community_messages_hidden (is_hidden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS community_bans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  reason VARCHAR(255) NULL,
  banned_by BIGINT UNSIGNED NULL,
  banned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_community_bans_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_community_bans_banned_by FOREIGN KEY (banned_by) REFERENCES users(id) ON DELETE SET NULL,
  UNIQUE KEY uq_community_bans_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sms_campaigns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NULL,
  title VARCHAR(160) NOT NULL,
  message VARCHAR(1000) NOT NULL,
  audience_type ENUM('all','role','farm','users') NOT NULL DEFAULT 'all',
  audience_value VARCHAR(255) NULL,
  provider VARCHAR(40) NOT NULL DEFAULT 'log',
  status ENUM('queued','sent','partial','failed') NOT NULL DEFAULT 'queued',
  total_recipients INT NOT NULL DEFAULT 0,
  sent_count INT NOT NULL DEFAULT 0,
  failed_count INT NOT NULL DEFAULT 0,
  sent_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_sms_campaigns_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  INDEX idx_sms_campaigns_created (created_at),
  INDEX idx_sms_campaigns_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sms_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  campaign_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  recipient_name VARCHAR(160) NULL,
  phone VARCHAR(40) NOT NULL,
  status ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
  provider_message_id VARCHAR(160) NULL,
  error VARCHAR(255) NULL,
  sent_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_sms_messages_campaign FOREIGN KEY (campaign_id) REFERENCES sms_campaigns(id) ON DELETE CASCADE,
  CONSTRAINT fk_sms_messages_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_sms_messages_campaign (campaign_id),
  INDEX idx_sms_messages_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permissions (64-67)
INSERT INTO permissions (id, module, action, permission_key, label, sort_order) VALUES
(64, 'community', 'view', 'community.view', 'View community chat', 64),
(65, 'community', 'manage', 'community.manage', 'Moderate community chat', 65),
(66, 'sms', 'view', 'sms.view', 'View bulk SMS', 66),
(67, 'sms', 'send', 'sms.send', 'Send bulk SMS', 67)
ON DUPLICATE KEY UPDATE label = VALUES(label), sort_order = VALUES(sort_order);

-- Role grants: everyone can read/join the community; Admin moderates; Admin + Manager send SMS.
INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES
(1, 64), (1, 65), (1, 66), (1, 67),
(2, 64), (2, 66), (2, 67),
(3, 64),
(4, 64);

-- Default channels + welcome messages
INSERT IGNORE INTO community_channels (id, name, description, sort_order, created_by) VALUES
(1, 'General', 'Farm-wide chat for every team member. Moderated by administrators.', 1, 1),
(2, 'Market & produce', 'Share produce readiness, buyers and market prices.', 2, 1);

INSERT INTO community_messages (channel_id, user_id, body, created_by)
SELECT 1, 1, 'Welcome to the farm community chat! Use this space to coordinate field work, share updates and ask questions. Administrators can moderate messages and mute members.', 1
WHERE NOT EXISTS (SELECT 1 FROM community_messages WHERE channel_id = 1);
