-- #!sqlite
-- #{ parkour
-- #  { init.records
CREATE TABLE IF NOT EXISTS records (course TEXT, player TEXT, time_ms INTEGER, falls INTEGER, PRIMARY KEY (course, player));
-- #  }
-- #  { init.starts
CREATE TABLE IF NOT EXISTS starts (course TEXT, player TEXT, period TEXT, amount INTEGER, PRIMARY KEY (course, player, period));
-- #  }
-- #  { init.stashes
CREATE TABLE IF NOT EXISTS stashes (player TEXT PRIMARY KEY, items TEXT);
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
ON CONFLICT (course, player, period) DO UPDATE SET amount = amount + 1;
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
ON CONFLICT (course, player) DO UPDATE SET time_ms = excluded.time_ms, falls = excluded.falls WHERE excluded.time_ms < records.time_ms;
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
