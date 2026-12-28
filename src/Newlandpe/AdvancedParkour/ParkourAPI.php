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

namespace Newlandpe\AdvancedParkour;

use Newlandpe\AdvancedParkour\course\CourseRegistry;
use Newlandpe\AdvancedParkour\game\ParkourManager;
use Newlandpe\AdvancedParkour\game\Session;
use Newlandpe\AdvancedParkour\storage\Storage;
use pocketmine\player\Player;

/** Entry point for other plugins */
final class ParkourAPI {
	public function __construct(private CourseRegistry $courses, private ParkourManager $manager, private Storage $storage) {}

	public function join(Player $player, string $course) : bool {
		$found = $this->courses->get($course);
		if ($found === null) {
			return false;
		}
		$this->manager->join($player, $found);
		return $this->manager->session($player) !== null;
	}

	public function leave(Player $player) : void {
		$this->manager->leave($player);
	}

	public function getSession(Player $player) : ?Session {
		return $this->manager->session($player);
	}

	/** @param \Closure(list<array{course: string, player: string, time_ms: int, falls: int}>) : void $onResult */
	public function getTop(string $course, \Closure $onResult, int $limit = 10) : void {
		$this->storage->getTop($course, $limit, $onResult);
	}

	public function resetAttempts(string $course, string $player) : void {
		$this->storage->resetStarts($course, $player);
	}
}
