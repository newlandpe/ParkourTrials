<?php

/*
 *
 *  ____            _                   _____     _       _
 * |  _ \ __ _ _ __| | _____  _   _ _ _|_   _| __(_) __ _| |___
 * | |_) / _` | '__| |/ / _ \| | | | '__|| || '__| |/ _` | / __|
 * |  __/ (_| | |  |   < (_) | |_| | |   | || |  | | (_| | \__ \
 * |_|   \__,_|_|  |_|\_\___/ \__,_|_|   |_||_|  |_|\__,_|_|___/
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

namespace Newlandpe\ParkourTrials\game;

use Newlandpe\ParkourTrials\course\Course;

/** A player on a course; a run exists while startedAt is set */
final class Session {
	public ?float $startedAt = null;
	public int $checkpoint = 0;
	public int $falls = 0;
	public bool $inStart = false;
	public bool $skipWarned = false;
	public float $graceUntil = 0.0;
	public float $lastItemUse = 0.0;

	public function __construct(public readonly Course $course) {}

	public function reset() : void {
		$this->startedAt = null;
		$this->checkpoint = 0;
		$this->falls = 0;
		$this->skipWarned = false;
	}
}
