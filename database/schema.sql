-- Verdant Farm OS — MySQL 8.0+ schema
-- Run: mysql -u root -p < database/schema.sql
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS farm_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE farm_system;

DROP TABLE IF EXISTS activity_log, sessions_log, notification_preferences, notifications, message_recipients, messages,
  announcement_reads, announcements, time_logs, task_assignments, tasks, sop_documents, crew_members, crews, employees,
  equipment_logs, equipment, inventory_movements, inventory_items, sales_order_lines, sales_orders,
  purchase_order_lines, purchase_orders, budgets, transactions, accounts, feed_allocations, feed_types,
  production_records, breeding_records, animal_health_records, animals, livestock_types, harvests, quality_grades,
  input_applications, field_activities, activity_protocols, activity_types, plantings, crops, crop_categories,
  soil_types, seasons, plots, user_farm_access, user_permissions, role_permissions, permissions, users, roles,
  settings, media_assets, farms;

-- ---------------------------------------------------------------------------
-- Identity & farm structure
-- ---------------------------------------------------------------------------
CREATE TABLE farms (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  code VARCHAR(20) NOT NULL UNIQUE,
  location VARCHAR(180) NULL,
  region VARCHAR(100) NULL,
  country VARCHAR(100) NULL,
  size_ha DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  timezone VARCHAR(64) NOT NULL DEFAULT 'UTC',
  logo VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  INDEX idx_farms_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE roles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  slug VARCHAR(80) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(40) NULL,
  job_title VARCHAR(100) NULL,
  hourly_rate DECIMAL(10,2) NOT NULL DEFAULT 0,
  avatar VARCHAR(255) NULL,
  theme VARCHAR(10) NOT NULL DEFAULT 'dark',
  locale VARCHAR(10) NOT NULL DEFAULT 'en',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  is_super_admin TINYINT(1) NOT NULL DEFAULT 0,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_users_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT,
  INDEX idx_users_farm (farm_id),
  INDEX idx_users_role (role_id),
  INDEX idx_users_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module VARCHAR(60) NOT NULL,
  action VARCHAR(60) NOT NULL,
  permission_key VARCHAR(120) NOT NULL UNIQUE,
  label VARCHAR(140) NOT NULL,
  description VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  INDEX idx_permissions_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE role_permissions (
  role_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
  INDEX idx_rp_permission (permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_permissions (
  user_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  effect ENUM('allow','deny') NOT NULL DEFAULT 'allow',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  updated_by BIGINT UNSIGNED NULL,
  PRIMARY KEY (user_id, permission_id),
  CONSTRAINT fk_up_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_up_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
  INDEX idx_up_permission (permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_farm_access (
  user_id BIGINT UNSIGNED NOT NULL,
  farm_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, farm_id),
  CONSTRAINT fk_ufa_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ufa_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE CASCADE,
  INDEX idx_ufa_farm (farm_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE soil_types (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  ph_min DECIMAL(4,2) NULL,
  ph_max DECIMAL(4,2) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE seasons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('planned','active','closed') NOT NULL DEFAULT 'planned',
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_seasons_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  INDEX idx_seasons_farm (farm_id),
  INDEX idx_seasons_dates (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE plots (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  code VARCHAR(30) NOT NULL,
  area_ha DECIMAL(12,2) NOT NULL,
  soil_type_id BIGINT UNSIGNED NULL,
  location VARCHAR(180) NULL,
  latitude DECIMAL(10,6) NULL,
  longitude DECIMAL(10,6) NULL,
  irrigation_type VARCHAR(60) NULL,
  status ENUM('available','in_use','fallow','maintenance') NOT NULL DEFAULT 'available',
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_plots_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_plots_soil FOREIGN KEY (soil_type_id) REFERENCES soil_types(id) ON DELETE RESTRICT,
  UNIQUE KEY uq_plots_farm_code (farm_id, code),
  INDEX idx_plots_farm (farm_id),
  INDEX idx_plots_soil (soil_type_id),
  INDEX idx_plots_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Crops
-- ---------------------------------------------------------------------------
CREATE TABLE crop_categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE crops (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id BIGINT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  variety VARCHAR(120) NULL,
  code VARCHAR(30) NOT NULL UNIQUE,
  default_yield_kg_ha DECIMAL(12,2) NULL,
  duration_days INT NULL,
  unit VARCHAR(20) NOT NULL DEFAULT 'kg',
  description VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_crops_category FOREIGN KEY (category_id) REFERENCES crop_categories(id) ON DELETE RESTRICT,
  INDEX idx_crops_category (category_id),
  INDEX idx_crops_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quality_grades (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  code VARCHAR(20) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  score_min DECIMAL(5,2) NULL,
  score_max DECIMAL(5,2) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE plantings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  plot_id BIGINT UNSIGNED NOT NULL,
  crop_id BIGINT UNSIGNED NOT NULL,
  season_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(40) NOT NULL UNIQUE,
  planting_date DATE NOT NULL,
  expected_harvest_date DATE NULL,
  actual_harvest_date DATE NULL,
  area_ha DECIMAL(12,2) NOT NULL,
  plant_count INT NULL,
  status ENUM('planned','growing','harvested','failed') NOT NULL DEFAULT 'planned',
  expected_yield_kg DECIMAL(14,2) NULL,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_plantings_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_plantings_plot FOREIGN KEY (plot_id) REFERENCES plots(id) ON DELETE RESTRICT,
  CONSTRAINT fk_plantings_crop FOREIGN KEY (crop_id) REFERENCES crops(id) ON DELETE RESTRICT,
  CONSTRAINT fk_plantings_season FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE RESTRICT,
  INDEX idx_plantings_farm (farm_id),
  INDEX idx_plantings_plot (plot_id),
  INDEX idx_plantings_crop (crop_id),
  INDEX idx_plantings_season (season_id),
  INDEX idx_plantings_status (status),
  INDEX idx_plantings_date (planting_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_types (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  category VARCHAR(60) NULL,
  description VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_protocols (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  crop_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(140) NOT NULL,
  description VARCHAR(500) NULL,
  stage VARCHAR(80) NULL,
  days_after_planting INT NOT NULL DEFAULT 0,
  duration_days INT NOT NULL DEFAULT 1,
  activity_type_id BIGINT UNSIGNED NOT NULL,
  instructions TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_protocols_crop FOREIGN KEY (crop_id) REFERENCES crops(id) ON DELETE RESTRICT,
  CONSTRAINT fk_protocols_activity_type FOREIGN KEY (activity_type_id) REFERENCES activity_types(id) ON DELETE RESTRICT,
  INDEX idx_protocols_crop (crop_id),
  INDEX idx_protocols_type (activity_type_id),
  INDEX idx_protocols_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE field_activities (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  planting_id BIGINT UNSIGNED NOT NULL,
  protocol_id BIGINT UNSIGNED NULL,
  activity_type_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  scheduled_date DATE NOT NULL,
  completed_date DATE NULL,
  status ENUM('scheduled','in_progress','completed','skipped') NOT NULL DEFAULT 'scheduled',
  assigned_to BIGINT UNSIGNED NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_activities_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_activities_planting FOREIGN KEY (planting_id) REFERENCES plantings(id) ON DELETE RESTRICT,
  CONSTRAINT fk_activities_protocol FOREIGN KEY (protocol_id) REFERENCES activity_protocols(id) ON DELETE RESTRICT,
  CONSTRAINT fk_activities_type FOREIGN KEY (activity_type_id) REFERENCES activity_types(id) ON DELETE RESTRICT,
  CONSTRAINT fk_activities_assignee FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_activities_farm (farm_id),
  INDEX idx_activities_planting (planting_id),
  INDEX idx_activities_protocol (protocol_id),
  INDEX idx_activities_type (activity_type_id),
  INDEX idx_activities_assignee (assigned_to),
  INDEX idx_activities_schedule (scheduled_date, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE inventory_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  sku VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(160) NOT NULL,
  category ENUM('seed','fertilizer','chemical','feed','fuel','harvest_produce','parts','other') NOT NULL DEFAULT 'other',
  unit VARCHAR(20) NOT NULL DEFAULT 'kg',
  quantity_on_hand DECIMAL(14,3) NOT NULL DEFAULT 0,
  reorder_level DECIMAL(14,3) NOT NULL DEFAULT 0,
  unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  expiry_date DATE NULL,
  location VARCHAR(120) NULL,
  supplier_id BIGINT UNSIGNED NULL,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_inventory_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  INDEX idx_inventory_farm (farm_id),
  INDEX idx_inventory_category (category),
  INDEX idx_inventory_expiry (expiry_date),
  INDEX idx_inventory_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE input_applications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  planting_id BIGINT UNSIGNED NOT NULL,
  inventory_item_id BIGINT UNSIGNED NULL,
  input_type ENUM('seed','fertilizer','chemical','labour','other') NOT NULL DEFAULT 'other',
  product_name VARCHAR(160) NOT NULL,
  quantity DECIMAL(14,3) NOT NULL DEFAULT 0,
  unit VARCHAR(20) NOT NULL DEFAULT 'kg',
  application_date DATE NOT NULL,
  cost DECIMAL(14,2) NOT NULL DEFAULT 0,
  applied_by BIGINT UNSIGNED NULL,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_inputs_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_inputs_planting FOREIGN KEY (planting_id) REFERENCES plantings(id) ON DELETE RESTRICT,
  CONSTRAINT fk_inputs_item FOREIGN KEY (inventory_item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT,
  CONSTRAINT fk_inputs_user FOREIGN KEY (applied_by) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_inputs_farm (farm_id),
  INDEX idx_inputs_planting (planting_id),
  INDEX idx_inputs_item (inventory_item_id),
  INDEX idx_inputs_user (applied_by),
  INDEX idx_inputs_date (application_date),
  INDEX idx_inputs_type (input_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE harvests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  planting_id BIGINT UNSIGNED NOT NULL,
  plot_id BIGINT UNSIGNED NOT NULL,
  crop_id BIGINT UNSIGNED NOT NULL,
  season_id BIGINT UNSIGNED NOT NULL,
  harvest_date DATE NOT NULL,
  quantity_kg DECIMAL(14,2) NOT NULL,
  quality_grade_id BIGINT UNSIGNED NULL,
  moisture_pct DECIMAL(5,2) NULL,
  price_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0,
  lot_number VARCHAR(60) NOT NULL UNIQUE,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_harvests_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_harvests_planting FOREIGN KEY (planting_id) REFERENCES plantings(id) ON DELETE RESTRICT,
  CONSTRAINT fk_harvests_plot FOREIGN KEY (plot_id) REFERENCES plots(id) ON DELETE RESTRICT,
  CONSTRAINT fk_harvests_crop FOREIGN KEY (crop_id) REFERENCES crops(id) ON DELETE RESTRICT,
  CONSTRAINT fk_harvests_season FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE RESTRICT,
  CONSTRAINT fk_harvests_grade FOREIGN KEY (quality_grade_id) REFERENCES quality_grades(id) ON DELETE RESTRICT,
  INDEX idx_harvests_farm (farm_id),
  INDEX idx_harvests_planting (planting_id),
  INDEX idx_harvests_plot (plot_id),
  INDEX idx_harvests_crop (crop_id),
  INDEX idx_harvests_season (season_id),
  INDEX idx_harvests_grade (quality_grade_id),
  INDEX idx_harvests_date (harvest_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Livestock
-- ---------------------------------------------------------------------------
CREATE TABLE livestock_types (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  species VARCHAR(100) NULL,
  description VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE animals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  livestock_type_id BIGINT UNSIGNED NOT NULL,
  tag_id VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(100) NULL,
  sex ENUM('male','female') NOT NULL DEFAULT 'female',
  birth_date DATE NULL,
  acquisition_date DATE NULL,
  acquisition_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  opening_weight_kg DECIMAL(10,2) NULL,
  current_weight_kg DECIMAL(10,2) NULL,
  status ENUM('active','sold','dead','transferred') NOT NULL DEFAULT 'active',
  location VARCHAR(120) NULL,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_animals_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_animals_type FOREIGN KEY (livestock_type_id) REFERENCES livestock_types(id) ON DELETE RESTRICT,
  INDEX idx_animals_farm (farm_id),
  INDEX idx_animals_type (livestock_type_id),
  INDEX idx_animals_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE animal_health_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  animal_id BIGINT UNSIGNED NOT NULL,
  record_date DATE NOT NULL,
  condition_name VARCHAR(140) NOT NULL,
  treatment VARCHAR(255) NULL,
  medication VARCHAR(160) NULL,
  vet_name VARCHAR(120) NULL,
  cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  next_check_date DATE NULL,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_health_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_health_animal FOREIGN KEY (animal_id) REFERENCES animals(id) ON DELETE RESTRICT,
  INDEX idx_health_farm (farm_id),
  INDEX idx_health_animal (animal_id),
  INDEX idx_health_date (record_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE breeding_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  animal_id BIGINT UNSIGNED NOT NULL,
  event_type ENUM('mating','pregnancy_check','birth','abortion') NOT NULL,
  event_date DATE NOT NULL,
  sire_id BIGINT UNSIGNED NULL,
  expected_birth_date DATE NULL,
  offspring_count INT NULL,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_breeding_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_breeding_animal FOREIGN KEY (animal_id) REFERENCES animals(id) ON DELETE RESTRICT,
  CONSTRAINT fk_breeding_sire FOREIGN KEY (sire_id) REFERENCES animals(id) ON DELETE RESTRICT,
  INDEX idx_breeding_farm (farm_id),
  INDEX idx_breeding_animal (animal_id),
  INDEX idx_breeding_sire (sire_id),
  INDEX idx_breeding_date (event_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE production_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  animal_id BIGINT UNSIGNED NULL,
  livestock_type_id BIGINT UNSIGNED NOT NULL,
  production_date DATE NOT NULL,
  product_type ENUM('milk','egg','weight','wool','other') NOT NULL DEFAULT 'milk',
  quantity DECIMAL(14,2) NOT NULL,
  unit VARCHAR(20) NOT NULL DEFAULT 'L',
  weight_kg DECIMAL(10,2) NULL,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_production_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_production_animal FOREIGN KEY (animal_id) REFERENCES animals(id) ON DELETE RESTRICT,
  CONSTRAINT fk_production_type FOREIGN KEY (livestock_type_id) REFERENCES livestock_types(id) ON DELETE RESTRICT,
  INDEX idx_production_farm (farm_id),
  INDEX idx_production_animal (animal_id),
  INDEX idx_production_type (livestock_type_id),
  INDEX idx_production_date (production_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE feed_types (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  category VARCHAR(80) NULL,
  unit VARCHAR(20) NOT NULL DEFAULT 'kg',
  protein_pct DECIMAL(5,2) NULL,
  cost_per_unit DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE feed_allocations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  animal_id BIGINT UNSIGNED NULL,
  livestock_type_id BIGINT UNSIGNED NULL,
  feed_type_id BIGINT UNSIGNED NOT NULL,
  inventory_item_id BIGINT UNSIGNED NULL,
  allocation_date DATE NOT NULL,
  quantity_kg DECIMAL(14,3) NOT NULL,
  cost DECIMAL(14,2) NOT NULL DEFAULT 0,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_feedalloc_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_feedalloc_animal FOREIGN KEY (animal_id) REFERENCES animals(id) ON DELETE RESTRICT,
  CONSTRAINT fk_feedalloc_type FOREIGN KEY (livestock_type_id) REFERENCES livestock_types(id) ON DELETE RESTRICT,
  CONSTRAINT fk_feedalloc_feed FOREIGN KEY (feed_type_id) REFERENCES feed_types(id) ON DELETE RESTRICT,
  CONSTRAINT fk_feedalloc_item FOREIGN KEY (inventory_item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT,
  INDEX idx_feedalloc_farm (farm_id),
  INDEX idx_feedalloc_animal (animal_id),
  INDEX idx_feedalloc_type (livestock_type_id),
  INDEX idx_feedalloc_feed (feed_type_id),
  INDEX idx_feedalloc_item (inventory_item_id),
  INDEX idx_feedalloc_date (allocation_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Finance
-- ---------------------------------------------------------------------------
CREATE TABLE accounts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(20) NOT NULL,
  name VARCHAR(140) NOT NULL,
  type ENUM('asset','liability','equity','revenue','expense') NOT NULL,
  category VARCHAR(80) NULL,
  description VARCHAR(255) NULL,
  opening_balance DECIMAL(14,2) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_accounts_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  UNIQUE KEY uq_accounts_farm_code (farm_id, code),
  INDEX idx_accounts_farm (farm_id),
  INDEX idx_accounts_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE budgets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  enterprise ENUM('crops','livestock','general','equipment','labour') NOT NULL DEFAULT 'general',
  name VARCHAR(160) NOT NULL,
  account_id BIGINT UNSIGNED NULL,
  crop_id BIGINT UNSIGNED NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  budgeted_amount DECIMAL(14,2) NOT NULL,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_budgets_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_budgets_account FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE RESTRICT,
  CONSTRAINT fk_budgets_crop FOREIGN KEY (crop_id) REFERENCES crops(id) ON DELETE RESTRICT,
  INDEX idx_budgets_farm (farm_id),
  INDEX idx_budgets_account (account_id),
  INDEX idx_budgets_crop (crop_id),
  INDEX idx_budgets_period (period_start, period_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE suppliers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(160) NOT NULL,
  contact_name VARCHAR(120) NULL,
  email VARCHAR(160) NULL,
  phone VARCHAR(40) NULL,
  address VARCHAR(255) NULL,
  category VARCHAR(80) NULL,
  rating DECIMAL(3,2) NULL,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_suppliers_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  INDEX idx_suppliers_farm (farm_id),
  INDEX idx_suppliers_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(160) NOT NULL,
  contact_name VARCHAR(120) NULL,
  email VARCHAR(160) NULL,
  phone VARCHAR(40) NULL,
  address VARCHAR(255) NULL,
  customer_type VARCHAR(80) NULL,
  rating DECIMAL(3,2) NULL,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_customers_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  INDEX idx_customers_farm (farm_id),
  INDEX idx_customers_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  po_number VARCHAR(40) NOT NULL UNIQUE,
  supplier_id BIGINT UNSIGNED NOT NULL,
  order_date DATE NOT NULL,
  expected_date DATE NULL,
  received_date DATE NULL,
  status ENUM('requested','ordered','received','invoiced','paid','cancelled') NOT NULL DEFAULT 'requested',
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
  tax DECIMAL(14,2) NOT NULL DEFAULT 0,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_po_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_po_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
  INDEX idx_po_farm (farm_id),
  INDEX idx_po_supplier (supplier_id),
  INDEX idx_po_status (status),
  INDEX idx_po_date (order_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_order_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  purchase_order_id BIGINT UNSIGNED NOT NULL,
  inventory_item_id BIGINT UNSIGNED NULL,
  description VARCHAR(200) NOT NULL,
  quantity DECIMAL(14,3) NOT NULL,
  unit VARCHAR(20) NOT NULL DEFAULT 'unit',
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  received_qty DECIMAL(14,3) NOT NULL DEFAULT 0,
  line_total DECIMAL(14,2) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_pol_po FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_pol_item FOREIGN KEY (inventory_item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT,
  INDEX idx_pol_po (purchase_order_id),
  INDEX idx_pol_item (inventory_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sales_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  so_number VARCHAR(40) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  order_date DATE NOT NULL,
  delivery_date DATE NULL,
  status ENUM('draft','confirmed','delivered','invoiced','paid','cancelled') NOT NULL DEFAULT 'draft',
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
  tax DECIMAL(14,2) NOT NULL DEFAULT 0,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_so_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_so_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
  INDEX idx_so_farm (farm_id),
  INDEX idx_so_customer (customer_id),
  INDEX idx_so_status (status),
  INDEX idx_so_date (order_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sales_order_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sales_order_id BIGINT UNSIGNED NOT NULL,
  harvest_id BIGINT UNSIGNED NULL,
  inventory_item_id BIGINT UNSIGNED NULL,
  description VARCHAR(200) NOT NULL,
  quantity_kg DECIMAL(14,2) NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(14,2) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_sol_so FOREIGN KEY (sales_order_id) REFERENCES sales_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_sol_harvest FOREIGN KEY (harvest_id) REFERENCES harvests(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sol_item FOREIGN KEY (inventory_item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT,
  INDEX idx_sol_so (sales_order_id),
  INDEX idx_sol_harvest (harvest_id),
  INDEX idx_sol_item (inventory_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transactions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  account_id BIGINT UNSIGNED NOT NULL,
  transaction_date DATE NOT NULL,
  type ENUM('income','expense','transfer') NOT NULL,
  category VARCHAR(80) NOT NULL,
  description VARCHAR(255) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  reference_type ENUM('purchase_order','sale_order','payroll','harvest','manual') NOT NULL DEFAULT 'manual',
  reference_id BIGINT UNSIGNED NULL,
  payment_method VARCHAR(60) NULL,
  counterparty VARCHAR(160) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_transactions_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_transactions_account FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE RESTRICT,
  INDEX idx_transactions_farm (farm_id),
  INDEX idx_transactions_account (account_id),
  INDEX idx_transactions_date (transaction_date),
  INDEX idx_transactions_type (type),
  INDEX idx_transactions_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Inventory, equipment, HR, tasks, communication, system
-- ---------------------------------------------------------------------------
CREATE TABLE inventory_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  inventory_item_id BIGINT UNSIGNED NOT NULL,
  movement_type ENUM('in','out','adjustment') NOT NULL,
  quantity DECIMAL(14,3) NOT NULL,
  unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
  reference_type VARCHAR(60) NULL,
  reference_id BIGINT UNSIGNED NULL,
  movement_date DATE NOT NULL,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_movements_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_movements_item FOREIGN KEY (inventory_item_id) REFERENCES inventory_items(id) ON DELETE RESTRICT,
  INDEX idx_movements_farm (farm_id),
  INDEX idx_movements_item (inventory_item_id),
  INDEX idx_movements_date (movement_date),
  INDEX idx_movements_type (movement_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE equipment (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(160) NOT NULL,
  category VARCHAR(80) NULL,
  make VARCHAR(80) NULL,
  model VARCHAR(80) NULL,
  serial_number VARCHAR(80) NULL,
  purchase_date DATE NULL,
  purchase_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
  useful_life_years INT NOT NULL DEFAULT 8,
  salvage_value DECIMAL(14,2) NOT NULL DEFAULT 0,
  status ENUM('active','maintenance','retired') NOT NULL DEFAULT 'active',
  hours_meter DECIMAL(12,1) NOT NULL DEFAULT 0,
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_equipment_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  INDEX idx_equipment_farm (farm_id),
  INDEX idx_equipment_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE equipment_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  equipment_id BIGINT UNSIGNED NOT NULL,
  log_date DATE NOT NULL,
  log_type ENUM('usage','fuel','repair','maintenance') NOT NULL DEFAULT 'usage',
  hours_used DECIMAL(10,2) NOT NULL DEFAULT 0,
  fuel_liters DECIMAL(10,2) NOT NULL DEFAULT 0,
  cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  description VARCHAR(255) NULL,
  operator_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_eqlogs_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_eqlogs_equipment FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
  CONSTRAINT fk_eqlogs_operator FOREIGN KEY (operator_id) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_eqlogs_farm (farm_id),
  INDEX idx_eqlogs_equipment (equipment_id),
  INDEX idx_eqlogs_operator (operator_id),
  INDEX idx_eqlogs_date (log_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE employees (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  employee_number VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(140) NOT NULL,
  email VARCHAR(160) NULL,
  phone VARCHAR(40) NULL,
  position VARCHAR(100) NULL,
  hourly_rate DECIMAL(10,2) NOT NULL DEFAULT 0,
  hire_date DATE NULL,
  status ENUM('active','on_leave','terminated') NOT NULL DEFAULT 'active',
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_employees_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_employees_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_employees_farm (farm_id),
  INDEX idx_employees_user (user_id),
  INDEX idx_employees_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE crews (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  leader_id BIGINT UNSIGNED NULL,
  description VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_crews_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_crews_leader FOREIGN KEY (leader_id) REFERENCES employees(id) ON DELETE RESTRICT,
  INDEX idx_crews_farm (farm_id),
  INDEX idx_crews_leader (leader_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sop_documents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  category VARCHAR(80) NULL,
  file_path VARCHAR(255) NULL,
  version VARCHAR(20) NOT NULL DEFAULT '1.0',
  description TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_sop_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  INDEX idx_sop_farm (farm_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE crew_members (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  crew_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_crew_members_crew FOREIGN KEY (crew_id) REFERENCES crews(id) ON DELETE CASCADE,
  CONSTRAINT fk_crew_members_employee FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE RESTRICT,
  UNIQUE KEY uq_crew_member (crew_id, employee_id),
  INDEX idx_crew_members_crew (crew_id),
  INDEX idx_crew_members_employee (employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tasks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  description TEXT NULL,
  category VARCHAR(80) NULL,
  priority ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  due_date DATE NOT NULL,
  status ENUM('pending','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
  planting_id BIGINT UNSIGNED NULL,
  field_activity_id BIGINT UNSIGNED NULL,
  sop_document_id BIGINT UNSIGNED NULL,
  completed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_tasks_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_tasks_planting FOREIGN KEY (planting_id) REFERENCES plantings(id) ON DELETE RESTRICT,
  CONSTRAINT fk_tasks_activity FOREIGN KEY (field_activity_id) REFERENCES field_activities(id) ON DELETE RESTRICT,
  CONSTRAINT fk_tasks_sop FOREIGN KEY (sop_document_id) REFERENCES sop_documents(id) ON DELETE RESTRICT,
  INDEX idx_tasks_farm (farm_id),
  INDEX idx_tasks_planting (planting_id),
  INDEX idx_tasks_activity (field_activity_id),
  INDEX idx_tasks_sop (sop_document_id),
  INDEX idx_tasks_status_due (status, due_date),
  INDEX idx_tasks_priority (priority)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE task_assignments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  task_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  crew_id BIGINT UNSIGNED NULL,
  assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  assigned_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_ta_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  CONSTRAINT fk_ta_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ta_crew FOREIGN KEY (crew_id) REFERENCES crews(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ta_assigner FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_ta_task (task_id),
  INDEX idx_ta_user (user_id),
  INDEX idx_ta_crew (crew_id),
  INDEX idx_ta_assigner (assigned_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE time_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NOT NULL,
  task_id BIGINT UNSIGNED NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  work_date DATE NOT NULL,
  hours DECIMAL(6,2) NOT NULL,
  hourly_rate DECIMAL(10,2) NOT NULL DEFAULT 0,
  description VARCHAR(255) NULL,
  approved TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_timelogs_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_timelogs_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE RESTRICT,
  CONSTRAINT fk_timelogs_employee FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE RESTRICT,
  CONSTRAINT fk_timelogs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_timelogs_farm (farm_id),
  INDEX idx_timelogs_task (task_id),
  INDEX idx_timelogs_employee (employee_id),
  INDEX idx_timelogs_user (user_id),
  INDEX idx_timelogs_date (work_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE announcements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NULL,
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  priority ENUM('normal','important','urgent') NOT NULL DEFAULT 'normal',
  audience_type ENUM('all','roles','farms','users') NOT NULL DEFAULT 'all',
  target_roles JSON NULL,
  target_farms JSON NULL,
  target_users JSON NULL,
  status ENUM('draft','scheduled','published','archived') NOT NULL DEFAULT 'draft',
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  publish_at DATETIME NULL,
  expires_at DATETIME NULL,
  attachment_path VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_announcements_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  INDEX idx_announcements_status (status, publish_at),
  INDEX idx_announcements_farm (farm_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE announcement_reads (
  announcement_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (announcement_id, user_id),
  CONSTRAINT fk_ar_announcement FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE,
  CONSTRAINT fk_ar_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_ar_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NULL,
  sender_id BIGINT UNSIGNED NOT NULL,
  subject VARCHAR(180) NULL,
  body TEXT NOT NULL,
  parent_id BIGINT UNSIGNED NULL,
  message_type ENUM('direct','group') NOT NULL DEFAULT 'direct',
  recipient_role_id BIGINT UNSIGNED NULL,
  crew_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_messages_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_messages_parent FOREIGN KEY (parent_id) REFERENCES messages(id) ON DELETE RESTRICT,
  CONSTRAINT fk_messages_role FOREIGN KEY (recipient_role_id) REFERENCES roles(id) ON DELETE RESTRICT,
  CONSTRAINT fk_messages_crew FOREIGN KEY (crew_id) REFERENCES crews(id) ON DELETE RESTRICT,
  INDEX idx_messages_sender (sender_id),
  INDEX idx_messages_parent (parent_id),
  INDEX idx_messages_role (recipient_role_id),
  INDEX idx_messages_crew (crew_id),
  INDEX idx_messages_farm (farm_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE message_recipients (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  message_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_mr_message FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
  CONSTRAINT fk_mr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_mr_message_user (message_id, user_id),
  INDEX idx_mr_user (user_id),
  INDEX idx_mr_message (message_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  farm_id BIGINT UNSIGNED NULL,
  type VARCHAR(60) NOT NULL,
  title VARCHAR(180) NOT NULL,
  body VARCHAR(500) NULL,
  link VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_notifications_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  INDEX idx_notifications_user_read (user_id, is_read),
  INDEX idx_notifications_created (created_at),
  INDEX idx_notifications_farm (farm_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notification_preferences (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  category VARCHAR(60) NOT NULL,
  in_app TINYINT(1) NOT NULL DEFAULT 1,
  email TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_notifpref_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_notifpref_user_category (user_id, category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Community group chat (channels, messages, moderation bans)

CREATE TABLE community_channels (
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

CREATE TABLE community_messages (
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

CREATE TABLE community_bans (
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

-- Bulk SMS campaigns and per-recipient delivery rows

CREATE TABLE sms_campaigns (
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

CREATE TABLE sms_messages (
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

CREATE TABLE settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farm_id BIGINT UNSIGNED NULL,
  setting_key VARCHAR(100) NOT NULL,
  setting_value TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_settings_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE RESTRICT,
  UNIQUE KEY uq_settings_farm_key (farm_id, setting_key),
  INDEX idx_settings_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE media_assets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slot VARCHAR(30) NULL,
  title VARCHAR(160) NOT NULL,
  filename VARCHAR(255) NOT NULL,
  webm_filename VARCHAR(255) NULL,
  poster_filename VARCHAR(255) NULL,
  provider VARCHAR(30) NOT NULL DEFAULT 'local',
  creator VARCHAR(160) NULL,
  source_url VARCHAR(500) NULL,
  license VARCHAR(120) NOT NULL DEFAULT 'Unknown',
  license_url VARCHAR(500) NULL,
  mime_type VARCHAR(60) NOT NULL DEFAULT 'video/mp4',
  width INT NULL,
  height INT NULL,
  duration_seconds DECIMAL(8,2) NULL,
  size_bytes BIGINT UNSIGNED NULL,
  downloaded_at DATETIME NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  INDEX idx_media_slot (slot),
  INDEX idx_media_active (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- activity_log is append-only: UPDATE and DELETE are rejected by triggers.
CREATE TABLE activity_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(40) NOT NULL,
  entity_type VARCHAR(80) NOT NULL,
  entity_id BIGINT UNSIGNED NULL,
  old_values JSON NULL,
  new_values JSON NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_activity_user (user_id),
  INDEX idx_activity_entity (entity_type, entity_id),
  INDEX idx_activity_created (created_at),
  INDEX idx_activity_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sessions_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  email VARCHAR(160) NULL,
  ip_address VARCHAR(45) NOT NULL,
  user_agent VARCHAR(255) NULL,
  event ENUM('login_success','login_failed','logout','lockout') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_sessions_throttle (ip_address, email, event, created_at),
  INDEX idx_sessions_user (user_id),
  INDEX idx_sessions_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Audit-column foreign keys (all RESTRICT) added after every table exists.
-- ---------------------------------------------------------------------------
-- Delimiter-free generated block is expanded explicitly below for clarity.
SET @tables := 'farms,roles,users,permissions,soil_types,seasons,plots,crop_categories,crops,quality_grades,plantings,activity_types,activity_protocols,field_activities,inventory_items,input_applications,harvests,livestock_types,animals,animal_health_records,breeding_records,production_records,feed_types,feed_allocations,accounts,budgets,suppliers,customers,purchase_orders,purchase_order_lines,sales_orders,sales_order_lines,transactions,inventory_movements,equipment,equipment_logs,employees,crews,sop_documents,tasks,task_assignments,time_logs,announcements,messages,notifications,notification_preferences,settings,media_assets';

-- Explicit constraints (portable; no dynamic SQL required).
ALTER TABLE farms ADD CONSTRAINT fk_farms_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_farms_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE roles ADD CONSTRAINT fk_roles_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_roles_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE users ADD CONSTRAINT fk_users_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_users_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE permissions ADD CONSTRAINT fk_permissions_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_permissions_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE soil_types ADD CONSTRAINT fk_soil_types_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_soil_types_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE seasons ADD CONSTRAINT fk_seasons_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_seasons_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE plots ADD CONSTRAINT fk_plots_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_plots_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE crop_categories ADD CONSTRAINT fk_crop_categories_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_crop_categories_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE crops ADD CONSTRAINT fk_crops_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_crops_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE quality_grades ADD CONSTRAINT fk_quality_grades_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_quality_grades_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE plantings ADD CONSTRAINT fk_plantings_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_plantings_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE activity_types ADD CONSTRAINT fk_activity_types_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_activity_types_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE activity_protocols ADD CONSTRAINT fk_protocols_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_protocols_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE field_activities ADD CONSTRAINT fk_activities_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_activities_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE inventory_items ADD CONSTRAINT fk_inventory_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_inventory_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE input_applications ADD CONSTRAINT fk_inputs_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_inputs_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE harvests ADD CONSTRAINT fk_harvests_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_harvests_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE livestock_types ADD CONSTRAINT fk_livestock_types_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_livestock_types_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE animals ADD CONSTRAINT fk_animals_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_animals_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE animal_health_records ADD CONSTRAINT fk_health_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_health_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE breeding_records ADD CONSTRAINT fk_breeding_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_breeding_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE production_records ADD CONSTRAINT fk_production_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_production_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE feed_types ADD CONSTRAINT fk_feed_types_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_feed_types_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE feed_allocations ADD CONSTRAINT fk_feedalloc_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_feedalloc_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE accounts ADD CONSTRAINT fk_accounts_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_accounts_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE budgets ADD CONSTRAINT fk_budgets_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_budgets_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE suppliers ADD CONSTRAINT fk_suppliers_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_suppliers_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE customers ADD CONSTRAINT fk_customers_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_customers_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE purchase_orders ADD CONSTRAINT fk_po_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_po_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE purchase_order_lines ADD CONSTRAINT fk_pol_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_pol_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE sales_orders ADD CONSTRAINT fk_so_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_so_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE sales_order_lines ADD CONSTRAINT fk_sol_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_sol_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE transactions ADD CONSTRAINT fk_transactions_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_transactions_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE inventory_movements ADD CONSTRAINT fk_movements_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_movements_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE equipment ADD CONSTRAINT fk_equipment_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_equipment_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE equipment_logs ADD CONSTRAINT fk_eqlogs_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_eqlogs_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE employees ADD CONSTRAINT fk_employees_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_employees_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE crews ADD CONSTRAINT fk_crews_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_crews_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE sop_documents ADD CONSTRAINT fk_sop_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_sop_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE crew_members ADD CONSTRAINT fk_crew_members_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_crew_members_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE tasks ADD CONSTRAINT fk_tasks_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_tasks_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE task_assignments ADD CONSTRAINT fk_ta_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_ta_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE time_logs ADD CONSTRAINT fk_timelogs_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_timelogs_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE announcements ADD CONSTRAINT fk_announcements_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_announcements_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE messages ADD CONSTRAINT fk_messages_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_messages_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE notifications ADD CONSTRAINT fk_notifications_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_notifications_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE notification_preferences ADD CONSTRAINT fk_notifpref_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_notifpref_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE settings ADD CONSTRAINT fk_settings_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_settings_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE media_assets ADD CONSTRAINT fk_media_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_media_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE community_channels ADD CONSTRAINT fk_comm_channels_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_comm_channels_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE community_messages ADD CONSTRAINT fk_comm_messages_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_comm_messages_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE community_bans ADD CONSTRAINT fk_comm_bans_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_comm_bans_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE sms_campaigns ADD CONSTRAINT fk_sms_campaigns_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_sms_campaigns_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE sms_messages ADD CONSTRAINT fk_sms_messages_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT, ADD CONSTRAINT fk_sms_messages_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE RESTRICT;

DELIMITER $$
CREATE TRIGGER trg_activity_log_no_update BEFORE UPDATE ON activity_log
FOR EACH ROW BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_log is append-only'; END$$
CREATE TRIGGER trg_activity_log_no_delete BEFORE DELETE ON activity_log
FOR EACH ROW BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_log is append-only'; END$$
DELIMITER ;

SET FOREIGN_KEY_CHECKS = 1;
