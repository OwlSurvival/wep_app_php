-- База для PHP-версии (MySQL / MariaDB в MAMP)
CREATE DATABASE IF NOT EXISTS zlata_cats
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE zlata_cats;

CREATE TABLE IF NOT EXISTS cats_data (
    id CHAR(36) PRIMARY KEY,
    name VARCHAR(30) NOT NULL,
    date_time DATETIME NOT NULL,
    type_eat VARCHAR(30) NOT NULL,
    weight_cat DOUBLE NOT NULL,
    weight_eat INT NOT NULL,
    mood_cat INT NOT NULL,
    INDEX idx_cats_data_date (date_time)
);
