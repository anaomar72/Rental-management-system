-- For a database that was made before EstateFlow had Somali locations. Needs MariaDB, which XAMPP uses.
-- It only adds: four tables of places, and new columns that may stay empty. It is safe to run twice.
-- A new installation does not need this file: schema.sql already has everything.

USE rental_management;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS countries (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_countries_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS regions (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    country_id INT UNSIGNED NOT NULL,
    name       VARCHAR(80) NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_regions_name (country_id, name),
    CONSTRAINT fk_regions_country FOREIGN KEY (country_id) REFERENCES countries (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cities (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    region_id INT UNSIGNED NOT NULL,
    name      VARCHAR(80) NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_cities_name (region_id, name),
    CONSTRAINT fk_cities_region FOREIGN KEY (region_id) REFERENCES regions (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS districts (
    id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    city_id INT UNSIGNED NOT NULL,
    name    VARCHAR(80) NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_districts_name (city_id, name),
    CONSTRAINT fk_districts_city FOREIGN KEY (city_id) REFERENCES cities (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- INSERT IGNORE skips a name that is already there, so no place can be added twice.
-- The 20 districts are from the Benadir Regional Administration: https://bra.gov.so/about/
INSERT IGNORE INTO countries (id, name) VALUES (1, 'Somalia');
INSERT IGNORE INTO regions (id, country_id, name) VALUES (1, 1, 'Banaadir');
INSERT IGNORE INTO cities (id, region_id, name) VALUES (1, 1, 'Mogadishu');
INSERT IGNORE INTO districts (id, city_id, name) VALUES
(1, 1, 'Abdiaziz'),
(2, 1, 'Bondhere'),
(3, 1, 'Daynile'),
(4, 1, 'Hamar-Jajab'),
(5, 1, 'Hamar-Weyne'),
(6, 1, 'Hodan'),
(7, 1, 'Howl-Wadag'),
(8, 1, 'Heliwaa'),
(9, 1, 'Kaxda'),
(10, 1, 'Karan'),
(11, 1, 'Shangani'),
(12, 1, 'Shibis'),
(13, 1, 'Waberi'),
(14, 1, 'Wadajir'),
(15, 1, 'Warta Nabada'),
(16, 1, 'Yaqshid'),
(17, 1, 'Darusalam'),
(18, 1, 'Dharkeynley'),
(19, 1, 'Garasbaley'),
(20, 1, 'Gubadley');

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS district_id INT UNSIGNED NULL AFTER avatar,
    ADD COLUMN IF NOT EXISTS area VARCHAR(80) NULL AFTER district_id,
    ADD COLUMN IF NOT EXISTS address VARCHAR(190) NULL AFTER area,
    ADD CONSTRAINT fk_users_district FOREIGN KEY IF NOT EXISTS (district_id) REFERENCES districts (id) ON DELETE RESTRICT;

ALTER TABLE properties
    ADD COLUMN IF NOT EXISTS district_id INT UNSIGNED NULL AFTER type,
    ADD CONSTRAINT fk_properties_district FOREIGN KEY IF NOT EXISTS (district_id) REFERENCES districts (id) ON DELETE RESTRICT;

-- The old postal code may now stay empty. remove-postal-code.sql removes it later.
ALTER TABLE properties MODIFY COLUMN IF EXISTS postal_code VARCHAR(20) NULL;
