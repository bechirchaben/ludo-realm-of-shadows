<?php

declare(strict_types=1);

namespace Ludo\Rules;

use Ludo\Rules\Powers\Power;
use Ludo\Rules\Powers\PowerEffect;
use Ludo\Rules\Powers\PowerFinder;

/**
 * L'arbitre : applique les règles du Ludo.
 *
 * Chaque méthode reçoit un état et renvoie un nouvel état avec les événements.
 * L'heure et la face du dé sont des paramètres : le moteur ne tire rien et ne
 * regarde aucune horloge, on peut donc vérifier chaque règle sans serveur.
 */
final class GameEngine
{
    /**
     * Lance la partie, avec 2 à 4 joueurs : l'hôte a la main en premier.
     */
    public function start(GameState $state, int $nowMs): Outcome
    {
        $playerCount = count($state->players);

        if (
            $state->status !== GameStatus::Waiting
            || $playerCount < GameRules::MIN_PLAYERS
            || $playerCount > GameRules::MAX_PLAYERS
        ) {
            throw new \LogicException('Une partie commence une seule fois, avec 2 à 4 joueurs.');
        }

        $next = $state->copy();
        $next->status = GameStatus::Playing;
        $next->turn = new Turn($next->host()->seat, $nowMs + GameRules::TURN_DURATION_MS);

        return new Outcome($next, [new GameEvent(EventType::Started, $next->activePlayer()->id)]);
    }

    /**
     * Applique un lancer dont la face a déjà été tirée.
     */
    public function roll(GameState $state, int $playerId, int $face, int $nowMs): Outcome
    {
        $this->requireTurnOf($state, $playerId);
        $this->requireStep($state, TurnStep::Roll);

        if ($face < GameRules::MIN_FACE || $face > GameRules::MAX_FACE) {
            throw new \InvalidArgumentException('Face de dé impossible : ' . $face);
        }

        $next = $state->copy();
        $turn = $next->turn;
        $isSix = $face === GameRules::EXTRA_ROLL_FACE;

        $turn->sixesInARow = $isSix ? $turn->sixesInARow + 1 : 0;
        $turn->hasRolled = true;
        $next->lastRollSeat = $turn->seat;
        $next->lastRollFace = $face;

        $isCancelled = $turn->sixesInARow === GameRules::MAX_SIXES_IN_A_ROW;
        // Un saut du Cheval compte comme un déplacement possible.
        $canMove = MoveFinder::all($next, $next->activePlayer(), $face, !$turn->powerUsed) !== [];

        $event = new GameEvent(EventType::Rolled, $playerId, [
            'face' => $face,
            'extraRoll' => $isSix && !$isCancelled,
            'sixesInARow' => $turn->sixesInARow,
            'turnCancelled' => $isCancelled,
            'noMovePossible' => !$isCancelled && !$canMove,
        ]);

        if ($canMove && !$isCancelled) {
            $turn->step = TurnStep::Move;
            $turn->face = $face;
        } elseif ($isCancelled || !$isSix) {
            $this->passTurn($next, $nowMs);
        }
        // Dernier cas, un 6 sans déplacement possible : on reste à l'étape
        // « roll », le même joueur relance tout de suite.

        return new Outcome($next, [$event]);
    }

    /**
     * Déplace un personnage du joueur actif avec la face du dernier lancer.
     */
    public function move(GameState $state, int $playerId, int $pawn, int $nowMs): Outcome
    {
        $this->requireTurnOf($state, $playerId);
        $this->requireStep($state, TurnStep::Move);

        $next = $state->copy();
        $turn = $next->turn;
        $player = $next->activePlayer();
        $move = MoveFinder::one($next, $player, $pawn, $turn->face, !$turn->powerUsed);

        if ($move === null) {
            $reason = MoveRefusal::explain($next, $player, $pawn, $turn->face);

            throw new RuleException(RuleException::ILLEGAL_MOVE, $reason);
        }

        $player->pawns[$pawn] = $move->to;
        // Le Saut d'obstacle est le pouvoir du tour.
        $turn->powerUsed = $turn->powerUsed || $move->jump;

        foreach ($move->captured as $victim) {
            $next->presentPlayer($victim['playerId'])->pawns[$victim['pawn']] = null;
        }

        // Une seule relance, même pour un 6 qui capture. Aucune pour un joueur qui
        // vient de tout rentrer : il n'a plus rien à jouer.
        $hasFinished = $player->hasFinished();
        $extraRoll = !$hasFinished
            && ($turn->face === GameRules::EXTRA_ROLL_FACE || $move->captured !== []);

        $events = [new GameEvent(EventType::Moved, $playerId, [
            'pawn' => $pawn,
            'from' => $move->from,
            'to' => $move->to,
            'bounced' => $move->bounced,
            'trot' => $move->trot,
            'jump' => $move->jump,
            'captured' => $move->captured,
            'resisted' => $move->resisted,
            'arrived' => $move->to === GameRules::HOME,
            'extraRoll' => $extraRoll,
        ])];

        if ($hasFinished) {
            $player->rank = Ranking::best($next);
            $events[] = new GameEvent(EventType::Finished, $playerId, ['rank' => $player->rank]);
            $gameOver = Ranking::closeIfDecided($next);

            if ($gameOver !== null) {
                $events[] = $gameOver;
            } else {
                $this->passTurn($next, $nowMs);
            }
        } elseif ($extraRoll) {
            // Relance : même joueur, même échéance (le minuteur ne repart pas).
            $turn->step = TurnStep::Roll;
            $turn->face = null;
        } else {
            $this->passTurn($next, $nowMs);
        }

        return new Outcome($next, $events);
    }

    /**
     * Coup de bouclier ou Échange, avant le premier lancer du tour. L'étape et le
     * minuteur ne changent pas : le joueur lance ensuite le dé, comme d'habitude.
     */
    public function power(
        GameState $state,
        int $playerId,
        Power $power,
        int $pawn,
        int $targetPlayerId,
        int $targetPawn,
    ): Outcome {
        $this->requireTurnOf($state, $playerId);

        if ($state->turn->step !== TurnStep::Roll || $state->turn->hasRolled) {
            throw new RuleException(RuleException::WRONG_STEP, 'Un pouvoir se joue avant le premier lancer du tour.');
        }

        $next = $state->copy();
        $result = PowerFinder::one($next, $power, $pawn, $targetPlayerId, $targetPawn);

        return new Outcome($next, [PowerEffect::apply($next, $power, $pawn, $result)]);
    }

    /**
     * Un joueur quitte la partie, que ce soit son tour ou non. Dans la salle
     * d'attente, il disparaît ; ensuite, il reste affiché dans le classement.
     */
    public function leave(GameState $state, int $playerId, int $nowMs): Outcome
    {
        $next = $state->copy();
        $player = $next->presentPlayer($playerId)
            ?? throw new \LogicException('Seul un joueur présent peut quitter la partie.');
        $gameOver = null;

        if ($next->status === GameStatus::Waiting) {
            unset($next->players[$player->seat]);
        } else {
            $player->left = true;
        }

        if ($next->status === GameStatus::Playing && $player->rank === null) {
            $player->rank = Ranking::last($next);
            $player->pawns = array_fill_keys(array_keys($player->pawns), null);
            $gameOver = Ranking::closeIfDecided($next);

            if ($gameOver === null && $next->turn->seat === $player->seat) {
                $this->passTurn($next, $nowMs);
            }
        }

        $left = new GameEvent(EventType::Left, $playerId, ['name' => $player->name, 'rank' => $player->rank]);

        return new Outcome($next, $gameOver === null ? [$left] : [$left, $gameOver]);
    }

    /**
     * Le temps du tour est-il écoulé ?
     */
    public function isTurnExpired(GameState $state, int $nowMs): bool
    {
        return $state->turn !== null && $nowMs >= $state->turn->deadlineMs;
    }

    /**
     * Temps écoulé : la main passe au suivant, sans coup automatique.
     */
    public function expireTurn(GameState $state, int $nowMs): Outcome
    {
        if (!$this->isTurnExpired($state, $nowMs)) {
            throw new \LogicException("Le temps de ce tour n'est pas écoulé.");
        }

        $next = $state->copy();
        $event = new GameEvent(EventType::TimedOut, $next->activePlayer()->id);
        $this->passTurn($next, $nowMs);

        return new Outcome($next, [$event]);
    }

    public function requirePlaying(GameState $state): void
    {
        if ($state->status !== GameStatus::Playing) {
            throw new RuleException(RuleException::GAME_NOT_PLAYING, "La partie n'est pas en cours.");
        }
    }

    public function requireTurnOf(GameState $state, int $playerId): void
    {
        $this->requirePlaying($state);

        if ($state->activePlayer()->id !== $playerId) {
            throw new RuleException(RuleException::NOT_YOUR_TURN, "Ce n'est pas votre tour.");
        }
    }

    private function requireStep(GameState $state, TurnStep $expected): void
    {
        if ($state->turn->step !== $expected) {
            $message = $expected === TurnStep::Roll
                ? "Choisissez d'abord un personnage à déplacer."
                : "Lancez d'abord le dé.";

            throw new RuleException(RuleException::WRONG_STEP, $message);
        }
    }

    /**
     * Donne la main au joueur suivant, avec un minuteur neuf. Une place vide ou
     * un joueur déjà classé est sauté.
     */
    private function passTurn(GameState $state, int $nowMs): void
    {
        $seat = $state->turn->seat;

        do {
            $seat = $seat % GameRules::MAX_PLAYERS + 1;
            $player = $state->players[$seat] ?? null;
        } while ($player === null || $player->rank !== null);

        $state->turn = new Turn($seat, $nowMs + GameRules::TURN_DURATION_MS);
    }
}
