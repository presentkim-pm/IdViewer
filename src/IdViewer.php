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

use kim\present\lib\command\BaseCommand;
use kim\present\lib\command\completion\CompletionRegistry;
use kim\present\lib\command\config\CommandConfigData;
use kim\present\lib\command\constraint\InGameConstraint;
use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\overload\NamedOverload;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\defaults\EnumParameter;
use kim\present\lib\command\translator\ClosureMessageTranslator;
use kim\present\libmultilingual\traits\MultilingualPluginTrait;
use kim\present\utils\playsound\FeedbackPreferences;
use kim\present\utils\playsound\FeedbackSounds;
use kim\present\utils\session\PlayerMap;
use pocketmine\block\Block;
use pocketmine\command\CommandSender;
use pocketmine\data\bedrock\block\BlockStateSerializeException;
use pocketmine\data\bedrock\item\ItemTypeSerializeException;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemHeldEvent;
use pocketmine\item\Item;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\Config;
use pocketmine\utils\SingletonTrait;
use pocketmine\utils\TextFormat;
use pocketmine\world\format\io\GlobalBlockStateHandlers;
use pocketmine\world\format\io\GlobalItemDataHandlers;

use function count;
use function is_bool;
use function is_dir;
use function mkdir;
use function strtolower;

final class IdViewer extends PluginBase implements Listener{
    use MultilingualPluginTrait;
    use SingletonTrait;

    /** How far (in blocks) `/idv copy` looks for the block the player is looking at */
    private const int LOOK_DISTANCE = 7;

    /**
     * How long (in ticks) a repeated right click on the same block is ignored.
     * The client keeps sending interactions while the use button is held, so this stops the popup from flickering.
     */
    private const int REPEAT_INTERVAL = 10;

    /**
     * The last block each player right clicked, to show the popup only once per click
     *
     * @var PlayerMap<array{string, int}> [block key, server tick], emptied on quit
     */
    private PlayerMap $lastInteractions;

    /** File that saves who uses the viewer, in the data folder */
    private const string VIEWERS_FILE = "viewers.yml";

    /** The players that use the viewer, by {@see self::keyOf()} */
    private Config $viewers;

    protected function onLoad() : void{
        self::$instance = $this;
    }

    protected function onEnable() : void{
        $this->saveDefaultConfig();
        $this->viewers = new Config($this->getDataFolder() . self::VIEWERS_FILE, Config::YAML);
        $this->migrateViewers();
        $this->lastInteractions = new PlayerMap($this);
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
        $this->registerCommand();
        FeedbackPreferences::registerCommand($this);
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

        $player->sendPopup(TextFormat::AQUA . "{$block->getName()} / " . $this->describeBlock($block, $player) . " / asItem(" . $this->describeItem($block->asItem(), $player) . ")");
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
        $player->sendPopup(TextFormat::AQUA . "{$item->getName()} / " . $this->describeItem($item, $player));
    }

    /**
     * Records the right click and returns whether the popup should be shown,
     * which is false while the same block keeps being clicked within {@see self::REPEAT_INTERVAL} ticks
     */
    private function markInteraction(Player $player, Block $block) : bool{
        $pos = $block->getPosition();
        $key = "{$pos->getWorld()->getId()}:{$pos->getFloorX()}:{$pos->getFloorY()}:{$pos->getFloorZ()}:{$block->getStateId()}";
        $tick = $this->getServer()->getTick();

        $last = $this->lastInteractions->get($player);
        $this->lastInteractions->set($player, [$key, $tick]);
        return $last === null || $last[0] !== $key || $tick - $last[1] > self::REPEAT_INTERVAL;
    }

    private function registerCommand() : void{
        CompletionRegistry::getInstance()->activate($this);

        $command = new BaseCommand(
            "idv",
            $this,
            new CommandConfigData("idv", ["name" => "idv", "permission" => "op"]),
            new ClosureMessageTranslator(function(string $id, array $params, ?CommandSender $sender) : ?string{
                $translated = $this->translate($id, $params, $sender);
                return $translated === $id ? null : $translated; //null falls back to the default message of libcommand
            })
        );
        $command->addConstraint(new InGameConstraint());

        // /idv copy
        $command->addOverload((new NamedOverload($command, "copy"))
            ->setHandler(function(CommandSender $sender) : bool{
                if($sender instanceof Player){
                    $this->sendCopyableIds($sender);
                }
                return true;
            })
        );

        // /idv [on|off] : toggles when the state is omitted
        $command->addOverload((new Overload($command))
            ->addParameter(new EnumParameter("state", true, new Enum("on|off", ["on" => true, "off" => false])))
            ->setHandler(function(CommandSender $sender, array $args) : bool{
                if($sender instanceof Player){
                    $state = $args["state"] ?? null;
                    $this->setViewer($sender, is_bool($state) ? $state : !$this->isViewer($sender));
                }
                return true;
            })
        );

        $this->getServer()->getCommandMap()->register($this->getName(), $command);
    }

    /** Sets whether the player sees the ids, and tells the player on the action bar */
    private function setViewer(Player $player, bool $enable) : void{
        if($enable){
            $this->addViewer($player);
        }else{
            $this->removeViewer($player);
        }
        $player->sendActionBarMessage($this->translate($enable ? "idviewer.enabled" : "idviewer.disabled", [], $player));
        ($enable ? FeedbackSounds::toggleOn() : FeedbackSounds::toggleOff())->send($player);
    }

    /**
     * Sends the string ids of the held item and of the block the player looks at as plain chat text,
     * one line each, so that they can be copied.
     */
    private function sendCopyableIds(Player $player) : void{
        $item = $player->getInventory()->getItemInHand();
        $player->sendMessage($this->translate("idviewer.copy.item", [$this->describeItem($item, $player)], $player));

        $block = $player->getTargetBlock(self::LOOK_DISTANCE);
        $player->sendMessage($block === null
            ? $this->translate("idviewer.copy.noBlock", [], $player)
            : $this->translate("idviewer.copy.block", [$this->describeBlock($block, $player)], $player)
        );
    }

    /** The block's string id with its block states, ex) minecraft:oak_log[pillar_axis=y] */
    private function describeBlock(Block $block, Player $player) : string{
        try{
            return IdFormatter::blockState(GlobalBlockStateHandlers::getSerializer()->serialize($block->getStateId()));
        }catch(BlockStateSerializeException){
            return $this->translate("idviewer.noStringId", [], $player);
        }
    }

    /** The item's string id with its block states or meta, ex) minecraft:oak_log[pillar_axis=y] or minecraft:dye:5 */
    private function describeItem(Item $item, Player $player) : string{
        if($item->isNull()){
            return "minecraft:air";
        }
        try{
            return IdFormatter::item(GlobalItemDataHandlers::getSerializer()->serializeType($item));
        }catch(ItemTypeSerializeException){
            return $this->translate("idviewer.noStringId", [], $player);
        }
    }

    /**
     * Until 2.1.0 the viewers were saved in config.yml, one `<key>: true` line for each. Moves them to viewers.yml
     * and restores config.yml to the default one, which has the options.
     */
    private function migrateViewers() : void{
        $config = $this->getConfig();
        $legacy = [];
        foreach($config->getAll() as $key => $value){
            if($key !== "display" && $value === true){
                $legacy[(string) $key] = true;
            }
        }
        if(count($legacy) === 0){
            return;
        }

        $this->viewers->setAll($this->viewers->getAll() + $legacy);
        $this->saveViewers();
        $this->saveResource("config.yml", true);
        $this->reloadConfig();
    }

    public function isViewer(Player $player) : bool{
        return (bool) $this->viewers->get(self::keyOf($player->getXuid(), $player->getName()), false);
    }

    public function addViewer(Player $player) : void{
        $this->viewers->set(self::keyOf($player->getXuid(), $player->getName()), true);
        $this->saveViewers();
    }

    public function removeViewer(Player $player) : void{
        $this->viewers->remove(self::keyOf($player->getXuid(), $player->getName()));
        $this->saveViewers();
        $this->lastInteractions->remove($player);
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
        $this->viewers->save();
    }
}
