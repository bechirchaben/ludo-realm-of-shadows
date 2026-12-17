<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\Move;
use Ludo\Rules\PlayerState;
use Ludo\Rules\Powers\ArcaneShield;
use Ludo\Rules\Powers\PowerOption;
use Ludo\Rules\Powers\PowerTarget;

/**
 * Prépare ce que voit UN joueur (champ « game » du contrat). C'est ici que les
 * informations cachées (cartes des autres, Tour Nocturne) seront retirées.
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
            'turn' => $this->turn($state, $nowMs),
            'lastRoll' => $state->lastRollSeat === null ? null : [
                'playerId' => $state->players[$state->lastRollSeat]->id,
                'face' => $state->lastRollFace,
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
            'pawns' => $pawns,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function turn(GameState $state, int $nowMs): ?array
    {
        if ($state->turn === null) {
            return null;
        }

        $remainingMs = $state->turn->deadlineMs - $nowMs;

        return [
            'playerId' => $state->activePlayer()->id,
            'step' => $state->turn->step->value,
            'face' => $state->turn->face,
            'sixesInARow' => $state->turn->sixesInARow,
            'moves' => array_map($this->move(...), $state->moves()),
            'powerUsed' => $state->turn->powerUsed,
            'powers' => array_map($this->power(...), $state->powers()),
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
}
