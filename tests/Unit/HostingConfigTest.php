<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use TaskTrack\Support\Config;

final class HostingConfigTest extends TestCase
{
    public function testRenderSelectsItsCaFileAndSupportsAnExplicitOverride(): void
    {
        $render = getenv('RENDER');
        $sslCa = getenv('TASKTRACK_DB_SSL_CA');

        try {
            putenv('TASKTRACK_DB_SSL_CA=');
            putenv('RENDER=false');
            $local = Config::load();
            self::assertFalse($local['on_render']);
            self::assertSame('', $local['database']['ssl_ca']);

            putenv('RENDER=true');
            $hosted = Config::load();
            self::assertTrue($hosted['on_render']);
            self::assertSame('/etc/secrets/aiven-ca.pem', $hosted['database']['ssl_ca']);

            putenv('TASKTRACK_DB_SSL_CA=/custom/database-ca.pem');
            self::assertSame('/custom/database-ca.pem', Config::load()['database']['ssl_ca']);
        } finally {
            putenv($render === false ? 'RENDER' : 'RENDER=' . $render);
            putenv($sslCa === false ? 'TASKTRACK_DB_SSL_CA' : 'TASKTRACK_DB_SSL_CA=' . $sslCa);
        }
    }
}
