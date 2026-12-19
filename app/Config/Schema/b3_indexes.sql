-- Extra indexes for the B3 database that XLRstats reads.
-- B3 creates these tables without them; on a big database the leagues, player pages,
-- "last seen" / M.I.A. lists and the Activity tab then read whole tables.
--
-- Safe to run more than once (MariaDB 10.1.4+: IF NOT EXISTS). Run it on the B3 database:
--   mysql -u <user> -p <b3_database> < b3_indexes.sql

-- leagues: skill range + order by skill
CREATE INDEX IF NOT EXISTS xlr_skill ON xlr_playerstats (skill);
CREATE INDEX IF NOT EXISTS xlr_hide_skill ON xlr_playerstats (hide, skill);

-- leagues (max days), last seen, M.I.A.
CREATE INDEX IF NOT EXISTS xlr_time_edit ON clients (time_edit);
CREATE INDEX IF NOT EXISTS xlr_connections ON clients (connections);

-- player page: Activity tab (one row per connection, the biggest table)
CREATE INDEX IF NOT EXISTS xlr_guid ON xlr_ctime (guid);

-- player page: History tab
CREATE INDEX IF NOT EXISTS xlr_client ON xlr_history_weekly (client_id);
CREATE INDEX IF NOT EXISTS xlr_client ON xlr_history_monthly (client_id);

-- hidden banned players (leagues), penalties page
CREATE INDEX IF NOT EXISTS xlr_client_type ON penalties (client_id, type, inactive);
