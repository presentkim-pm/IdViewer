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

/** One row of the panel: the icon, the name and the ids of a block or an item */
final readonly class PanelRow{

    /**
     * @param int    $aux   Network item id x 65536 + meta, which draws the icon (0 for none)
     * @param string $name  Name of the block or item
     * @param string $id    String id with block states or meta
     * @param string $extra Third line, may be empty
     */
    public function __construct(
        public int $aux,
        public string $name,
        public string $id,
        public string $extra = ""
    ){}
}
