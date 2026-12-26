-- EstateFlow database structure
-- Run this file first, then seed.sql.
--
-- This file never deletes anything. If the tables already exist, it stops with an error.

CREATE DATABASE IF NOT EXISTS rental_management
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE rental_management;

-- Places. A district belongs to a city, a city to a region, and a region to a country.
-- To add another city later, add rows here. No PHP code has to change.
CREATE TABLE countries (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_countries_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE regions (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    country_id INT UNSIGNED NOT NULL,
    name       VARCHAR(80) NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_regions_name (country_id, name),
    CONSTRAINT fk_regions_country FOREIGN KEY (country_id) REFERENCES countries (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cities (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    region_id INT UNSIGNED NOT NULL,
    name      VARCHAR(80) NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_cities_name (region_id, name),
    CONSTRAINT fk_cities_region FOREIGN KEY (region_id) REFERENCES regions (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE districts (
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

-- 1. Everyone who can log in: admins, landlords and tenants.
CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    role          ENUM('admin', 'landlord', 'tenant') NOT NULL,
    first_name    VARCHAR(60)  NOT NULL,
    last_name     VARCHAR(60)  NOT NULL,
    sex           ENUM('female', 'male', 'unspecified') NULL,
    username      VARCHAR(40)  NOT NULL,
    email         VARCHAR(190) NOT NULL,
    phone         VARCHAR(30)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,              -- never the real password
    avatar        VARCHAR(255) NULL,                  -- file path, or NULL to show initials
    district_id   INT UNSIGNED NULL,                  -- where the person lives; NULL if not given
    area          VARCHAR(80)  NULL,                  -- neighborhood
    address       VARCHAR(190) NULL,                  -- street, building or house details
    status        ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role),
    CONSTRAINT fk_users_district FOREIGN KEY (district_id) REFERENCES districts (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 2. Homes that landlords list for rent.
CREATE TABLE properties (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    landlord_id    INT UNSIGNED NOT NULL,
    title          VARCHAR(120) NOT NULL,
    type           ENUM('House', 'Villa', 'Apartment', 'Townhouse', 'Loft') NOT NULL,
    district_id    INT UNSIGNED NULL,                 -- the city, region and country follow from it
    area           VARCHAR(80)  NOT NULL,             -- neighborhood, for example Taleex Area
    address        VARCHAR(190) NOT NULL,             -- street, building or house details; not shown to the public
    rent           DECIMAL(10,2) NOT NULL,            -- US dollars per month
    bedrooms       TINYINT UNSIGNED  NOT NULL,
    bathrooms      TINYINT UNSIGNED  NOT NULL,
    floor_area     SMALLINT UNSIGNED NOT NULL,        -- square metres
    description    TEXT NULL,
    available_from DATE NULL,                         -- NULL means now
    status         ENUM('available', 'occupied', 'maintenance', 'archived') NOT NULL DEFAULT 'available',
    is_open        TINYINT(1) NOT NULL DEFAULT 1,     -- the "Open to requests" switch
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_properties_landlord (landlord_id),
    KEY idx_properties_status (status, is_open),
    KEY idx_properties_area (area),
    CONSTRAINT fk_properties_landlord FOREIGN KEY (landlord_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_properties_district FOREIGN KEY (district_id) REFERENCES districts (id) ON DELETE RESTRICT,
    CONSTRAINT chk_properties_rent CHECK (rent > 0)
) ENGINE=InnoDB;

-- 3. Photos of each property. Deleting a property deletes its photo rows.
CREATE TABLE property_images (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    property_id INT UNSIGNED NOT NULL,
    file_path   VARCHAR(255) NOT NULL,                -- starts from the project folder
    caption     VARCHAR(120) NULL,
    is_cover    TINYINT(1) NOT NULL DEFAULT 0,
    sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,

    PRIMARY KEY (id),
    KEY idx_images_property (property_id, sort_order),
    CONSTRAINT fk_images_property FOREIGN KEY (property_id) REFERENCES properties (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. A tenant asking to rent a home.
--    pending   -> waiting for the landlord
--    approved  -> the landlord said yes, the tenant has not accepted the lease yet
--    completed -> the tenant accepted, so a row was added to rentals
--    rejected  -> the landlord said no
--    withdrawn -> the tenant cancelled
CREATE TABLE rental_requests (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    property_id      INT UNSIGNED NOT NULL,
    tenant_id        INT UNSIGNED NOT NULL,
    move_in_date     DATE NOT NULL,
    term_months      TINYINT UNSIGNED NOT NULL,
    message          TEXT NULL,
    status           ENUM('pending', 'approved', 'rejected', 'completed', 'withdrawn') NOT NULL DEFAULT 'pending',
    rejection_reason VARCHAR(500) NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at       DATETIME NULL,

    PRIMARY KEY (id),
    KEY idx_requests_property (property_id, status),
    KEY idx_requests_tenant (tenant_id, status),
    KEY idx_requests_status (status, created_at),
    CONSTRAINT fk_requests_property FOREIGN KEY (property_id) REFERENCES properties (id) ON DELETE CASCADE,
    CONSTRAINT fk_requests_tenant   FOREIGN KEY (tenant_id)   REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_requests_term CHECK (term_months > 0)
) ENGINE=InnoDB;

-- 5. Leases, both current and past.
--    RESTRICT means the database refuses to delete a user, property or request that has a rental.
CREATE TABLE rentals (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id   INT UNSIGNED NOT NULL,
    property_id  INT UNSIGNED NOT NULL,
    tenant_id    INT UNSIGNED NOT NULL,
    monthly_rent DECIMAL(10,2) NOT NULL,              -- the price agreed at the time
    start_date   DATE NOT NULL,
    end_date     DATE NOT NULL,
    status       ENUM('active', 'completed') NOT NULL DEFAULT 'active',
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_rentals_request (request_id),       -- one request can only become one rental
    KEY idx_rentals_property (property_id, status),
    KEY idx_rentals_tenant (tenant_id, status),
    KEY idx_rentals_end (status, end_date),
    CONSTRAINT fk_rentals_request  FOREIGN KEY (request_id)  REFERENCES rental_requests (id) ON DELETE RESTRICT,
    CONSTRAINT fk_rentals_property FOREIGN KEY (property_id) REFERENCES properties (id) ON DELETE RESTRICT,
    CONSTRAINT fk_rentals_tenant   FOREIGN KEY (tenant_id)   REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT chk_rentals_dates CHECK (end_date > start_date)
) ENGINE=InnoDB;

-- 6. Messages under the bell icon.
CREATE TABLE notifications (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    title      VARCHAR(120) NOT NULL,
    message    VARCHAR(255) NOT NULL,
    link       VARCHAR(255) NULL,                     -- page to open, for example landlord/requests.php
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_notifications_user (user_id, is_read, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. "Remember me" logins. The browser keeps the real token, we only keep its hash.
CREATE TABLE remember_tokens (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    selector   CHAR(24) NOT NULL,                     -- finds the row
    token_hash CHAR(64) NOT NULL,                     -- proves the browser is genuine (SHA-256)
    expires_at DATETIME NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_tokens_selector (selector),
    KEY idx_tokens_user (user_id),
    CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Wrong passwords, used to slow down someone who is guessing.
CREATE TABLE login_attempts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username     VARCHAR(40) NOT NULL,
    ip_address   VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_attempts_lookup (username, ip_address, attempted_at)
) ENGINE=InnoDB;

-- 9. The features a home can have, shown under "What it has".
CREATE TABLE amenities (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(60) NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_amenities_name (name)
) ENGINE=InnoDB;

-- 10. Which home has which feature. One home has many features, and one feature is in many homes.
CREATE TABLE property_amenities (
    property_id INT UNSIGNED NOT NULL,
    amenity_id  INT UNSIGNED NOT NULL,

    PRIMARY KEY (property_id, amenity_id),
    KEY idx_property_amenities_amenity (amenity_id),
    CONSTRAINT fk_pa_property FOREIGN KEY (property_id) REFERENCES properties (id) ON DELETE CASCADE,
    CONSTRAINT fk_pa_amenity  FOREIGN KEY (amenity_id)  REFERENCES amenities (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- The list to choose from. The app needs it, so it is here and not in seed.sql.
INSERT INTO amenities (id, name) VALUES
(1, 'Planted courtyard'), (2, 'Off-street parking'), (3, 'Full-height glazing'), (4, 'Fitted kitchen'),
(5, 'Laundry room'), (6, 'Pets by agreement'), (7, 'Garden'), (8, 'Balcony or terrace'),
(9, 'Swimming pool'), (10, 'Furnished'), (11, 'Air conditioning'), (12, 'Elevator');

-- 11. Forgotten passwords: who asked for help, and the code an admin created.
CREATE TABLE password_resets (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    requested_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    code_hash       VARCHAR(255) NULL,                -- never the real code; NULL until an admin creates one
    code_expires_at DATETIME NULL,
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,

    PRIMARY KEY (id),
    UNIQUE KEY uq_resets_user (user_id),              -- one open request for each account
    CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;
