-- create database for the Laravel 12 app
CREATE DATABASE IF NOT EXISTS `homestead_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- create app user and grant privileges
GRANT ALL PRIVILEGES ON `homestead_db`.* TO 'homestead'@'%';

FLUSH PRIVILEGES;
