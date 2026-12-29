<?php

/**
 * Pengganti putenv() untuk hosting yang menonaktifkannya. Cukup no-op karena
 * DotEnv juga mengisi $_ENV dan $_SERVER, jadi baca nilai .env dengan env().
 */

namespace CodeIgniter\Config {
    if (! \function_exists('putenv')) {
        function putenv(string $assignment): bool
        {
            return false;
        }
    }
}

namespace CodeIgniter\Commands\Encryption {
    if (! \function_exists('putenv')) {
        function putenv(string $assignment): bool
        {
            return false;
        }
    }
}

namespace CodeIgniter\Commands\Utilities {
    if (! \function_exists('putenv')) {
        function putenv(string $assignment): bool
        {
            return false;
        }
    }
}
