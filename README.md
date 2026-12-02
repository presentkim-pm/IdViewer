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
  - After enabling it with `/idv` (or `/idv on`), a panel at the top of the screen shows the icon, name and string id
    (with block states) of the block you look at and its item (`asItem`), and below it the icon, name and string id of
    the item in your hand. It changes as you look around or change the held item.
  - Example: `Oak Log` / `minecraft:oak_log[pillar_axis=y]` / `asItem(minecraft:oak_log[pillar_axis=y])`
- **How the panel is drawn**
  - The plugin bundles a resource pack, sends it to every player and makes the server require it. The server sends
    the texts as a title and a subtitle that start with `PKIDVIEW:` and only when they change, and the pack draws them
    as the panel and hides the title. The icon is drawn from the network item id in the subtitle.
  - A title is one channel that the whole screen shares: another plugin that sends titles replaces the panel until the
    next change.
  - With `display: popup` in `config.yml` (or if the pack cannot be registered) no pack is sent, and the old popup is used:
    tap a block, or change the held item, to see it.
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
sound to you. `/feedbacksound [on|off|volume <0~1>]` is the command of [play-sound-utils](https://github.com/presentkim-pm/play-sound-utils) that each player uses to turn the feedback sounds off or change their volume.

### Configuration

`config.yml` has one option.

| Key       | Default | Description |
|-----------|---------|-------------|
| `display` | `panel` | `panel` draws the panel with the bundled resource pack (it is required for players), `popup` shows the text as a popup and sends no pack |

Who uses the viewer is saved in `viewers.yml`; the viewers that 2.1.0 saved in `config.yml` are moved there.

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
