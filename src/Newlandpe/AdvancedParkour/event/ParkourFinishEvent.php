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

namespace Newlandpe\AdvancedParkour\event;

use Newlandpe\AdvancedParkour\course\Course;
use pocketmine\event\player\PlayerEvent;
use pocketmine\player\Player;

/** Called when a course is completed */
class ParkourFinishEvent extends PlayerEvent {
	public function __construct(Player $player, private Course $course, private int $timeMs, private int $falls) {
		$this->player = $player;
	}

	public function getCourse() : Course {
		return $this->course;
	}

	public function getTimeMs() : int {
		return $this->timeMs;
	}

	public function getFalls() : int {
		return $this->falls;
	}
}
