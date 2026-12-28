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

use Newlandpe\Language\PluginTranslator;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerQuitEvent;

final class SelectionListener implements Listener {
	public function __construct(private Selector $selector, private PluginTranslator $translator) {}

	/**
	 * @handleCancelled
	 */
	public function onBreak(BlockBreakEvent $event) : void {
		$player = $event->getPlayer();
		if (!$this->selector->isSelecting($player)) {
			return;
		}
		$event->cancel();
		$done = $this->selector->select($player, $event->getBlock()->getPosition());
		$player->sendMessage($this->translator->translateFor($player, $done ? "messages.zone_selected" : "messages.first_point"));
	}

	public function onQuit(PlayerQuitEvent $event) : void {
		$this->selector->forget($event->getPlayer());
	}
}
