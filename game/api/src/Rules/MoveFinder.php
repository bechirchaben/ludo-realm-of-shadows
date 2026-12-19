<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Trouve les déplacements permis avec une face. C'est le seul endroit où ils sont
 * calculés : l'aperçu envoyé au joueur, le contrôle de son choix et le coup joué
 * viennent tous d'ici.
 */
final class MoveFinder
{
    /**
     * @param bool $canJump le pouvoir du tour est encore libre : le Cheval peut sauter
     * @param bool $canTrot faux si la face vient d'un Dé pipé : le Cheval avance
     *        alors exactement du chiffre choisi
     * @return list<Move> au plus un par personnage, dans l'ordre de leurs numéros
     */
    public static function all(
        GameState $state,
        PlayerState $player,
        int $face,
        bool $canJump = false,
        bool $canTrot = true,
    ): array {
        $moves = [];

        foreach (array_keys($player->pawns) as $pawn) {
            $move = self::one($state, $player, $pawn, $face, $canJump, $canTrot);

            if ($move !== null) {
                $moves[] = $move;
            }
        }

        return $moves;
    }

    /**
     * Déplacement de ce personnage, ou null s'il ne peut pas jouer cette face.
     *
     * Saut d'obstacle : seulement pour le Cheval, déjà sorti de l'écurie, et
     * seulement s'il ne peut pas jouer sans sauter.
     */
    public static function one(
        GameState $state,
        PlayerState $player,
        int $pawn,
        int $face,
        bool $canJump = false,
        bool $canTrot = true,
    ): ?Move {
        if (!array_key_exists($pawn, $player->pawns)) {
            return null;
        }

        $move = self::find($state, $player, $pawn, $face, false, $canTrot);

        if ($move === null && $canJump && $pawn === GameRules::HORSE && $player->pawns[$pawn] !== null) {
            $move = self::find($state, $player, $pawn, $face, true, $canTrot);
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
        bool $canTrot,
    ): ?Move {
        $from = $player->pawns[$pawn];
        $path = Board::path($from, $face);
        $trot = false;

        // Trot : le trajet plus long remplace le trajet normal, s'il est permis.
        if ($canTrot && self::canTrot($pawn, $from, $face)) {
            $longerPath = Board::path($from, $face + GameRules::TROT_BONUS);
            $trot = self::isAllowed($state, $player, $pawn, $longerPath, $jump);
            $path = $trot ? $longerPath : $path;
        }

        if ($path === [] || !self::isAllowed($state, $player, $pawn, $path, $jump)) {
            return null;
        }

        $to = end($path);
        [$captured, $resisted] = Capture::at($state, $player, $to, $face === GameRules::ARMOR_PIERCING_FACE);

        return new Move($pawn, $from, $to, Board::bounces($from, $face), $trot, $jump, $captured, $resisted);
    }

    /**
     * Le Cheval trotte seulement si la case en plus est encore sur le circuit.
     */
    private static function canTrot(int $pawn, ?int $from, int $face): bool
    {
        return $pawn === GameRules::HORSE
            && $from !== null
            && in_array($face, GameRules::TROT_FACES, true)
            && $from + $face + GameRules::TROT_BONUS <= GameRules::LAST_CIRCUIT;
    }

    /**
     * Sans saut : aucun blocage adverse sur le trajet. Avec le saut : exactement
     * un passage sur un blocage adverse, et pas sur la case d'arrivée (le Cheval
     * ne peut pas s'y arrêter). Un second passage, même sur le même blocage
     * pendant un recul, l'arrête. Dans les deux cas, pas de troisième personnage
     * du joueur sur la case d'arrivée.
     *
     * @param list<int> $path
     */
    private static function isAllowed(GameState $state, PlayerState $player, int $pawn, array $path, bool $jump): bool
    {
        if ($path === [] || Blockade::isFull($player, $pawn, end($path))) {
            return false;
        }

        $blockedSteps = Blockade::blockedSteps($state, $player, $path);

        if (!$jump) {
            return $blockedSteps === [];
        }

        return count($blockedSteps) === 1 && $blockedSteps[0] !== count($path) - 1;
    }
}
