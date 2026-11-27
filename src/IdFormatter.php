<?php

declare(strict_types=1);

namespace kim\present\idviewer;

use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\data\bedrock\item\SavedItemData;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\Tag;

use function count;
use function implode;

/** Formats serialized block / item data as readable string identifiers */
final class IdFormatter{
    private function __construct(){ }

    /** ex) minecraft:oak_log[pillar_axis=y] , or just the name for a block without states */
    public static function blockState(BlockStateData $data) : string{
        $states = [];
        foreach($data->getStates() as $name => $tag){
            $states[] = "$name=" . self::stateValue($tag);
        }
        return $data->getName() . (count($states) > 0 ? "[" . implode(",", $states) . "]" : "");
    }

    /** ex) minecraft:oak_log[pillar_axis=y] for a block item, minecraft:dye:5 for an item with meta */
    public static function item(SavedItemData $data) : string{
        $block = $data->getBlock();
        if($block !== null){
            return self::blockState($block);
        }
        return $data->getName() . ($data->getMeta() !== 0 ? ":" . $data->getMeta() : "");
    }

    private static function stateValue(Tag $tag) : string{
        // Boolean block states are saved as bytes
        return $tag instanceof ByteTag ? ($tag->getValue() !== 0 ? "true" : "false") : (string) $tag->getValue();
    }
}
