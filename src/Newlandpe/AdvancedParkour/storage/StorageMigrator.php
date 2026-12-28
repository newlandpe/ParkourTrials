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

namespace Newlandpe\AdvancedParkour\storage;

use pocketmine\plugin\PluginBase;

/** Copies data into another backend and switches to it live */
final class StorageMigrator {
	public function __construct(private PluginBase $plugin, private SwappableStorage $storage) {}

	/** @return int number of copied records, attempt counters and stashes */
	public function migrate(string $type) : int {
		if ($type === $this->storage->getType()) {
			throw new \InvalidArgumentException("Storage is already \"$type\"");
		}
		$data = $this->storage->exportAll();
		$target = StorageFactory::create($this->plugin, $type, (array) $this->plugin->getConfig()->get("storage", []));
		try {
			$target->importAll($data);
		} catch (\Throwable $e) {
			$target->close();
			throw $e;
		}
		$this->storage->swap($target, $type);
		foreach ($this->plugin->getServer()->getOnlinePlayers() as $player) {
			$target->load($player->getName());
		}
		$this->saveType($type);
		return count($data["records"]) + count($data["starts"]) + count($data["stashes"]);
	}

	/** Edits only the type line, so the comments in config.yml survive */
	private function saveType(string $type) : void {
		$file = $this->plugin->getDataFolder() . "config.yml";
		$updated = preg_replace('/^(storage:\R(?:[ \t]+.*\R)*?[ \t]+type:[ \t]*)\S+/m', '${1}' . $type, (string) file_get_contents($file), 1, $count);
		if ($updated === null || $count !== 1) {
			$this->plugin->getLogger()->warning("Set storage.type to \"$type\" in config.yml manually");
			return;
		}
		file_put_contents($file, $updated);
		$this->plugin->reloadConfig();
	}
}
