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

use Newlandpe\AdvancedParkour\command\ParkourCommand;
use Newlandpe\AdvancedParkour\course\CourseRegistry;
use Newlandpe\AdvancedParkour\game\ItemKit;
use Newlandpe\AdvancedParkour\game\ParkourListener;
use Newlandpe\AdvancedParkour\game\ParkourManager;
use Newlandpe\AdvancedParkour\selection\SelectionListener;
use Newlandpe\AdvancedParkour\selection\Selector;
use Newlandpe\AdvancedParkour\storage\StorageFactory;
use Newlandpe\AdvancedParkour\storage\StorageMigrator;
use Newlandpe\AdvancedParkour\storage\SwappableStorage;
use Newlandpe\Language\PluginTranslator;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\Config;

final class Main extends PluginBase {
	private SwappableStorage $storage;
	private ParkourManager $manager;
	private ParkourAPI $api;

	protected function onEnable() : void {
		$this->saveDefaultConfig();
		$this->saveResource("languages/en_US.yml");
		$this->saveResource("languages/uk_UA.yml");
		$translator = PluginTranslator::fromDirectory(
			$this,
			$this->getDataFolder() . "languages",
			defaultLocale: (string) $this->getConfig()->get("language", "en_US")
		);

		$config = (array) $this->getConfig()->get("storage", []);
		$type = strtolower((string) ($config["type"] ?? "sqlite"));
		$this->storage = new SwappableStorage(StorageFactory::create($this, $type, $config), $type);
		$courses = new CourseRegistry(new Config($this->getDataFolder() . "courses.yml", Config::YAML));
		$items = new ItemKit($this->storage, $translator);
		$selector = new Selector();
		$this->manager = new ParkourManager($this->storage, $items, $translator);
		$this->api = new ParkourAPI($courses, $this->manager, $this->storage);

		$plugins = $this->getServer()->getPluginManager();
		$plugins->registerEvents(new SelectionListener($selector, $translator), $this);
		$plugins->registerEvents(new ParkourListener($this->manager, $items, $selector, $this->storage, $translator), $this);
		$this->getServer()->getCommandMap()->register("advancedparkour", new ParkourCommand($this, $courses, $this->manager, $selector, $this->storage, $translator, new StorageMigrator($this, $this->storage)));
		$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(fn() => $this->manager->tick()), 2);
	}

	protected function onDisable() : void {
		if (isset($this->manager)) {
			$this->manager->leaveAll();
			$this->storage->close();
		}
	}

	public function getApi() : ParkourAPI {
		return $this->api;
	}
}
