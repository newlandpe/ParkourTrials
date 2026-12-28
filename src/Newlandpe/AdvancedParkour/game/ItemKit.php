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

use Newlandpe\AdvancedParkour\storage\Database;
use Newlandpe\Language\PluginTranslator;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\nbt\BigEndianNbtSerializer;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\TreeRoot;
use pocketmine\player\Player;

final class ItemKit {
	private const TAG = "advancedparkour";
	private const SLOTS = ["checkpoint" => 6, "restart" => 7, "leave" => 8];

	public function __construct(private Database $database, private PluginTranslator $translator) {}

	public static function action(Item $item) : ?string {
		$action = $item->getNamedTag()->getString(self::TAG, "");
		return $action === "" ? null : $action;
	}

	public function give(Player $player) : void {
		$inventory = $player->getInventory();
		$saved = [];
		foreach (self::SLOTS as $slot) {
			$item = $inventory->getItem($slot);
			if (!$item->isNull()) {
				$saved[] = $item->nbtSerialize($slot);
			}
		}
		$root = CompoundTag::create()->setTag("items", new ListTag($saved, NBT::TAG_Compound));
		$this->database->stash($player->getName(), (new BigEndianNbtSerializer())->write(new TreeRoot($root)));

		$items = [
			"checkpoint" => VanillaItems::FEATHER(),
			"restart" => VanillaItems::CLOCK(),
			"leave" => VanillaBlocks::BED()->asItem()
		];
		foreach ($items as $action => $item) {
			$item->setCustomName($this->translator->translateFor($player, "messages.item_$action"));
			$item->getNamedTag()->setString(self::TAG, $action);
			$inventory->setItem(self::SLOTS[$action], $item);
		}
	}

	/** Puts the replaced items back; does nothing without a stash */
	public function restore(Player $player) : void {
		$data = $this->database->takeStash($player->getName());
		if ($data === null) {
			return;
		}
		$inventory = $player->getInventory();
		foreach (self::SLOTS as $slot) {
			$inventory->clear($slot);
		}
		$root = (new BigEndianNbtSerializer())->read($data)->mustGetCompoundTag();
		foreach ($root->getListTag("items") ?? [] as $tag) {
			if ($tag instanceof CompoundTag) {
				$inventory->setItem($tag->getByte("Slot"), Item::nbtDeserialize($tag));
			}
		}
	}
}
