<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Un joueur dans une partie : sa place, ses 4 personnages, son classement.
 */
final class PlayerState
{
    /**
     * @param list<int|null> $pawns progress des personnages 0 à 3
     * @param bool $left a quitté la partie, en cours ou finie
     */
    public function __construct(
        public readonly int $id,
        public readonly int $seat,
        public readonly string $name,
        public array $pawns = [null, null, null, null],
        public ?int $rank = null,
        public bool $left = false,
    ) {
    }

    /**
     * Numéros des personnages qui peuvent jouer cette face.
     *
     * @return list<int>
     */
    public function movablePawns(int $face): array
    {
        $movable = [];

        foreach ($this->pawns as $pawn => $progress) {
            if (Board::destination($progress, $face) !== null) {
                $movable[] = $pawn;
            }
        }

        return $movable;
    }

    public function hasFinished(): bool
    {
        foreach ($this->pawns as $progress) {
            if ($progress !== GameRules::HOME) {
                return false;
            }
        }

        return true;
    }
}
