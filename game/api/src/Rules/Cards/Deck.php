<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

use Ludo\Rules\EventType;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\PlayerState;
use Ludo\Rules\Randomness;

/**
 * Le Paquet Jour, la pioche et la défausse (règle 16). Le paquet est rangé dans
 * l'état de la partie : la carte du dessus est la première de la liste.
 */
final class Deck
{
    /** Raisons d'une pioche, dans l'événement « cardDrawn ». */
    public const string START = 'start';
    public const string TURN = 'turn';
    public const string CAPTURE = 'capture';

    /**
     * Les 15 cartes du paquet (GameRules::DAY_DECK), mélangées.
     *
     * @return list<Card>
     */
    public static function newShuffled(Randomness $random): array
    {
        $cards = [];

        foreach (GameRules::DAY_DECK as $name => $copies) {
            array_push($cards, ...array_fill(0, $copies, Card::from($name)));
        }

        return self::shuffle($cards, $random);
    }

    /**
     * Au lancement de la partie, chaque joueur reçoit ses premières cartes.
     *
     * @return list<GameEvent>
     */
    public static function deal(GameState $state, Randomness $random): array
    {
        $events = [];

        foreach ($state->players as $player) {
            array_push($events, ...self::draw($state, $player, GameRules::STARTING_HAND, self::START, $random));
        }

        return $events;
    }

    /**
     * Mélange de Fisher-Yates : chaque ordre a la même chance.
     *
     * @param list<Card> $cards
     * @return list<Card>
     */
    public static function shuffle(array $cards, Randomness $random): array
    {
        for ($last = count($cards) - 1; $last > 0; $last--) {
            $other = $random->between(0, $last);
            [$cards[$last], $cards[$other]] = [$cards[$other], $cards[$last]];
        }

        return $cards;
    }

    /**
     * Le joueur pioche jusqu'à $count cartes, sans dépasser 4 en main. Paquet vide :
     * la défausse est mélangée pour le refaire ; vide aussi, il ne pioche pas.
     *
     * @param string $reason self::START, self::TURN ou self::CAPTURE
     * @return list<GameEvent> « deckShuffled » s'il a fallu mélanger, puis
     *         « cardDrawn » s'il a reçu au moins une carte
     */
    public static function draw(
        GameState $state,
        PlayerState $player,
        int $count,
        string $reason,
        Randomness $random,
    ): array {
        $events = [];
        $drawn = [];

        while (count($drawn) < $count && count($player->hand) < GameRules::MAX_HAND) {
            if ($state->deck === []) {
                if ($state->discard === []) {
                    break;
                }

                $state->deck = self::shuffle($state->discard, $random);
                $state->discard = [];
                // L'ordre obtenu est gardé pour le rejeu, mais jamais envoyé.
                $events[] = new GameEvent(
                    EventType::DeckShuffled,
                    $player->id,
                    ['count' => count($state->deck)],
                    replay: ['deck' => Card::names($state->deck)],
                );
            }

            $card = array_shift($state->deck);
            $player->hand[] = $card;
            $drawn[] = $card;
        }

        if ($drawn !== []) {
            // Le nom des cartes piochées n'est montré qu'à celui qui les reçoit.
            $events[] = new GameEvent(
                EventType::CardDrawn,
                $player->id,
                ['count' => count($drawn), 'reason' => $reason],
                ['cards' => Card::names($drawn)],
                [$player->id],
            );
        }

        return $events;
    }

    /**
     * Retire une carte de la main du joueur (la première de cette sorte) et la met
     * dans la défausse.
     */
    public static function discard(GameState $state, PlayerState $player, Card $card): void
    {
        self::take($player, $card);
        $state->discard[] = $card;
    }

    /**
     * Retire une carte de la main du joueur (la première de cette sorte), sans la
     * défausser : un piège posé reste sur le plateau.
     */
    public static function take(PlayerState $player, Card $card): void
    {
        $index = array_search($card, $player->hand, true);

        if ($index === false) {
            throw new \LogicException("Cette carte n'est pas dans la main du joueur.");
        }

        array_splice($player->hand, $index, 1);
    }

    /**
     * Le joueur ne jouera plus (il quitte la partie ou vient d'être classé) : sa
     * main et ses pièges posés partent dans la défausse (règles 16 et 28). Ses
     * pièges disparaissent sans rien dire : ils étaient secrets.
     */
    public static function discardAll(GameState $state, PlayerState $player): void
    {
        array_push($state->discard, ...$player->hand);
        $player->hand = [];

        foreach ($state->traps as $index => $trap) {
            if ($trap->ownerId === $player->id) {
                $state->discard[] = $trap->card;
                unset($state->traps[$index]);
            }
        }

        $state->traps = array_values($state->traps);
    }
}
