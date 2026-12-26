-- EstateFlow sample data, based on the names and homes in the design
-- Run schema.sql first. Run this file once, on empty tables.
--
-- Every sample account uses the password: Password123
-- These accounts are for testing on your own computer only.

USE rental_management;
SET NAMES utf8mb4;
SET @password = '$2y$10$LGWwW.aeLwrWb2zXuhE4reHtvoPvuXVyvVik56Ve02j2EAOStN7M2';

START TRANSACTION;

INSERT INTO users (id, role, first_name, last_name, username, email, phone, password_hash, created_at) VALUES
(1,  'admin',    'Admin',  'User',      'admin',            'admin@example.com',  '+252610000100', @password, '2023-01-10 09:00:00'),
(2,  'landlord', 'Helena', 'Marsh',     'helena.marsh',     'helena@example.com', '+252610000101', @password, '2023-02-01 09:00:00'),
(3,  'landlord', 'Daniel', 'Reyes',     'daniel.reyes',     'daniel@example.com', '+252610000102', @password, '2023-02-14 09:00:00'),
(4,  'landlord', 'Amara',  'Nwosu',     'amara.nwosu',      'amara@example.com',  '+252610000103', @password, '2023-03-05 09:00:00'),
(5,  'tenant',   'Layla',  'Osman',     'layla.osman',      'layla@example.com',  '+252610000104', @password, '2023-06-20 09:00:00'),
(6,  'tenant',   'Priya',  'Nair',      'priya.nair',       'priya@example.com',  '+252610000105', @password, '2026-11-02 09:00:00'),
(7,  'tenant',   'Marcus', 'Webb',      'marcus.webb',      'marcus@example.com', '+252610000106', @password, '2026-12-15 09:00:00'),
(8,  'tenant',   'Yusuf',  'Demir',     'yusuf.demir',      'yusuf@example.com',  '+252610000107', @password, '2025-11-18 09:00:00'),
(9,  'tenant',   'Grace',  'Okafor',    'grace.okafor',     'grace@example.com',  '+252610000108', @password, '2026-12-20 09:00:00'),
(10, 'tenant',   'Hannah', 'Lindqvist', 'hannah.lindqvist', 'hannah@example.com', '+252610000109', @password, '2026-12-12 09:00:00'),
(11, 'tenant',   'Tomas',  'Ferreira',  'tomas.ferreira',   'tomas@example.com',  '+252610000110', @password, '2026-12-18 09:00:00'),
(12, 'tenant',   'Rosa',   'Delgado',   'rosa.delgado',     'rosa@example.com',   '+252610000111', @password, '2026-12-10 09:00:00'),
(13, 'tenant',   'Ines',   'Moreau',    'ines.moreau',      'ines@example.com',   '+252610000112', @password, '2026-11-28 09:00:00'),
(14, 'tenant',   'Owen',   'Castell',   'owen.castell',     'owen@example.com',   '+252610000113', @password, '2026-12-22 09:00:00'),
(15, 'tenant',   'Mei',    'Tanaka',    'mei.tanaka',       'mei@example.com',    '+252610000114', @password, '2026-12-23 09:00:00'),
(16, 'tenant',   'Omar',   'Haddad',    'omar.haddad',      'omar@example.com',   '+252610000115', @password, '2026-04-30 09:00:00'),
(17, 'tenant',   'Sofia',  'Berg',      'sofia.berg',       'sofia@example.com',  '+252610000116', @password, '2025-01-25 09:00:00');

INSERT INTO properties (id, landlord_id, title, type, district_id, area, address, rent, bedrooms, bathrooms, floor_area, description, available_from, status, is_open, created_at, updated_at) VALUES
(1,  2, 'Cedar Point Villa',  'Villa',     14, 'Near the main road', 'Villa 2', 6800.00, 4, 3, 310, 'Two-story villa with a pool, a wide terrace and full-height glazing.', NULL, 'occupied', 0, '2026-03-02 10:00:00', '2026-06-01 09:00:00'),
(2,  2, 'Courtyard House',    'House',     6, 'Taleex Area', 'House 18', 3950.00, 3, 2, 185, 'A single-story home arranged around a planted courtyard. The bedrooms sit in the quiet concrete wing. The living room and kitchen share the timber-clad wing, which opens to the garden through full-height glazing.', '2027-01-15', 'available', 1, '2026-10-05 10:00:00', '2026-12-22 14:00:00'),
(3,  3, 'Casa Marina',        'House',     1, 'Near the coast', 'House 7', 5400.00, 4, 3, 280, 'White arched house with a long pool, a few minutes from the coast.', NULL, 'available', 1, '2026-11-10 10:00:00', '2026-12-21 10:00:00'),
(4,  2, 'Larkfield Row 3',    'Townhouse', 5, 'Near the mosque', 'House 3', 2900.00, 3, 2, 140, 'Townhouse with its own front door in the old town.', NULL, 'occupied', 0, '2026-08-14 10:00:00', '2026-12-25 16:10:00'),
(5,  2, 'Foundry Lofts 2A',   'Loft',      7, 'Near the market', 'Building 40, Flat 2A', 2150.00, 1, 1, 74, 'High-ceilinged loft in a converted warehouse. Window repair in progress.', '2027-03-01', 'maintenance', 0, '2026-07-01 10:00:00', '2026-12-19 11:00:00'),
(6,  2, 'Twin Gables',        'House',     3, 'Near the clinic', 'House 9', 3600.00, 3, 2, 210, 'Two dark timber gabled wings joined by a glazed link, set in a lawn.', NULL, 'available', 1, '2026-09-20 10:00:00', '2026-12-20 10:00:00'),
(7,  2, 'Harbour Terrace 4B', 'Apartment', 11, 'Near the coast', 'Building 12, Flat 4B', 2450.00, 2, 1, 88, 'Two-bedroom apartment with a balcony, close to work and transit.', NULL, 'occupied', 0, '2025-12-01 10:00:00', '2026-02-01 09:00:00'),
(8,  4, 'Harbour Terrace 2A', 'Apartment', 11, 'Near the coast', 'Building 12, Flat 2A', 2300.00, 2, 1, 82, 'Bright two-bedroom apartment on the second floor.', NULL, 'available', 1, '2026-10-18 10:00:00', '2026-12-19 10:00:00'),
(9,  3, 'Foundry Lofts 5C',   'Loft',      7, 'Near the market', 'Building 40, Flat 5C', 2250.00, 1, 1, 76, 'Top-floor loft with large steel windows.', NULL, 'available', 1, '2025-10-30 10:00:00', '2026-12-22 09:30:00'),
(10, 4, 'Larkfield Row 1',    'Townhouse', 5, 'Near the mosque', 'House 1', 2850.00, 3, 2, 141, 'End townhouse with a small front garden.', NULL, 'occupied', 0, '2023-05-10 10:00:00', '2025-03-01 09:00:00'),
(11, 4, 'Larkfield Row 4',    'Townhouse', 5, 'Near the mosque', 'House 4', 2950.00, 3, 2, 142, 'White townhouse at the end of the row.', NULL, 'available', 0, '2026-11-25 10:00:00', '2026-12-23 12:00:00'),
(12, 4, 'Harbour Terrace 3A', 'Apartment', 11, 'Near the coast', 'Building 12, Flat 3A', 2400.00, 2, 1, 84, 'Two-bedroom apartment with a corner balcony.', NULL, 'occupied', 0, '2026-10-20 10:00:00', '2026-12-10 09:00:00'),
(13, 3, 'Foundry Lofts 3B',   'Loft',      7, 'Near the market', 'Building 40, Flat 3B', 2100.00, 1, 1, 78, 'No longer listed. Kept for its rental history.', NULL, 'archived', 0, '2024-12-01 10:00:00', '2026-02-10 09:00:00');

INSERT INTO property_images (property_id, file_path, caption, is_cover, sort_order) VALUES
(1,  'assets/images/villa-pool-large.jpg',      'Exterior and pool',              1, 0),
(2,  'assets/images/courtyard-house-large.jpg', 'Courtyard House, exterior',      1, 0),
(2,  'assets/images/living-room-large.jpg',     'Living room with garden glazing', 0, 1),
(2,  'assets/images/bedroom-large.jpg',         'Bedroom with timber slat wall',  0, 2),
(3,  'assets/images/arched-villa-large.jpg',    'Exterior and pool',              1, 0),
(4,  'assets/images/townhouses.jpg',            'Larkfield Row from the street',  1, 0),
(5,  'assets/images/brick-lofts.jpg',           'Foundry Lofts, exterior',        1, 0),
(6,  'assets/images/twin-gables-large.jpg',     'Exterior at dusk',               1, 0),
(7,  'assets/images/apartment-block.jpg',       'Harbour Terrace, exterior',      1, 0),
(8,  'assets/images/apartment-block.jpg',       'Harbour Terrace, exterior',      1, 0),
(9,  'assets/images/brick-lofts.jpg',           'Foundry Lofts, exterior',        1, 0),
(10, 'assets/images/townhouses.jpg',            'Larkfield Row from the street',  1, 0),
(11, 'assets/images/townhouses.jpg',            'Larkfield Row from the street',  1, 0),
(12, 'assets/images/apartment-block.jpg',       'Harbour Terrace, exterior',      1, 0),
(13, 'assets/images/brick-lofts.jpg',           'Foundry Lofts, exterior',        1, 0);

INSERT INTO rental_requests (id, property_id, tenant_id, move_in_date, term_months, message, status, rejection_reason, created_at, decided_at) VALUES
(1,  10, 5,  '2023-08-01', 18, NULL, 'completed', NULL, '2023-07-05 10:00:00', '2023-07-07 10:00:00'),
(2,  13, 5,  '2025-02-01', 12, NULL, 'completed', NULL, '2025-01-04 10:00:00', '2025-01-06 10:00:00'),
(3,  7,  5,  '2026-02-01', 12, NULL, 'completed', NULL, '2026-01-05 10:00:00', '2026-01-06 10:00:00'),
(4,  4,  6,  '2026-12-25', 12, NULL, 'completed', NULL, '2026-12-01 10:00:00', '2026-12-03 10:00:00'),
(5,  9,  8,  '2025-12-23', 12, NULL, 'completed', NULL, '2025-12-02 10:00:00', '2025-12-04 10:00:00'),
(6,  12, 13, '2026-12-10', 12, 'Single occupant, and I can move in within a week.', 'completed', NULL, '2026-12-02 10:00:00', '2026-12-04 10:00:00'),
(7,  1,  16, '2026-06-01', 12, NULL, 'completed', NULL, '2026-05-04 10:00:00', '2026-05-06 10:00:00'),
(8,  10, 17, '2025-03-01', 24, NULL, 'completed', NULL, '2025-02-03 10:00:00', '2025-02-05 10:00:00'),
(9,  3,  7,  '2027-01-01', 6,  'Looking for a six-month stay from January.', 'rejected', 'We are looking for a lease of 12 months or longer.', '2026-12-17 10:00:00', '2026-12-23 15:03:00'),
(10, 5,  12, '2027-03-01', 12, 'I am happy to wait until the window repair is finished.', 'approved', NULL, '2026-12-18 10:00:00', '2026-12-24 11:25:00'),
(11, 11, 5,  '2027-02-01', 12, NULL, 'approved', NULL, '2026-12-20 10:00:00', '2026-12-23 12:00:00'),
(12, 6,  10, '2027-02-01', 12, 'Two adults, no pets. We can move on the first of the month.', 'pending', NULL, '2026-12-20 11:00:00', NULL),
(13, 8,  11, '2027-01-10', 6,  'I need a short lease while my own place is renovated.', 'pending', NULL, '2026-12-19 10:00:00', NULL),
(14, 3,  9,  '2027-01-15', 24, 'We are relocating for work and looking for a long lease near the coast.', 'pending', NULL, '2026-12-21 18:47:00', NULL),
(15, 8,  5,  '2027-02-01', 12, NULL, 'pending', NULL, '2026-12-24 10:00:00', NULL),
(16, 2,  5,  '2027-02-01', 12, 'I work ten minutes from Taleex and would love a quiet home with a garden. Happy to share references from my current landlord.', 'pending', NULL, '2026-12-26 08:42:00', NULL),
(17, 2,  14, '2027-01-15', 12, NULL, 'pending', NULL, '2026-12-23 10:00:00', NULL),
(18, 6,  15, '2027-03-01', 12, NULL, 'pending', NULL, '2026-12-24 12:00:00', NULL);

INSERT INTO rentals (id, request_id, property_id, tenant_id, monthly_rent, start_date, end_date, status, created_at) VALUES
(1, 1, 10, 5,  2650.00, '2023-08-01', '2025-01-31', 'completed', '2023-07-10 10:00:00'),
(2, 2, 13, 5,  2100.00, '2025-02-01', '2026-01-31', 'completed', '2025-01-08 10:00:00'),
(3, 3, 7,  5,  2450.00, '2026-02-01', '2027-01-31', 'active',    '2026-01-08 10:00:00'),
(4, 4, 4,  6,  2900.00, '2026-12-25', '2027-12-24', 'active',    '2026-12-05 10:00:00'),
(5, 5, 9,  8,  2250.00, '2025-12-23', '2026-12-22', 'completed', '2025-12-06 10:00:00'),
(6, 6, 12, 13, 2400.00, '2026-12-10', '2027-12-09', 'active',    '2026-12-05 11:00:00'),
(7, 7, 1,  16, 6800.00, '2026-06-01', '2027-05-31', 'active',    '2026-05-08 10:00:00'),
(8, 8, 10, 17, 2850.00, '2025-03-01', '2027-02-28', 'active',    '2025-02-07 10:00:00');

INSERT INTO notifications (user_id, title, message, link, created_at) VALUES
(1, 'New rental request', 'Layla Osman requested Courtyard House',        'admin/requests.php',    '2026-12-26 08:42:00'),
(1, 'Lease started',      'Priya Nair moved into Larkfield Row 3',        'admin/rentals.php',     '2026-12-25 16:10:00'),
(2, 'New rental request', 'Layla Osman requested Courtyard House',        'landlord/requests.php', '2026-12-26 08:42:00'),
(2, 'Lease ending soon',  'Harbour Terrace 4B ends 31 January 2027',      'landlord/rentals.php',  '2026-12-24 09:00:00'),
(5, 'Request approved',   'Amara Nwosu approved Larkfield Row 4',         'tenant/requests.php',   '2026-12-23 12:00:00'),
(5, 'Lease ending soon',  'Harbour Terrace 4B ends 31 January 2027',      'tenant/rental.php',     '2026-12-24 09:00:00');

INSERT INTO property_amenities (property_id, amenity_id) VALUES
(1, 2), (1, 3), (1, 4), (1, 7), (1, 8), (1, 9),
(2, 1), (2, 2), (2, 3), (2, 4), (2, 5), (2, 6),
(3, 2), (3, 4), (3, 8), (3, 9), (3, 11),
(4, 4), (4, 5), (4, 7),
(5, 3), (5, 4),
(6, 2), (6, 3), (6, 4), (6, 7),
(7, 4), (7, 8), (7, 12),
(8, 4), (8, 8), (8, 12),
(9, 3), (9, 4), (9, 10),
(10, 4), (10, 5), (10, 7),
(11, 4), (11, 5), (11, 6), (11, 7),
(12, 4), (12, 8), (12, 12),
(13, 3), (13, 4);

COMMIT;
