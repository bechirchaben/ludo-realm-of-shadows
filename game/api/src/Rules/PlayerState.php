<?php

declare(strict_types=1);

namespace Ludo\Rules;

use Ludo\Rules\Cards\Card;

/**
 * Un joueur dans une partie : sa place, ses 4 personnages, son classement.
 */
final class PlayerState
{
    /**
     * @param list<int|null> $pawns progress des personnages 0 à 3
     * @param bool $left a quitté la partie, en cours ou finie
     * @param list<Card> $hand ses cartes, dans l'ordre où il les a reçues (secrètes)
     * @param bool $cursed un Lancer maudit attend son prochain lancer
     * @param bool $skipNext tombé dans une Fosse piégée : son prochain tour sera sauté
     * @param list<int> $cooldowns recharge du pouvoir de chaque personnage (règle 38) :
     *        nombre de ses tours avant de pouvoir le réutiliser, 0 = disponible
     */
    public function __construct(
        public readonly int $id,
        public readonly int $seat,
        public readonly string $name,
        public array $pawns = [null, null, null, null],
        public ?int $rank = null,
        public bool $left = false,
        public array $hand = [],
        public bool $cursed = false,
        public bool $skipNext = false,
        public array $cooldowns = [0, 0, 0, 0],
    ) {
    }

    /**
     * Encore en jeu : ni classé ni parti.
     */
    public function isInPlay(): bool
    {
        return $this->rank === null && !$this->left;
    }

    /**
     * Numéros de ses personnages qui sont sur cette case du circuit (0 à 55).
     *
     * @return list<int>
     */
    public function pawnsOnSquare(int $square): array
    {
        $found = [];

        foreach ($this->pawns as $pawn => $progress) {
            if (Board::circuitSquare($this->seat, $progress) === $square) {
                $found[] = $pawn;
            }
        }

        return $found;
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
