<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Rules\Cards\Card;
use Ludo\Rules\Cards\CardOption;
use Ludo\Rules\Cards\CardTarget;
use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\GameStatus;
use Ludo\Rules\Move;
use Ludo\Rules\PlayerState;
use Ludo\Rules\Powers\ArcaneShield;
use Ludo\Rules\Powers\PowerOption;
use Ludo\Rules\Powers\PowerTarget;
use Ludo\Rules\Traps\Trap;

/**
 * Prépare ce que voit UN joueur (champ « game » du contrat). C'est ici que les
 * informations cachées sont retirées : les mains des autres (seulement leur
 * nombre de cartes), leurs pièges (rien du tout) et l'ordre du paquet (seulement
 * son nombre de cartes).
 */
final class GameView
{
    /**
     * @return array<string, mixed>
     */
    public function build(GameRecord $game, int $viewerId, int $nowMs): array
    {
        $state = $game->state;

        return [
            'id' => $game->id,
            'code' => $game->code,
            'status' => $state->status->value,
            'version' => $game->version,
            'you' => $viewerId,
            'hostId' => $state->host()?->id,
            'rematch' => $game->nextGameId !== null,
            'players' => array_map($this->player(...), array_values($state->players)),
            'turn' => $this->turn($state, $viewerId, $nowMs),
            'lastRoll' => $state->lastRollSeat === null ? null : [
                'playerId' => $state->players[$state->lastRollSeat]->id,
                'face' => $state->lastRollFace,
            ],
            // Les cartes de ce joueur seulement, jamais celles des autres.
            'hand' => Card::names($state->presentPlayer($viewerId)?->hand ?? []),
            // Ses pièges seulement, et seulement pendant la partie (règle 26).
            'traps' => $state->status === GameStatus::Playing ? $this->trapsOf($state, $viewerId) : [],
            // Le paquet n'est montré que pendant la partie : null en attente et à la fin.
            'deck' => $state->status !== GameStatus::Playing || $state->deck === null ? null : [
                'remaining' => count($state->deck),
                'discarded' => count($state->discard),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function player(PlayerState $player): array
    {
        $pawns = [];

        foreach ($player->pawns as $pawn => $progress) {
            $pawns[] = [
                'pawn' => $pawn,
                'character' => GameRules::CHARACTERS[$pawn],
                'progress' => $progress,
                'shielded' => ArcaneShield::covers($player, $pawn),
            ];
        }

        return [
            'id' => $player->id,
            'seat' => $player->seat,
            'camp' => GameRules::CAMPS[$player->seat],
            'name' => $player->name,
            'rank' => $player->rank,
            'left' => $player->left,
            'handCount' => count($player->hand),
            'cursed' => $player->cursed,
            'skipNext' => $player->skipNext,
            'pawns' => $pawns,
        ];
    }

    /**
     * Pièges posés par ce joueur, rangés par case : jamais ceux des autres.
     *
     * @return list<array{card: string, square: int}>
     */
    private function trapsOf(GameState $state, int $viewerId): array
    {
        $own = array_filter($state->traps, fn (Trap $trap) => $trap->ownerId === $viewerId);
        usort($own, fn (Trap $a, Trap $b) => $a->square <=> $b->square);

        return array_map(fn (Trap $trap) => ['card' => $trap->card->value, 'square' => $trap->square], $own);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function turn(GameState $state, int $viewerId, int $nowMs): ?array
    {
        $turn = $state->turn;

        if ($turn === null) {
            return null;
        }

        $remainingMs = $turn->deadlineMs - $nowMs;
        // Les cartes jouables révèlent la main : seulement pour le joueur actif.
        $cards = $state->activePlayer()->id === $viewerId ? $state->cards() : [];

        return [
            'playerId' => $state->activePlayer()->id,
            'step' => $state->turn->step->value,
            'face' => $state->turn->face,
            'sixesInARow' => $state->turn->sixesInARow,
            'moves' => array_map($this->move(...), $state->moves()),
            'powerUsed' => $state->turn->powerUsed,
            'powers' => array_map($this->power(...), $state->powers()),
            'cardPlayed' => $turn->cardPlayed,
            'cards' => array_map($this->card(...), $cards),
            'loadedFace' => $turn->loadedFace,
            'bonus' => $turn->bonus,
            'sprintPending' => $turn->sprintPending,
            'remainingMs' => max(0, min($remainingMs, GameRules::TURN_DURATION_MS)),
            'durationMs' => GameRules::TURN_DURATION_MS,
        ];
    }

    /**
     * Aperçu d'un déplacement permis : le navigateur l'affiche sans le recalculer.
     *
     * @return array<string, mixed>
     */
    private function move(Move $move): array
    {
        return [
            'pawn' => $move->pawn,
            'to' => $move->to,
            'bounced' => $move->bounced,
            'trot' => $move->trot,
            'jump' => $move->jump,
            'captured' => $move->captured,
        ];
    }

    /**
     * Aperçu d'un pouvoir permis, avec le résultat de chaque cible.
     *
     * @return array<string, mixed>
     */
    private function power(PowerOption $option): array
    {
        return [
            'power' => $option->power->value,
            'pawn' => $option->pawn,
            'targets' => array_map(fn (PowerTarget $target) => [
                'playerId' => $target->playerId,
                'pawn' => $target->pawn,
                'to' => $target->to,
                'targetTo' => $target->targetTo,
                'captured' => $target->captured,
                'resisted' => $target->resisted,
            ], $option->targets),
        ];
    }

    /**
     * Aperçu d'une carte jouable : ses faces (Dé pipé), ses cibles avec leur
     * résultat (Lancer maudit, Poussée de force) ou ses cases (pièges : calculées
     * sans les pièges des autres joueurs, voir TrapPlacement).
     *
     * @return array<string, mixed>
     */
    private function card(CardOption $option): array
    {
        return match ($option->card) {
            Card::LoadedDice => ['card' => $option->card->value, 'faces' => $option->faces],
            Card::DoubleSprint => ['card' => $option->card->value],
            Card::CursedRoll => [
                'card' => $option->card->value,
                'targets' => array_map(fn (CardTarget $target) => ['playerId' => $target->playerId], $option->targets),
            ],
            Card::ForcePush => [
                'card' => $option->card->value,
                'targets' => array_map(fn (CardTarget $target) => [
                    'playerId' => $target->playerId,
                    'pawn' => $target->pawn,
                    'targetTo' => $target->push->targetTo,
                    'captured' => $target->push->captured,
                    'resisted' => $target->push->resisted,
                ], $option->targets),
            ],
            Card::PitTrap, Card::SpikeTrap => ['card' => $option->card->value, 'squares' => $option->squares],
        };
    }
}
