<?php

declare(strict_types=1);

namespace Ludo\Rules;

use Ludo\Rules\Powers\StolenCard;

/**
 * Le tour en cours : qui joue, à quelle étape, jusqu'à quand.
 */
final class Turn
{
    /**
     * @param int|null $face face à jouer pendant l'étape « move », sinon null
     * @param int $deadlineMs fin du tour, en millisecondes depuis le 1er janvier 1970
     * @param bool $hasRolled le joueur a déjà lancé le dé pendant ce tour : pouvoirs
     *        (Coup de bouclier, Échange, Vol) et cartes ne sont plus permis
     * @param bool $powerUsed le joueur a déjà utilisé son pouvoir pendant ce tour
     *        (Saut d'obstacle compris)
     * @param bool $cardPlayed le joueur a déjà joué une carte pendant ce tour
     * @param int|null $loadedFace face choisie par un Dé pipé pour le prochain lancer
     * @param bool $bonus ce tour est le tour en plus d'un Sprint double
     * @param bool $sprintPending un Sprint double a été joué : le même joueur rejouera
     * @param bool $faceLoaded la face à jouer ($face) vient d'un Dé pipé : le Cheval
     *        ne trotte pas (il avance exactement du chiffre choisi)
     * @param StolenCard|null $stealChoice carte volée avec une main pleine, qui attend
     *        le choix du Voleur (règle 39) ; null sinon
     */
    public function __construct(
        public readonly int $seat,
        public readonly int $deadlineMs,
        public TurnStep $step = TurnStep::Roll,
        public ?int $face = null,
        public int $sixesInARow = 0,
        public bool $hasRolled = false,
        public bool $powerUsed = false,
        public bool $cardPlayed = false,
        public ?int $loadedFace = null,
        public readonly bool $bonus = false,
        public bool $sprintPending = false,
        public bool $faceLoaded = false,
        public ?StolenCard $stealChoice = null,
    ) {
    }

    /**
     * La face à jouer donne-t-elle une relance ? Seulement un vrai 6. Un 6 choisi
     * avec le Dé pipé ne compte pas dans sixesInARow (règle 19) : c'est ce qui le
     * distingue, car un vrai 6 met toujours sixesInARow à 1 ou plus.
     */
    public function faceGivesExtraRoll(): bool
    {
        return $this->face === GameRules::EXTRA_ROLL_FACE && $this->sixesInARow > 0;
    }
}
