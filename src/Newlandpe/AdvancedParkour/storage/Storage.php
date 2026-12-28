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

/**
 * Player data is cached between load() and unload(), so gameplay reads stay synchronous.
 *
 * @phpstan-type Record array{course: string, player: string, time_ms: int, falls: int}
 * @phpstan-type Start array{course: string, player: string, period: string, amount: int}
 * @phpstan-type Dump array{records: list<Record>, starts: list<Start>, stashes: array<string, string>}
 */
interface Storage {
	/** @param (\Closure() : void)|null $onLoaded */
	public function load(string $player, ?\Closure $onLoaded = null) : void;

	public function unload(string $player) : void;

	public function isLoaded(string $player) : bool;

	public function getStarts(string $course, string $player, string $period) : int;

	public function addStart(string $course, string $player, string $period) : void;

	public function resetStarts(string $course, string $player) : void;

	/** Keeps only the best time of a player */
	public function addRecord(string $course, string $player, int $timeMs, int $falls) : void;

	/** @param \Closure(list<Record>) : void $onResult */
	public function getTop(string $course, int $limit, \Closure $onResult) : void;

	public function deleteCourse(string $course) : void;

	/** Remembers the items replaced by parkour items, so a crash does not lose them */
	public function stash(string $player, string $items) : void;

	public function takeStash(string $player) : ?string;

	/** @return Dump */
	public function exportAll() : array;

	/**
	 * Replaces everything stored
	 *
	 * @param Dump $data
	 */
	public function importAll(array $data) : void;

	public function close() : void;
}
