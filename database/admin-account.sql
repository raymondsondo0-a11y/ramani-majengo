-- Run once in phpMyAdmin after importing database/bajajiconnect.sql.
-- Temporary admin username: BC-ADMIN-001
-- Change the temporary password immediately after first login.
INSERT INTO users (full_name, phone, email, password_hash, role, is_verified)
SELECT 'BajajiConnect Administrator','BC-ADMIN-001','admin@bajajiconnect.local',
'$2y$12$oIkWrLBzAV6dhW1M/EqnqORo3WIXTesZT2MxyWQAxJB9IChRiUNX.','admin',1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE phone='BC-ADMIN-001');
