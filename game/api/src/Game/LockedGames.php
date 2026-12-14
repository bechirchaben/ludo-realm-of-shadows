<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;

/**
 * Ouvre une partie que personne d'autre ne peut changer en même temps, puis
 * l'enregistre. À utiliser dans une transaction : le verrou dure jusqu'à sa fin.
 */
final class LockedGames
{
    public function __construct(
        private readonly GameRepository $games,
        private readonly ActionRepository $actions,
    ) {
    }

    /**
     * Verrouille la partie du joueur, puis la lit. Si le joueur est parti pendant
     * l'attente du verrou (double clic sur « Quitter »), sa demande est refusée.
     */
    public function open(PlayerIdentity $player): GameRecord
    {
        $this->games->lock($player->gameId);

        return $this->games->loadFor($player);
    }

    /**
     * Enregistre le nouvel état et ses événements. La partie doit être verrouillée.
     *
     * @param list<GameEvent> $events
     */
    public function save(GameRecord $before, GameState $after, array $events): void
    {
        if (!$this->games->save($before, $after)) {
            throw new \LogicException('La partie est verrouillée : sa version ne peut pas changer.');
        }

        $this->actions->add($before->id, $before->version + 1, $events);
    }
}
