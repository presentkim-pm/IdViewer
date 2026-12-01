<?php

/**
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author  PresentKim (debe3721@gmail.com)
 * @link    https://github.com/PresentKim
 * @license https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpIllegalPsrClassPathInspection
 * @noinspection PhpDocSignatureInspection
 * @noinspection PhpDocMissingReturnTagInspection
 * @noinspection SpellCheckingInspection
 * @noinspection PhpUnusedParameterInspection
 */

declare(strict_types=1);

namespace kim\present\idviewer;

use pocketmine\block\Block;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\data\bedrock\block\BlockStateSerializeException;
use pocketmine\data\bedrock\item\ItemTypeSerializeException;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemHeldEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\item\Item;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\SingletonTrait;
use pocketmine\utils\TextFormat;
use pocketmine\world\format\io\GlobalBlockStateHandlers;
use pocketmine\world\format\io\GlobalItemDataHandlers;

use function is_dir;
use function mkdir;
use function strtolower;

final class IdViewer extends PluginBase implements Listener{
    use SingletonTrait;

    /**
     * How long (in ticks) a repeated right click on the same block is ignored.
     * The client keeps sending interactions while the use button is held, so this stops the popup from flickering.
     */
    private const int REPEAT_INTERVAL = 10;

    /**
     * The last block each player right clicked, to show the popup only once per click
     *
     * @var array<int, array{string, int}> spl_object_id => [block key, server tick]
     */
    private array $lastInteractions = [];

    protected function onLoad() : void{
        self::$instance = $this;
    }

    protected function onEnable() : void{
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
    }

    protected function onDisable() : void{
        $this->saveViewers();
    }

    /**
     * @priority MONITOR
     * @handleCancelled true
     */
    public function onPlayerInteract(PlayerInteractEvent $event) : void{
        $player = $event->getPlayer();
        if(!$this->isViewer($player)){
            return;
        }

        if($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){
            return;
        }

        $block = $event->getBlock();
        if(!$this->markInteraction($player, $block)){
            return;
        }

        $player->sendPopup(TextFormat::AQUA . "{$block->getName()} / " . $this->describeBlock($block) . " / asItem(" . $this->describeItem($block->asItem()) . ")");
    }

    /**
     * @priority MONITOR
     * @handleCancelled true
     */
    public function onPlayerItemHeld(PlayerItemHeldEvent $event) : void{
        $player = $event->getPlayer();
        if(!$this->isViewer($player)){
            return;
        }

        $item = $event->getItem();
        $player->sendPopup(TextFormat::AQUA . "{$item->getName()} / " . $this->describeItem($item));
    }

    /** @priority MONITOR */
    public function onPlayerQuit(PlayerQuitEvent $event) : void{
        unset($this->lastInteractions[spl_object_id($event->getPlayer())]);
    }

    /**
     * Records the right click and returns whether the popup should be shown,
     * which is false while the same block keeps being clicked within {@see self::REPEAT_INTERVAL} ticks
     */
    private function markInteraction(Player $player, Block $block) : bool{
        $id = spl_object_id($player);
        $pos = $block->getPosition();
        $key = "{$pos->getWorld()->getId()}:{$pos->getFloorX()}:{$pos->getFloorY()}:{$pos->getFloorZ()}:{$block->getStateId()}";
        $tick = $this->getServer()->getTick();

        $last = $this->lastInteractions[$id] ?? null;
        $this->lastInteractions[$id] = [$key, $tick];
        return $last === null || $last[0] !== $key || $tick - $last[1] > self::REPEAT_INTERVAL;
    }

    /** @param string[] $args */
    public function onCommand(CommandSender $sender, Command $command, string $label, array $args) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage(TextFormat::RED . "It can only be used in-game");
            return true;
        }

        if($this->isViewer($sender)){
            $this->removeViewer($sender);
            $sender->sendMessage(TextFormat::AQUA . "[IdViewer] Disable id viewer");
        }else{
            $this->addViewer($sender);
            $sender->sendMessage(TextFormat::AQUA . "[IdViewer] Enable id viewer");
        }
        return true;
    }

    /** The block's string id with its block states, ex) minecraft:oak_log[pillar_axis=y] */
    private function describeBlock(Block $block) : string{
        try{
            return IdFormatter::blockState(GlobalBlockStateHandlers::getSerializer()->serialize($block->getStateId()));
        }catch(BlockStateSerializeException){
            return "(no string id)";
        }
    }

    /** The item's string id with its block states or meta, ex) minecraft:oak_log[pillar_axis=y] or minecraft:dye:5 */
    private function describeItem(Item $item) : string{
        if($item->isNull()){
            return "minecraft:air";
        }
        try{
            return IdFormatter::item(GlobalItemDataHandlers::getSerializer()->serializeType($item));
        }catch(ItemTypeSerializeException){
            return "(no string id)";
        }
    }

    public function isViewer(Player $player) : bool{
        return (bool) $this->getConfig()->get(self::keyOf($player->getXuid(), $player->getName()), false);
    }

    public function addViewer(Player $player) : void{
        $this->getConfig()->set(self::keyOf($player->getXuid(), $player->getName()), true);
        $this->saveViewers();
    }

    public function removeViewer(Player $player) : void{
        $this->getConfig()->remove(self::keyOf($player->getXuid(), $player->getName()));
        $this->saveViewers();
        unset($this->lastInteractions[spl_object_id($player)]);
    }

    /**
     * The key that identifies a player in the config: the XUID, or the lowercased name for players without one
     * (the XUID is empty when the server runs with xbox-auth disabled).
     */
    public static function keyOf(string $xuid, string $name) : string{
        return $xuid !== "" ? $xuid : strtolower($name);
    }

    private function saveViewers() : void{
        $dataFolder = $this->getDataFolder();
        if(!is_dir($dataFolder)){
            @mkdir($dataFolder, 0777, true);
        }
        $this->getConfig()->save();
    }
}
