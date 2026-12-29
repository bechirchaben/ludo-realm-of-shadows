<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Quelque chose qui s'est passé dans la partie (pour l'historique et les animations).
 *
 * Deux façons de cacher une information, choisies par l'événement :
 * - $secret : des champs que seuls les joueurs de $readers voient, les autres
 *   reçoivent null (cartes piochées, carte volée, piège posé) ;
 * - $views : une version complète des champs pour chaque joueur, et $others pour
 *   tout autre lecteur (la nuit, règle 33 ; « stealResolved », règle 39). $data garde
 *   alors la vérité, qui n'est envoyée telle quelle à personne : seul le moteur et
 *   ses vérifications la lisent.
 */
final class GameEvent
{
    /**
     * @param array<string, mixed> $data champs propres à ce type d'événement, envoyés à tous
     *        (la nuit, s'il y a des $views : la vérité, jamais envoyée telle quelle)
     * @param array<string, mixed> $secret champs envoyés seulement aux joueurs de $readers
     *        (les autres reçoivent null) : cartes piochées, carte volée
     * @param list<int> $readers joueurs qui ont le droit de voir $secret
     * @param array<string, mixed> $replay gardé pour le rejeu, jamais envoyé (ordre du paquet)
     * @param array<int, array<string, mixed>> $views la nuit : les champs vus par chaque
     *        joueur, rangés par identifiant. Vide le jour
     * @param array<string, mixed>|null $others la nuit : les champs vus par un lecteur qui
     *        n'a pas de version à lui (la plus cachée) ; null le jour
     */
    public function __construct(
        public readonly EventType $type,
        public readonly int $playerId,
        // ATTENTION : s'il y a des $views, $data est la vérité cachée. Ne jamais
        // l'envoyer à un navigateur ni l'enregistrer : utiliser la version du
        // lecteur (dataFor, visible) ou storedData().
        public readonly array $data = [],
        public readonly array $secret = [],
        public readonly array $readers = [],
        public readonly array $replay = [],
        public readonly array $views = [],
        public readonly ?array $others = null,
    ) {
    }

    /**
     * Le même événement, avec la version de chacun de ces joueurs et celle de tout
     * autre lecteur ($view reçoit null). $data garde la vérité.
     *
     * @param list<int> $playerIds joueurs de la partie
     * @param \Closure(int|null): array<string, mixed> $view champs vus par ce lecteur
     * @param array<string, mixed>|null $replay données de rejeu, si elles changent
     */
    public function withViews(array $playerIds, \Closure $view, ?array $replay = null): self
    {
        $views = [];

        foreach ($playerIds as $playerId) {
            $views[$playerId] = $view($playerId);
        }

        return new self(
            $this->type,
            $this->playerId,
            // La vérité reste dans $data (pour le moteur) ; le lecteur reçoit sa version.
            $this->data,
            $this->secret,
            $this->readers,
            $replay ?? $this->replay,
            $views,
            $view(null),
        );
    }

    /**
     * Vrai quand le serveur a agi seul (colonne « automatic » de l'historique). Un
     * choix du Vol est fait par le joueur, sauf quand le temps finit (règle 39).
     */
    public function isAutomatic(): bool
    {
        return $this->type->isAutomatic()
            || ($this->type === EventType::StealResolved && $this->data['automatic'] === true);
    }

    /**
     * Champs rangés dans la colonne « data » de l'historique : ce que voit tout
     * lecteur sans version à lui.
     *
     * @return array<string, mixed>
     */
    public function storedData(): array
    {
        // $data (la vérité) seulement s'il n'y a pas de versions par joueur : alors rien n'est caché.
        return $this->others ?? $this->data;
    }

    /**
     * Ce qui est rangé dans la colonne « secret » de l'historique.
     *
     * @return array{fields: array<string, mixed>, readers: list<int>, replay: array<string, mixed>,
     *         views: array<int, array<string, mixed>>}
     */
    public function storedSecret(): array
    {
        return [
            'fields' => $this->secret,
            'readers' => $this->readers,
            'replay' => $this->replay,
            'views' => $this->views,
        ];
    }

    /**
     * Champs que ce joueur reçoit (sans type, version ni playerId). Sert aux
     * contrôles (checks) : il suit le même chemin que la production, qui range
     * storedData() et storedSecret() puis les relit avec visible().
     *
     * @return array<string, mixed>
     */
    public function dataFor(int $readerId): array
    {
        return self::visible($this->storedData(), $this->storedSecret(), $readerId);
    }

    /**
     * Champs d'un événement tels que ce joueur a le droit de les voir : sa version
     * s'il en a une, et les champs secrets (leur valeur s'il fait partie des
     * lecteurs, null sinon). Les données de rejeu ne sont jamais données. Sert aussi
     * à relire l'historique (ActionRepository).
     *
     * @param array<string, mixed> $data champs rangés dans la colonne « data »
     * @param array<string, mixed> $secret contenu de la colonne « secret » (voir storedSecret)
     * @return array<string, mixed>
     */
    public static function visible(array $data, array $secret, int $readerId): array
    {
        $fields = $secret['fields'] ?? [];
        $canRead = in_array($readerId, $secret['readers'] ?? [], true);
        $seen = $secret['views'][$readerId] ?? $data;

        return $seen + ($canRead ? $fields : array_fill_keys(array_keys($fields), null));
    }
}
