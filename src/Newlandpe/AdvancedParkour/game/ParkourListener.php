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

use Newlandpe\AdvancedParkour\selection\Selector;
use Newlandpe\AdvancedParkour\storage\Storage;
use Newlandpe\Language\PluginTranslator;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityEffectAddEvent;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\inventory\InventoryTransactionEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerDropItemEvent;
use pocketmine\event\player\PlayerExhaustEvent;
use pocketmine\event\player\PlayerGameModeChangeEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerMoveEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerToggleFlightEvent;
use pocketmine\item\Item;
use pocketmine\player\Player;

final class ParkourListener implements Listener {
	public function __construct(
		private ParkourManager $manager,
		private ItemKit $items,
		private Selector $selector,
		private Storage $storage,
		private PluginTranslator $translator
	) {}

	public function onJoin(PlayerJoinEvent $event) : void {
		$player = $event->getPlayer();
		//items are left over after a crash
		$this->storage->load($player->getName(), function() use ($player) : void {
			if ($player->isConnected()) {
				$this->items->restore($player);
			}
		});
	}

	public function onQuit(PlayerQuitEvent $event) : void {
		$this->manager->leave($event->getPlayer(), false);
		$this->storage->unload($event->getPlayer()->getName());
	}

	public function onMove(PlayerMoveEvent $event) : void {
		$player = $event->getPlayer();
		if ($this->manager->session($player) === null) {
			return;
		}
		$from = $event->getFrom();
		$to = $event->getTo();
		$box = $player->getBoundingBox()
			->offsetCopy($to->x - $from->x, $to->y - $from->y, $to->z - $from->z)
			->expandedCopy(0.05, 0.05, 0.05);
		$this->manager->move($player, $to, $box);
	}

	public function onDamage(EntityDamageEvent $event) : void {
		$player = $event->getEntity();
		if (!$player instanceof Player || $this->manager->session($player) === null) {
			return;
		}
		$lethal = $event->getFinalDamage() >= $player->getHealth();
		$cause = $event->getCause();
		$event->cancel();
		if ($lethal || $cause === EntityDamageEvent::CAUSE_VOID || $cause === EntityDamageEvent::CAUSE_LAVA) {
			$this->manager->fall($player);
		}
	}

	public function onItemUse(PlayerItemUseEvent $event) : void {
		if ($this->useItem($event->getPlayer(), $event->getItem())) {
			$event->cancel();
		}
	}

	public function onInteract(PlayerInteractEvent $event) : void {
		if ($event->getAction() === PlayerInteractEvent::RIGHT_CLICK_BLOCK && $this->useItem($event->getPlayer(), $event->getItem())) {
			$event->cancel();
		}
	}

	private function useItem(Player $player, Item $item) : bool {
		$session = $this->manager->session($player);
		$action = ItemKit::action($item);
		if ($session === null || $action === null) {
			return false;
		}
		//one click may fire both events
		$now = microtime(true);
		if ($now - $session->lastItemUse < 0.5) {
			return true;
		}
		$session->lastItemUse = $now;
		match ($action) {
			"checkpoint" => $this->manager->fall($player),
			"restart" => $this->manager->restart($player),
			"leave" => $this->manager->leave($player),
			default => null
		};
		return true;
	}

	public function onTeleport(EntityTeleportEvent $event) : void {
		$player = $event->getEntity();
		if ($player instanceof Player && $this->manager->session($player) !== null && !$this->manager->isTeleporting($player)) {
			$this->manager->leave($player);
		}
	}

	public function onGameMode(PlayerGameModeChangeEvent $event) : void {
		$this->abort($event->getPlayer());
	}

	public function onFlight(PlayerToggleFlightEvent $event) : void {
		if ($event->isFlying()) {
			$this->abort($event->getPlayer());
		}
	}

	public function onEffect(EntityEffectAddEvent $event) : void {
		$player = $event->getEntity();
		if ($player instanceof Player) {
			$this->abort($player);
		}
	}

	private function abort(Player $player) : void {
		$session = $this->manager->session($player);
		if ($session !== null && $session->startedAt !== null) {
			$session->reset();
			$player->sendMessage($this->translator->translateFor($player, "messages.aborted"));
		}
	}

	public function onBreak(BlockBreakEvent $event) : void {
		$player = $event->getPlayer();
		if ($this->manager->session($player) !== null && !$this->selector->isSelecting($player)) {
			$event->cancel();
		}
	}

	public function onPlace(BlockPlaceEvent $event) : void {
		if ($this->manager->session($event->getPlayer()) !== null) {
			$event->cancel();
		}
	}

	public function onDrop(PlayerDropItemEvent $event) : void {
		if (ItemKit::action($event->getItem()) !== null) {
			$event->cancel();
		}
	}

	public function onTransaction(InventoryTransactionEvent $event) : void {
		foreach ($event->getTransaction()->getActions() as $action) {
			if (ItemKit::action($action->getSourceItem()) !== null || ItemKit::action($action->getTargetItem()) !== null) {
				$event->cancel();
				return;
			}
		}
	}

	public function onExhaust(PlayerExhaustEvent $event) : void {
		$player = $event->getPlayer();
		if ($player instanceof Player && $this->manager->session($player) !== null) {
			$event->cancel();
		}
	}
}
