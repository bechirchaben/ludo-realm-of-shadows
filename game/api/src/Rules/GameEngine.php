<?php

declare(strict_types=1);

namespace Ludo\Rules;

use Ludo\Rules\Cards\Card;
use Ludo\Rules\Cards\CardEffect;
use Ludo\Rules\Cards\CardFinder;
use Ludo\Rules\Cards\CardPlay;
use Ludo\Rules\Cards\CursedRoll;
use Ludo\Rules\Cards\Deck;
use Ludo\Rules\Cards\LoadedDice;
use Ludo\Rules\Night\NightEvents;
use Ludo\Rules\Night\Side;
use Ludo\Rules\Powers\Power;
use Ludo\Rules\Powers\PowerEffect;
use Ludo\Rules\Traps\TrapTrigger;

/**
 * L'arbitre : applique les règles du Ludo.
 *
 * Chaque méthode reçoit un état et renvoie un nouvel état avec les événements.
 * L'heure et la face du dé sont des paramètres, et le hasard des cartes vient de
 * $random : le moteur ne regarde aucune horloge, on peut donc vérifier chaque
 * règle sans serveur.
 */
final class GameEngine
{
    public function __construct(private readonly Randomness $random)
    {
    }

    /**
     * Lance la partie, avec 2 à 4 joueurs : le Paquet Jour est mélangé, chacun
     * reçoit ses cartes, puis l'hôte a la main en premier.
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
        $next->deck = Deck::newShuffled($this->random);
        // L'ordre du paquet est gardé pour le rejeu, jamais envoyé.
        $started = new GameEvent(EventType::Started, $next->host()->id, replay: ['deck' => Card::names($next->deck)]);

        return new Outcome($next, [
            $started,
            ...Deck::deal($next, $this->random),
            ...TurnCycle::first($next, $nowMs, $this->random),
        ]);
    }

    /**
     * Applique un lancer dont la face a déjà été tirée. Un Dé pipé la remplace ; un
     * Lancer maudit la divise par 2.
     */
    public function roll(GameState $state, int $playerId, int $drawnFace, int $nowMs): Outcome
    {
        $this->requireTurnOf($state, $playerId);
        $this->requireStep($state, TurnStep::Roll);

        if ($drawnFace < GameRules::MIN_FACE || $drawnFace > GameRules::MAX_FACE) {
            throw new \InvalidArgumentException('Face de dé impossible : ' . $drawnFace);
        }

        $next = $state->copy();
        $turn = $next->turn;
        $loadedFace = LoadedDice::takeFace($turn);
        // Le Dé pipé a déjà levé la malédiction quand il a été joué.
        $cursedFace = CursedRoll::takeCurse($next->activePlayer(), $drawnFace);
        $face = $loadedFace ?? $cursedFace ?? $drawnFace;
        // Un 6 du Dé pipé ne compte pas : ni relance, ni 6 de suite.
        $isSix = $face === GameRules::EXTRA_ROLL_FACE && $loadedFace === null;

        $turn->sixesInARow = $isSix ? $turn->sixesInARow + 1 : 0;
        $turn->hasRolled = true;
        $next->lastRollSeat = $turn->seat;
        $next->lastRollFace = $face;

        $isCancelled = $turn->sixesInARow === GameRules::MAX_SIXES_IN_A_ROW;
        // Un saut du Cheval compte comme un déplacement possible ; ni trot ni Marche
        // de l'ombre avec la face d'un Dé pipé.
        $canMove = MoveFinder::all($next, $next->activePlayer(), $face, !$turn->powerUsed, $loadedFace === null) !== [];

        $event = new GameEvent(EventType::Rolled, $playerId, [
            'face' => $face,
            'extraRoll' => $isSix && !$isCancelled,
            'sixesInARow' => $turn->sixesInARow,
            'turnCancelled' => $isCancelled,
            'noMovePossible' => !$isCancelled && !$canMove,
            'loaded' => $loadedFace !== null,
            'cursed' => $cursedFace !== null,
        ], replay: $cursedFace === null ? [] : ['drawnFace' => $drawnFace]);
        $events = [$event];

        if ($canMove && !$isCancelled) {
            $turn->step = TurnStep::Move;
            $turn->face = $face;
            // Retenu jusqu'au déplacement : il dira si le Cheval peut trotter.
            $turn->faceLoaded = $loadedFace !== null;
        } elseif ($isCancelled || !$isSix) {
            array_push($events, ...TurnCycle::next($next, $nowMs, $this->random));
        }
        // Dernier cas, un vrai 6 sans déplacement possible : on reste à l'étape
        // « roll », le même joueur relance tout de suite.

        return new Outcome($next, $events);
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
        $move = MoveFinder::one($next, $player, $pawn, $turn->face, !$turn->powerUsed, !$turn->faceLoaded);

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
        // vient de tout rentrer (il n'a plus rien à jouer), ni pour celui qui
        // tombe dans une Fosse piégée (règle 27).
        $hasFinished = $player->hasFinished();
        $trap = TrapTrigger::find($next, $player, $pawn);
        $canRollAgain = $turn->faceGivesExtraRoll() || $move->captured !== [];
        $extraRoll = !$hasFinished && $trap?->endsTurn() !== true && $canRollAgain;

        // La nuit, chaque joueur reçoit sa version du déplacement (règle 33).
        $moved = new GameEvent(EventType::Moved, $playerId, $move->eventData($extraRoll));
        $events = [NightEvents::veil($next, $moved)];

        // Une capture par un déplacement fait piocher une carte en plus.
        if ($move->captured !== []) {
            array_push($events, ...Deck::draw($next, $player, GameRules::CAPTURE_DRAW, Deck::CAPTURE, $this->random));
        }

        // Le piège agit après le déplacement, ses captures et sa carte de capture.
        if ($trap !== null) {
            $events[] = NightEvents::veil($next, TrapTrigger::spring($next, $player, $pawn, $trap));
        }

        if ($hasFinished) {
            $player->rank = Ranking::best($next);
            // Classé, il ne jouera plus : ses cartes et ses pièges vont à la défausse (règles 16 et 28).
            Deck::discardAll($next, $player);
            $events[] = new GameEvent(EventType::Finished, $playerId, ['rank' => $player->rank]);
            $gameOver = Ranking::closeIfDecided($next);
            array_push($events, ...($gameOver === null ? TurnCycle::next($next, $nowMs, $this->random) : [$gameOver]));
        } elseif ($extraRoll) {
            // Relance : même joueur, même échéance (le minuteur ne repart pas). Le
            // prochain lancer est un vrai lancer : le trot revient.
            $turn->step = TurnStep::Roll;
            $turn->face = null;
            $turn->faceLoaded = false;
        } else {
            array_push($events, ...TurnCycle::next($next, $nowMs, $this->random));
        }

        return new Outcome($next, $events);
    }

    /**
     * Coup de bouclier, Échange ou Vol, avant le premier lancer du tour. L'étape et
     * le minuteur ne changent pas : le joueur lance ensuite le dé, comme d'habitude.
     * La nuit, le Coup de bouclier frappe à l'aveugle d'un côté ($side), sans cible.
     */
    public function power(
        GameState $state,
        int $playerId,
        Power $power,
        int $pawn,
        ?int $targetPlayerId,
        ?int $targetPawn,
        ?Side $side = null,
    ): Outcome {
        $this->requireBeforeFirstRoll($state, $playerId, 'Un pouvoir se joue avant le premier lancer du tour.');

        $next = $state->copy();
        $event = PowerEffect::play($next, $power, $pawn, $targetPlayerId, $targetPawn, $side, $this->random);

        return new Outcome($next, [$event]);
    }

    /**
     * Une carte de la main, avant le premier lancer du tour (règle 18). L'étape et
     * le minuteur ne changent pas.
     */
    public function card(GameState $state, int $playerId, CardPlay $play): Outcome
    {
        $this->requireBeforeFirstRoll($state, $playerId, 'Une carte se joue avant le premier lancer du tour.');

        $next = $state->copy();
        $target = CardFinder::one($next, $play);

        return new Outcome($next, [CardEffect::apply($next, $play, $target)]);
    }

    /**
     * Un joueur quitte la partie, que ce soit son tour ou non (voir Departure).
     */
    public function leave(GameState $state, int $playerId, int $nowMs): Outcome
    {
        $next = $state->copy();

        return new Outcome($next, Departure::apply($next, $playerId, $nowMs, $this->random));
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

        return new Outcome($next, [$event, ...TurnCycle::next($next, $nowMs, $this->random)]);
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

    /**
     * Pouvoirs et cartes : pendant « roll », avant le premier lancer du tour.
     */
    private function requireBeforeFirstRoll(GameState $state, int $playerId, string $message): void
    {
        $this->requireTurnOf($state, $playerId);

        if ($state->turn->step !== TurnStep::Roll || $state->turn->hasRolled) {
            throw new RuleException(RuleException::WRONG_STEP, $message);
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
}
