<?php

declare(strict_types=1);

namespace Ludo\Game;

use App\Lib\Database\Database;
use Ludo\Dice\RandomDiceRoller;
use Ludo\Http\ActionInput;
use Ludo\Http\ApiError;
use Ludo\Rules\Cards\CardPlay;
use Ludo\Rules\GameEngine;
use Ludo\Rules\Outcome;
use Ludo\Rules\RuleException;
use Ludo\Rules\TurnGuard;

/**
 * Déroulement d'une partie : état demandé, actions des joueurs, minuteur.
 */
final class PlayService
{
    public function __construct(
        private readonly Database $db,
        private readonly GameRepository $games,
        private readonly ActionRepository $actions,
        private readonly GameEngine $engine,
        private readonly GameView $view,
        private readonly RandomDiceRoller $dice,
    ) {
    }

    /**
     * @param int|null $since dernière version connue du navigateur
     * @return array<string, mixed> réponse du contrat
     */
    public function state(PlayerIdentity $player, ?int $since): array
    {
        $this->applyTimer($player);
        $game = $this->games->loadFor($player);

        if ($since === $game->version) {
            return ['changed' => false, 'version' => $game->version];
        }

        return $this->answer($player, $game, $since);
    }

    /**
     * Fait jouer une action, entièrement ou pas du tout (une transaction).
     *
     * @param array<mixed>|null $body corps JSON reçu, pas encore vérifié
     * @return array<string, mixed> réponse du contrat
     */
    public function play(PlayerIdentity $player, ?array $body): array
    {
        $this->applyTimer($player);

        return $this->db->transaction(function () use ($player, $body): array {
            $game = $this->games->loadFor($player);

            // L'ordre de ces contrôles est fixé par le contrat.
            try {
                TurnGuard::requirePlaying($game->state);
                $action = ActionInput::fromBody($body, $game->state->isNight());
                TurnGuard::requireTurnOf($game->state, $player->playerId);

                if ($action->version !== $game->version) {
                    throw ApiError::staleVersion($game->version);
                }

                $outcome = $this->resolve($action, $game, $player->playerId);
            } catch (RuleException $exception) {
                throw ApiError::fromRule($exception);
            }

            if (!$this->games->save($game, $outcome->state)) {
                // Une autre action est passée pendant ce temps : l'exception
                // annule tout, et le tirage est oublié sans être montré.
                throw ApiError::staleVersion($this->games->loadFor($player)->version);
            }

            $this->actions->add($game->id, $game->version + 1, $outcome->events);

            return $this->answer($player, $this->games->loadFor($player), $game->version);
        });
    }

    /**
     * Termine le tour si son temps est écoulé. Chaque méthode publique de cette
     * classe commence par là : aucun programme ne surveille le temps en
     * permanence, ce sont les demandes des navigateurs qui font avancer le
     * minuteur. Sa transaction est à part : le changement de tour est gardé même
     * si l'action demandée est ensuite refusée.
     */
    private function applyTimer(PlayerIdentity $player): void
    {
        $game = $this->games->loadFor($player);
        $nowMs = Clock::nowMs();

        if (!$this->engine->isTurnExpired($game->state, $nowMs)) {
            return;
        }

        $outcome = $this->engine->expireTurn($game->state, $nowMs);

        $this->db->transaction(function () use ($game, $outcome): void {
            // save() répond faux si un autre navigateur a déjà terminé ce tour :
            // ce n'est pas une erreur, la suite relira le nouvel état.
            if ($this->games->save($game, $outcome->state)) {
                $this->actions->add($game->id, $game->version + 1, $outcome->events);
            }
        });
    }

    /**
     * Une nouvelle sorte d'action s'ajoute ici et dans ActionInput.
     */
    private function resolve(ActionInput $action, GameRecord $game, int $playerId): Outcome
    {
        $nowMs = Clock::nowMs();

        return match ($action->type) {
            ActionInput::ROLL => $this->engine->roll($game->state, $playerId, $this->dice->roll(), $nowMs),
            ActionInput::MOVE => $this->engine->move($game->state, $playerId, $action->pawn, $nowMs),
            ActionInput::POWER => $this->engine->power(
                $game->state,
                $playerId,
                $action->power,
                $action->pawn,
                $action->target['playerId'] ?? null,
                $action->target['pawn'] ?? null,
                $action->side,
            ),
            ActionInput::CARD => $this->engine->card($game->state, $playerId, new CardPlay(
                $action->card,
                $action->face,
                $action->target['playerId'] ?? null,
                $action->target['pawn'] ?? null,
                $action->square,
            )),
            ActionInput::STEAL_CHOICE => $this->engine->stealChoice($game->state, $playerId, $action->drop),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function answer(PlayerIdentity $player, GameRecord $game, ?int $since): array
    {
        return [
            'changed' => true,
            'game' => $this->view->build($game, $player->playerId, Clock::nowMs()),
            // Sans « since », le navigateur découvre la partie : rien à animer.
            'events' => $since === null
                ? []
                : $this->actions->findBetween($game->id, $since, $game->version, $player->playerId),
        ];
    }
}
