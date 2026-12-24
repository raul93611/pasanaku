-- Migration: add a second admin user.
-- Safe to run more than once: if the email already exists, nothing changes
-- (an existing password is not reset).
INSERT INTO `admins` (`email`, `password_hash`, `nombre`) VALUES
('raul93611@gmail.com', '$2y$10$H/7L5BirKFphs5OodCRpz.ronnOyDcvmbY6wwwPFB2dfM4vhDPnny', 'Raul Velasco')
ON DUPLICATE KEY UPDATE `id` = `id`;
