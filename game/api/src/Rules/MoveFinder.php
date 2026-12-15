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
     * @return list<Move> au plus un par personnage, dans l'ordre de leurs numéros
     */
    public static function all(GameState $state, PlayerState $player, int $face): array
    {
        $moves = [];

        foreach (array_keys($player->pawns) as $pawn) {
            $move = self::one($state, $player, $pawn, $face);

            if ($move !== null) {
                $moves[] = $move;
            }
        }

        return $moves;
    }

    /**
     * Déplacement de ce personnage, ou null s'il ne peut pas jouer cette face.
     */
    public static function one(GameState $state, PlayerState $player, int $pawn, int $face): ?Move
    {
        if (!array_key_exists($pawn, $player->pawns)) {
            return null;
        }

        $from = $player->pawns[$pawn];
        $path = Board::path($from, $face);
        $trot = false;

        // Trot : le trajet plus long remplace le trajet normal, s'il est permis.
        if (self::canTrot($pawn, $from, $face)) {
            $longerPath = Board::path($from, $face + GameRules::TROT_BONUS);
            $trot = self::isFree($state, $player, $pawn, $longerPath);
            $path = $trot ? $longerPath : $path;
        }

        if ($path === [] || !self::isFree($state, $player, $pawn, $path)) {
            return null;
        }

        $to = end($path);
        [$captured, $resisted] = self::meetOpponents($state, $player, $to, $face);

        return new Move($pawn, $from, $to, Board::bounces($from, $face), $trot, $captured, $resisted);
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
     * @param non-empty-list<int> $path
     */
    private static function isFree(GameState $state, PlayerState $player, int $pawn, array $path): bool
    {
        return !Blockade::isOnPath($state, $player, $path)
            && !Blockade::isFull($player, $pawn, end($path));
    }

    /**
     * Adversaires de la case d'arrivée : ceux qui sont capturés, et les Chevaliers
     * que leur armure protège. Sur une case protégée, il ne se passe rien.
     *
     * @return array{list<array{playerId: int, pawn: int}>, list<array{playerId: int, pawn: int}>}
     */
    private static function meetOpponents(GameState $state, PlayerState $player, int $to, int $face): array
    {
        $captured = [];
        $resisted = [];
        $square = Board::circuitSquare($player->seat, $to);

        if ($square === null || Board::isSafeSquare($square)) {
            return [$captured, $resisted];
        }

        foreach ($state->players as $opponent) {
            if ($opponent->seat === $player->seat) {
                continue;
            }

            foreach ($opponent->pawnsOnSquare($square) as $pawn) {
                if ($pawn === GameRules::KNIGHT && $face !== GameRules::ARMOR_PIERCING_FACE) {
                    $resisted[] = ['playerId' => $opponent->id, 'pawn' => $pawn];
                } else {
                    $captured[] = ['playerId' => $opponent->id, 'pawn' => $pawn];
                }
            }
        }

        return [$captured, $resisted];
    }
}
