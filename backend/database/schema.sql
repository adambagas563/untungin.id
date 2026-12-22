-- =====================================================================
-- Untungin.id - Struktur database MySQL 8
-- Jalankan:  mysql -u root -p < schema.sql
-- =====================================================================
CREATE DATABASE IF NOT EXISTS untungin_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE untungin_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS password_resets, ai_recommendations, saved_calculations, product_costs,
  inventory_movements, transaction_items, transactions, products, categories, businesses, users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. users -------------------------------------------------------------
CREATE TABLE users (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name      VARCHAR(120) NOT NULL,
  email          VARCHAR(190) NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  token_version  INT UNSIGNED NOT NULL DEFAULT 0,   -- dinaikkan saat logout / ganti sandi
  last_login_at  DATETIME NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- 2. businesses --------------------------------------------------------
CREATE TABLE businesses (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  owner_id       BIGINT UNSIGNED NOT NULL,
  name           VARCHAR(150) NOT NULL,
  business_type  VARCHAR(60) NULL,
  phone          VARCHAR(30) NULL,
  plan           ENUM('gratis','pro') NOT NULL DEFAULT 'gratis',
  is_demo        TINYINT(1) NOT NULL DEFAULT 0,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_businesses_owner (owner_id),
  CONSTRAINT fk_businesses_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. categories --------------------------------------------------------
CREATE TABLE categories (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  business_id  BIGINT UNSIGNED NOT NULL,
  name         VARCHAR(80) NOT NULL,
  type         ENUM('income','expense') NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories (business_id, type, name),
  CONSTRAINT fk_categories_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. products ----------------------------------------------------------
CREATE TABLE products (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  business_id       BIGINT UNSIGNED NOT NULL,
  sku               VARCHAR(40) NOT NULL,
  name              VARCHAR(150) NOT NULL,
  product_category  VARCHAR(80) NULL,
  unit              VARCHAR(20) NOT NULL DEFAULT 'buah',
  stock             DECIMAL(15,3) NOT NULL DEFAULT 0,
  min_stock         DECIMAL(15,3) NOT NULL DEFAULT 0,
  cost_price        DECIMAL(15,2) NOT NULL DEFAULT 0,   -- harga modal
  sell_price        DECIMAL(15,2) NOT NULL DEFAULT 0,   -- harga jual
  notes             VARCHAR(500) NULL,
  is_active         TINYINT(1) NOT NULL DEFAULT 1,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_sku (business_id, sku),
  KEY idx_products_name (business_id, name),
  KEY idx_products_stock (business_id, is_active, stock),
  CONSTRAINT fk_products_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_products_stock CHECK (stock >= 0)
) ENGINE=InnoDB;

-- 5. transactions ------------------------------------------------------
CREATE TABLE transactions (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  business_id       BIGINT UNSIGNED NOT NULL,
  category_id       BIGINT UNSIGNED NOT NULL,
  type              ENUM('income','expense') NOT NULL,
  transaction_date  DATE NOT NULL,
  description       VARCHAR(255) NOT NULL,
  amount            DECIMAL(15,2) NOT NULL,
  payment_method    ENUM('tunai','transfer','qris','e_wallet','lainnya') NOT NULL DEFAULT 'tunai',
  notes             VARCHAR(1000) NULL,
  created_by        BIGINT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tx_business_date (business_id, transaction_date),
  KEY idx_tx_business_type_date (business_id, type, transaction_date),
  KEY idx_tx_category (category_id),
  CONSTRAINT fk_tx_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_tx_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_tx_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT chk_tx_amount CHECK (amount > 0)
) ENGINE=InnoDB;

-- 6. transaction_items -------------------------------------------------
CREATE TABLE transaction_items (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  transaction_id  BIGINT UNSIGNED NOT NULL,
  product_id      BIGINT UNSIGNED NULL,
  product_name    VARCHAR(150) NOT NULL,
  quantity        DECIMAL(15,3) NOT NULL,
  unit_price      DECIMAL(15,2) NOT NULL,
  subtotal        DECIMAL(15,2) NOT NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_items_tx (transaction_id),
  KEY idx_items_product (product_id),
  CONSTRAINT fk_items_tx FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  CONSTRAINT chk_items_qty CHECK (quantity > 0)
) ENGINE=InnoDB;

-- 7. inventory_movements -----------------------------------------------
CREATE TABLE inventory_movements (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  business_id     BIGINT UNSIGNED NOT NULL,
  product_id      BIGINT UNSIGNED NOT NULL,
  transaction_id  BIGINT UNSIGNED NULL,
  movement_type   ENUM('in','out','adjustment') NOT NULL,
  quantity        DECIMAL(15,3) NOT NULL,            -- selalu positif (besar perubahan)
  stock_before    DECIMAL(15,3) NOT NULL,
  stock_after     DECIMAL(15,3) NOT NULL,
  reason          VARCHAR(40) NOT NULL DEFAULT 'manual',  -- initial | purchase | sale | manual | adjustment
  notes           VARCHAR(255) NULL,
  created_by      BIGINT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_mov_product (product_id, created_at),
  KEY idx_mov_business (business_id, created_at),
  KEY idx_mov_tx (transaction_id),
  CONSTRAINT fk_mov_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_mov_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_mov_tx FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL,
  CONSTRAINT fk_mov_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 9. saved_calculations (dibuat sebelum product_costs karena direferensikan) ----
CREATE TABLE saved_calculations (
  id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  business_id           BIGINT UNSIGNED NOT NULL,
  product_id            BIGINT UNSIGNED NULL,
  product_name          VARCHAR(150) NOT NULL,
  raw_material_cost     DECIMAL(15,2) NOT NULL DEFAULT 0,
  production_cost       DECIMAL(15,2) NOT NULL DEFAULT 0,
  packaging_cost        DECIMAL(15,2) NOT NULL DEFAULT 0,
  operational_cost      DECIMAL(15,2) NOT NULL DEFAULT 0,
  quantity              DECIMAL(15,3) NOT NULL,
  unit                  VARCHAR(20) NOT NULL DEFAULT 'buah',
  selling_price         DECIMAL(15,2) NOT NULL DEFAULT 0,
  target_margin_percent DECIMAL(6,2) NOT NULL DEFAULT 40,
  total_cost            DECIMAL(15,2) NOT NULL,
  hpp_per_unit          DECIMAL(15,2) NOT NULL,
  profit_per_unit       DECIMAL(15,2) NOT NULL,
  margin_percent        DECIMAL(8,2) NOT NULL,
  recommended_price     DECIMAL(15,2) NOT NULL,
  revenue               DECIMAL(15,2) NOT NULL,
  gross_profit          DECIMAL(15,2) NOT NULL,
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_calc_business (business_id, created_at),
  CONSTRAINT fk_calc_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_calc_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 8. product_costs -----------------------------------------------------
CREATE TABLE product_costs (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  business_id     BIGINT UNSIGNED NOT NULL,
  product_id      BIGINT UNSIGNED NOT NULL,
  calculation_id  BIGINT UNSIGNED NULL,
  cost_type       ENUM('bahan_baku','produksi','kemasan','operasional') NOT NULL,
  amount          DECIMAL(15,2) NOT NULL,            -- biaya per satuan produk
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pc_product (product_id),
  CONSTRAINT fk_pc_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_pc_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_pc_calc FOREIGN KEY (calculation_id) REFERENCES saved_calculations(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 10. ai_recommendations -----------------------------------------------
CREATE TABLE ai_recommendations (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  business_id    BIGINT UNSIGNED NOT NULL,
  category       VARCHAR(30) NOT NULL,             -- stok | harga | pengeluaran | penjualan | laba | umum
  priority       TINYINT UNSIGNED NOT NULL DEFAULT 3,  -- 1 paling penting
  title          VARCHAR(200) NOT NULL,
  body           TEXT NOT NULL,
  action_label   VARCHAR(60) NULL,
  action_url     VARCHAR(120) NULL,
  source         ENUM('rules','llm') NOT NULL DEFAULT 'rules',
  data_snapshot  JSON NULL,
  is_dismissed   TINYINT(1) NOT NULL DEFAULT 0,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ai_business (business_id, created_at),
  CONSTRAINT fk_ai_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 11. password_resets --------------------------------------------------
CREATE TABLE password_resets (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       BIGINT UNSIGNED NOT NULL,
  token_hash    CHAR(64) NOT NULL,                  -- SHA-256 dari token; token asli tidak disimpan
  expires_at    DATETIME NOT NULL,
  used_at       DATETIME NULL,
  requested_ip  VARCHAR(45) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pr_token (token_hash),
  KEY idx_pr_user (user_id),
  CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
