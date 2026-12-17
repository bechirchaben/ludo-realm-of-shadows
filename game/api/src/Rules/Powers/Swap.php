<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

use Ludo\Rules\Board;
use Ludo\Rules\GameRules;
use Ludo\Rules\PlayerState;

/**
 * Effet de l'Échange téléporté (Mage) sur un personnage déjà reconnu comme cible
 * à portée (voir PowerFinder) : les deux échangent leur place. Il passe
 * par-dessus les blocages et ne capture personne.
 */
final class Swap
{
    /**
     * @return PowerTarget|string le résultat, ou la raison du refus
     */
    public static function effect(PlayerState $player, PlayerState $target, int $targetPawn): PowerTarget|string
    {
        $mageFrom = $player->pawns[GameRules::MAGE];
        $targetFrom = $target->pawns[$targetPawn];
        $mageSquare = Board::circuitSquare($player->seat, $mageFrom);
        $targetSquare = Board::circuitSquare($target->seat, $targetFrom);

        // Chemin le plus court du Mage jusqu'à la cible (1 à GameRules::SWAP_RANGE cases, déjà
        // contrôlé par PowerFinder) : le Mage le fait dans un sens, la cible dans l'autre, chacun
        // sur son propre parcours. Aucun des deux ne bouge donc de plus de SWAP_RANGE cases.
        $offset = Board::offset($mageSquare, $targetSquare);
        $mageTo = $mageFrom + $offset;
        $targetTo = $targetFrom - $offset;

        $refusal = self::outOfRoute('votre Mage', $mageTo) ?? self::outOfRoute('le personnage visé', $targetTo);

        if ($refusal !== null) {
            return $refusal;
        }

        // Personnages qui quittent leur case : ils ne comptent plus là où ils étaient.
        $leaving = [[$player->id, GameRules::MAGE], [$target->id, $targetPawn]];

        if (
            self::wouldOverflow($player, $targetSquare, $leaving)
            || self::wouldOverflow($target, $mageSquare, $leaving)
        ) {
            return "L'échange mettrait un troisième personnage d'un même joueur sur une case.";
        }

        return new PowerTarget($target->id, $targetPawn, $mageTo, $targetTo);
    }

    /**
     * Raison du refus si cette nouvelle position n'est plus sur le circuit de ce
     * personnage (entre sa case de départ, 0, et la case devant son couloir, 54).
     */
    private static function outOfRoute(string $who, int $progress): ?string
    {
        if ($progress < GameRules::START) {
            return "L'échange ferait passer $who derrière sa case de départ.";
        }

        if ($progress > GameRules::LAST_CIRCUIT) {
            return "L'échange ferait passer $who au-delà de la case devant son couloir.";
        }

        return null;
    }

    /**
     * Un personnage de ce joueur arrive sur cette case : y en aurait-il alors plus
     * de deux ? Ceux qui partent de cette case (l'échange se fait entre deux
     * alliés) ne comptent pas.
     *
     * @param list<array{int, int}> $leaving [identifiant du joueur, personnage]
     */
    private static function wouldOverflow(PlayerState $owner, int $square, array $leaving): bool
    {
        $staying = array_filter(
            $owner->pawnsOnSquare($square),
            fn (int $pawn) => !in_array([$owner->id, $pawn], $leaving, true),
        );

        return count($staying) >= GameRules::BLOCKADE_SIZE;
    }
}
