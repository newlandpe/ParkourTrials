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

namespace Newlandpe\AdvancedParkour\command;

use Newlandpe\AdvancedParkour\course\Course;
use Newlandpe\AdvancedParkour\course\CourseRegistry;
use Newlandpe\AdvancedParkour\form\TopForm;
use Newlandpe\AdvancedParkour\game\ParkourManager;
use Newlandpe\AdvancedParkour\Main;
use Newlandpe\AdvancedParkour\selection\Selector;
use Newlandpe\AdvancedParkour\storage\Storage;
use Newlandpe\AdvancedParkour\storage\StorageFactory;
use Newlandpe\AdvancedParkour\storage\StorageMigrator;
use Newlandpe\Language\PluginTranslator;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;

final class ParkourCommand extends Command implements PluginOwned {
	private const ADMIN = "advancedparkour.command.admin";

	public function __construct(
		private Main $plugin,
		private CourseRegistry $courses,
		private ParkourManager $manager,
		private Selector $selector,
		private Storage $storage,
		private PluginTranslator $translator,
		private StorageMigrator $migrator
	) {
		parent::__construct(
			"parkour",
			$translator->translate($translator->getDefaultLocale(), "messages.command_description"),
			"/parkour <join|leave|top|list>"
		);
		$this->setPermission("advancedparkour.command.use");
	}

	public function getOwningPlugin() : Main {
		return $this->plugin;
	}

	/** @param array<string, string|int> $args */
	private function reply(CommandSender $sender, string $key, array $args = []) : void {
		$sender->sendMessage($this->translator->translateFor($sender, "messages.$key", $args));
	}

	/** @param list<string> $args */
	public function execute(CommandSender $sender, string $commandLabel, array $args) : bool {
		if (!$this->testPermission($sender)) {
			return true;
		}
		$action = array_shift($args) ?? "";
		$name = $args[0] ?? "";
		$course = $this->courses->get($name);

		switch ($action) {
			case "list":
				$names = array_keys($this->courses->all());
				count($names) === 0 ? $this->reply($sender, "no_courses") : $this->reply($sender, "course_list", ["list" => implode(", ", $names)]);
				return true;
			case "top":
				$course === null ? $this->reply($sender, "not_found") : $this->showTop($sender, $course);
				return true;
			case "join":
			case "leave":
				if (!$sender instanceof Player) {
					$this->reply($sender, "in_game_only");
				} elseif ($action === "leave") {
					$this->manager->leave($sender);
				} elseif ($course === null) {
					$this->reply($sender, "not_found");
				} else {
					$this->manager->join($sender, $course);
				}
				return true;
		}

		if (!in_array($action, ["create", "delete", "select", "pos", "set", "checkpoint", "limit", "fally", "reset", "migrate"], true)) {
			$this->reply($sender, "usage_player");
			if ($sender->hasPermission(self::ADMIN)) {
				$this->reply($sender, "usage_admin");
			}
			return true;
		}
		if (!$sender->hasPermission(self::ADMIN)) {
			$this->reply($sender, "no_permission");
			return true;
		}
		$action === "migrate" ? $this->migrate($sender, $args[0] ?? "") : $this->admin($sender, $action, $args, $course);
		return true;
	}

	private function migrate(CommandSender $sender, string $type) : void {
		if (!in_array($type, StorageFactory::TYPES, true)) {
			$this->reply($sender, "migrate_usage");
			return;
		}
		//saved items must be back in inventories before the data is copied
		$this->manager->leaveAll();
		try {
			$count = $this->migrator->migrate($type);
		} catch (\Exception $e) {
			$this->reply($sender, "migrate_failed", ["error" => $e->getMessage()]);
			return;
		}
		$this->reply($sender, "migrated", ["type" => $type, "count" => $count]);
	}

	/** @param list<string> $args */
	private function admin(CommandSender $sender, string $action, array $args, ?Course $course) : void {
		if ($action === "select" || $action === "pos" || $action === "create") {
			if (!$sender instanceof Player) {
				$this->reply($sender, "in_game_only");
				return;
			}
			if ($action === "select") {
				$this->reply($sender, $this->selector->toggle($sender) ? "select_on" : "select_off");
			} elseif ($action === "pos") {
				if ($this->selector->isSelecting($sender)) {
					$done = $this->selector->select($sender, $sender->getPosition()->floor());
					$this->reply($sender, $done ? "zone_selected" : "first_point");
				} else {
					$this->reply($sender, "usage_admin");
				}
			} else {
				$this->create($sender, $args[0] ?? "", $course);
			}
			return;
		}

		if ($course === null) {
			$this->reply($sender, "not_found");
			return;
		}
		switch ($action) {
			case "delete":
				$this->manager->leaveCourse($course->name);
				$this->storage->deleteCourse($course->name);
				$this->courses->delete($course->name);
				$this->reply($sender, "deleted");
				return;
			case "reset":
				if (!isset($args[1])) {
					break;
				}
				$this->storage->resetStarts($course->name, implode(" ", array_slice($args, 1)));
				$this->reply($sender, "reset_done");
				return;
			case "limit":
				$falls = filter_var($args[1] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
				$starts = filter_var($args[2] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
				$period = $args[3] ?? $course->period;
				if ($falls === false || $starts === false || !in_array($period, Course::PERIODS, true)) {
					break;
				}
				[$course->maxFalls, $course->maxStarts, $course->period] = [$falls, $starts, $period];
				$this->courses->save();
				$this->reply($sender, "saved");
				return;
			case "fally":
			case "set":
			case "checkpoint":
				if ($sender instanceof Player) {
					$this->place($sender, $action, $args, $course);
				} else {
					$this->reply($sender, "in_game_only");
				}
				return;
		}
		$this->reply($sender, "usage_admin");
	}

	private function create(Player $player, string $name, ?Course $existing) : void {
		if (preg_match('/^[\p{L}\p{N}_-]{1,32}$/u', $name) !== 1) {
			$this->reply($player, "bad_name");
		} elseif ($existing !== null) {
			$this->reply($player, "exists");
		} else {
			$this->courses->add(new Course($name, $player->getWorld()->getFolderName(), $this->position($player)));
			$this->reply($player, "created", ["course" => $name]);
		}
	}

	/**
	 * Admin actions that depend on where the administrator is
	 *
	 * @param list<string> $args
	 */
	private function place(Player $player, string $action, array $args, Course $course) : void {
		if ($player->getWorld()->getFolderName() !== $course->world) {
			$this->reply($player, "wrong_world", ["world" => $course->world]);
			return;
		}
		if ($action === "fally") {
			$course->fallY = isset($args[1]) && is_numeric($args[1]) ? (int) $args[1] : $player->getPosition()->getFloorY();
			$this->courses->save();
			$this->reply($player, "saved");
			return;
		}
		$selection = $this->selector->getSelection($player);
		if ($selection === null || $selection["world"] !== $course->world) {
			$this->reply($player, "select_first");
			return;
		}
		if ($action === "checkpoint") {
			$course->checkpoints[] = ["zone" => $selection["zone"], "spawn" => $this->position($player)];
			$this->reply($player, "checkpoint_added", ["number" => count($course->checkpoints)]);
		} elseif (($args[1] ?? "") === "start") {
			$course->start = $selection["zone"];
			$this->reply($player, "saved");
		} elseif (($args[1] ?? "") === "finish") {
			$course->finish = $selection["zone"];
			$this->reply($player, "saved");
		} else {
			$this->reply($player, "usage_admin");
			return;
		}
		$this->courses->save();
	}

	/** @return list<float> */
	private function position(Player $player) : array {
		$location = $player->getLocation();
		return [$location->x, $location->y, $location->z, $location->yaw, $location->pitch];
	}

	private function showTop(CommandSender $sender, Course $course) : void {
		$this->storage->getTop($course->name, 10, function(array $rows) use ($sender, $course) : void {
			if ($sender instanceof Player && !$sender->isConnected()) {
				return;
			}
			$lines = [];
			foreach ($rows as $i => $row) {
				$lines[] = ($i + 1) . ". " . $row["player"] . " - " . number_format($row["time_ms"] / 1000, 2) . " s (" . $row["falls"] . ")";
			}
			$content = count($lines) === 0 ? $this->translator->translateFor($sender, "messages.top_empty") : implode("\n", $lines);
			$title = $this->translator->translateFor($sender, "messages.top_title", ["course" => $course->name]);
			if ($sender instanceof Player) {
				$sender->sendForm(new TopForm($title, $content));
			} else {
				$sender->sendMessage($title . "\n" . $content);
			}
		});
	}
}
