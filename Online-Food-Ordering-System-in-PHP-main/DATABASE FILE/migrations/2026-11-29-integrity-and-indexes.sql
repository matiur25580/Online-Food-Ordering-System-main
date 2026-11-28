-- Online Food Ordering System: relational integrity and query indexes
-- Target: MySQL 8.0.16+ (InnoDB). Select the existing application database first.
-- Back up the database and run the preflight queries below before applying this migration.
-- This migration intentionally uses RESTRICT deletes to preserve order/history records.
--
-- PREFLIGHT: every query below must return zero rows before proceeding.
-- Duplicate admin usernames/emails:
-- SELECT username, COUNT(*) AS total FROM admin GROUP BY username HAVING COUNT(*) > 1;
-- SELECT email, COUNT(*) AS total FROM admin GROUP BY email HAVING COUNT(*) > 1;
-- Duplicate customer usernames/emails:
-- SELECT username, COUNT(*) AS total FROM users GROUP BY username HAVING COUNT(*) > 1;
-- SELECT email, COUNT(*) AS total FROM users GROUP BY email HAVING COUNT(*) > 1;
-- Orphaned menu items:
-- SELECT d.d_id, d.rs_id FROM dishes d LEFT JOIN restaurant r ON r.rs_id = d.rs_id WHERE r.rs_id IS NULL;
-- Orphaned restaurants:
-- SELECT r.rs_id, r.c_id FROM restaurant r LEFT JOIN res_category c ON c.c_id = r.c_id WHERE c.c_id IS NULL;
-- Orphaned orders:
-- SELECT o.o_id, o.u_id FROM users_orders o LEFT JOIN users u ON u.u_id = o.u_id WHERE u.u_id IS NULL;
-- Orphaned remarks:
-- SELECT m.id, m.frm_id FROM remark m LEFT JOIN users_orders o ON o.o_id = m.frm_id WHERE o.o_id IS NULL;
--
-- Resolve any returned rows deliberately; do not delete production data just to make
-- this migration pass. Run the migration once, in order, after preflight is clean.

-- Match the application's utf8mb4 connection and support full Unicode text.
ALTER TABLE admin
  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE res_category
  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE restaurant
  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE dishes
  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE users
  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE users_orders
  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE remark
  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Login uniqueness. Existing primary keys are retained.
ALTER TABLE admin
  ADD UNIQUE KEY uq_admin_username (username),
  ADD UNIQUE KEY uq_admin_email (email);
ALTER TABLE users
  ADD UNIQUE KEY uq_users_username (username),
  ADD UNIQUE KEY uq_users_email (email);

-- Foreign-key supporting indexes and relationships.
ALTER TABLE restaurant
  ADD KEY idx_restaurant_category (c_id),
  ADD CONSTRAINT fk_restaurant_category
    FOREIGN KEY (c_id) REFERENCES res_category (c_id)
    ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE dishes
  ADD KEY idx_dishes_restaurant (rs_id),
  ADD CONSTRAINT fk_dishes_restaurant
    FOREIGN KEY (rs_id) REFERENCES restaurant (rs_id)
    ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE users_orders
  ADD KEY idx_users_orders_user_date (u_id, date),
  ADD CONSTRAINT fk_users_orders_user
    FOREIGN KEY (u_id) REFERENCES users (u_id)
    ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE remark
  ADD KEY idx_remark_order_date (frm_id, remarkDate),
  ADD CONSTRAINT fk_remark_order
    FOREIGN KEY (frm_id) REFERENCES users_orders (o_id)
    ON UPDATE CASCADE ON DELETE RESTRICT;
