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

final class Course {
	public const PERIODS = ["daily", "weekly", "total"];

	public ?Zone $start = null;
	public ?Zone $finish = null;
	/** @var list<array{zone: Zone, spawn: list<float>}> */
	public array $checkpoints = [];
	public ?int $fallY = null;
	/** @var list<string> */
	public array $hazards = ["water", "lava"];
	public int $maxFalls = 0;
	public int $maxStarts = 0;
	public string $period = "daily";

	/** @param list<float> $spawn x, y, z, yaw, pitch */
	public function __construct(
		public readonly string $name,
		public readonly string $world,
		public array $spawn
	) {}

	public function isReady() : bool {
		return $this->start !== null && $this->finish !== null;
	}

	/** @return array<string, mixed> */
	public function toArray() : array {
		return [
			"world" => $this->world,
			"spawn" => $this->spawn,
			"start" => $this->start?->toArray(),
			"finish" => $this->finish?->toArray(),
			"checkpoints" => array_map(fn(array $c) => ["zone" => $c["zone"]->toArray(), "spawn" => $c["spawn"]], $this->checkpoints),
			"fall-y" => $this->fallY,
			"hazards" => $this->hazards,
			"attempts" => ["falls" => $this->maxFalls, "starts" => $this->maxStarts, "period" => $this->period]
		];
	}

	/** @param array<string, mixed> $data */
	public static function fromArray(string $name, array $data) : self {
		$course = new self($name, $data["world"], $data["spawn"]);
		$course->start = isset($data["start"]) ? Zone::fromArray($data["start"]) : null;
		$course->finish = isset($data["finish"]) ? Zone::fromArray($data["finish"]) : null;
		foreach ($data["checkpoints"] ?? [] as $c) {
			$course->checkpoints[] = ["zone" => Zone::fromArray($c["zone"]), "spawn" => $c["spawn"]];
		}
		$course->fallY = $data["fall-y"] ?? null;
		$course->hazards = $data["hazards"] ?? $course->hazards;
		$course->maxFalls = max(0, (int) ($data["attempts"]["falls"] ?? 0));
		$course->maxStarts = max(0, (int) ($data["attempts"]["starts"] ?? 0));
		$course->period = in_array($data["attempts"]["period"] ?? null, self::PERIODS, true) ? $data["attempts"]["period"] : "daily";
		return $course;
	}
}
