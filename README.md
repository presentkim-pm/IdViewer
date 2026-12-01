<!-- PROJECT BADGES -->
<div align="center">

![Version][version-badge]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <h3>IdViewer</h3>
  <p align="center">
    Utility that makes it easy to check the string identifiers of items and blocks (PocketMine-MP 5.x).

[Contact to me][author-discord] · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>


<!-- ABOUT THE PROJECT -->

### Overview

- **What it does**
  - After enabling it with `/idv` (or `/idv on`), tapping a block shows a popup with the block's name, its string id with block
    states and the string id of its item. Holding an item shows its name and string id.
  - Example: `Oak Log / minecraft:oak_log[pillar_axis=y] / asItem(minecraft:oak_log[pillar_axis=y])`
- **Why it exists**
  - PocketMine-MP 5 has no numeric ids, so the useful thing to know about a block or item is the identifier you pass
    to `/give`, `StringToItemParser` or the block state serializer.
- The setting is saved per player (by XUID, or by lowercased name when the server runs without Xbox authentication).

---

### Commands & Permissions

| Command            | Description                                                                        | Permission |
|--------------------|------------------------------------------------------------------------------------|------------|
| `/idv [on\|off]`   | Turn the ID view on or off; toggles when `on` / `off` is omitted (in-game only)     | `idv.cmd` (default: op) |
| `/idv copy`        | Send the string id of the held item and of the block you are looking at to the chat as plain text you can copy | `idv.cmd.copy` (default: op) |

The command is autocompleted in the Bedrock client. Toggling shows the new state on the action bar and plays a click
sound to you.

### Languages

Messages and the command description are shown in each player's own language: English (`eng`) and Korean (`kor`).
Other languages fall back to English. Add a language by adding `resources/locale/<code>.ini`.

---

### Installation & Requirements

- **Server**
  - [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` or higher (`plugin.yml` `api: [5.51.0]`).
  - PHP `8.4` or higher.
- **Installation**
  - Download `IdViewer.phar` from [GitHub Releases][releases-url] and place it into your server's `plugins` directory.
  - Restart the server; the plugin will load automatically according to `plugin.yml`.
- **Old versions**
  - The version that shows numeric ids (PocketMine-MP API 4) is kept on the
    [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/idviewer/tree/legacy/pmmp-5.44) branch.
- **Development**
  - `composer install` then `composer test` runs the PHPUnit tests.

-----

[author-discord]: https://discordapp.com/users/345772340279508993

[version-badge]: https://img.shields.io/github/v/release/presentkim-pm/idviewer?display_name=tag&style=for-the-badge&label=VERSION

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/idviewer.svg?style=for-the-badge

[license-badge]: https://img.shields.io/github/license/presentkim-pm/idviewer.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/idviewer/stargazers

[releases-url]: https://github.com/presentkim-pm/idviewer/releases

[issues-url]: https://github.com/presentkim-pm/idviewer/issues

[license-url]: https://github.com/presentkim-pm/idviewer/blob/main/LICENSE
