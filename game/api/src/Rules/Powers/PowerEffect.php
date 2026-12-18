<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

use Ludo\Rules\EventType;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\Randomness;

/**
 * Applique un pouvoir déjà accepté par PowerFinder : les personnages changent de
 * place (ou une carte change de main), et l'événement « powerUsed » raconte ce qui
 * s'est passé. L'étape du tour et le minuteur ne changent pas, et personne ne relance.
 */
final class PowerEffect
{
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
        $stolen = Steal::take($player, $target, $random);

        return new GameEvent(EventType::PowerUsed, $player->id, $data, ['stolen' => $stolen->value], [
            $player->id,
            $target->id,
        ]);
    }
}
