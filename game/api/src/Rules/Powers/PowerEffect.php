<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

use Ludo\Rules\EventType;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\Night\BlindBash;
use Ludo\Rules\Night\NightEvents;
use Ludo\Rules\Night\Side;
use Ludo\Rules\Randomness;
use Ludo\Rules\RuleException;

/**
 * Applique un pouvoir déjà accepté par PowerFinder : les personnages changent de
 * place (ou une carte change de main), et l'événement « powerUsed » raconte ce qui
 * s'est passé. L'étape du tour et le minuteur ne changent pas, et personne ne relance.
 */
final class PowerEffect
{
    /**
     * Pouvoir demandé par le joueur actif (étape déjà contrôlée par le moteur) : la
     * nuit, le Coup de bouclier frappe à l'aveugle d'un côté (BlindBash) ; sinon le
     * pouvoir vise une cible (PowerFinder), et la nuit chaque joueur reçoit sa
     * version de l'événement (Échange entre alliés).
     *
     * @param GameState $state copie de l'état, modifiée ici
     * @throws RuleException ILLEGAL_POWER, avec la raison du refus
     */
    public static function play(
        GameState $state,
        Power $power,
        int $pawn,
        ?int $targetPlayerId,
        ?int $targetPawn,
        ?Side $side,
        Randomness $random,
    ): GameEvent {
        $isBlind = $power === Power::ShieldBash && $state->isNight();

        // L'API refuse déjà ces demandes (INVALID_ACTION) : ce contrôle protège le moteur.
        if ($isBlind ? $side === null : $side !== null || $targetPlayerId === null || $targetPawn === null) {
            throw new RuleException(RuleException::ILLEGAL_POWER, $isBlind
                ? 'La nuit, le Coup de bouclier frappe devant ou derrière, sans cible.'
                : 'Choisissez le personnage visé.');
        }

        if ($isBlind) {
            $event = BlindBash::apply($state, $pawn, $side, $random);
        } else {
            $result = PowerFinder::one($state, $power, $pawn, $targetPlayerId, $targetPawn);
            $event = NightEvents::veil($state, self::apply($state, $power, $pawn, $result, $random));
        }

        // Le pouvoir a servi : son personnage entre en recharge (règle 38).
        Cooldown::start($state->activePlayer(), $pawn);

        return $event;
    }

    /**
     * @param GameState $state copie de l'état, modifiée ici
     * @param int $pawn personnage qui utilise le pouvoir
     * @param Randomness $random pour choisir la carte volée
     */
    public static function apply(
        GameState $state,
        Power $power,
        int $pawn,
        PowerTarget $result,
        Randomness $random,
    ): GameEvent {
        $player = $state->activePlayer();
        $target = $state->presentPlayer($result->playerId);
        $from = $player->pawns[$pawn];
        $targetFrom = $target->pawns[$result->pawn];

        // Pour un échange entre alliés, $player et $target sont le même joueur :
        // ce sont deux personnages différents, l'ordre ne compte pas.
        $player->pawns[$pawn] = $result->to;
        $target->pawns[$result->pawn] = $result->targetTo;

        foreach ($result->captured as $victim) {
            $state->presentPlayer($victim['playerId'])->pawns[$victim['pawn']] = null;
        }

        $state->turn->powerUsed = true;
        $data = [
            'power' => $power->value,
            'pawn' => $pawn,
            'target' => ['playerId' => $result->playerId, 'pawn' => $result->pawn],
            'from' => $from,
            'to' => $result->to,
            'targetFrom' => $targetFrom,
            'targetTo' => $result->targetTo,
            'captured' => $result->captured,
            'resisted' => $result->resisted,
        ];

        if ($power !== Power::Steal) {
            return new GameEvent(EventType::PowerUsed, $player->id, $data);
        }

        // La carte volée n'est montrée qu'au Voleur et au volé (« stolen »).
        $stolen = Steal::take($player, $target, $state->turn, $random);

        return new GameEvent(EventType::PowerUsed, $player->id, $data, ['stolen' => $stolen->value], [
            $player->id,
            $target->id,
        ]);
    }
}
