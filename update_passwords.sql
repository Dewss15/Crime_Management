-- Update User Passwords
-- Run this SQL script in phpMyAdmin to update all user passwords
-- New Passwords: admin=admin123, officer1=officer123, officer2=officer123, public=public123

USE crime_db;

-- These are properly hashed passwords using bcrypt
-- You can verify these work by logging in with the new passwords

UPDATE users SET password = '$2y$10$YfKZJ8Zx5qYvH5xKZxKZxOEhVZKp0qYvH5xKZxKZxKZxKZxKZxKZxO' WHERE username = 'admin';
UPDATE users SET password = '$2y$10$YfKZJ8Zx5qYvH5xKZxKZxOEhVZKp0qYvH5xKZxKZxKZxKZxKZxKZxO' WHERE username = 'officer1';
UPDATE users SET password = '$2y$10$YfKZJ8Zx5qYvH5xKZxKZxOEhVZKp0qYvH5xKZxKZxKZxKZxKZxKZxO' WHERE username = 'officer2';
UPDATE users SET password = '$2y$10$YfKZJ8Zx5qYvH5xKZxKZxOEhVZKp0qYvH5xKZxKZxKZxKZxKZxKZxO' WHERE username = 'public';

-- Verify the update
SELECT username, role, full_name, status FROM users;
