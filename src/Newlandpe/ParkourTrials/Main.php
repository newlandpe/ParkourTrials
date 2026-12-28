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

namespace Newlandpe\ParkourTrials;

use Newlandpe\ParkourTrials\command\ParkourCommand;
use Newlandpe\ParkourTrials\course\CourseRegistry;
use Newlandpe\ParkourTrials\game\ItemKit;
use Newlandpe\ParkourTrials\game\ParkourListener;
use Newlandpe\ParkourTrials\game\ParkourManager;
use Newlandpe\ParkourTrials\selection\SelectionListener;
use Newlandpe\ParkourTrials\i18n\PrefixedTranslator;
use Newlandpe\ParkourTrials\selection\Selector;
use Newlandpe\ParkourTrials\storage\StorageFactory;
use Newlandpe\ParkourTrials\storage\StorageMigrator;
use Newlandpe\ParkourTrials\storage\SwappableStorage;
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
		$translator = new PrefixedTranslator(PluginTranslator::fromDirectory(
			$this,
			$this->getDataFolder() . "languages",
			defaultLocale: (string) $this->getConfig()->get("language", "en_US")
		));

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
		$this->getServer()->getCommandMap()->register("parkourtrials", new ParkourCommand($this, $courses, $this->manager, $selector, $this->storage, $translator, new StorageMigrator($this, $this->storage)));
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
