<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Rules\GameState;

/**
 * La recharge des pouvoirs (règle 38), refaite à part pour UNE partie, d'après les
 * événements : un « powerUsed » met le compteur du personnage à 3 (Mage, Voleur) ou
 * 2 (Chevalier) ; chaque tour qui commence pour un joueur, tour sauté compris, fait
 * baisser ses compteurs de 1 (jamais sous 0). Le tour en plus d'un Sprint double et
 * une relance ne comptent pas. Le Saut du Cheval n'a pas de recharge.
 */
final class CooldownModel
{
    /** Recharge par personnage : Cheval, Chevalier, Mage, Voleur. */
    private const array AFTER_USE = [0, 2, 3, 3];

    /** @var array<int, list<int>> compteurs attendus, par place */
    private array $expected = [];

    public function __construct(private readonly Checker $check)
    {
    }

    /**
     * À appeler après chaque action : compare les compteurs du moteur aux siens.
     *
     * @param GameState $before état juste avant l'action
     */
    public function afterAction(GameState $before, Table $table): void
    {
        foreach ($before->players as $seat => $player) {
            $this->expected[$seat] ??= $player->cooldowns;
        }

        foreach ($table->events as $event) {
            if ($event->type->value === 'powerUsed') {
                $this->expected[intdiv($event->playerId, 10)][$event->data['pawn']] = self::AFTER_USE[$event->data['pawn']];
            }
        }

        foreach ($this->turnStarts($before, $table) as $seat) {
            $this->expected[$seat] = array_map(fn (int $turns) => max(0, $turns - 1), $this->expected[$seat]);
        }

        foreach ($table->state->players as $seat => $player) {
            $this->check->same($this->expected[$seat], $player->cooldowns, "recharges de la place $seat");
        }
    }

    /**
     * Places dont un tour (joué ou sauté) commence pendant cette action, sans les
     * tours en plus d'un Sprint double.
     *
     * @return list<int>
     */
    private function turnStarts(GameState $before, Table $table): array
    {
        $after = $table->state->turn;
        $types = $table->eventTypes();

        if ($after === null || ($after->seat === $before->turn->seat && array_intersect(['bonusTurn', 'turnSkipped'], $types) === [])) {
            return [];
        }

        $starts = [];
        $afterBonus = false;

        foreach ($table->events as $event) {
            $type = $event->type->value;

            // Un tour sauté qui suit « bonusTurn » est le tour en plus : il ne compte pas.
            if ($type === 'turnSkipped' && !$afterBonus) {
                $starts[] = intdiv($event->playerId, 10);
            }

            $afterBonus = $type === 'bonusTurn';
        }

        return $after->bonus ? $starts : [...$starts, $after->seat];
    }
}
