<?php

declare(strict_types=1);

/**
 * Lance les tests du framework, sans bibliothèque externe : php framework-php/tests/run.php
 *
 * Chaque fichier *Test.php renvoie un tableau « nom du test => fonction ».
 * Un test échoue s'il lance une exception (voir check() ci-dessous).
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $path = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($path)) {
            require $path;
        }
    }
});

function check(bool $condition, string $message): void
{
    if ($condition === false) {
        throw new \RuntimeException($message);
    }
}

/**
 * Vérifie que $action lance une exception de la classe attendue (et, pour une HttpException, du bon statut).
 */
function checkThrows(\Closure $action, string $class, ?int $statusCode = null): void
{
    try {
        $action();
    } catch (\Throwable $exception) {
        check($exception instanceof $class, "$class attendue, " . $exception::class . ' reçue');
        if ($statusCode !== null && $exception instanceof \App\Lib\Http\HttpException) {
            check($exception->statusCode === $statusCode, "statut attendu : $statusCode");
        }
        return;
    }

    throw new \RuntimeException("$class attendue, aucune exception lancée");
}

$passed = 0;
$failed = 0;

foreach (glob(__DIR__ . '/*Test.php') ?: [] as $file) {
    echo PHP_EOL . basename($file, '.php') . PHP_EOL;

    /** @var array<string, \Closure(): void> $tests */
    $tests = require $file;

    foreach ($tests as $name => $test) {
        try {
            $test();
            $passed++;
            echo "  [OK]    $name" . PHP_EOL;
        } catch (\Throwable $exception) {
            $failed++;
            echo "  [ÉCHEC] $name : " . $exception->getMessage() . PHP_EOL;
        }
    }
}

echo PHP_EOL . "$passed réussis, $failed en échec" . PHP_EOL;
exit($failed === 0 ? 0 : 1);
