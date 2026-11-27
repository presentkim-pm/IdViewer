<?php

declare(strict_types=1);

namespace kim\present\idviewer\tests;

use kim\present\idviewer\IdFormatter;
use kim\present\idviewer\IdViewer;
use PHPUnit\Framework\TestCase;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\data\bedrock\item\SavedItemData;
use pocketmine\item\VanillaItems;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\world\format\io\GlobalBlockStateHandlers;
use pocketmine\world\format\io\GlobalItemDataHandlers;

final class IdFormatterTest extends TestCase{

    public function testBlockWithoutStates() : void{
        self::assertSame("minecraft:stone", IdFormatter::blockState(BlockStateData::current("minecraft:stone", [])));
    }

    public function testStateValueTypes() : void{
        $data = BlockStateData::current("minecraft:test", [
            "axis" => new StringTag("y"),
            "age" => new IntTag(3),
            "lit" => new ByteTag(1),
            "open" => new ByteTag(0),
        ]);
        self::assertSame("minecraft:test[axis=y,age=3,lit=true,open=false]", IdFormatter::blockState($data));
    }

    public function testRealBlockState() : void{
        $data = GlobalBlockStateHandlers::getSerializer()->serialize(VanillaBlocks::OAK_LOG()->getStateId());
        self::assertSame("minecraft:oak_log[pillar_axis=y]", IdFormatter::blockState($data));
    }

    public function testRealBlockItem() : void{
        $data = GlobalItemDataHandlers::getSerializer()->serializeType(VanillaBlocks::OAK_LOG()->asItem());
        self::assertSame("minecraft:oak_log[pillar_axis=y]", IdFormatter::item($data));
    }

    public function testRealPlainItem() : void{
        $data = GlobalItemDataHandlers::getSerializer()->serializeType(VanillaItems::DIAMOND());
        self::assertSame("minecraft:diamond", IdFormatter::item($data));
    }

    public function testItemWithMeta() : void{
        self::assertSame("minecraft:test:5", IdFormatter::item(new SavedItemData("minecraft:test", 5)));
        $dye = GlobalItemDataHandlers::getSerializer()->serializeType(VanillaItems::DYE()->setColor(DyeColor::RED));
        self::assertSame($dye->getName() . ($dye->getMeta() !== 0 ? ":" . $dye->getMeta() : ""), IdFormatter::item($dye));
    }

    public function testPlayerKeyFallsBackToLowercasedName() : void{
        self::assertSame("2535400000000000", IdViewer::keyOf("2535400000000000", "Steve"));
        self::assertSame("steve", IdViewer::keyOf("", "Steve"));
    }
}
