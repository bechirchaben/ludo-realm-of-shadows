<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Random\Randomizer;

/**
 * Positions de départ tirées au hasard pour les simulations.
 */
final class RandomStarts
{
    /**
     * Départ groupé : chaque personnage à l'écurie, ou sur une des cases communes
     * 28 à 40, que tous les camps parcourent. Les personnages se croisent alors
     * souvent : blocages, cibles et piles de 3 apparaissent bien plus qu'en partant
     * tous de l'écurie.
     *
     * @param list<int> $seats
     * @return array<int, list<int|null>> positions par place
     */
    public static function clustered(Randomizer $random, array $seats): array
    {
        $positions = [];

        foreach ($seats as $seat) {
            for ($pawn = 0; $pawn < 4; $pawn++) {
                $square = $random->getInt(28, 40);
                $progress = ($square - 14 * ($seat - 1) + 56) % 56;
                $positions[$seat][] = $random->getInt(1, 5) === 1 ? null : $progress;
            }

            // Une fois sur deux, le Voleur rejoint le Cheval : un blocage de plus.
            if ($random->getInt(0, 1) === 1) {
                $positions[$seat][3] = $positions[$seat][0];
            }
        }

        return $positions;
    }
}
