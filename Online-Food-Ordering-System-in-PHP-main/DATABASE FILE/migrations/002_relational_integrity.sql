-- MySQL 8.0+ migration for existing installations.
-- BACK UP THE DATABASE FIRST. Review and resolve every row returned by these
-- preflight queries before running the ALTER TABLE statements below.
--
-- Duplicate admin email addresses:
-- SELECT email, COUNT(*) AS duplicates FROM admin GROUP BY email HAVING COUNT(*) > 1;
--
-- Duplicate customer usernames (comparison follows the column collation):
-- SELECT username, COUNT(*) AS duplicates FROM users GROUP BY username HAVING COUNT(*) > 1;
--
-- Duplicate customer email addresses:
-- SELECT email, COUNT(*) AS duplicates FROM users GROUP BY email HAVING COUNT(*) > 1;
--
-- Restaurants with missing categories:
-- SELECT r.rs_id FROM restaurant r LEFT JOIN res_category c ON c.c_id = r.c_id WHERE c.c_id IS NULL;
--
-- Dishes with missing restaurants:
-- SELECT d.d_id FROM dishes d LEFT JOIN restaurant r ON r.rs_id = d.rs_id WHERE r.rs_id IS NULL;
--
-- Orders with missing customers:
-- SELECT o.o_id FROM users_orders o LEFT JOIN users u ON u.u_id = o.u_id WHERE u.u_id IS NULL;
--
-- Remarks with missing orders:
-- SELECT m.id FROM remark m LEFT JOIN users_orders o ON o.o_id = m.frm_id WHERE o.o_id IS NULL;
--
-- Apply this migration only after all preflight queries return zero rows.
-- This migration is intentionally a one-time DDL migration, not re-runnable.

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

ALTER TABLE admin
    ADD UNIQUE KEY uq_admin_email (email);

ALTER TABLE users
    ADD UNIQUE KEY uq_users_username (username),
    ADD UNIQUE KEY uq_users_email (email);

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
    ADD KEY idx_users_orders_customer_date (u_id, date, o_id),
    ADD CONSTRAINT fk_orders_customer
        FOREIGN KEY (u_id) REFERENCES users (u_id)
        ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE remark
    ADD KEY idx_remark_order_history (frm_id, remarkDate, id),
    ADD CONSTRAINT fk_remark_order
        FOREIGN KEY (frm_id) REFERENCES users_orders (o_id)
        ON UPDATE CASCADE ON DELETE RESTRICT;
