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
use kim\present\register\resourcepack\ResourcePackRegister;
use kim\present\utils\playsound\FeedbackPreferences;
use kim\present\utils\playsound\FeedbackSounds;
use kim\present\utils\session\PlayerMap;
use pocketmine\block\Block;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\VanillaBlocks;
use pocketmine\command\CommandSender;
use pocketmine\data\bedrock\block\BlockStateSerializeException;
use pocketmine\data\bedrock\item\ItemTypeSerializeException;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemHeldEvent;
use pocketmine\item\Item;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\resourcepacks\ResourcePackException;
use pocketmine\scheduler\ClosureTask;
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

    /** Folder of the bundled resource pack in `resources/` */
    public const string RESOURCE_PACK = "pack";

    /** How often (in ticks) the panel checks what the viewers look at */
    private const int PANEL_INTERVAL = 4;

    /** The panel is sent again after this many ticks even if nothing changed, since a title does not stay forever */
    private const int PANEL_REFRESH = 600;

    /** How long (in ticks) the client keeps a title. It is longer than {@see self::PANEL_REFRESH} */
    private const int PANEL_STAY = 1200;

    /**
     * What each viewer has been sent as the panel, so that it is sent only when it changes
     *
     * @var PlayerMap<array{string, int}> [panel text, server tick], emptied on quit
     */
    private PlayerMap $panelStates;

    /** Whether the ids are shown in the panel of the resource pack, and not as popups */
    private bool $panel = false;

    protected function onLoad() : void{
        self::$instance = $this;
    }

    protected function onEnable() : void{
        $this->saveDefaultConfig();
        $this->viewers = new Config($this->getDataFolder() . self::VIEWERS_FILE, Config::YAML);
        $this->migrateViewers();
        $this->lastInteractions = new PlayerMap($this);
        $this->panelStates = new PlayerMap($this);
        if($this->getConfig()->get("display", "panel") === "panel"){
            $this->panel = $this->registerPanel();
        }
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
        $this->registerCommand();
        FeedbackPreferences::registerCommand($this);
        if($this->panel){
            $this->getScheduler()->scheduleRepeatingTask(new ClosureTask($this->updatePanels(...)), self::PANEL_INTERVAL);
        }
    }

    protected function onDisable() : void{
        $this->saveViewers();
        if($this->panel){
            foreach($this->getServer()->getOnlinePlayers() as $player){
                if($this->isViewer($player)){
                    $player->removeTitles();
                }
            }
        }
    }

    /**
     * Sends the resource pack that draws the panel to every player, and requires it.
     * Returns false (and the popups are used instead) if the pack could not be registered.
     */
    private function registerPanel() : bool{
        try{
            //Unregistered again when the plugin is disabled
            ResourcePackRegister::bindFromResource($this, self::RESOURCE_PACK, required: true);
            return true;
        }catch(ResourcePackException | \InvalidArgumentException $e){
            $this->getLogger()->error("Unable to register the resource pack, the ids are shown as popups: " . $e->getMessage());
            return false;
        }
    }

    /** Sends the panel to the viewers whose panel changed */
    private function updatePanels() : void{
        $tick = $this->getServer()->getTick();
        foreach($this->getServer()->getOnlinePlayers() as $player){
            if(!$this->isViewer($player)){
                continue;
            }

            $rows = $this->collectRows($player);
            if(count($rows) === 0){
                $this->hidePanel($player);
                continue;
            }

            $title = PanelPayload::title($rows);
            $subtitle = PanelPayload::subtitle($rows);
            $text = $title . "\n" . $subtitle;
            $last = $this->panelStates->get($player);
            if($last !== null && $last[0] === $text && $tick - $last[1] < self::PANEL_REFRESH){
                continue;
            }
            $this->panelStates->set($player, [$text, $tick]);
            //The subtitle goes first: the icons come with the title that they belong to
            $player->sendTitle($title, $subtitle, 0, self::PANEL_STAY, 0);
        }
    }

    /**
     * The rows of the panel: the block the player looks at, then the item in the hand
     *
     * @return PanelRow[]
     */
    private function collectRows(Player $player) : array{
        $rows = [];
        $block = $this->getLookedBlock($player);
        if($block !== null){
            $item = $block->asItem();
            $rows[] = new PanelRow(
                $this->iconOf($player, $item),
                $block->getName(),
                $this->describeBlock($block, $player),
                "asItem(" . $this->describeItem($item, $player) . ")"
            );
        }

        $held = $player->getInventory()->getItemInHand();
        if(!$held->isNull()){
            $rows[] = new PanelRow($this->iconOf($player, $held), $held->getName(), $this->describeItem($held, $player));
        }
        return $rows;
    }

    /** The block that the player looks at, skipping air and liquids */
    private function getLookedBlock(Player $player) : ?Block{
        $transparent = [
            BlockTypeIds::AIR => true,
            VanillaBlocks::WATER()->getTypeId() => true,
            VanillaBlocks::LAVA()->getTypeId() => true
        ];
        $block = $player->getTargetBlock(self::LOOK_DISTANCE, $transparent);
        return $block === null || isset($transparent[$block->getTypeId()]) ? null : $block;
    }

    /** The value that draws the icon of the item in the client, 0 if it has no network id */
    private function iconOf(Player $player, Item $item) : int{
        $ids = $player->getNetworkSession()->getTypeConverter()->getItemTranslator()->toNetworkIdQuiet($item);
        return $ids === null ? 0 : $ids[0] * 65536 + $ids[1];
    }

    /** Removes the panel from the screen of the player */
    private function hidePanel(Player $player) : void{
        if($this->panelStates->remove($player) !== null){
            $player->removeTitles();
        }
    }

    /**
     * @priority MONITOR
     * @handleCancelled true
     */
    public function onPlayerInteract(PlayerInteractEvent $event) : void{
        $player = $event->getPlayer();
        if($this->panel || !$this->isViewer($player)){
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
        if($this->panel || !$this->isViewer($player)){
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
        $this->hidePanel($player);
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
