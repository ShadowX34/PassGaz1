CREATE DATABASE IF NOT EXISTS `gaz34_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `gaz34_db`;

DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `requests`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `login` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `fio` VARCHAR(255) NOT NULL,
    `birth_date` DATE NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `role` VARCHAR(10) DEFAULT 'user'
) ENGINE=InnoDB;

CREATE TABLE `requests` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `transport_type` VARCHAR(50) NOT NULL,
    `start_date` DATE NOT NULL,
    `payment_method` VARCHAR(100) NOT NULL,
    `status` VARCHAR(50) DEFAULT 'Новая',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `reviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `request_id` INT NOT NULL UNIQUE,
    `user_id` INT NOT NULL,
    `comment` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Создание администратора по умолчанию (логин Admin26, пароль Demo20)
INSERT INTO `users` (`login`, `password`, `fio`, `birth_date`, `phone`, `email`, `role`)
VALUES ('Admin26', '$2y$10$/ZB.YZWSFXx7zRpww.3Ogu.O38ERehA3mhzx59Ab4qFeIuLf.mlla', 'Администратор системы', '1990-01-01', '+79999999999', 'admin@passazhiram.rf', 'admin');
