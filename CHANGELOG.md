# Changelog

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
