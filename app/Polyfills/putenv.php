<?php

/**
 * Beberapa hosting menonaktifkan putenv() lewat `disable_functions`, sehingga
 * DotEnv milik CodeIgniter gagal dengan "Call to undefined function
 * CodeIgniter\Config\putenv()".
 *
 * Framework memanggil putenv() tanpa backslash, jadi PHP mencari fungsi di
 * namespace pemanggil terlebih dahulu. Pengganti di bawah cukup no-op karena
 * DotEnv juga mengisi $_ENV dan $_SERVER. Akibatnya, nilai dari file .env harus
 * dibaca dengan env(), bukan getenv().
 *
 * File ini harus dimuat sebelum Boot.php (lihat public/index.php dan spark).
 */

namespace CodeIgniter\Config {
    if (! \function_exists('putenv')) {
        function putenv(string $assignment): bool
        {
            return false;
        }
    }
}

// Dipakai oleh `php spark key:generate`
namespace CodeIgniter\Commands\Encryption {
    if (! \function_exists('putenv')) {
        function putenv(string $assignment): bool
        {
            return false;
        }
    }
}

// Dipakai oleh `php spark env`
namespace CodeIgniter\Commands\Utilities {
    if (! \function_exists('putenv')) {
        function putenv(string $assignment): bool
        {
            return false;
        }
    }
}
