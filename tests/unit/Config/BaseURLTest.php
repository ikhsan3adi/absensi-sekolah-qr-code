<?php

namespace Tests\Unit\Config;

use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * @internal
 */
final class BaseURLTest extends CIUnitTestCase
{
    /**
     * @dataProvider provideRequests
     */
    public function testDetectBaseURL(string $expected, array $server, string $configured = ''): void
    {
        $this->assertSame($expected, App::detectBaseURL($server, $configured));
    }

    public static function provideRequests(): iterable
    {
        $request = static fn (string $host, string $uri, string $script, array $extra = []): array => [
            'HTTP_HOST'   => $host,
            'REQUEST_URI' => $uri,
            'SCRIPT_NAME' => $script,
        ] + $extra;

        $envExample = 'http://localhost/absensi-sekolah-qr-code/';

        return [
            'spark serve, .env masih contoh' => [
                'http://localhost:8080/', $request('localhost:8080', '/login', '/index.php'), $envExample,
            ],
            'docroot di public, .env masih contoh' => [
                'http://localhost/', $request('localhost', '/login?a=/b', '/index.php'), $envExample,
            ],
            'dibuka lewat IP LAN' => [
                'http://192.168.1.5/', $request('192.168.1.5', '/scan', '/index.php'), $envExample,
            ],
            'subfolder XAMPP' => [
                'http://localhost/absensi/', $request('localhost', '/absensi/login', '/absensi/public/index.php'),
            ],
            'halaman depan subfolder XAMPP' => [
                'http://localhost/absensi/', $request('localhost', '/absensi/', '/absensi/public/index.php'),
            ],
            'subfolder dibuka lewat public' => [
                'http://localhost/absensi/public/',
                $request('localhost', '/absensi/public/login', '/absensi/public/index.php'),
            ],
            'subfolder memakai spasi' => [
                'http://localhost/absensi%20sekolah/',
                $request('localhost', '/absensi%20sekolah/login', '/absensi sekolah/public/index.php'),
            ],
            'project di root hosting' => [
                'http://sekolah.test/', $request('sekolah.test', '/login', '/public/index.php'),
            ],
            'awalan mirip bukan subfolder' => [
                'http://sekolah.test/', $request('sekolah.test', '/absensi-lama/x', '/absensi/public/index.php'),
            ],
            'https langsung' => [
                'https://sekolah.test/', $request('sekolah.test', '/', '/index.php', ['HTTPS' => 'on']), 'http://sekolah.test/',
            ],
            'https lewat proxy sesuai .env' => [
                'https://sekolah.test/', $request('sekolah.test', '/', '/index.php'), 'https://sekolah.test',
            ],
            'https di .env untuk alamat lain' => [
                'http://192.168.1.5/', $request('192.168.1.5', '/', '/index.php'), 'https://sekolah.test/',
            ],
        ];
    }
}
