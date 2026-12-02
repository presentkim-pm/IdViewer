# Changelog

## 2.2.0 (2026-12-02)

### ✨ Features
- The ids are shown in a panel at the top of the screen instead of a popup: the icon, name and string id of the block
  you look at (and the id of its item), and of the item in your hand. It is sent only when what you look at changes.
  The panel is drawn by a resource pack bundled in the plugin (sent to every player and required), from a title that
  starts with `PKIDVIEW:` and a subtitle that carries the icons.
- `display` option in the new `config.yml`: `panel` (default) or `popup`. The popup of 2.1.0 is also used when the
  resource pack cannot be registered.
- `/feedbacksound [on|off|volume <0~1>]` lets each player turn the feedback sounds off or change their volume.
- The syntax error message of libcommand 3.2 is translated (English and Korean).

### 🔄 Changes
- Requires [presentkim/libcommand](https://github.com/presentkim-pm/libcommand) `^3.2`,
  [presentkim/play-sound-utils](https://github.com/presentkim-pm/play-sound-utils) `^4.2` and
  [presentkim/resourcepack-register](https://github.com/presentkim-pm/resourcepack-register) `^2.2`.
- The players that use the viewer are saved in `viewers.yml`. The ones saved in `config.yml` by earlier versions are
  moved there when the plugin starts.

## 2.1.0 (2026-12-01)

### ✨ Features
- `/idv [on|off]`: the client autocompletes the command, and `on` / `off` sets the state directly
  (without an argument it still toggles).
- `/idv copy` sends the string id of the held item and of the block you are looking at to the chat as plain text,
  one line each, so that you can copy them.
- Messages are translated per player (English and Korean, `resources/locale`), including the description of the
  command in the command list and the messages of the command library.
- Toggling shows the new state on the action bar and plays a toggle sound to that player, instead of a chat message.

### 🔄 Changes
- Requires [presentkim/libcommand](https://github.com/presentkim-pm/libcommand) `^3.1`,
  [presentkim/libmultilingual](https://github.com/presentkim-pm/libmultilingual) `^2.1` and
  [presentkim/play-sound-utils](https://github.com/presentkim-pm/play-sound-utils) `^4.1` (bundled and shaded into the phar).
- The command is registered by libcommand instead of `plugin.yml`; its permission stays `idv.cmd`.

## 2.0.1 (2026-12-01)

### 🐛 Fixes
- The block popup was shown on left clicks too, and kept being sent while the use button was held. It is now shown
  only on a right click, once per block: clicking the same block again within half a second is ignored.

## 2.0.0 (2026-11-27)

The Poggit plugin version for PocketMine-MP API 4 is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/idviewer/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` and **PHP 8.4+**.
- Distributed as a phar from GitHub Releases instead of Poggit.
- Numeric item / block ids and meta no longer exist in PocketMine-MP 5, so the viewer shows **string identifiers**
  instead of `id:meta`.

### ✨ Features
- Tapping a block shows its name, its string id with block states (ex. `minecraft:oak_log[pillar_axis=y]`) and the
  string id of the item it drops as (`asItem`).
- Holding an item shows its name and string id, with its block states (block items) or meta (when not 0).

### 🐛 Fixes
- Players without an XUID (servers with `xbox-auth` disabled) all shared the empty key, so toggling the viewer for one
  player toggled it for everyone. The lowercased name is used when the XUID is empty.
- The setting is saved right after each toggle, not only when the plugin is disabled.

### 🔄 Changes
- `composer.json` added (Composer is only used for development and testing); `plugin.yml` has `src-namespace-prefix`.

### 🧪 Tests
- PHPUnit tests (identifier formatting against the real serializers, player key) and GitHub Actions CI.
