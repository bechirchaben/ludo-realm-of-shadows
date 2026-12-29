<?php

// Répartiteur d'événements : ordre d'inscription, objet rendu, erreurs.

declare(strict_types=1);

use App\Lib\Event\EventDispatcher;
use FrameworkTests\Fixtures\OtherEvent;
use FrameworkTests\Fixtures\SomethingHappened;
use FrameworkTests\Support\Checker;

return [
    'Écouteurs appelés dans l\'ordre d\'inscription' => function (): void {
        $events = new EventDispatcher();
        $events->listen(SomethingHappened::class, fn (SomethingHappened $e) => $e->notes[] = 'premier');
        $events->listen(SomethingHappened::class, fn (SomethingHappened $e) => $e->notes[] = 'second');
        $event = $events->dispatch(new SomethingHappened());
        Checker::same(['premier', 'second'], $event->notes, 'notes');
    },
    'dispatch() rend le même objet' => function (): void {
        $event = new SomethingHappened();
        Checker::same(true, (new EventDispatcher())->dispatch($event) === $event, 'même objet');
    },
    'Sans écouteur : rien ne se passe' => function (): void {
        Checker::same([], (new EventDispatcher())->dispatch(new SomethingHappened())->notes, 'notes');
    },
    'Seuls les écouteurs de cette classe d\'événement réagissent' => function (): void {
        $events = new EventDispatcher();
        $calls = [];
        $events->listen(OtherEvent::class, function () use (&$calls): void {
            $calls[] = 'autre';
        });
        $events->listen(SomethingHappened::class, function () use (&$calls): void {
            $calls[] = 'celui-ci';
        });
        $events->dispatch(new SomethingHappened());
        Checker::same(['celui-ci'], $calls, 'écouteurs appelés');
    },
    'Un écouteur qui échoue : l\'exception remonte, les suivants ne sont pas appelés' => function (): void {
        $events = new EventDispatcher();
        $event = new SomethingHappened();
        $events->listen(SomethingHappened::class, fn () => throw new \RuntimeException('écouteur en panne'));
        $events->listen(SomethingHappened::class, fn (SomethingHappened $e) => $e->notes[] = 'suivant');
        Checker::throws(\RuntimeException::class, 'écouteur en panne', fn () => $events->dispatch($event));
        Checker::same([], $event->notes, 'notes');
    },
];
