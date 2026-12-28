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

use poggit\libasynql\DataConnector;
use poggit\libasynql\SqlError;

/** SQLite or MySQL storage with asynchronous queries */
final class SqlStorage implements Storage {
	/** @var array<string, true> */
	private array $online = [];
	/** @var array<string, array<string, array<string, int>>> player => course => period; set once loaded */
	private array $starts = [];
	/** @var array<string, string> player => base64 items */
	private array $stashes = [];

	public function __construct(private DataConnector $database, private \Logger $logger) {
		$this->sync(function(\Closure $onError) : void {
			foreach (["records", "starts", "stashes"] as $table) {
				$this->database->executeGeneric("parkour.init.$table", [], null, $onError);
			}
		});
	}

	/**
	 * Runs queries, waits for them and throws the first error
	 *
	 * @param \Closure(\Closure(SqlError) : void) : void $queries
	 */
	private function sync(\Closure $queries) : void {
		$error = null;
		$queries(static function(SqlError $e) use (&$error) : void {
			$error ??= $e;
		});
		$this->database->waitAll();
		if ($error !== null) {
			throw $error;
		}
	}

	/** @param array<string, mixed> $args */
	private function change(string $query, array $args) : void {
		$this->database->executeChange($query, $args, null, $this->onError(...));
	}

	private function onError(SqlError $error) : void {
		$this->logger->error("Database error: " . $error->getMessage());
	}

	public function load(string $player, ?\Closure $onLoaded = null) : void {
		$key = strtolower($player);
		$this->online[$key] = true;
		$this->database->executeSelect("parkour.starts.load", ["player" => $key], function(array $rows) use ($key, $onLoaded) : void {
			$starts = [];
			foreach ($rows as $row) {
				$starts[(string) $row["course"]][(string) $row["period"]] = (int) $row["amount"];
			}
			$this->database->executeSelect("parkour.stashes.load", ["player" => $key], function(array $rows) use ($key, $starts, $onLoaded) : void {
				if (!isset($this->online[$key])) {
					return;
				}
				$this->starts[$key] = $starts;
				if (isset($rows[0])) {
					$this->stashes[$key] = (string) $rows[0]["items"];
				}
				if ($onLoaded !== null) {
					$onLoaded();
				}
			}, $this->onError(...));
		}, $this->onError(...));
	}

	public function unload(string $player) : void {
		$key = strtolower($player);
		unset($this->online[$key], $this->starts[$key], $this->stashes[$key]);
	}

	public function isLoaded(string $player) : bool {
		return isset($this->starts[strtolower($player)]);
	}

	public function getStarts(string $course, string $player, string $period) : int {
		return $this->starts[strtolower($player)][$course][$period] ?? 0;
	}

	public function addStart(string $course, string $player, string $period) : void {
		$key = strtolower($player);
		if (isset($this->starts[$key])) {
			$this->starts[$key][$course][$period] = $this->getStarts($course, $player, $period) + 1;
		}
		$this->change("parkour.starts.add", ["course" => $course, "player" => $key, "period" => $period]);
	}

	public function resetStarts(string $course, string $player) : void {
		$key = strtolower($player);
		unset($this->starts[$key][$course]);
		$this->change("parkour.starts.reset", ["course" => $course, "player" => $key]);
	}

	public function addRecord(string $course, string $player, int $timeMs, int $falls) : void {
		$this->change("parkour.records.add", ["course" => $course, "player" => strtolower($player), "time_ms" => $timeMs, "falls" => $falls]);
	}

	public function getTop(string $course, int $limit, \Closure $onResult) : void {
		$this->database->executeSelect("parkour.records.top", ["course" => $course, "amount" => $limit], function(array $rows) use ($onResult) : void {
			$onResult(array_values(array_map(self::record(...), $rows)));
		}, $this->onError(...));
	}

	/**
	 * @param array<mixed> $row
	 * @return array{course: string, player: string, time_ms: int, falls: int}
	 */
	private static function record(array $row) : array {
		return ["course" => (string) $row["course"], "player" => (string) $row["player"], "time_ms" => (int) $row["time_ms"], "falls" => (int) $row["falls"]];
	}

	public function deleteCourse(string $course) : void {
		foreach ($this->starts as $player => $_) {
			unset($this->starts[$player][$course]);
		}
		$this->change("parkour.course.delete_records", ["course" => $course]);
		$this->change("parkour.course.delete_starts", ["course" => $course]);
	}

	public function stash(string $player, string $items) : void {
		$key = strtolower($player);
		$this->stashes[$key] = base64_encode($items);
		$this->change("parkour.stashes.set", ["player" => $key, "items" => $this->stashes[$key]]);
	}

	public function takeStash(string $player) : ?string {
		$key = strtolower($player);
		if (!isset($this->stashes[$key])) {
			return null;
		}
		$items = base64_decode($this->stashes[$key], true);
		unset($this->stashes[$key]);
		$this->change("parkour.stashes.delete", ["player" => $key]);
		return $items === false ? null : $items;
	}

	public function exportAll() : array {
		$data = ["records" => [], "starts" => [], "stashes" => []];
		$this->sync(function(\Closure $onError) use (&$data) : void {
			$this->database->executeSelect("parkour.dump.records", [], function(array $rows) use (&$data) : void {
				$data["records"] = array_values(array_map(self::record(...), $rows));
			}, $onError);
			$this->database->executeSelect("parkour.dump.starts", [], function(array $rows) use (&$data) : void {
				foreach ($rows as $row) {
					$data["starts"][] = ["course" => (string) $row["course"], "player" => (string) $row["player"], "period" => (string) $row["period"], "amount" => (int) $row["amount"]];
				}
			}, $onError);
			$this->database->executeSelect("parkour.dump.stashes", [], function(array $rows) use (&$data) : void {
				foreach ($rows as $row) {
					$data["stashes"][(string) $row["player"]] = (string) $row["items"];
				}
			}, $onError);
		});
		return $data;
	}

	public function importAll(array $data) : void {
		$this->sync(function(\Closure $onError) use ($data) : void {
			foreach (["records", "starts", "stashes"] as $table) {
				$this->database->executeChange("parkour.clear.$table", [], null, $onError);
			}
			foreach ($data["records"] as $record) {
				$this->database->executeChange("parkour.records.add", $record, null, $onError);
			}
			foreach ($data["starts"] as $start) {
				$this->database->executeChange("parkour.starts.set", $start, null, $onError);
			}
			foreach ($data["stashes"] as $player => $items) {
				$this->database->executeChange("parkour.stashes.set", ["player" => (string) $player, "items" => $items], null, $onError);
			}
		});
	}

	public function close() : void {
		$this->database->waitAll();
		$this->database->close();
	}
}
