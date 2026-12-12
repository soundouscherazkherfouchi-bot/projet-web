-- Run this once on an existing conference_db to update the live conference capacity.
USE conference_db;
UPDATE conference_info
SET capacity = 300;
