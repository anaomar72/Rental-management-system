-- Gives the original sample homes a place in Mogadishu, and the sample accounts a Somali phone number.
-- Only for a database that still has the old sample data. Run update-somalia-locations.sql first.
-- A row is changed only if it still has its original value, so your own homes, accounts and edits stay as they are.
-- The phone numbers are made up. Do not call them.

USE rental_management;
SET NAMES utf8mb4;

START TRANSACTION;

UPDATE properties SET district_id = 14, area = 'Near the main road', address = 'Villa 2', updated_at = updated_at WHERE id = 1 AND address = '2 Cedar Point' AND area = 'Alder Bay';   -- Wadajir
UPDATE properties SET district_id = 6, area = 'Taleex Area', address = 'House 18', updated_at = updated_at WHERE id = 2 AND address = '18 Willow Lane' AND area = 'Millbrook';   -- Hodan
UPDATE properties SET district_id = 1, area = 'Near the coast', address = 'House 7', updated_at = updated_at WHERE id = 3 AND address = '7 Shore Road' AND area = 'Southshore';   -- Abdiaziz
UPDATE properties SET district_id = 5, area = 'Near the mosque', address = 'House 3', updated_at = updated_at WHERE id = 4 AND address = '3 Larkfield Row' AND area = 'Old Town';   -- Hamar-Weyne
UPDATE properties SET district_id = 7, area = 'Near the market', address = 'Building 40, Flat 2A', updated_at = updated_at WHERE id = 5 AND address = 'Flat 2A, 40 Foundry Street' AND area = 'Ironworks';   -- Howl-Wadag
UPDATE properties SET district_id = 3, area = 'Near the clinic', address = 'House 9', updated_at = updated_at WHERE id = 6 AND address = '9 North Field Way' AND area = 'Northfield';   -- Daynile
UPDATE properties SET district_id = 11, area = 'Near the coast', address = 'Building 12, Flat 4B', updated_at = updated_at WHERE id = 7 AND address = 'Flat 4B, 12 Harbour Terrace' AND area = 'Alder Bay';   -- Shangani
UPDATE properties SET district_id = 11, area = 'Near the coast', address = 'Building 12, Flat 2A', updated_at = updated_at WHERE id = 8 AND address = 'Flat 2A, 12 Harbour Terrace' AND area = 'Alder Bay';   -- Shangani
UPDATE properties SET district_id = 7, area = 'Near the market', address = 'Building 40, Flat 5C', updated_at = updated_at WHERE id = 9 AND address = 'Flat 5C, 40 Foundry Street' AND area = 'Ironworks';   -- Howl-Wadag
UPDATE properties SET district_id = 5, area = 'Near the mosque', address = 'House 1', updated_at = updated_at WHERE id = 10 AND address = '1 Larkfield Row' AND area = 'Old Town';   -- Hamar-Weyne
UPDATE properties SET district_id = 5, area = 'Near the mosque', address = 'House 4', updated_at = updated_at WHERE id = 11 AND address = '4 Larkfield Row' AND area = 'Old Town';   -- Hamar-Weyne
UPDATE properties SET district_id = 11, area = 'Near the coast', address = 'Building 12, Flat 3A', updated_at = updated_at WHERE id = 12 AND address = 'Flat 3A, 12 Harbour Terrace' AND area = 'Alder Bay';   -- Shangani
UPDATE properties SET district_id = 7, area = 'Near the market', address = 'Building 40, Flat 3B', updated_at = updated_at WHERE id = 13 AND address = 'Flat 3B, 40 Foundry Street' AND area = 'Ironworks';   -- Howl-Wadag

UPDATE users SET phone = CONCAT('+252610000', SUBSTRING(phone, 9)) WHERE id BETWEEN 1 AND 17 AND phone = CONCAT('+1 555 0', 99 + id);

UPDATE rental_requests SET message = REPLACE(message, 'Millbrook', 'Taleex') WHERE id = 16 AND tenant_id = 5 AND message LIKE 'I work ten minutes from Millbrook%';

COMMIT;
