<?php

declare(strict_types=1);

namespace kim\present\idviewer\tests;

use kim\present\idviewer\PanelPayload;
use PHPUnit\Framework\TestCase;

final class ResourcePackTest extends TestCase{

    private string $pack;

    protected function setUp() : void{
        $this->pack = dirname(__DIR__) . '/resources/pack/';
    }

    /** @return array<string, mixed> */
    private function json(string $file) : array{
        $decoded = json_decode((string) file_get_contents($this->pack . $file), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        return $decoded;
    }

    /** @return int[] */
    private static function pluginVersion() : array{
        preg_match('/^version:\s*(\d+)\.(\d+)\.(\d+)\s*$/m', (string) file_get_contents(dirname(__DIR__) . '/plugin.yml'), $m);
        return [(int) $m[1], (int) $m[2], (int) $m[3]];
    }

    public function testManifest() : void{
        $manifest = $this->json('manifest.json');
        self::assertSame(2, $manifest['format_version']);
        $uuid = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';
        self::assertMatchesRegularExpression($uuid, $manifest['header']['uuid']);
        self::assertMatchesRegularExpression($uuid, $manifest['modules'][0]['uuid']);
        self::assertNotSame($manifest['header']['uuid'], $manifest['modules'][0]['uuid']);
        self::assertSame('resources', $manifest['modules'][0]['type']);

        //the pack version follows the plugin version
        self::assertSame(self::pluginVersion(), $manifest['header']['version']);
        self::assertSame(self::pluginVersion(), $manifest['modules'][0]['version']);
    }

    public function testUiFilesParse() : void{
        foreach(['ui/_ui_defs.json', 'ui/hud_screen.json', 'ui/pkidview.json'] as $file){
            self::assertNotEmpty($this->json($file), $file);
        }
        self::assertSame(['ui/pkidview.json'], $this->json('ui/_ui_defs.json')['ui_defs']);
    }

    public function testThePackReadsThePrefixOfThePlugin() : void{
        $prefix = PanelPayload::PREFIX;
        $length = strlen($prefix);

        $hud = (string) file_get_contents($this->pack . 'ui/hud_screen.json');
        self::assertStringContainsString("'%.{$length}s'", $hud);
        self::assertStringContainsString("'$prefix'", $hud);

        $panel = (string) file_get_contents($this->pack . 'ui/pkidview.json');
        self::assertStringContainsString("'%.{$length}s' * \$title_text = '$prefix'", $panel);
        //the flag of two rows comes right after the prefix
        self::assertStringContainsString("'%." . ($length + 1) . "s' * \$title_text = '{$prefix}b'", $panel);
        //the lines come after the prefix and the flag
        self::assertStringContainsString("('%." . ($length + 1) . "s' * #pkidview_raw)", $panel);
        //the icon field of a row starts after the marker `i` and the fields before it
        self::assertStringContainsString("'%.1s' * \$subtitle_text", $panel);
        self::assertStringContainsString(
            "'%." . (1 + PanelPayload::ICON_FIELD_LENGTH) . "s' * \$subtitle_text",
            $panel
        );
        self::assertStringContainsString("'%." . PanelPayload::ICON_FIELD_LENGTH . "s' * (\$subtitle_text", $panel);
    }
}
