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

namespace Newlandpe\AdvancedParkour\game;

use Newlandpe\AdvancedParkour\course\Course;
use Newlandpe\AdvancedParkour\event\ParkourCheckpointEvent;
use Newlandpe\AdvancedParkour\event\ParkourFailEvent;
use Newlandpe\AdvancedParkour\event\ParkourFallEvent;
use Newlandpe\AdvancedParkour\event\ParkourFinishEvent;
use Newlandpe\AdvancedParkour\event\ParkourStartEvent;
use Newlandpe\AdvancedParkour\storage\Storage;
use Newlandpe\Language\PluginTranslator;
use pocketmine\block\Lava;
use pocketmine\block\Water;
use pocketmine\entity\Location;
use pocketmine\math\AxisAlignedBB;
use pocketmine\player\Player;
use pocketmine\Server;

final class ParkourManager {
	public const BYPASS = "advancedparkour.bypass.attempts";

	/** @var array<int, Session> player id => session */
	private array $sessions = [];
	/** @var array<int, true> players being teleported by this plugin */
	private array $teleporting = [];

	public function __construct(private Storage $storage, private ItemKit $items, private PluginTranslator $translator) {}

	public function session(Player $player) : ?Session {
		return $this->sessions[$player->getId()] ?? null;
	}

	public function isTeleporting(Player $player) : bool {
		return isset($this->teleporting[$player->getId()]);
	}

	/** @param array<string, string|int> $args */
	private function message(Player $player, string $key, array $args = []) : void {
		$player->sendMessage($this->translator->translateFor($player, "messages.$key", $args));
	}

	public function join(Player $player, Course $course) : void {
		if (!$course->isReady()) {
			$this->message($player, "not_ready");
			return;
		}
		$world = Server::getInstance()->getWorldManager()->getWorldByName($course->world);
		if ($world === null) {
			$this->message($player, "world_missing");
			return;
		}
		if (!$this->storage->isLoaded($player->getName())) {
			$this->message($player, "loading");
			return;
		}
		$this->leave($player, false);
		$session = new Session($course);
		$this->sessions[$player->getId()] = $session;
		$this->items->give($player);
		$this->teleport($player, $session, $course->spawn);
		$this->message($player, "joined", ["course" => $course->name]);
	}

	public function leave(Player $player, bool $notify = true) : void {
		if ($this->session($player) === null) {
			if ($notify) {
				$this->message($player, "not_playing");
			}
			return;
		}
		unset($this->sessions[$player->getId()]);
		$this->items->restore($player);
		if ($notify) {
			$this->message($player, "left");
		}
	}

	public function leaveCourse(string $course) : void {
		foreach (Server::getInstance()->getOnlinePlayers() as $player) {
			if ($this->session($player)?->course->name === $course) {
				$this->leave($player);
			}
		}
	}

	public function leaveAll() : void {
		foreach (Server::getInstance()->getOnlinePlayers() as $player) {
			$this->leave($player, false);
		}
	}

	public function periodKey(Course $course) : string {
		return match ($course->period) {
			"daily" => date("Y-m-d"),
			"weekly" => date("o-\\WW"),
			default => "total"
		};
	}

	/** Starts a new run; each call costs one start */
	public function begin(Player $player, Session $session) : void {
		$course = $session->course;
		$session->reset();
		if ($player->getAllowFlight() || $player->isCreative() || $player->isSpectator()) {
			$this->message($player, "no_flight");
			return;
		}
		$limited = $course->maxStarts > 0 && !$player->hasPermission(self::BYPASS);
		$period = $this->periodKey($course);
		if ($limited && $this->storage->getStarts($course->name, $player->getName(), $period) >= $course->maxStarts) {
			$this->message($player, "no_starts");
			return;
		}
		$event = new ParkourStartEvent($player, $course);
		$event->call();
		if ($event->isCancelled()) {
			return;
		}
		if ($limited) {
			$this->storage->addStart($course->name, $player->getName(), $period);
		}
		$player->getEffects()->clear();
		$session->startedAt = microtime(true);
		$this->message($player, "started");
	}

	public function restart(Player $player) : void {
		$session = $this->session($player);
		if ($session === null) {
			return;
		}
		$session->reset();
		$this->teleport($player, $session, $session->course->spawn);
		$session->inStart = true;
		$this->begin($player, $session);
	}

	/** Returns the player to the last checkpoint and counts it against the run */
	public function fall(Player $player) : void {
		$session = $this->session($player);
		if ($session === null || microtime(true) < $session->graceUntil) {
			return;
		}
		$course = $session->course;
		if ($session->startedAt !== null) {
			$session->falls++;
			(new ParkourFallEvent($player, $course, $session->falls))->call();
			if ($course->maxFalls > 0 && !$player->hasPermission(self::BYPASS)) {
				if ($session->falls > $course->maxFalls) {
					(new ParkourFailEvent($player, $course, $session->falls))->call();
					$this->message($player, "failed");
					$session->reset();
					$this->teleport($player, $session, $course->spawn);
					return;
				}
				$this->message($player, "falls_left", ["left" => $course->maxFalls - $session->falls]);
			}
		}
		$spawn = $session->checkpoint === 0 ? $course->spawn : $course->checkpoints[$session->checkpoint - 1]["spawn"];
		$this->teleport($player, $session, $spawn);
	}

	public function move(Player $player, Location $to, AxisAlignedBB $box) : void {
		$session = $this->session($player);
		if ($session === null || microtime(true) < $session->graceUntil) {
			return;
		}
		$course = $session->course;
		if ($course->fallY !== null && $to->y < $course->fallY) {
			$this->fall($player);
			return;
		}
		$block = $to->getWorld()->getBlock($to);
		if (($block instanceof Water && in_array("water", $course->hazards, true)) || ($block instanceof Lava && in_array("lava", $course->hazards, true))) {
			$this->fall($player);
			return;
		}

		$inStart = $course->start?->touches($box) ?? false;
		if ($inStart && !$session->inStart && $session->startedAt === null) {
			$this->begin($player, $session);
		}
		$session->inStart = $inStart;
		if ($session->startedAt === null) {
			return;
		}

		$skipped = false;
		foreach ($course->checkpoints as $index => $checkpoint) {
			if ($index < $session->checkpoint || !$checkpoint["zone"]->touches($box)) {
				continue;
			}
			if ($index === $session->checkpoint) {
				$session->checkpoint++;
				$session->skipWarned = false;
				(new ParkourCheckpointEvent($player, $course, $session->checkpoint))->call();
				$this->message($player, "checkpoint", ["number" => $session->checkpoint, "total" => count($course->checkpoints)]);
			} else {
				$skipped = true;
			}
		}

		if ($course->finish?->touches($box) ?? false) {
			if ($session->checkpoint < count($course->checkpoints)) {
				$skipped = true;
			} else {
				$this->finish($player, $session);
				return;
			}
		}
		if ($skipped && !$session->skipWarned) {
			$session->skipWarned = true;
			$this->message($player, "skipped");
		}
	}

	private function finish(Player $player, Session $session) : void {
		$timeMs = (int) round((microtime(true) - (float) $session->startedAt) * 1000);
		$falls = $session->falls;
		$session->reset();
		$this->storage->addRecord($session->course->name, $player->getName(), $timeMs, $falls);
		$this->message($player, "finished", ["time" => number_format($timeMs / 1000, 2), "falls" => $falls]);
		(new ParkourFinishEvent($player, $session->course, $timeMs, $falls))->call();
	}

	public function tick() : void {
		foreach (Server::getInstance()->getOnlinePlayers() as $player) {
			$session = $this->session($player);
			if ($session !== null && $session->startedAt !== null) {
				$player->sendActionBarMessage($this->translator->translateFor($player, "messages.hud", [
					"time" => number_format(microtime(true) - $session->startedAt, 1),
					"falls" => $session->falls
				]));
			}
		}
	}

	/** @param list<float> $spawn */
	private function teleport(Player $player, Session $session, array $spawn) : void {
		$world = Server::getInstance()->getWorldManager()->getWorldByName($session->course->world);
		if ($world === null) {
			return;
		}
		$session->graceUntil = microtime(true) + 0.5;
		$this->teleporting[$player->getId()] = true;
		try {
			$player->teleport(new Location($spawn[0], $spawn[1], $spawn[2], $world, $spawn[3], $spawn[4]));
		} finally {
			unset($this->teleporting[$player->getId()]);
		}
		//arriving inside the start zone must not begin a run by itself
		$session->inStart = $session->course->start?->touches($player->getBoundingBox()->expandedCopy(0.05, 0.05, 0.05)) ?? false;
		$player->resetFallDistance();
		$player->extinguish();
	}
}
