-- update_admin.sql
-- Run once in phpMyAdmin (SQL tab) on your existing CafeRate database.
-- Adds a role to every user: 'user' (default) or 'admin'.

USE CafeRate;

ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') NOT NULL DEFAULT 'user';

-- Make an account an admin. Change 'juan_d' to the username you want.
UPDATE users SET role = 'admin' WHERE username = 'Jeffrey';

-- Check the result
SELECT userID, username, role FROM users;
