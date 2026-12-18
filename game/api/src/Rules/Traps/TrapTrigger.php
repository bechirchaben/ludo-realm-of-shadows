<?php

declare(strict_types=1);

namespace Ludo\Rules\Traps;

use Ludo\Rules\Board;
use Ludo\Rules\Cards\PitTrap;
use Ludo\Rules\Cards\SpikeTrap;
use Ludo\Rules\EventType;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\PlayerState;

/**
 * Déclencher un piège (règle 27) : seulement quand un personnage adverse du poseur
 * TERMINE un déplacement (action « move ») sur sa case, sur le circuit. Le moteur
 * n'appelle cette classe qu'à la fin d'un « move » : un passage, un recul par Coup
 * de bouclier, Poussée de force ou Case à pics, ou un Échange ne déclenchent rien.
 */
final class TrapTrigger
{
    /**
     * Piège qui attend ce personnage, qui vient de finir son déplacement, ou null.
     * Le Voleur (Marche ombragée) ne déclenche rien : le piège reste, secret. Les
     * personnages du poseur ne craignent pas ses propres pièges.
     */
    public static function find(GameState $state, PlayerState $player, int $pawn): ?Trap
    {
        if ($pawn === GameRules::THIEF) {
            return null;
        }

        $trap = $state->trapAt(Board::circuitSquare($player->seat, $player->pawns[$pawn]));

        return $trap !== null && $trap->ownerId !== $player->id ? $trap : null;
    }

    /**
     * Le piège agit puis disparaît ; sa carte va à la défausse. Tout le monde le
     * voit (« trapTriggered »). À appeler après le déplacement, ses captures et sa
     * carte de capture.
     *
     * @param GameState $state copie de l'état, modifiée ici
     * @param Trap $trap le piège donné par find()
     */
    public static function spring(GameState $state, PlayerState $victim, int $pawn, Trap $trap): GameEvent
    {
        $state->traps = array_values(array_filter($state->traps, fn (Trap $other) => $other !== $trap));
        $state->discard[] = $trap->card;

        $from = $victim->pawns[$pawn];
        $to = $trap->endsTurn() ? PitTrap::spring($victim, $pawn) : SpikeTrap::spring($victim, $pawn);

        return new GameEvent(EventType::TrapTriggered, $victim->id, [
            'ownerId' => $trap->ownerId,
            'card' => $trap->card->value,
            'square' => $trap->square,
            'pawn' => $pawn,
            'from' => $from,
            'to' => $to,
            'turnLost' => $trap->endsTurn(),
        ]);
    }
}
