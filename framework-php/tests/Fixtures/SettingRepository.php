<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

use App\Lib\Database\Repository;

/**
 * Clé primaire qui n'est pas « id », et lignes gardées en tableaux (fromRow par défaut).
 *
 * @extends Repository<array<string, mixed>>
 */
final class SettingRepository extends Repository
{
    protected function table(): string
    {
        return 'settings';
    }

    protected function primaryKey(): string
    {
        return 'name';
    }
}
