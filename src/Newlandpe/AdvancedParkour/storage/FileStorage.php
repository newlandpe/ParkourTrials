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

use pocketmine\utils\Config;

/** YAML or JSON storage, fully kept in memory */
final class FileStorage implements Storage {
	/** @var array<string, array<string, array{time_ms: int, falls: int}>> course => player */
	private array $records;
	/** @var array<string, array<string, array<string, int>>> course => player => period */
	private array $starts;
	/** @var array<string, string> player => base64 items */
	private array $stashes;

	public function __construct(private Config $config) {
		$this->records = $config->get("records", []);
		$this->starts = $config->get("starts", []);
		$this->stashes = $config->get("stashes", []);
	}

	private function save() : void {
		$this->config->setAll(["records" => $this->records, "starts" => $this->starts, "stashes" => $this->stashes]);
		$this->config->save();
	}

	public function load(string $player, ?\Closure $onLoaded = null) : void {
		if ($onLoaded !== null) {
			$onLoaded();
		}
	}

	public function unload(string $player) : void {}

	public function isLoaded(string $player) : bool {
		return true;
	}

	public function getStarts(string $course, string $player, string $period) : int {
		return $this->starts[$course][strtolower($player)][$period] ?? 0;
	}

	public function addStart(string $course, string $player, string $period) : void {
		$this->starts[$course][strtolower($player)][$period] = $this->getStarts($course, $player, $period) + 1;
		$this->save();
	}

	public function resetStarts(string $course, string $player) : void {
		unset($this->starts[$course][strtolower($player)]);
		$this->save();
	}

	public function addRecord(string $course, string $player, int $timeMs, int $falls) : void {
		$key = strtolower($player);
		if (!isset($this->records[$course][$key]) || $timeMs < $this->records[$course][$key]["time_ms"]) {
			$this->records[$course][$key] = ["time_ms" => $timeMs, "falls" => $falls];
			$this->save();
		}
	}

	public function getTop(string $course, int $limit, \Closure $onResult) : void {
		$rows = [];
		foreach ($this->records[$course] ?? [] as $player => $record) {
			$rows[] = ["course" => $course, "player" => (string) $player] + $record;
		}
		usort($rows, fn(array $a, array $b) => $a["time_ms"] <=> $b["time_ms"]);
		$onResult(array_slice($rows, 0, $limit));
	}

	public function deleteCourse(string $course) : void {
		unset($this->records[$course], $this->starts[$course]);
		$this->save();
	}

	public function stash(string $player, string $items) : void {
		$this->stashes[strtolower($player)] = base64_encode($items);
		$this->save();
	}

	public function takeStash(string $player) : ?string {
		$key = strtolower($player);
		if (!isset($this->stashes[$key])) {
			return null;
		}
		$items = base64_decode($this->stashes[$key], true);
		unset($this->stashes[$key]);
		$this->save();
		return $items === false ? null : $items;
	}

	public function exportAll() : array {
		$data = ["records" => [], "starts" => [], "stashes" => []];
		foreach ($this->records as $course => $players) {
			foreach ($players as $player => $record) {
				$data["records"][] = ["course" => (string) $course, "player" => (string) $player] + $record;
			}
		}
		foreach ($this->starts as $course => $players) {
			foreach ($players as $player => $periods) {
				foreach ($periods as $period => $amount) {
					$data["starts"][] = ["course" => (string) $course, "player" => (string) $player, "period" => (string) $period, "amount" => $amount];
				}
			}
		}
		foreach ($this->stashes as $player => $items) {
			$data["stashes"][(string) $player] = $items;
		}
		return $data;
	}

	public function importAll(array $data) : void {
		$this->records = $this->starts = [];
		foreach ($data["records"] as $r) {
			$this->records[$r["course"]][$r["player"]] = ["time_ms" => $r["time_ms"], "falls" => $r["falls"]];
		}
		foreach ($data["starts"] as $s) {
			$this->starts[$s["course"]][$s["player"]][$s["period"]] = $s["amount"];
		}
		$this->stashes = $data["stashes"];
		$this->save();
	}

	public function close() : void {
		$this->save();
	}
}
