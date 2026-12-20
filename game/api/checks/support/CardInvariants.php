<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;

/**
 * Ce qui doit rester vrai pour les cartes Jour, quels que soient les choix des
 * joueurs. Les cartes jouables sont recalculées ici, sans les classes du moteur :
 * une erreur du moteur ne peut pas se cacher elle-même.
 * Case commune = (14 × (place − 1) + progress) % 56 ; personnage 2 = Mage.
 */
final class CardInvariants
{
    private const array SAFE_SQUARES = [0, 9, 14, 23, 28, 37, 42, 51];
    /** Le paquet de 15 cartes, et celui de 11 des parties lancées avant les pièges. */
    private const array DECK = [
        'cursedRoll' => 3, 'doubleSprint' => 2, 'forcePush' => 3, 'loadedDice' => 3, 'pitTrap' => 2, 'spikeTrap' => 2,
    ];
    private const array OLD_DECK = ['cursedRoll' => 3, 'doubleSprint' => 2, 'forcePush' => 3, 'loadedDice' => 3];

    public function __construct(private readonly Checker $check)
    {
    }

    /**
     * Les 15 cartes (11 pour une partie ancienne) sont toujours là : paquet,
     * défausse, mains, pièges posés et carte volée qui attend le choix du Voleur. 4 au plus par main, aucune carte ni aucun
     * piège pour un joueur classé ou parti tant que la partie continue.
     *
     * @param bool $oldGame partie lancée avant les pièges : ses 11 cartes, sans piège.
     *        Le paquet attendu est donné ici, jamais deviné d'après l'état : une partie
     *        de 15 cartes qui aurait perdu ses pièges ne doit pas passer pour ancienne
     */
    public function cardsKept(GameState $state, bool $oldGame = false): void
    {
        $traps = array_map(fn ($trap) => $trap->card, $state->traps);
        $waiting = $state->turn?->stealChoice === null ? [] : [$state->turn->stealChoice->card];
        $names = array_map(fn ($card) => $card->value, [...$state->deck ?? [], ...$state->discard, ...$traps, ...$waiting]);

        foreach ($state->players as $seat => $player) {
            $this->check->true(count($player->hand) <= 4, "main de la place $seat : 4 cartes au plus");
            // Classé ou parti pendant la partie : plus aucune carte.
            $isOut = $state->status->value === 'playing' && $player->rank !== null;
            $this->check->true(!$isOut || $player->hand === [], "main vide de la place $seat, classée");
            $owned = array_filter($state->traps, fn ($trap) => $trap->ownerId === $player->id);
            $this->check->true(!$isOut || $owned === [], "aucun piège de la place $seat, classée");
            array_push($names, ...array_map(fn ($card) => $card->value, $player->hand));
        }

        $counts = array_count_values($names);
        ksort($counts);
        $expected = $oldGame ? self::OLD_DECK : self::DECK;
        $this->check->same($expected, $counts, $oldGame ? 'les 11 cartes' : 'les 15 cartes');
    }

    /**
     * Les cartes proposées (turn.cards) sont exactement celles que les règles
     * permettent : [nom, faces, cibles, cases], une cible étant [place, personnage,
     * arrivée]. Les cases d'un piège ne tiennent pas compte des pièges des autres.
     */
    public function sameOptions(GameState $state): void
    {
        $actual = array_map(fn ($option) => [
            $option->card->value,
            $option->faces,
            array_map(fn ($t) => [intdiv($t->playerId, 10), $t->pawn, $t->push?->targetTo], $option->targets),
            $option->squares,
        ], $state->cards());

        $this->check->same($this->expectedOptions($state), $actual, 'cartes proposées');
    }

    /**
     * Les pioches de cette action : une seule au début d'un tour (pour le joueur
     * qui commence), une pour une capture par un déplacement, rien d'autre. Les
     * noms des cartes ne sont donnés qu'à celui qui pioche.
     *
     * @param list<GameEvent> $events
     */
    public function draws(GameState $after, array $events): void
    {
        foreach ($events as $index => $event) {
            if ($event->type->value !== 'cardDrawn') {
                continue;
            }

            $reason = $event->data['reason'];
            // Le mélange de la défausse peut se glisser juste avant la pioche.
            $shuffled = ($events[$index - 1] ?? null)?->type->value === 'deckShuffled';
            $previous = $events[$index - ($shuffled ? 2 : 1)] ?? null;
            $this->check->same([$event->playerId], $event->readers, 'pioche secrète');
            $this->check->same($event->data['count'], count($event->secret['cards']), 'nombre de cartes piochées');

            if ($reason === 'capture') {
                $this->check->true(
                    $previous?->type->value === 'moved' && $previous->data['captured'] !== [],
                    'carte en plus juste après une capture par un déplacement',
                );
            } else {
                $this->check->same('turn', $reason, 'raison de la pioche');
                $this->check->same($after->turn?->seat * 10, $event->playerId, 'pioche de celui qui commence son tour');
            }
        }

        $turnDraws = array_filter($events, fn (GameEvent $e) => ($e->data['reason'] ?? null) === 'turn');
        $this->check->true(count($turnDraws) <= 1, 'au plus une pioche de début de tour');
    }

    /**
     * @return list<array{string, list<int>, list<array{int, int|null, int|null}>, list<int>}>
     */
    private function expectedOptions(GameState $state): array
    {
        $turn = $state->turn;

        // Rien pendant le choix du Voleur après un Vol à la main pleine (règle 39).
        $isWaiting = $turn?->stealChoice !== null;

        if ($turn === null || $turn->step->value !== 'roll' || $turn->hasRolled || $turn->cardPlayed || $isWaiting) {
            return [];
        }

        $expected = [];
        $hand = array_unique(array_map(fn ($card) => $card->value, $state->players[$turn->seat]->hand));

        foreach ($hand as $name) {
            $option = match ($name) {
                'loadedDice' => [$name, [1, 2, 3, 4, 5, 6], [], []],
                'doubleSprint' => $turn->bonus ? null : [$name, [], [], []],
                'cursedRoll' => [$name, [], $this->curseTargets($state), []],
                'forcePush' => [$name, [], $this->pushTargets($state), []],
                'pitTrap', 'spikeTrap' => [$name, [], [], $this->trapSquares($state, $turn->seat * 10)],
            };
            $needsChoice = !in_array($name, ['loadedDice', 'doubleSprint'], true);

            if ($option !== null && (!$needsChoice || $option[2] !== [] || $option[3] !== [])) {
                $expected[] = $option;
            }
        }

        return $expected;
    }

    /**
     * @return list<array{int, null, null}>
     */
    private function curseTargets(GameState $state): array
    {
        $targets = [];

        foreach ($state->players as $seat => $player) {
            if ($seat !== $state->turn->seat && $player->rank === null && !$player->left && !$player->cursed) {
                $targets[] = [$seat, null, null];
            }
        }

        return $targets;
    }

    /**
     * La nuit, aucune cible : la Poussée de force vise un adversaire (règle 34).
     *
     * @return list<array{int, int, int}>
     */
    private function pushTargets(GameState $state): array
    {
        $targets = [];

        foreach (BoardModel::isNight($state) ? [] : $state->players as $seat => $player) {
            foreach ($player->pawns as $pawn => $progress) {
                $isTarget = $seat !== $state->turn->seat
                    && $progress !== null && $progress <= 54
                    && !in_array($this->square($seat, $progress), self::SAFE_SQUARES, true)
                    && !$this->isShielded($player->pawns, $seat, $progress);

                if ($isTarget) {
                    $targets[] = [$seat, $pawn, max(0, $progress - 2)];
                }
            }
        }

        return $targets;
    }

    /**
     * Cases où ce joueur peut poser un piège : ni protégées, ni occupées par un
     * personnage (la nuit, seulement par les siens), ni déjà piégées PAR LUI. Les
     * pièges des autres ne comptent pas.
     *
     * @return list<int>
     */
    public function trapSquares(GameState $state, int $playerId): array
    {
        $taken = self::SAFE_SQUARES;

        foreach ($state->players as $seat => $player) {
            $isSeen = !BoardModel::isNight($state) || $player->id === $playerId;

            foreach ($isSeen ? $player->pawns : [] as $progress) {
                if ($progress !== null && $progress <= 54) {
                    $taken[] = $this->square($seat, $progress);
                }
            }
        }

        foreach ($state->traps as $trap) {
            if ($trap->ownerId === $playerId) {
                $taken[] = $trap->square;
            }
        }

        return array_values(array_diff(range(0, 55), $taken));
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
