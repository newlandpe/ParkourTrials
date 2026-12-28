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

namespace Newlandpe\AdvancedParkour\selection;

use Newlandpe\AdvancedParkour\course\Zone;
use pocketmine\math\Vector3;
use pocketmine\player\Player;

/** Zone selection state of administrators */
final class Selector {
	/** @var array<int, ?Vector3> player id => first point */
	private array $active = [];
	/** @var array<int, array{zone: Zone, world: string}> */
	private array $zones = [];

	public function isSelecting(Player $player) : bool {
		return array_key_exists($player->getId(), $this->active);
	}

	public function toggle(Player $player) : bool {
		if ($this->isSelecting($player)) {
			unset($this->active[$player->getId()]);
			return false;
		}
		$this->active[$player->getId()] = null;
		return true;
	}

	/** @return bool whether the zone is complete */
	public function select(Player $player, Vector3 $pos) : bool {
		$first = $this->active[$player->getId()] ?? null;
		if ($first === null) {
			$this->active[$player->getId()] = $pos->floor();
			return false;
		}
		$this->zones[$player->getId()] = ["zone" => Zone::between($first, $pos), "world" => $player->getWorld()->getFolderName()];
		$this->active[$player->getId()] = null;
		return true;
	}

	/** @return array{zone: Zone, world: string}|null */
	public function getSelection(Player $player) : ?array {
		return $this->zones[$player->getId()] ?? null;
	}

	public function forget(Player $player) : void {
		unset($this->active[$player->getId()], $this->zones[$player->getId()]);
	}
}
