<?php

declare(strict_types=1);

namespace kim\present\idviewer\tests;

use PHPUnit\Framework\TestCase;
use pocketmine\plugin\PluginDescription;

final class PluginManifestTest extends TestCase{

    public function testManifestParsesOnTheServer() : void{
        if(!function_exists('yaml_parse')){
            self::markTestSkipped('ext-yaml is required to parse plugin.yml');
        }
        $description = new PluginDescription(file_get_contents(dirname(__DIR__) . '/plugin.yml'));

        self::assertSame("IdViewer", $description->getName());
        self::assertSame("kim\\present\\idviewer\\IdViewer", $description->getMain());
        // the command is registered by libcommand, not by plugin.yml
        self::assertSame([], $description->getCommands());
        // getPermissions() groups the permissions by their default value
        $names = [];
        foreach($description->getPermissions() as $permissions){
            foreach($permissions as $permission){
                $names[] = $permission->getName();
            }
        }
        self::assertContains("idv.cmd", $names);
    }
}
