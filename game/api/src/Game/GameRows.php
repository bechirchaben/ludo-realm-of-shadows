<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Rules\Cards\Card;
use Ludo\Rules\GameState;
use Ludo\Rules\GameStatus;
use Ludo\Rules\Night\RoundClock;
use Ludo\Rules\PlayerState;
use Ludo\Rules\Powers\StolenCard;
use Ludo\Rules\Traps\Trap;
use Ludo\Rules\Turn;
use Ludo\Rules\TurnStep;

/**
 * Passe des lignes de la base à l'état d'une partie, et des cartes et des pièges au
 * JSON rangé dans la base. GameRepository s'occupe des requêtes ; ici, aucune.
 *
 * Cartes (paquet, défausse, mains) : listes de noms, par exemple ["loadedDice"].
 * Pièges : [{"ownerId": 3, "card": "pitTrap", "square": 17}], dans l'ordre de pose.
 */
final class GameRows
{
    /**
     * État de la partie à partir de ses lignes : une par personnage, rangées par
     * place puis par personnage, avec les colonnes de la partie et du joueur.
     *
     * @param non-empty-list<array<string, mixed>> $rows
     */
    public static function state(array $rows): GameState
    {
        $players = [];

        // Une ligne par personnage : on regroupe par joueur.
        foreach ($rows as $row) {
            $seat = $row['seat'];
            $players[$seat] ??= new PlayerState(
                $row['player_id'],
                $seat,
                $row['name'],
                [],
                $row['rank'],
                $row['has_left'],
                self::cards($row['hand']),
                $row['cursed'],
                $row['skip_next'],
            );
            $players[$seat]->pawns[] = $row['progress'];
            $players[$seat]->cooldowns[$row['pawn']] = $row['cooldown'];
        }

        $game = $rows[0];

        return new GameState(
            GameStatus::from($game['status']),
            $players,
            self::turn($game),
            $game['last_roll_seat'],
            $game['last_roll_face'],
            $game['deck'] === null ? null : self::cards($game['deck']),
            $game['discard'] === null ? [] : self::cards($game['discard']),
            self::traps($game['traps']),
            $game['clock_round'] === null ? null : new RoundClock($game['clock_round'], $game['clock_first_seat']),
        );
    }

    /**
     * Liste de cartes lue dans la base (JSON).
     *
     * @return list<Card>
     */
    public static function cards(string $json): array
    {
        return Card::fromNames(json_decode($json, true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * Liste de cartes à enregistrer dans la base (JSON).
     *
     * @param list<Card> $cards
     */
    public static function cardsJson(array $cards): string
    {
        return json_encode(Card::names($cards), JSON_THROW_ON_ERROR);
    }

    /**
     * Pièges posés, lus dans la base (JSON).
     *
     * @return list<Trap>
     */
    public static function traps(string $json): array
    {
        return array_map(
            fn (array $trap) => new Trap($trap['ownerId'], Card::from($trap['card']), $trap['square']),
            json_decode($json, true, 512, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * Pièges posés, à enregistrer dans la base (JSON).
     *
     * @param list<Trap> $traps
     */
    public static function trapsJson(array $traps): string
    {
        return json_encode(array_map(fn (Trap $trap) => [
            'ownerId' => $trap->ownerId,
            'card' => $trap->card->value,
            'square' => $trap->square,
        ], $traps), JSON_THROW_ON_ERROR);
    }

    /**
     * Tour en cours, ou null si la partie n'est pas en cours.
     *
     * @param array<string, mixed> $game colonnes de la table games
     */
    private static function turn(array $game): ?Turn
    {
        if ($game['turn_seat'] === null) {
            return null;
        }

        return new Turn(
            $game['turn_seat'],
            $game['turn_deadline_ms'],
            TurnStep::from($game['turn_step']),
            $game['turn_face'],
            $game['turn_sixes'],
            $game['turn_rolled'],
            $game['turn_power_used'],
            $game['turn_card_played'],
            $game['turn_loaded_face'],
            $game['turn_bonus'],
            $game['turn_sprint_pending'],
            $game['turn_face_loaded'],
            $game['turn_steal_card'] === null
                ? null
                : new StolenCard(Card::from($game['turn_steal_card']), $game['turn_steal_victim']),
        );
    }
}
