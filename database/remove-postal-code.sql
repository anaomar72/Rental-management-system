-- Removes the old postal code column. Somalia does not need postal codes.
-- THIS DELETES THE SAVED POSTAL CODES. Make a backup first, and run update-somalia-locations.sql before this file.
-- Safe to run twice.

USE rental_management;

ALTER TABLE properties DROP COLUMN IF EXISTS postal_code;
