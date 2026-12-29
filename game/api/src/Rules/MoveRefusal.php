<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Explique au joueur pourquoi son personnage ne peut pas jouer cette face.
 */
final class MoveRefusal
{
    /**
     * À appeler seulement après un refus de MoveFinder. Pour le Cheval et le
     * Voleur, seul le trajet normal compte : un trot impossible n'est pas un refus.
     * La nuit, un blocage adverse ne bloque pas : il n'est jamais cité (règle 32).
     */
    public static function explain(GameState $state, PlayerState $player, int $pawn, int $face): string
    {
        if (!array_key_exists($pawn, $player->pawns)) {
            return "Ce personnage n'existe pas.";
        }

        $from = $player->pawns[$pawn];
        $path = Board::path($from, $face);

        if ($path === []) {
            return self::wrongFace($from);
        }

        if (!$state->isNight() && Blockade::isOnPath($state, $player, $path)) {
            return $from === null
                ? 'Un blocage adverse est sur votre case de départ : aucun personnage ne peut sortir.'
                : "Un blocage adverse est sur le trajet : on ne peut ni le traverser, ni s'y arrêter.";
        }

        return "Deux de vos personnages sont déjà sur cette case : un troisième ne peut pas s'y arrêter.";
    }

    /**
     * Sur le circuit, toutes les faces ont un trajet : il ne reste que l'écurie,
     * le couloir et l'arrivée.
     */
    private static function wrongFace(?int $from): string
    {
        $neededFace = Board::faceToAdvance($from);

        return match ($from) {
            null => sprintf("Il faut un %d pour sortir ce personnage de l'écurie.", GameRules::EXIT_FACE),
            GameRules::HOME => 'Ce personnage est déjà arrivé.',
            GameRules::HOME - 1 => "Il faut un $neededFace pour arriver à la case $neededFace.",
            default => "Il faut un $neededFace pour avancer à la case $neededFace.",
        };
    }
}
