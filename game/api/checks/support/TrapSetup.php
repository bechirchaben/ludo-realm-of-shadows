<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Rules\Cards\Card;
use Ludo\Rules\Traps\Trap;

/**
 * Prépare des pièges sur une table d'essai, sans passer par la pose (pour vérifier
 * leur déclenchement dans une situation choisie).
 */
final class TrapSetup
{
    /**
     * Remplace les pièges du plateau. Les cartes ne sont pas retirées du paquet :
     * le total de 15 n'est donc plus vérifié sur cette table.
     *
     * @param list<array{int, string, int}> $traps [place du poseur, carte, case commune]
     */
    public static function place(Table $table, array $traps): Table
    {
        $table->state->traps = array_map(
            fn (array $trap) => new Trap($trap[0] * 10, Card::from($trap[1]), $trap[2]),
            $traps,
        );

        return $table;
    }

    /**
     * @return list<array{int, string, int}> pièges du plateau, même forme que place()
     */
    public static function of(Table $table): array
    {
        return array_map(
            fn (Trap $trap) => [intdiv($trap->ownerId, 10), $trap->card->value, $trap->square],
            $table->state->traps,
        );
    }
}
