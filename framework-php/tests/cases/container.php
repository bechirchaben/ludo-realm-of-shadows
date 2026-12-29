<?php

// Conteneur d'injection : fabrication automatique, set(), has() et chaque erreur.

declare(strict_types=1);

use App\Lib\Container\Container;
use FrameworkTests\Fixtures\Clock;
use FrameworkTests\Fixtures\CycleA;
use FrameworkTests\Fixtures\CycleB;
use FrameworkTests\Fixtures\Greeter;
use FrameworkTests\Fixtures\MemoryStorage;
use FrameworkTests\Fixtures\NeedsMissing;
use FrameworkTests\Fixtures\NeedsScalar;
use FrameworkTests\Fixtures\NeedsStorage;
use FrameworkTests\Fixtures\Report;
use FrameworkTests\Fixtures\SelfLoop;
use FrameworkTests\Fixtures\Storage;
use FrameworkTests\Fixtures\WithDefaults;
use FrameworkTests\Fixtures\WithVariadic;
use FrameworkTests\Support\Checker;

return [
    'Classe sans constructeur : fabriquée avec new' => function (): void {
        Checker::same(true, (new Container())->get(Clock::class) instanceof Clock, 'objet rendu');
    },
    'Même instance rendue à chaque appel (partagée)' => function (): void {
        $container = new Container();
        Checker::same(true, $container->get(Clock::class) === $container->get(Clock::class), 'même objet');
    },
    'Dépendances fabriquées récursivement (Report → Greeter → Clock)' => function (): void {
        $report = (new Container())->get(Report::class);
        Checker::same(true, $report->greeter->clock instanceof Clock, 'Clock au deuxième niveau');
        Checker::same(true, $report->greeter->clock === $report->clock, 'un seul Clock partagé');
    },
    'Valeurs par défaut gardées si rien n\'est enregistré' => function (): void {
        $object = (new Container())->get(WithDefaults::class);
        Checker::same('défaut', $object->label, 'texte par défaut');
        Checker::same(null, $object->storage, 'interface facultative non liée');
    },
    'Type enregistré avec set() : préféré à la valeur par défaut' => function (): void {
        $container = new Container();
        $container->set(Storage::class, fn (Container $c): Storage => $c->get(MemoryStorage::class));
        Checker::same(true, $container->get(WithDefaults::class)->storage instanceof MemoryStorage, 'storage');
    },
    'Paramètre variadique (...$items) : laissé vide' => function (): void {
        $object = (new Container())->get(WithVariadic::class);
        Checker::same(true, $object->clock instanceof Clock, 'paramètre d\'avant');
        Checker::same([], $object->items, 'variadique');
    },
    'set() : interface liée à sa classe' => function (): void {
        $container = new Container();
        $container->set(Storage::class, fn (Container $c): Storage => $c->get(MemoryStorage::class));
        $object = $container->get(NeedsStorage::class);
        Checker::same(true, $object->storage instanceof MemoryStorage, 'classe choisie');
        Checker::same(true, $object->storage === $container->get(MemoryStorage::class), 'partagée aussi');
    },
    'set() : valeur simple et classe à paramètre texte' => function (): void {
        $container = new Container();
        $container->set('app.dsn', fn (): string => 'sqlite::memory:');
        $container->set(
            NeedsScalar::class,
            fn (Container $c): NeedsScalar => new NeedsScalar($c->get('app.dsn')),
        );
        Checker::same('sqlite::memory:', $container->get('app.dsn'), 'valeur');
        Checker::same('sqlite::memory:', $container->get(NeedsScalar::class)->dsn, 'paramètre texte');
    },
    'set() : fabrique appelée une seule fois' => function (): void {
        $container = new Container();
        $calls = 0;
        $container->set('compteur', function () use (&$calls): int {
            return ++$calls;
        });
        $container->get('compteur');
        $container->get('compteur');
        Checker::same(1, $calls, 'appels de la fabrique');
    },
    'set() après un get() : la nouvelle fabrique remplace l\'ancien objet' => function (): void {
        $container = new Container();
        $container->set('nom', fn (): string => 'avant');
        $container->get('nom');
        $container->set('nom', fn (): string => 'après');
        Checker::same('après', $container->get('nom'), 'valeur');
    },
    'has() : enregistré, classe existante, ou rien' => function (): void {
        $container = new Container();
        $container->set('app.dsn', fn (): string => 'x');
        Checker::same(true, $container->has('app.dsn'), 'enregistré');
        Checker::same(true, $container->has(Clock::class), 'classe existante');
        Checker::same(false, $container->has(Storage::class), 'interface non liée');
        Checker::same(false, $container->has('rien'), 'inconnu');
    },
    'Erreur : classe inconnue' => function (): void {
        Checker::throws(\LogicException::class, 'Classe inconnue : rien', fn () => (new Container())->get('rien'));
    },
    'Erreur : classe inconnue en dépendance, avec la chaîne' => function (): void {
        Checker::throws(
            \LogicException::class,
            'Classe inconnue : FrameworkTests\Fixtures\MissingClass'
            . ' (en fabriquant FrameworkTests\Fixtures\NeedsMissing',
            fn () => (new Container())->get(NeedsMissing::class),
        );
    },
    'Erreur : paramètre texte sans valeur par défaut ni enregistrement' => function (): void {
        Checker::throws(
            \LogicException::class,
            'Paramètre $dsn de FrameworkTests\Fixtures\NeedsScalar (type string) : impossible à deviner',
            fn () => (new Container())->get(NeedsScalar::class),
        );
    },
    'Erreur : interface non liée' => function (): void {
        Checker::throws(
            \LogicException::class,
            'FrameworkTests\Fixtures\Storage ne peut pas être fabriquée (interface',
            fn () => (new Container())->get(NeedsStorage::class),
        );
    },
    'Erreur : dépendance circulaire, avec la chaîne' => function (): void {
        Checker::throws(
            \LogicException::class,
            'Dépendance circulaire : ' . CycleA::class . ' → ' . CycleB::class . ' → ' . CycleA::class,
            fn () => (new Container())->get(CycleA::class),
            exact: true,
        );
    },
    'Erreur : paramètre typé self, signalé comme dépendance circulaire' => function (): void {
        Checker::throws(
            \LogicException::class,
            'Dépendance circulaire : ' . SelfLoop::class . ' → ' . SelfLoop::class,
            fn () => (new Container())->get(SelfLoop::class),
            exact: true,
        );
    },
    'Erreur : boucle entre deux fabriques' => function (): void {
        $container = new Container();
        $container->set('a', fn (Container $c): mixed => $c->get('b'));
        $container->set('b', fn (Container $c): mixed => $c->get('a'));
        Checker::throws(
            \LogicException::class,
            'Dépendance circulaire : a → b → a',
            fn () => $container->get('a'),
            exact: true,
        );
    },
    'Après une erreur, le conteneur reste utilisable' => function (): void {
        $container = new Container();
        Checker::throws(\LogicException::class, 'circulaire', fn () => $container->get(CycleA::class));
        Checker::same(true, $container->get(Greeter::class) instanceof Greeter, 'fabrication suivante');
        Checker::throws(
            \LogicException::class,
            'Classe inconnue : rien (en fabriquant rien)',
            fn () => $container->get('rien'),
        );
    },
];
