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

        $block = $event->getBlock();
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
