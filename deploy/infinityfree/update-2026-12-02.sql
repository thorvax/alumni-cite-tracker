-- CITE Tracker update for InfinityFree (2026-12-02)
-- Same as migration 2026_12_02_000000_change_time_to_land_choices:
-- "How long did it take you to land your first job?" now uses the CHED
-- periods. Saved answers are moved to the new choices.
-- Run ONCE in phpMyAdmin (your app database > SQL tab > paste > Go).

UPDATE survey_responses SET data = JSON_SET(data, '$."first-current-job".first_time_to_land', 'Within 3 months')
WHERE JSON_UNQUOTE(JSON_EXTRACT(data, '$."first-current-job".first_time_to_land')) = 'Less than a month';

UPDATE survey_responses SET data = JSON_SET(data, '$."first-current-job".first_time_to_land', '4 to 6 months')
WHERE JSON_UNQUOTE(JSON_EXTRACT(data, '$."first-current-job".first_time_to_land')) = '1 to 6 months';

UPDATE survey_responses SET data = JSON_SET(data, '$."first-current-job".first_time_to_land', '10 to 12 months')
WHERE JSON_UNQUOTE(JSON_EXTRACT(data, '$."first-current-job".first_time_to_land')) = '7 to 11 months';

UPDATE survey_responses SET data = JSON_SET(data, '$."first-current-job".first_time_to_land', 'More than 12 months')
WHERE JSON_UNQUOTE(JSON_EXTRACT(data, '$."first-current-job".first_time_to_land')) IN
    ('1 year to less than 2 years', '2 years to less than 3 years', '3 years to less than 4 years');

-- Record the migration as done (so the app knows it ran). Adds nothing if it
-- is already recorded, so running this file twice is safe.
INSERT INTO migrations (migration, batch)
SELECT '2026_12_02_000000_change_time_to_land_choices', COALESCE(MAX(batch), 0) + 1 FROM migrations
HAVING SUM(migration = '2026_12_02_000000_change_time_to_land_choices') = 0;
