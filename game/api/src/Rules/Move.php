<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Un déplacement permis, avec toutes ses conséquences déjà calculées. Il sert à
 * la fois à l'aperçu montré au joueur et au coup réellement joué.
 */
final class Move
{
    /**
     * @param int|null $from position de départ, null pour une sortie de l'écurie
     * @param bool $bounced est allé jusque devant le couloir, puis a reculé
     * @param bool $trot le Cheval avance d'une case de plus que la face
     * @param bool $shadow la nuit, le Voleur avance de 2 cases de plus que la face (règle 36)
     * @param bool $jump le Cheval passe un blocage adverse avec son Saut d'obstacle
     *        (ce déplacement utilise le pouvoir du tour)
     * @param list<array{playerId: int, pawn: int}> $captured adversaires renvoyés à l'écurie
     * @param list<array{playerId: int, pawn: int}> $resisted Chevaliers sauvés par leur armure
     */
    public function __construct(
        public readonly int $pawn,
        public readonly ?int $from,
        public readonly int $to,
        public readonly bool $bounced,
        public readonly bool $trot,
        public readonly bool $shadow,
        public readonly bool $jump,
        public readonly array $captured,
        public readonly array $resisted,
    ) {
    }

    /**
     * Champs de l'événement « moved » qui raconte ce déplacement.
     *
     * @param bool $extraRoll le même joueur relance ensuite
     * @return array<string, mixed>
     */
    public function eventData(bool $extraRoll): array
    {
        return [
            'pawn' => $this->pawn,
            'from' => $this->from,
            'to' => $this->to,
            'bounced' => $this->bounced,
            'trot' => $this->trot,
            'shadow' => $this->shadow,
            'jump' => $this->jump,
            'captured' => $this->captured,
            'resisted' => $this->resisted,
            'arrived' => $this->to === GameRules::HOME,
            'extraRoll' => $extraRoll,
        ];
    }
}
