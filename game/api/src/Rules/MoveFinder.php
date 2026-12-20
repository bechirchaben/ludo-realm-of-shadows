<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Trouve les déplacements permis avec une face. C'est le seul endroit où ils sont
 * calculés : l'aperçu envoyé au joueur, le contrôle de son choix et le coup joué
 * viennent tous d'ici.
 *
 * La nuit (règle 32), un blocage adverse ne bloque pas : le trajet ne dépend plus
 * que des personnages du joueur, et le Saut d'obstacle ne sert plus.
 */
final class MoveFinder
{
    /**
     * @param bool $canJump le pouvoir du tour est encore libre : le Cheval peut sauter
     * @param bool $rolledFace faux si la face vient d'un Dé pipé : le Cheval ne trotte
     *        pas et le Voleur n'avance pas plus vite, ils avancent exactement du chiffre choisi
     * @return list<Move> au plus un par personnage, dans l'ordre de leurs numéros
     */
    public static function all(
        GameState $state,
        PlayerState $player,
        int $face,
        bool $canJump = false,
        bool $rolledFace = true,
    ): array {
        $moves = [];

        foreach (array_keys($player->pawns) as $pawn) {
            $move = self::one($state, $player, $pawn, $face, $canJump, $rolledFace);

            if ($move !== null) {
                $moves[] = $move;
            }
        }

        return $moves;
    }

    /**
     * Déplacement de ce personnage, ou null s'il ne peut pas jouer cette face.
     *
     * Saut d'obstacle : seulement pour le Cheval, déjà sorti de l'écurie, seulement
     * s'il ne peut pas jouer sans sauter, et jamais la nuit.
     */
    public static function one(
        GameState $state,
        PlayerState $player,
        int $pawn,
        int $face,
        bool $canJump = false,
        bool $rolledFace = true,
    ): ?Move {
        if (!array_key_exists($pawn, $player->pawns)) {
            return null;
        }

        $move = self::find($state, $player, $pawn, $face, false, $rolledFace);
        $mayJump = $canJump && !$state->isNight() && $pawn === GameRules::HORSE && $player->pawns[$pawn] !== null;

        if ($move === null && $mayJump) {
            $move = self::find($state, $player, $pawn, $face, true, $rolledFace);
        }

        return $move;
    }

    /**
     * Même calcul avec ou sans saut : le saut change seulement ce qu'un trajet
     * a le droit de traverser (voir isAllowed).
     */
    private static function find(
        GameState $state,
        PlayerState $player,
        int $pawn,
        int $face,
        bool $jump,
        bool $rolledFace,
    ): ?Move {
        $from = $player->pawns[$pawn];
        $path = Board::path($from, $face);
        $bonus = $rolledFace ? self::bonusSquares($state, $pawn, $from, $face) : 0;
        $hasBonus = false;

        // Trot ou Marche de l'ombre : le trajet plus long remplace le trajet normal, s'il est permis.
        if ($bonus > 0) {
            $longerPath = Board::path($from, $face + $bonus);
            $hasBonus = self::isAllowed($state, $player, $pawn, $longerPath, $jump);
            $path = $hasBonus ? $longerPath : $path;
        }

        if ($path === [] || !self::isAllowed($state, $player, $pawn, $path, $jump)) {
            return null;
        }

        $to = end($path);
        [$captured, $resisted] = Capture::at($state, $player, $to, $face === GameRules::ARMOR_PIERCING_FACE);
        $trot = $hasBonus && $pawn === GameRules::HORSE;
        $shadow = $hasBonus && $pawn === GameRules::THIEF;

        return new Move($pawn, $from, $to, Board::bounces($from, $face), $trot, $shadow, $jump, $captured, $resisted);
    }

    /**
     * Cases en plus de la face, seulement si l'arrivée reste sur le circuit (54 au
     * plus) : le trot du Cheval avec un 1, un 3 ou un 5 (règle 10), la Marche de
     * l'ombre du Voleur la nuit (règle 36). Rien à la sortie de l'écurie.
     */
    private static function bonusSquares(GameState $state, int $pawn, ?int $from, int $face): int
    {
        $bonus = match (true) {
            $pawn === GameRules::HORSE && in_array($face, GameRules::TROT_FACES, true) => GameRules::TROT_BONUS,
            $pawn === GameRules::THIEF && $state->isNight() => GameRules::SHADOW_BONUS,
            default => 0,
        };

        return $from !== null && $from + $face + $bonus <= GameRules::LAST_CIRCUIT ? $bonus : 0;
    }

    /**
     * Sans saut : aucun blocage adverse sur le trajet (la nuit, ils ne comptent
     * pas). Avec le saut : exactement un passage sur un blocage adverse, et pas sur
     * la case d'arrivée (le Cheval ne peut pas s'y arrêter). Un second passage, même
     * sur le même blocage pendant un recul, l'arrête. Dans tous les cas, pas de
     * troisième personnage du joueur sur la case d'arrivée.
     *
     * @param list<int> $path
     */
    private static function isAllowed(GameState $state, PlayerState $player, int $pawn, array $path, bool $jump): bool
    {
        if ($path === [] || Blockade::isFull($player, $pawn, end($path))) {
            return false;
        }

        $blockedSteps = $state->isNight() ? [] : Blockade::blockedSteps($state, $player, $path);

        if (!$jump) {
            return $blockedSteps === [];
        }

        return count($blockedSteps) === 1 && $blockedSteps[0] !== count($path) - 1;
    }
}
