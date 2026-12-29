<?php

// Constructeur de requêtes et Repository exécutés sur SQLite en mémoire.

declare(strict_types=1);

use FrameworkTests\Support\Databases;

return (require __DIR__ . '/database-shared.php')(Databases::sqlite(...));
