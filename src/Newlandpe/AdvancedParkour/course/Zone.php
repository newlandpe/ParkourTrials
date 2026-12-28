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

use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;

/** Cuboid of blocks between two points */
final class Zone {
	private function __construct(
		public readonly int $minX,
		public readonly int $minY,
		public readonly int $minZ,
		public readonly int $maxX,
		public readonly int $maxY,
		public readonly int $maxZ
	) {}

	public static function between(Vector3 $a, Vector3 $b) : self {
		return new self(
			min($a->getFloorX(), $b->getFloorX()), min($a->getFloorY(), $b->getFloorY()), min($a->getFloorZ(), $b->getFloorZ()),
			max($a->getFloorX(), $b->getFloorX()), max($a->getFloorY(), $b->getFloorY()), max($a->getFloorZ(), $b->getFloorZ())
		);
	}

	public function touches(AxisAlignedBB $box) : bool {
		return $box->maxX > $this->minX && $box->minX < $this->maxX + 1
			&& $box->maxY > $this->minY && $box->minY < $this->maxY + 1
			&& $box->maxZ > $this->minZ && $box->minZ < $this->maxZ + 1;
	}

	/** @return list<int> */
	public function toArray() : array {
		return [$this->minX, $this->minY, $this->minZ, $this->maxX, $this->maxY, $this->maxZ];
	}

	/** @param list<int> $d */
	public static function fromArray(array $d) : self {
		return new self($d[0], $d[1], $d[2], $d[3], $d[4], $d[5]);
	}
}
