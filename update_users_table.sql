-- update_users_table.sql
-- Run once in phpMyAdmin (SQL tab) on your existing CafeRate database.
-- Adds a password column and makes usernames unique so people can log in.

USE CafeRate;

ALTER TABLE users ADD COLUMN password VARCHAR(255) NULL;

ALTER TABLE users ADD UNIQUE (username);

-- Check the result
DESC users;
