-- Run once against an existing wbdv_dashboard database created from the older schema.
-- Do not run this after importing the updated wbdv_dashboard.sql; that file already has these changes.
-- Do not run this more than once: the order columns below are added in place.
ALTER TABLE orders
  MODIFY status ENUM('pending','confirmed','in_production','ready_to_ship','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  ADD COLUMN discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER subtotal,
  ADD COLUMN voucher_code VARCHAR(20) DEFAULT NULL AFTER discount_amount,
  ADD COLUMN payment_method ENUM('gcash','maya','cod','card') NOT NULL DEFAULT 'cod' AFTER total,
  ADD COLUMN card_brand VARCHAR(24) DEFAULT NULL AFTER payment_method,
  ADD COLUMN card_last4 CHAR(4) DEFAULT NULL AFTER card_brand,
  ADD COLUMN card_expiry CHAR(5) DEFAULT NULL AFTER card_last4;

CREATE TABLE IF NOT EXISTS support_tickets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED DEFAULT NULL,
  order_id INT UNSIGNED DEFAULT NULL,
  category ENUM('quote','concern','feedback','order_note') NOT NULL,
  subject VARCHAR(160) NOT NULL,
  contact_name VARCHAR(120) NOT NULL,
  contact_email VARCHAR(190) NOT NULL,
  rating TINYINT UNSIGNED DEFAULT NULL,
  status ENUM('open','in_progress','answered','closed') NOT NULL DEFAULT 'open',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_support_user (user_id, created_at),
  KEY idx_support_status (status, updated_at),
  KEY idx_support_email (contact_email),
  CONSTRAINT fk_support_user FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_support_order FOREIGN KEY (order_id) REFERENCES orders (id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT chk_support_rating CHECK (rating IS NULL OR rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id INT UNSIGNED NOT NULL,
  author_user_id INT UNSIGNED DEFAULT NULL,
  author_role ENUM('customer','admin') NOT NULL,
  message TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_support_messages_ticket (ticket_id, created_at),
  CONSTRAINT fk_support_messages_ticket FOREIGN KEY (ticket_id) REFERENCES support_tickets (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_support_messages_user FOREIGN KEY (author_user_id) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
