<?php

declare(strict_types=1);

namespace FrameworkTests\Support;

/**
 * Dossiers temporaires des contrôles, sous FRAMEWORK_TMP s'il est donné (sinon
 * le dossier temporaire du système), supprimés après usage.
 */
final class TempDir
{
    public static function create(): string
    {
        $base = getenv('FRAMEWORK_TMP') ?: sys_get_temp_dir();
        $path = rtrim($base, '/') . '/framework-checks-' . bin2hex(random_bytes(4));

        if (!mkdir($path, 0750, true)) {
            throw new \RuntimeException("Impossible de créer $path");
        }

        return $path;
    }

    public static function remove(string $path): void
    {
        foreach (glob($path . '/*') ?: [] as $file) {
            is_dir($file) ? self::remove($file) : unlink($file);
        }

        rmdir($path);
    }
}
