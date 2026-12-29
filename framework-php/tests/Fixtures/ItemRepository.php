<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

use App\Lib\Database\Repository;

/**
 * @extends Repository<Item>
 */
final class ItemRepository extends Repository
{
    protected function table(): string
    {
        return 'items';
    }

    protected function fromRow(array $row): Item
    {
        return new Item((int) $row['id'], (string) $row['name'], $row['code'] === null ? null : (string) $row['code']);
    }
}
