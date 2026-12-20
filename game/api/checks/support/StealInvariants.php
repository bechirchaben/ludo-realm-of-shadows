<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\RuleException;
use Random\Randomizer;

/**
 * Le Vol à la tire avec une main pleine (règle 39), refait à part : où va la carte
 * volée, ce que change le choix du Voleur, et ce que chaque lecteur reçoit de
 * « stealResolved ».
 */
final class StealInvariants
{
    /** Compteurs des simulations : ce que playChoice() a fait. */
    public const array CHOICES = [
        'carte volée jetée' => 0,
        'carte volée gardée' => 0,
        'carte volée jetée (temps écoulé)' => 0,
        'refus pendant le choix' => 0,
        'indice hors de la main' => 0,
    ];

    public function __construct(private readonly Checker $check)
    {
    }

    /**
     * Le Vol qui vient d'être joué : la carte volée va à la fin de la main du Voleur,
     * ou attend son choix si sa main était pleine.
     */
    public function afterSteal(GameState $before, Table $table): void
    {
        $event = $table->events[0];
        $seat = $before->turn->seat;
        $victimId = $event->data['target']['playerId'];
        $stolen = $event->secret['stolen'];
        $handBefore = self::names($before->players[$seat]->hand);
        $isFull = count($handBefore) >= 4;
        $pending = $table->state->turn->stealChoice;

        $this->check->same([$seat * 10, $victimId], $event->readers, 'carte volée : le Voleur et le volé');
        $this->check->same($isFull ? $handBefore : [...$handBefore, $stolen], $table->hand($seat), 'main du Voleur');
        $this->check->same(
            $isFull ? [$stolen, $victimId] : null,
            $pending === null ? null : [$pending->card->value, $pending->victimId],
            'carte volée en attente seulement avec une main pleine',
        );
        $victimBefore = self::names($before->players[intdiv($victimId, 10)]->hand);
        $this->check->true(in_array($stolen, $victimBefore, true), 'carte prise au volé');
        $this->check->same(count($victimBefore) - 1, count($table->state->players[intdiv($victimId, 10)]->hand), 'main du volé');
    }

    /**
     * Pendant le choix du Voleur, une action au hasard, vérifiée : un lancer refusé,
     * un indice hors de la main, le temps qui finit, ou un vrai choix.
     *
     * @return string son nom dans CHOICES
     */
    public function playChoice(Table $table, Randomizer $random): string
    {
        $before = $table->state;
        $dice = $random->getInt(1, 10);

        if ($dice <= 2) {
            $refused = $dice === 1
                ? $table->refused(RuleException::WRONG_STEP, fn () => $table->roll($random->getInt(1, 6)))
                : $table->refused(RuleException::ILLEGAL_POWER, fn () => $table->stealChoice([-1, 4][$random->getInt(0, 1)]));
            $this->check->true($refused !== '', 'refus expliqué');
            // Rien ne s'est passé : les événements de l'action précédente ne comptent plus.
            $table->events = [];

            return $dice === 1 ? 'refus pendant le choix' : 'indice hors de la main';
        }

        if ($dice === 3) {
            $table->nowMs = $before->turn->deadlineMs;
            $table->expire();
            $this->afterChoice($before, $table, null, true);

            return 'carte volée jetée (temps écoulé)';
        }

        $drop = $dice <= 6 ? null : $random->getInt(0, 3);
        $table->stealChoice($drop);
        $this->afterChoice($before, $table, $drop, false);

        return $drop === null ? 'carte volée jetée' : 'carte volée gardée';
    }

    /**
     * Le choix du Voleur ($drop) ou le temps écoulé ($drop null, $automatic vrai) :
     * la bonne carte part à la défausse, la main et les versions de l'événement.
     */
    public function afterChoice(GameState $before, Table $table, ?int $drop, bool $automatic): void
    {
        $pending = $before->turn->stealChoice;
        $seat = $before->turn->seat;
        $hand = self::names($before->players[$seat]->hand);
        $dropped = $drop === null ? $pending->card->value : $hand[$drop];

        if ($drop !== null) {
            array_splice($hand, $drop, 1);
            $hand[] = $pending->card->value;
        }

        $types = $table->eventTypes();
        $index = array_search('stealResolved', $types, true);
        $this->check->same($automatic ? ['timedOut', 'stealResolved'] : ['stealResolved'], array_slice($types, 0, $automatic ? 2 : 1), 'événements du choix');
        $event = $table->events[$index];
        $truth = ['kept' => $drop !== null, 'dropped' => $dropped, 'stolen' => $pending->card->value, 'automatic' => $automatic];
        $this->check->same([$truth, $automatic], [$event->data, $event->isAutomatic()], 'choix du Vol');
        $this->check->same($hand, $table->hand($seat), 'main après le choix');
        $this->check->true($table->state->turn?->stealChoice === null, 'plus de choix en attente');

        if (!$automatic) {
            $this->check->same([...self::names($before->discard), $dropped], self::names($table->state->discard), 'carte jetée');
        }

        $this->views($event, $seat * 10, $pending->victimId, array_map(fn ($player) => $player->id, $before->players));
    }

    /**
     * « stealResolved » : le Voleur voit tout, le volé ne voit pas la carte jetée,
     * les autres (et un lecteur hors partie) ne voient ni l'une ni l'autre. La colonne
     * « data » garde la version la plus cachée.
     *
     * @param list<int> $playerIds joueurs de la partie
     */
    public function views(GameEvent $event, int $thiefId, int $victimId, array $playerIds): void
    {
        $truth = $event->data;
        $hidden = array_replace($truth, ['dropped' => null, 'stolen' => null]);

        foreach ([...$playerIds, -1] as $reader) {
            $expected = match ($reader) {
                $thiefId => $truth,
                $victimId => array_replace($truth, ['dropped' => null]),
                default => $hidden,
            };
            $this->check->same($expected, $event->dataFor($reader), "stealResolved vu par $reader");
        }

        $this->check->same($hidden, $event->storedData(), 'stealResolved : colonne data');
    }

    /**
     * @param list<\Ludo\Rules\Cards\Card> $cards
     * @return list<string>
     */
    private static function names(array $cards): array
    {
        return array_map(fn ($card) => $card->value, $cards);
    }
}
