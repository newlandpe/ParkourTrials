-- #!mysql
-- #{ parkour
-- #  { init.records
CREATE TABLE IF NOT EXISTS records (course VARCHAR(32), player VARCHAR(32), time_ms BIGINT, falls BIGINT, PRIMARY KEY (course, player));
-- #  }
-- #  { init.starts
CREATE TABLE IF NOT EXISTS starts (course VARCHAR(32), player VARCHAR(32), period VARCHAR(16), amount BIGINT, PRIMARY KEY (course, player, period));
-- #  }
-- #  { init.stashes
CREATE TABLE IF NOT EXISTS stashes (player VARCHAR(32) PRIMARY KEY, items MEDIUMTEXT);
-- #  }
-- #  { starts.load
-- #    :player string
SELECT course, period, amount FROM starts WHERE player = :player;
-- #  }
-- #  { starts.add
-- #    :course string
-- #    :player string
-- #    :period string
INSERT INTO starts (course, player, period, amount) VALUES (:course, :player, :period, 1)
ON DUPLICATE KEY UPDATE amount = amount + 1;
-- #  }
-- #  { starts.set
-- #    :course string
-- #    :player string
-- #    :period string
-- #    :amount int
REPLACE INTO starts (course, player, period, amount) VALUES (:course, :player, :period, :amount);
-- #  }
-- #  { starts.reset
-- #    :course string
-- #    :player string
DELETE FROM starts WHERE course = :course AND player = :player;
-- #  }
-- #  { records.add
-- #    :course string
-- #    :player string
-- #    :time_ms int
-- #    :falls int
INSERT INTO records (course, player, time_ms, falls) VALUES (:course, :player, :time_ms, :falls)
ON DUPLICATE KEY UPDATE falls = IF(VALUES(time_ms) < time_ms, VALUES(falls), falls), time_ms = LEAST(time_ms, VALUES(time_ms));
-- #  }
-- #  { records.top
-- #    :course string
-- #    :amount int
SELECT course, player, time_ms, falls FROM records WHERE course = :course ORDER BY time_ms LIMIT :amount;
-- #  }
-- #  { course.delete_records
-- #    :course string
DELETE FROM records WHERE course = :course;
-- #  }
-- #  { course.delete_starts
-- #    :course string
DELETE FROM starts WHERE course = :course;
-- #  }
-- #  { stashes.load
-- #    :player string
SELECT items FROM stashes WHERE player = :player;
-- #  }
-- #  { stashes.set
-- #    :player string
-- #    :items string
REPLACE INTO stashes (player, items) VALUES (:player, :items);
-- #  }
-- #  { stashes.delete
-- #    :player string
DELETE FROM stashes WHERE player = :player;
-- #  }
-- #  { dump.records
SELECT * FROM records;
-- #  }
-- #  { clear.records
DELETE FROM records;
-- #  }
-- #  { dump.starts
SELECT * FROM starts;
-- #  }
-- #  { clear.starts
DELETE FROM starts;
-- #  }
-- #  { dump.stashes
SELECT * FROM stashes;
-- #  }
-- #  { clear.stashes
DELETE FROM stashes;
-- #  }
-- #}
