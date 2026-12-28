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

/** Lets a migration replace the backend without rewiring the plugin */
final class SwappableStorage implements Storage {
	public function __construct(private Storage $current, private string $type) {}

	public function getType() : string {
		return $this->type;
	}

	public function swap(Storage $storage, string $type) : void {
		$this->current->close();
		$this->current = $storage;
		$this->type = $type;
	}

	public function load(string $player, ?\Closure $onLoaded = null) : void {
		$this->current->load($player, $onLoaded);
	}

	public function unload(string $player) : void {
		$this->current->unload($player);
	}

	public function isLoaded(string $player) : bool {
		return $this->current->isLoaded($player);
	}

	public function getStarts(string $course, string $player, string $period) : int {
		return $this->current->getStarts($course, $player, $period);
	}

	public function addStart(string $course, string $player, string $period) : void {
		$this->current->addStart($course, $player, $period);
	}

	public function resetStarts(string $course, string $player) : void {
		$this->current->resetStarts($course, $player);
	}

	public function addRecord(string $course, string $player, int $timeMs, int $falls) : void {
		$this->current->addRecord($course, $player, $timeMs, $falls);
	}

	public function getTop(string $course, int $limit, \Closure $onResult) : void {
		$this->current->getTop($course, $limit, $onResult);
	}

	public function deleteCourse(string $course) : void {
		$this->current->deleteCourse($course);
	}

	public function stash(string $player, string $items) : void {
		$this->current->stash($player, $items);
	}

	public function takeStash(string $player) : ?string {
		return $this->current->takeStash($player);
	}

	public function exportAll() : array {
		return $this->current->exportAll();
	}

	public function importAll(array $data) : void {
		$this->current->importAll($data);
	}

	public function close() : void {
		$this->current->close();
	}
}
