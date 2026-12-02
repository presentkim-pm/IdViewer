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
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\idviewer;

use function array_map;
use function count;
use function implode;
use function str_pad;
use function strlen;

use const STR_PAD_LEFT;

/**
 * Builds the texts that the panel of the bundled resource pack reads (resources/pack/ui/pkidview.json).
 *
 * The title carries the text lines and the subtitle carries the icons, as the pack cuts them by their position.
 * The positions are counted in bytes, so the part before the lines has to be ASCII.
 *
 * Title: {@see self::PREFIX}, a flag (`a` for one row, `b` for two), then {@see self::LINES} lines for each row
 * Subtitle: `i`, then the icon field of each of the {@see self::MAX_ROWS} rows
 */
final class PanelPayload{

    /** Starts every title of the panel. The pack hides the vanilla title that starts with it (9 bytes) */
    public const string PREFIX = "PKIDVIEW:";

    /** Rows of the panel: the block you look at, and the item in your hand */
    public const int MAX_ROWS = 2;

    /** Text lines of a row: name, id and the third line */
    public const int LINES = 3;

    /** Width in bytes of the icon field of a row, filled up with `x` on the left */
    public const int ICON_FIELD_LENGTH = 11;

    private function __construct(){}

    /** @param PanelRow[] $rows */
    public static function title(array $rows) : string{
        $lines = array_map(
            static fn(PanelRow $row) : string => "§f$row->name\n§7$row->id\n§b$row->extra",
            $rows
        );
        return self::PREFIX . (count($rows) > 1 ? "b" : "a") . implode("\n", $lines);
    }

    /** @param PanelRow[] $rows */
    public static function subtitle(array $rows) : string{
        $subtitle = "i";
        for($i = 0; $i < self::MAX_ROWS; ++$i){
            $subtitle .= self::iconField(isset($rows[$i]) ? $rows[$i]->aux : 0);
        }
        return $subtitle;
    }

    /**
     * The icon field of a row. The pack removes the `x`, then the renderer reads the number: 0 draws nothing.
     * Zeros do not work as the filling, since a number that starts with them is not read as a string.
     */
    public static function iconField(int $aux) : string{
        $number = (string) ($aux > 0 ? $aux : 0);
        if(strlen($number) > self::ICON_FIELD_LENGTH){
            $number = "0";
        }
        return str_pad($number, self::ICON_FIELD_LENGTH, "x", STR_PAD_LEFT);
    }
}
