<?php

declare(strict_types=1);

namespace kim\present\idviewer\tests;

use kim\present\idviewer\PanelPayload;
use kim\present\idviewer\PanelRow;
use PHPUnit\Framework\TestCase;

final class PanelPayloadTest extends TestCase{

    public function testIconFieldHasAFixedWidth() : void{
        self::assertSame("xxxxxxxxxx0", PanelPayload::iconField(0));
        self::assertSame("xxxxx327680", PanelPayload::iconField(5 * 65536));
        self::assertSame("xx123456789", PanelPayload::iconField(123456789));
        self::assertSame(PanelPayload::ICON_FIELD_LENGTH, strlen(PanelPayload::iconField(2147483647)));
        // negative values draw nothing instead of breaking the positions
        self::assertSame("xxxxxxxxxx0", PanelPayload::iconField(-1));
    }

    public function testSubtitleHasEveryRowEvenIfEmpty() : void{
        $rows = [new PanelRow(327680, "Stone", "minecraft:stone")];
        self::assertSame("ixxxxx327680xxxxxxxxxx0", PanelPayload::subtitle($rows));
        self::assertSame("ixxxxxxxxxx0xxxxxxxxxx0", PanelPayload::subtitle([]));
        self::assertSame(1 + PanelPayload::MAX_ROWS * PanelPayload::ICON_FIELD_LENGTH, strlen(PanelPayload::subtitle($rows)));
    }

    public function testTitleStartsWithThePrefixAndTheRowFlag() : void{
        $one = new PanelRow(1, "Stone", "minecraft:stone", "asItem(minecraft:stone)");
        $two = new PanelRow(2, "Dirt", "minecraft:dirt");

        self::assertSame(
            "PKIDVIEW:a§fStone\n§7minecraft:stone\n§basItem(minecraft:stone)",
            PanelPayload::title([$one])
        );
        self::assertSame(
            "PKIDVIEW:b§fStone\n§7minecraft:stone\n§basItem(minecraft:stone)\n§fDirt\n§7minecraft:dirt\n§b",
            PanelPayload::title([$one, $two])
        );
        // the pack cuts the title by 9 bytes (prefix) + 1 byte (flag)
        self::assertSame(9, strlen(PanelPayload::PREFIX));
    }
}
