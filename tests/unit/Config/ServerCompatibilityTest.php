<?php

namespace Tests\Unit\Config;

use CodeIgniter\HTTP\SiteURIFactory;
use CodeIgniter\Superglobals;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * @internal
 */
final class ServerCompatibilityTest extends CIUnitTestCase
{
    /** Nginx dapat mengirim PATH_INFO kosong (#234) */
    public function testRouteIsDetectedWhenPathInfoIsEmpty(): void
    {
        $server = [
            'REQUEST_URI'  => '/login?a=1',
            'SCRIPT_NAME'  => '/index.php',
            'QUERY_STRING' => 'a=1',
            'PATH_INFO'    => '',
        ];

        $factory = new SiteURIFactory(new App(), new Superglobals($server, []));

        $this->assertSame('login', $factory->detectRoutePath());
    }

    public function testBootsWhenPutenvIsDisabled(): void
    {
        $root = dirname(__DIR__, 3);
        $dir  = sys_get_temp_dir() . '/putenv-' . bin2hex(random_bytes(6));
        mkdir($dir);
        file_put_contents($dir . '/.env', "TES_PUTENV = 'terbaca'\n");

        $code = sprintf(
            'require %s; require %s; (new CodeIgniter\Config\DotEnv(%s))->load(); echo $_ENV["TES_PUTENV"], "|", $_SERVER["TES_PUTENV"];',
            var_export($root . '/app/Polyfills/putenv.php', true),
            var_export($root . '/vendor/codeigniter4/framework/system/Config/DotEnv.php', true),
            var_export($dir, true),
        );

        exec(
            escapeshellarg(PHP_BINARY) . ' -d disable_functions=putenv -r ' . escapeshellarg($code) . ' 2>&1',
            $output,
            $exitCode,
        );

        unlink($dir . '/.env');
        rmdir($dir);

        $this->assertSame(0, $exitCode, implode("\n", $output));
        $this->assertSame('terbaca|terbaca', implode("\n", $output));
    }

    /**
     * @dataProvider provideEntryPoints
     */
    public function testEntryPointLoadsPolyfillBeforeBoot(string $file): void
    {
        $source   = file_get_contents(dirname(__DIR__, 3) . '/' . $file);
        $polyfill = strpos($source, 'app/Polyfills/putenv.php');

        $this->assertNotFalse($polyfill);
        $this->assertLessThan(strpos($source, "'/Boot.php'"), $polyfill);
    }

    public static function provideEntryPoints(): iterable
    {
        return [
            'web' => ['public/index.php'],
            'cli' => ['spark'],
        ];
    }
}
