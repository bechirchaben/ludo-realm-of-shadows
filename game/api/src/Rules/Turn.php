<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Le tour en cours : qui joue, à quelle étape, jusqu'à quand.
 */
final class Turn
{
    /**
     * @param int|null $face face à jouer pendant l'étape « move », sinon null
     * @param int $deadlineMs fin du tour, en millisecondes depuis le 1er janvier 1970
     * @param bool $hasRolled le joueur a déjà lancé le dé pendant ce tour : le Coup
     *        de bouclier et l'Échange ne sont plus permis
     * @param bool $powerUsed le joueur a déjà utilisé son pouvoir pendant ce tour
     *        (Saut d'obstacle compris)
     */
    public function __construct(
        public readonly int $seat,
        public readonly int $deadlineMs,
        public TurnStep $step = TurnStep::Roll,
        public ?int $face = null,
        public int $sixesInARow = 0,
        public bool $hasRolled = false,
        public bool $powerUsed = false,
    ) {
    }
}
