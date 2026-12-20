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
use Ludo\Rules\Night\RoundClock;
use Ludo\Rules\Night\Side;
use Ludo\Rules\PlayerState;
use Ludo\Rules\Powers\ArcaneShield;
use Ludo\Rules\Powers\PowerOption;
use Ludo\Rules\Powers\PowerTarget;
use Ludo\Rules\Traps\Trap;

/**
 * Prépare ce que voit UN joueur (champ « game » du contrat). C'est ici que les
 * informations cachées sont retirées : les mains des autres (seulement leur
 * nombre de cartes), leurs pièges (rien du tout) et l'ordre du paquet (seulement
 * son nombre de cartes). La nuit (règle 31), la position de leurs personnages sur
 * le circuit et dans les couloirs, et ce que le joueur actif peut faire.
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
            'players' => array_map(
                fn (PlayerState $player) => $this->player($player, $state->isNight() && $player->id !== $viewerId),
                array_values($state->players),
            ),
            'turn' => $this->turn($state, $viewerId, $nowMs),
            'lastRoll' => $state->lastRollSeat === null ? null : [
                'playerId' => $state->players[$state->lastRollSeat]->id,
                'face' => $state->lastRollFace,
            ],
            // Jour et nuit : seulement pendant la partie.
            'clock' => $state->status === GameStatus::Playing ? $this->clock($state->clock) : null,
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
     * @param bool $isHiddenOpponent la nuit, un adversaire de celui qui regarde : ses
     *        personnages du circuit et du couloir sont cachés (écurie et arrivée restent visibles)
     * @return array<string, mixed>
     */
    private function player(PlayerState $player, bool $isHiddenOpponent): array
    {
        $pawns = [];

        foreach ($player->pawns as $pawn => $progress) {
            $hidden = $isHiddenOpponent && $progress !== null && $progress < GameRules::HOME;
            $pawns[] = [
                'pawn' => $pawn,
                'character' => GameRules::CHARACTERS[$pawn],
                'progress' => $hidden ? null : $progress,
                'shielded' => !$hidden && ArcaneShield::covers($player, $pawn),
                'hidden' => $hidden,
                // Visible de tous, même pour un personnage caché la nuit (règle 38).
                'cooldown' => $player->cooldowns[$pawn],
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
     * Jour et nuit (règle 30).
     *
     * @return array{phase: string, round: int, roundsLeft: int}|null
     */
    private function clock(?RoundClock $clock): ?array
    {
        return $clock === null ? null : [
            'phase' => $clock->phase()->value,
            'round' => $clock->round,
            'roundsLeft' => $clock->roundsLeft(),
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
        $isActive = $state->activePlayer()->id === $viewerId;
        // Les cartes jouables révèlent la main : seulement pour le joueur actif. La
        // nuit, ses déplacements et ses pouvoirs aussi : ils diraient où sont ses personnages.
        $cards = $isActive ? $state->cards() : [];
        $isSecret = $state->isNight() && !$isActive;
        $moves = $isSecret ? [] : $state->moves();
        $powers = $isSecret ? [] : $state->powers();

        return [
            'playerId' => $state->activePlayer()->id,
            'step' => $state->turn->step->value,
            'face' => $state->turn->face,
            'sixesInARow' => $state->turn->sixesInARow,
            'moves' => array_map(fn (Move $move) => $this->move($move, $state->isNight()), $moves),
            'powerUsed' => $state->turn->powerUsed,
            'powers' => array_map($this->power(...), $powers),
            'cardPlayed' => $turn->cardPlayed,
            'cards' => array_map($this->card(...), $cards),
            'loadedFace' => $turn->loadedFace,
            'bonus' => $turn->bonus,
            'sprintPending' => $turn->sprintPending,
            // Carte volée en attente du choix (règle 39) : son nom pour le Voleur seul.
            'stealChoice' => $turn->stealChoice === null ? null : [
                'card' => $isActive ? $turn->stealChoice->card->value : null,
            ],
            'remainingMs' => max(0, min($remainingMs, GameRules::TURN_DURATION_MS)),
            'durationMs' => GameRules::TURN_DURATION_MS,
        ];
    }

    /**
     * Aperçu d'un déplacement permis : le navigateur l'affiche sans le recalculer.
     *
     * @param bool $isNight la nuit, tous les adversaires du circuit sont cachés : aucune
     *        capture n'est annoncée (capture surprise, règle 33)
     * @return array<string, mixed>
     */
    private function move(Move $move, bool $isNight): array
    {
        return [
            'pawn' => $move->pawn,
            'to' => $move->to,
            'bounced' => $move->bounced,
            'trot' => $move->trot,
            'shadow' => $move->shadow,
            'jump' => $move->jump,
            'captured' => $isNight ? [] : $move->captured,
        ];
    }

    /**
     * Aperçu d'un pouvoir permis, avec le résultat de chaque cible.
     *
     * @return array<string, mixed>
     */
    private function power(PowerOption $option): array
    {
        // Coup de bouclier à l'aveugle (règle 35) : aucune cible, un côté à choisir.
        $sides = array_map(fn (Side $side) => $side->value, Side::cases());
        $blind = $option->blind ? ['blind' => true, 'sides' => $sides] : [];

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
        ] + $blind;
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
