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
use pocketmine\utils\Config;
use poggit\libasynql\libasynql;

final class StorageFactory {
	public const TYPES = ["yaml", "json", "sqlite", "mysql"];

	/** @param array<string, mixed> $config the "storage" section of config.yml */
	public static function create(PluginBase $plugin, string $type, array $config) : Storage {
		$folder = $plugin->getDataFolder();
		switch ($type) {
			case "yaml":
				return new FileStorage(new Config($folder . "data.yml", Config::YAML));
			case "json":
				return new FileStorage(new Config($folder . "data.json", Config::JSON));
			case "sqlite":
			case "mysql":
				$connector = libasynql::create($plugin, [
					"type" => $type,
					"sqlite" => ($config["sqlite"] ?? []) + ["file" => "parkour.db"],
					"mysql" => ($config["mysql"] ?? []) + ["host" => "127.0.0.1", "username" => "root", "password" => "", "schema" => "advancedparkour", "port" => 3306],
					"worker-limit" => max(1, (int) ($config["worker-limit"] ?? 1))
				], ["sqlite" => "database/sqlite.sql", "mysql" => "database/mysql.sql"]);
				return new SqlStorage($connector, $plugin->getLogger());
			default:
				throw new \InvalidArgumentException("Unknown storage type \"$type\", use " . implode(", ", self::TYPES));
		}
	}
}
