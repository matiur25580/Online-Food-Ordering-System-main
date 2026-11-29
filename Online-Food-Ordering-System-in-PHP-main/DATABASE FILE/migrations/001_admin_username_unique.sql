-- Apply once to an existing installation after backing up the database.
-- Resolve any duplicate admin.username values before applying this constraint.
ALTER TABLE admin
    ADD UNIQUE KEY uq_admin_username (username);
