<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\PlayerState;

/**
 * Lancer maudit (cursedRoll, 3 cartes, règle 21) : vise un adversaire encore en
 * jeu (ni classé ni parti) qui n'est pas déjà maudit. Le premier lancer de son
 * prochain tour est divisé par 2, arrondi en dessous, au moins 1 (6 devient 3, et
 * ce 3 ne donne pas de relance). Un Dé pipé l'annule.
 */
final class CursedRoll
{
    /**
     * Adversaires qu'on peut maudire, dans l'ordre des places.
     *
     * @return list<CardTarget>
     */
    public static function targets(GameState $state): array
    {
        $targets = [];

        foreach ($state->players as $target) {
            if (self::attempt($state, $target->id) instanceof CardTarget) {
                $targets[] = new CardTarget($target->id);
            }
        }

        return $targets;
    }

    /**
     * @return CardTarget|string la cible, ou la raison du refus
     */
    public static function attempt(GameState $state, ?int $targetPlayerId): CardTarget|string
    {
        $target = self::find($state, $targetPlayerId);

        return match (true) {
            $target === null => "Le joueur visé n'existe pas.",
            $target->seat === $state->turn->seat => 'Le Lancer maudit vise un adversaire.',
            !$target->isInPlay() => 'Ce joueur a fini ou quitté la partie : il ne lancera plus le dé.',
            $target->cursed => 'Ce joueur est déjà maudit.',
            default => new CardTarget($target->id),
        };
    }

    /**
     * @return array<string, mixed> champs de l'événement « cardPlayed »
     */
    public static function play(GameState $state, CardTarget $target): array
    {
        self::find($state, $target->playerId)->cursed = true;

        return ['target' => ['playerId' => $target->playerId]];
    }

    /**
     * Au lancer : la face divisée par 2 si une malédiction attendait ce joueur
     * (elle ne sert qu'une fois), sinon null.
     */
    public static function takeCurse(PlayerState $player, int $face): ?int
    {
        if (!$player->cursed) {
            return null;
        }

        $player->cursed = false;

        return max(GameRules::MIN_FACE, intdiv($face, GameRules::CURSE_DIVISOR));
    }

    /**
     * Joueur de la partie avec cet identifiant, même s'il est parti.
     */
    private static function find(GameState $state, ?int $playerId): ?PlayerState
    {
        foreach ($state->players as $player) {
            if ($player->id === $playerId) {
                return $player;
            }
        }

        return null;
    }
}
