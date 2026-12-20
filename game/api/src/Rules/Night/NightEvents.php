<?php

declare(strict_types=1);

namespace Ludo\Rules\Night;

use Ludo\Rules\EventType;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\Powers\Power;

/**
 * Événements cachés la nuit (règle 33) : au moment du coup, le serveur prépare la
 * version de chaque joueur (voir GameEvent::$views). Celui qui joue voit ses
 * propres personnages ; les autres apprennent seulement ce qui reste visible la
 * nuit (écuries, arrivées, captures, relance).
 *
 * Aucune version ne cite un personnage adverse resté caché : « resisted » ne
 * donne à chacun que ses propres Chevaliers (même à celui qui joue).
 */
final class NightEvents
{
    /** Ce qu'un autre joueur reçoit d'un déplacement adverse (règle 33). */
    private const array HIDDEN_MOVE = [
        'pawn' => null, 'from' => null, 'to' => null,
        'bounced' => false, 'trot' => false, 'shadow' => false, 'jump' => false,
    ];

    /** Champs d'un Échange cachés aux autres joueurs. */
    private const array HIDDEN_SWAP = [
        'pawn' => null, 'target' => null, 'from' => null, 'to' => null, 'targetFrom' => null, 'targetTo' => null,
    ];

    /** Champs d'un piège déclenché cachés à ceux qui ne sont ni le poseur ni la victime. */
    private const array HIDDEN_TRAP = ['square' => null, 'pawn' => null, 'from' => null, 'to' => null];

    /**
     * Le jour, l'événement reste tel quel. La nuit, un déplacement, un Échange ou un
     * piège déclenché reçoit une version par joueur. À appeler au moment où
     * l'événement est créé, avec l'état de ce moment (la phase peut changer juste
     * après, au début du tour suivant).
     */
    public static function veil(GameState $state, GameEvent $event): GameEvent
    {
        // La vérité, lue ici seulement pour fabriquer la version de chaque lecteur :
        // ne jamais l'envoyer à un navigateur, utiliser la version du lecteur.
        $data = $event->data;

        if (!$state->isNight()) {
            return $event;
        }

        return match (true) {
            $event->type === EventType::Moved => self::veiled(
                $state,
                $event,
                fn (?int $reader) => self::movedSeenBy($data, $event->playerId, $reader),
            ),
            $event->type === EventType::PowerUsed && $data['power'] === Power::Swap->value => self::veiled(
                $state,
                $event,
                fn (?int $reader) => self::hideUnless($data, $reader === $event->playerId, self::HIDDEN_SWAP),
            ),
            $event->type === EventType::TrapTriggered => self::veiled(
                $state,
                $event,
                fn (?int $reader) => self::hideUnless(
                    $data,
                    in_array($reader, [$event->playerId, $data['ownerId']], true),
                    self::HIDDEN_TRAP,
                ),
            ),
            default => $event,
        };
    }

    /**
     * Le même événement, avec la version de chaque joueur de la partie et celle de
     * tout autre lecteur ($view reçoit null).
     *
     * @param \Closure(int|null): array<string, mixed> $view champs vus par ce lecteur
     * @param array<string, mixed>|null $replay données de rejeu, si elles changent
     */
    public static function veiled(GameState $state, GameEvent $event, \Closure $view, ?array $replay = null): GameEvent
    {
        $views = [];

        foreach ($state->players as $player) {
            $views[$player->id] = $view($player->id);
        }

        return new GameEvent(
            $event->type,
            $event->playerId,
            // La vérité reste dans $data (pour le moteur) ; le lecteur reçoit sa version.
            $event->data,
            $event->secret,
            $event->readers,
            $replay ?? $event->replay,
            $views,
            $view(null),
        );
    }

    /**
     * Seulement les personnages de ce lecteur dans une liste de personnages.
     *
     * @param list<array{playerId: int, pawn: int}> $pawns
     * @return list<array{playerId: int, pawn: int}>
     */
    public static function ownPawns(array $pawns, ?int $reader): array
    {
        return array_values(array_filter($pawns, fn (array $pawn) => $pawn['playerId'] === $reader));
    }

    /**
     * Un déplacement vu par ce lecteur. Celui qui joue voit tout de son personnage ;
     * les autres, seulement l'arrivée (60) si elle a eu lieu, les captures et la
     * relance. Chacun ne voit que ses propres Chevaliers dans « resisted ».
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function movedSeenBy(array $data, int $moverId, ?int $reader): array
    {
        $isMover = $reader === $moverId;
        $arrival = $data['arrived'] ? ['pawn' => $data['pawn'], 'to' => $data['to']] : [];

        return array_replace($data, $isMover ? [] : $arrival + self::HIDDEN_MOVE, [
            'resisted' => self::ownPawns($data['resisted'], $reader),
        ]) + ['hidden' => !$isMover];
    }

    /**
     * Tous les champs pour ceux qui ont le droit de tout voir ; sinon ces champs
     * remplacés, avec « hidden » vrai.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $hidden
     * @return array<string, mixed>
     */
    private static function hideUnless(array $data, bool $seesAll, array $hidden): array
    {
        return array_replace($data, $seesAll ? [] : $hidden) + ['hidden' => !$seesAll];
    }
}
