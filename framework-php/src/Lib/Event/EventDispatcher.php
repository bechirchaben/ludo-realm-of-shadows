<?php

declare(strict_types=1);

namespace App\Lib\Event;

/**
 * Prévient les écouteurs quand quelque chose s'est passé.
 *
 * Un événement est un simple objet (« ContactCreated », avec ses données) ; son
 * nom est le nom de sa classe. Celui qui le lance ne sait pas qui l'écoute : on
 * peut ajouter un écouteur (journal, courriel, statistiques) sans toucher au code
 * qui lance l'événement.
 *
 * Volontairement simple : pas de priorité (l'ordre d'inscription suffit), pas
 * d'arrêt en cours de route, et seule la classe exacte compte (pas ses parents).
 */
final class EventDispatcher
{
    /** @var array<string, list<callable>> nom de classe => écouteurs, dans l'ordre d'inscription */
    private array $listeners = [];

    /**
     * @param string $event nom de la classe de l'événement (ContactCreated::class)
     * @param callable $listener reçoit l'objet de l'événement
     */
    public function listen(string $event, callable $listener): void
    {
        $this->listeners[$event][] = $listener;
    }

    /**
     * Appelle les écouteurs de cet événement, dans l'ordre d'inscription. Si
     * l'un d'eux lance une exception, les suivants ne sont pas appelés et
     * l'exception remonte : une erreur ne passe pas inaperçue.
     *
     * @template T of object
     * @param T $event
     * @return T le même objet, pour lire ce que les écouteurs y ont noté
     */
    public function dispatch(object $event): object
    {
        foreach ($this->listeners[$event::class] ?? [] as $listener) {
            $listener($event);
        }

        return $event;
    }
}
