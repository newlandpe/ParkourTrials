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

namespace Newlandpe\AdvancedParkour\course;

use pocketmine\utils\Config;

final class CourseRegistry {
	/** @var array<string, Course> */
	private array $courses = [];

	public function __construct(private Config $config) {
		foreach ($config->getAll() as $name => $data) {
			$this->courses[(string) $name] = Course::fromArray((string) $name, $data);
		}
	}

	public function get(string $name) : ?Course {
		return $this->courses[$name] ?? null;
	}

	/** @return array<string, Course> */
	public function all() : array {
		return $this->courses;
	}

	public function add(Course $course) : void {
		$this->courses[$course->name] = $course;
		$this->save();
	}

	public function delete(string $name) : void {
		unset($this->courses[$name]);
		$this->save();
	}

	public function save() : void {
		$this->config->setAll(array_map(fn(Course $c) => $c->toArray(), $this->courses));
		$this->config->save();
	}
}
