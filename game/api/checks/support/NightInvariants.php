<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Game\GameRecord;
use Ludo\Game\GameView;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Random\Randomizer;

/**
 * Ce qui doit rester vrai la nuit (règles 31 à 35), quels que soient les choix des
 * joueurs. Écrit à la main d'après docs/api.md, sans les classes du moteur.
 * Personnage 1 = Chevalier ; case commune = (14 × (place − 1) + progress) % 56.
 */
final class NightInvariants
{
    private const array SAFE_SQUARES = [0, 9, 14, 23, 28, 37, 42, 51];
    /** Champs d'un déplacement adverse cachés la nuit, et leur valeur. */
    private const array HIDDEN_MOVE = [
        'pawn' => null, 'from' => null, 'to' => null, 'bounced' => false, 'trot' => false, 'shadow' => false, 'jump' => false,
    ];

    public function __construct(private readonly Checker $check)
    {
    }

    /**
     * La nuit, chaque joueur ne voit aucun personnage adverse du circuit ni des
     * couloirs, et sa vue reste la même si on les déplace au hasard : rien ne
     * dépend de leur position. Le jour, rien n'est caché.
     */
    public function noLeak(GameState $state, Randomizer $random): void
    {
        $view = new GameView();
        $isNight = BoardModel::isNight($state);

        foreach ($state->players as $player) {
            if ($player->left) {
                continue;
            }

            $seen = $view->build(new GameRecord(1, 'ESSAI', 1, $state, null), $player->id, 0);
            $scrambled = $state->copy();

            foreach ($seen['players'] as $index => $other) {
                $isOpponent = $other['id'] !== $player->id;
                $pawns = $state->players[$other['seat']]->pawns;

                foreach ($other['pawns'] as $pawn => $shown) {
                    $isHidden = $isNight && $isOpponent && $pawns[$pawn] !== null && $pawns[$pawn] < 60;
                    $expected = $isHidden ? [null, false, true] : [$pawns[$pawn], $shown['shielded'], false];
                    $this->check->same($expected, [$shown['progress'], $shown['shielded'], $shown['hidden']], 'personnage caché la nuit');

                    if ($isHidden) {
                        $scrambled->players[$other['seat']]->pawns[$pawn] = $random->getInt(0, 59);
                    }
                }
            }

            if ($isNight) {
                $other = $view->build(new GameRecord(1, 'ESSAI', 1, $scrambled, null), $player->id, 0);
                $this->check->same($seen, $other, "la place {$player->seat} ne voit rien des personnages adverses la nuit");
            }
        }
    }

    /**
     * Ce que chaque joueur reçoit des événements de cette action (règle 33) : le
     * jour, tout ; la nuit, chacun sa version.
     *
     * @param GameState $before état juste avant l'action (sa phase est celle des événements du coup)
     */
    public function events(GameState $before, Table $table): void
    {
        $isNight = BoardModel::isNight($before);

        foreach ($table->events as $event) {
            $type = $event->type->value;

            // Une version par joueur, de jour comme de nuit : vérifiée par StealInvariants.
            if ($type === 'stealResolved') {
                continue;
            }

            $isVeiled = $isNight && in_array($type, ['moved', 'trapTriggered', 'powerUsed'], true);

            if (!$isVeiled) {
                $this->check->same([[], null], [$event->views, $event->others], "$type : la même version pour tous");
                $this->check->true(!array_key_exists('hidden', $event->data), "$type : pas de « hidden » le jour");
                continue;
            }

            foreach ([...array_keys($table->state->players), null] as $seat) {
                $reader = $seat === null ? -1 : $seat * 10;
                $this->check->same($this->expectedFor($event, $reader), $event->dataFor($reader), "$type de nuit vu par $reader");
            }
        }
    }

    /**
     * Le Coup de bouclier à l'aveugle qui vient d'être joué : un des adversaires
     * qu'on pouvait repousser sur la case frappée (ou personne), reculé de 3 cases.
     *
     * @return bool vrai si un adversaire a été touché
     */
    public function blindBash(GameState $before, Table $table, string $side, PowerInvariants $powers): bool
    {
        $seat = $before->turn->seat;
        $knight = $before->players[$seat]->pawns[1];
        $knightSquare = $this->square($seat, $knight);
        $struck = match (true) {
            $side === 'behind' => ($knightSquare + 55) % 56,
            $knight < 54 => $this->square($seat, $knight + 1),
            default => null,
        };
        $candidates = [];

        foreach ($before->players as $otherSeat => $other) {
            foreach ($other->pawns as $pawn => $progress) {
                $isThere = $otherSeat !== $seat && $progress !== null && $progress <= 54 && $this->square($otherSeat, $progress) === $struck;

                if ($isThere && !in_array($struck, self::SAFE_SQUARES, true) && !$this->isShielded($other->pawns, $otherSeat, $progress)) {
                    $candidates[] = ['playerId' => $other->id, 'pawn' => $pawn];
                }
            }
        }

        $data = $table->events[0]->data;
        $target = $data['target'];
        $this->check->true($target === null ? $candidates === [] : in_array($target, $candidates, true), 'repoussé : un des adversaires frappés');
        $this->check->same(['target' => $target], $table->events[0]->replay, 'tirage gardé pour le rejeu');
        $expected = array_map(fn ($player) => $player->pawns, $before->players);

        if ($target !== null) {
            $targetSeat = intdiv($target['playerId'], 10);
            $targetTo = max(0, $before->players[$targetSeat]->pawns[$target['pawn']] - 3);
            [$captured, $resisted] = $powers->expectedEncounters($before, $targetSeat, $targetTo);
            $this->check->same([$targetTo, $captured, $resisted], [$data['targetTo'], $data['captured'], $data['resisted']], 'recul de 3');
            $expected[$targetSeat][$target['pawn']] = $targetTo;

            foreach ($captured as $victim) {
                $expected[intdiv($victim['playerId'], 10)][$victim['pawn']] = null;
            }
        }

        $this->check->same($expected, array_map(fn ($player) => $player->pawns, $table->state->players), 'positions après le coup');
        $this->check->same([true, false], [$table->state->turn->powerUsed, $table->state->turn->hasRolled], 'pouvoir utilisé');

        return $target !== null;
    }

    /**
     * Version attendue d'un événement de nuit pour ce lecteur (-1 : un lecteur qui
     * n'est pas dans la partie).
     *
     * @return array<string, mixed>
     */
    private function expectedFor(GameEvent $event, int $reader): array
    {
        $data = $event->data;
        $actor = $event->playerId;
        $own = fn (?array $pawns): array => array_values(array_filter($pawns ?? [], fn ($p) => $p['playerId'] === $reader));

        return match ($event->type->value) {
            'moved' => array_replace($data, $reader === $actor ? [] : self::HIDDEN_MOVE, [
                'pawn' => $reader === $actor || $data['arrived'] ? $data['pawn'] : null,
                'to' => $reader === $actor || $data['arrived'] ? $data['to'] : null,
                'resisted' => $own($data['resisted']),
            ]) + ['hidden' => $reader !== $actor],
            'trapTriggered' => in_array($reader, [$actor, $data['ownerId']], true)
                ? $data + ['hidden' => false]
                : array_replace($data, ['square' => null, 'pawn' => null, 'from' => null, 'to' => null]) + ['hidden' => true],
            default => $data['power'] === 'swap'
                ? ($reader === $actor ? $data + ['hidden' => false] : array_replace($data, [
                    'pawn' => null, 'target' => null, 'from' => null, 'to' => null, 'targetFrom' => null, 'targetTo' => null,
                ]) + ['hidden' => true])
                : $this->blindBashFor($data, $actor, $reader, $own),
        };
    }

    /**
     * Coup de bouclier à l'aveugle (règle 35) : le repoussé reçoit tout (sauf les
     * Chevaliers des autres qui ont résisté) ; les autres, ni cible ni positions, la
     * position du Chevalier pour son seul joueur, leurs propres capturés s'il y en a.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function blindBashFor(array $data, int $actor, int $reader, \Closure $own): array
    {
        if ($data['target'] !== null && $data['target']['playerId'] === $reader) {
            return array_replace($data, ['resisted' => $own($data['resisted'])]);
        }

        return array_replace($data, [
            'target' => null, 'targetFrom' => null, 'targetTo' => null, 'resisted' => null,
            'from' => $reader === $actor ? $data['from'] : null,
            'to' => $reader === $actor ? $data['to'] : null,
            'captured' => $own($data['captured']) === [] ? null : $own($data['captured']),
        ]);
    }

    /**
     * @param list<int|null> $pawns personnages du même joueur
     */
    private function isShielded(array $pawns, int $seat, int $progress): bool
    {
        $mage = $pawns[2];

        if ($mage === null || $mage > 54) {
            return false;
        }

        $mageSquare = $this->square($seat, $mage);
        $gap = abs($mageSquare - $this->square($seat, $progress));

        return in_array($mageSquare, self::SAFE_SQUARES, true) && min($gap, 56 - $gap) <= 3;
    }

    private function square(int $seat, int $progress): int
    {
        return (14 * ($seat - 1) + $progress) % 56;
    }
}
