# Database migrations

The project ships with the original phpMyAdmin dump at `code_camp_bd_fos.sql`.
Import it into the `code_camp_bd_fos` database described in the project setup
instructions, then apply incremental SQL migrations from the `migrations/`
directory in filename order.

## Applying the integrity and indexes migration

Migration: `migrations/2026-11-29-integrity-and-indexes.sql`

1. Confirm the application is using the intended database (`DB_NAME=code_camp_bd_fos`
   unless deliberately configured otherwise).
2. Take a tested backup and preferably rehearse the migration on a recent staging copy.
3. Run every preflight query at the top of the migration. Duplicate usernames/emails
   and orphaned relationship rows must be reviewed and resolved before continuing.
   Do not automatically delete or merge customer, order, or remark data.
4. Execute the migration once using MySQL 8.0.16+ with the target database selected.
   It converts the seven application tables to `utf8mb4`, adds unique login identifiers,
   adds indexes for common relationship/order-history lookups, and enforces the
   restaurant/category, dish/restaurant, order/customer, and remark/order relationships.
5. Verify the new keys and constraints with `SHOW CREATE TABLE` for each affected table,
   then smoke-test registration, login, menu browsing, checkout, order history, and
   admin CRUD in the configured PHP/MySQL environment.

The foreign keys use `ON DELETE RESTRICT` deliberately: deleting a category,
restaurant, customer, or order that still has dependent records is blocked rather
than silently cascading through historical data. The application currently logs
database delete failures; admin-facing conflict messaging should be improved as a
separate application change.

## Operational notes

- The migration is not part of the original dump and must not be applied repeatedly.
- MySQL DDL can implicitly commit; a surrounding transaction is not a reliable rollback
  strategy. Restore from the backup if a multi-step migration fails partway through.
- The migration has not been executed against a live database in this repository
  workflow. PHP syntax CI does not validate SQL execution or existing production data.
