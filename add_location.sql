-- Run once in phpMyAdmin (CafeRate database > SQL tab)
ALTER TABLE cafes ADD COLUMN locationLink VARCHAR(500) NULL AFTER city;

-- Then set each cafe's link, for example:
-- UPDATE cafes SET locationLink = 'https://maps.app.goo.gl/xxxx' WHERE cafeID = 1;
