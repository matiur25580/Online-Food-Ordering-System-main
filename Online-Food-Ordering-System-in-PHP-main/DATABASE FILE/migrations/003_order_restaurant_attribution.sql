-- Add restaurant attribution to order line records.
-- Existing orders cannot always be matched to a restaurant: title snapshots may
-- be duplicated or the original dish may have been renamed/deleted. Keep rs_id
-- nullable for those legacy rows and backfill only unambiguous title matches.
-- Back up the database before applying. Run once after 002_relational_integrity.sql.

-- Review ambiguous legacy title matches; these rows will intentionally remain NULL.
-- SELECT o.o_id, o.title, COUNT(DISTINCT d.rs_id) AS restaurant_count
-- FROM users_orders o
-- JOIN dishes d ON d.title = o.title
-- WHERE o.rs_id IS NULL
-- GROUP BY o.o_id, o.title
-- HAVING COUNT(DISTINCT d.rs_id) > 1;

ALTER TABLE users_orders
    ADD COLUMN rs_id INT DEFAULT NULL AFTER u_id;

UPDATE users_orders AS o
INNER JOIN (
    SELECT title, MIN(rs_id) AS rs_id
    FROM dishes
    GROUP BY title
    HAVING COUNT(DISTINCT rs_id) = 1
) AS unique_dish ON unique_dish.title = o.title
SET o.rs_id = unique_dish.rs_id
WHERE o.rs_id IS NULL;

ALTER TABLE users_orders
    ADD KEY idx_orders_restaurant_date (rs_id, date, o_id),
    ADD CONSTRAINT fk_orders_restaurant
        FOREIGN KEY (rs_id) REFERENCES restaurant (rs_id)
        ON UPDATE CASCADE ON DELETE RESTRICT;
