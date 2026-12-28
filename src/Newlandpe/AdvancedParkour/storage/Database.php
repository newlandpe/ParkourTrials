<?php

/*
 *
 *     _       _                               _ ____            _
 *    / \   __| |_   ____ _ _ __   ___ ___  __| |  _ \ __ _ _ __| | _____  _   _ _ __
 *   / _ \ / _` \ \ / / _` | '_ \ / __/ _ \/ _` | |_) / _` | '__| |/ / _ \| | | | '__|
 *  / ___ \ (_| |\ V / (_| | | | | (_|  __/ (_| |  __/ (_| | |  |   < (_) | |_| | |
 * /_/   \_\__,_| \_/ \__,_|_| |_|\___\___|\__,_|_|   \__,_|_|  |_|\_\___/ \__,_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the CSSM Unlimited License v2.0.
 *
 * This license permits unlimited use, modification, and distribution
 * for any purpose while maintaining authorship attribution.
 *
 * The software is provided "as is" without warranty of any kind.
 *
 * @author Serhii Cherneha
 * @link https://chernega.eu.org/
 *
 *
 */

declare(strict_types=1);

namespace Newlandpe\AdvancedParkour\storage;

final class Database {
	private \SQLite3 $db;

	public function __construct(string $file) {
		$this->db = new \SQLite3($file);
		$this->db->enableExceptions(true);
		$this->db->exec("CREATE TABLE IF NOT EXISTS records (course TEXT, player TEXT, time_ms INTEGER, falls INTEGER, PRIMARY KEY (course, player))");
		$this->db->exec("CREATE TABLE IF NOT EXISTS starts (course TEXT, player TEXT, period TEXT, amount INTEGER, PRIMARY KEY (course, player, period))");
		$this->db->exec("CREATE TABLE IF NOT EXISTS stashes (player TEXT PRIMARY KEY, items BLOB)");
	}

	/** @param list<string|int> $params */
	private function query(string $sql, array $params) : \SQLite3Result {
		$statement = $this->db->prepare($sql);
		if ($statement === false) {
			throw new \RuntimeException($this->db->lastErrorMsg());
		}
		foreach ($params as $i => $value) {
			$statement->bindValue($i + 1, $value);
		}
		$result = $statement->execute();
		if ($result === false) {
			throw new \RuntimeException($this->db->lastErrorMsg());
		}
		return $result;
	}

	public function getStarts(string $course, string $player, string $period) : int {
		$row = $this->query("SELECT amount FROM starts WHERE course = ? AND player = ? AND period = ?", [$course, strtolower($player), $period])->fetchArray(SQLITE3_ASSOC);
		return $row === false ? 0 : (int) $row["amount"];
	}

	public function addStart(string $course, string $player, string $period) : void {
		$this->query("INSERT INTO starts VALUES (?, ?, ?, 1) ON CONFLICT (course, player, period) DO UPDATE SET amount = amount + 1", [$course, strtolower($player), $period]);
	}

	public function resetStarts(string $course, string $player) : void {
		$this->query("DELETE FROM starts WHERE course = ? AND player = ?", [$course, strtolower($player)]);
	}

	/** Keeps only the best time of a player */
	public function addRecord(string $course, string $player, int $timeMs, int $falls) : void {
		$this->query(
			"INSERT INTO records VALUES (?, ?, ?, ?) ON CONFLICT (course, player) DO UPDATE SET time_ms = excluded.time_ms, falls = excluded.falls WHERE excluded.time_ms < records.time_ms",
			[$course, strtolower($player), $timeMs, $falls]
		);
	}

	/** @return list<array{player: string, time_ms: int, falls: int}> */
	public function getTop(string $course, int $limit = 10) : array {
		$result = $this->query("SELECT player, time_ms, falls FROM records WHERE course = ? ORDER BY time_ms LIMIT ?", [$course, $limit]);
		$rows = [];
		while (($row = $result->fetchArray(SQLITE3_ASSOC)) !== false) {
			$rows[] = ["player" => (string) $row["player"], "time_ms" => (int) $row["time_ms"], "falls" => (int) $row["falls"]];
		}
		return $rows;
	}

	public function deleteCourse(string $course) : void {
		$this->query("DELETE FROM records WHERE course = ?", [$course]);
		$this->query("DELETE FROM starts WHERE course = ?", [$course]);
	}

	/** Remembers hotbar items replaced by parkour items, so a crash does not lose them */
	public function stash(string $player, string $items) : void {
		$this->query("REPLACE INTO stashes VALUES (?, ?)", [strtolower($player), base64_encode($items)]);
	}

	public function takeStash(string $player) : ?string {
		$row = $this->query("SELECT items FROM stashes WHERE player = ?", [strtolower($player)])->fetchArray(SQLITE3_ASSOC);
		if ($row === false) {
			return null;
		}
		$this->query("DELETE FROM stashes WHERE player = ?", [strtolower($player)]);
		$items = base64_decode((string) $row["items"], true);
		return $items === false ? null : $items;
	}

	public function close() : void {
		$this->db->close();
	}
}
