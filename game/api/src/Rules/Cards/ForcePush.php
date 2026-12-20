<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

use Ludo\Rules\Board;
use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\PlayerState;
use Ludo\Rules\Protection;
use Ludo\Rules\PushBack;

/**
 * Poussée de force (forcePush, 3 cartes, règle 22) : un personnage adverse du
 * circuit, à n'importe quelle distance, recule de 2 cases. Même règle que le Coup
 * de bouclier (voir PushBack) : jamais derrière sa case de départ, il capture sur
 * sa case d'arrivée (sauf case protégée, sauf Chevalier), aucune relance. Pas sur
 * un personnage posé sur une case protégée ni protégé par son Mage. Impossible la
 * nuit (règle 34) : elle n'est alors jamais proposée.
 */
final class ForcePush
{
    /**
     * Personnages qu'on peut repousser, rangés par place puis par personnage.
     *
     * @return list<CardTarget>
     */
    public static function targets(GameState $state): array
    {
        $targets = [];

        foreach ($state->players as $target) {
            foreach (array_keys($target->pawns) as $pawn) {
                $result = self::attempt($state, $target, $pawn);

                if ($result instanceof CardTarget) {
                    $targets[] = $result;
                }
            }
        }

        return $targets;
    }

    /**
     * @return CardTarget|string la cible avec son recul, ou la raison du refus
     */
    public static function attempt(GameState $state, ?PlayerState $target, ?int $pawn): CardTarget|string
    {
        // Avant tout autre contrôle : le refus ne doit rien dire de la cible.
        if ($state->isNight()) {
            return 'La Poussée de force est impossible la nuit.';
        }

        if ($target === null || !array_key_exists($pawn, $target->pawns)) {
            return "Le personnage visé n'existe pas.";
        }

        if ($target->seat === $state->turn->seat) {
            return 'La Poussée de force vise un personnage adverse.';
        }

        if (!Board::isOnCircuit($target->pawns[$pawn])) {
            return "Le personnage visé n'est pas sur le circuit (écurie, couloir ou arrivée).";
        }

        $protection = Protection::reason($target, $pawn, 'les cartes adverses');

        if ($protection !== null) {
            return $protection;
        }

        $push = PushBack::of($state, $target, $pawn, GameRules::FORCE_PUSH_DISTANCE);

        return new CardTarget($target->id, $pawn, $push);
    }

    /**
     * Fait reculer le personnage visé et renvoie à l'écurie ceux qu'il capture.
     *
     * @return array<string, mixed> champs de l'événement « cardPlayed »
     */
    public static function play(GameState $state, CardTarget $target): array
    {
        $pushed = $state->presentPlayer($target->playerId);
        $targetFrom = $pushed->pawns[$target->pawn];
        $pushed->pawns[$target->pawn] = $target->push->targetTo;

        foreach ($target->push->captured as $victim) {
            $state->presentPlayer($victim['playerId'])->pawns[$victim['pawn']] = null;
        }

        return [
            'target' => ['playerId' => $target->playerId, 'pawn' => $target->pawn],
            'targetFrom' => $targetFrom,
            'targetTo' => $target->push->targetTo,
            'captured' => $target->push->captured,
            'resisted' => $target->push->resisted,
        ];
    }
}
