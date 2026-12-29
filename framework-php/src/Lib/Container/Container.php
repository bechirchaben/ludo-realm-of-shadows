<?php

declare(strict_types=1);

namespace App\Lib\Container;

/**
 * Conteneur d'injection : il fabrique les objets et leur donne ce dont ils ont besoin.
 *
 * - get(Classe::class) lit le constructeur de la classe (Reflection), fabrique
 *   chaque dépendance de la même façon (récursivement), puis garde l'objet :
 *   le même est rendu à chaque appel.
 * - set(id, fabrique) explique ce qui ne se devine pas : une connexion avec son
 *   adresse, une interface vers sa classe, une simple valeur.
 *
 * Un paramètre avec une valeur par défaut garde cette valeur, sauf si son type a
 * été enregistré avec set() : le conteneur ne devine que ce qui est obligatoire.
 *
 * Toute erreur de montage lance une \LogicException au message précis : c'est une
 * erreur du code, pas de la requête (ErrorResponder en fait une 500).
 */
final class Container
{
    /** @var array<string, \Closure(self): mixed> */
    private array $factories = [];
    /** @var array<string, mixed> objets et valeurs déjà fabriqués */
    private array $instances = [];
    /** @var list<string> ce qui est en cours de fabrication, pour repérer une boucle */
    private array $resolving = [];

    /**
     * Enregistre la fabrique de $id. Elle reçoit le conteneur, pour demander
     * d'autres objets, et n'est appelée qu'une fois (au premier get).
     *
     * @param callable(self): mixed $factory
     */
    public function set(string $id, callable $factory): void
    {
        $this->factories[$id] = \Closure::fromCallable($factory);
        // Une nouvelle fabrique remplace l'objet déjà fabriqué, s'il y en avait un.
        unset($this->instances[$id]);
    }

    /**
     * Vrai si get($id) a quelque chose à rendre : une fabrique enregistrée, un
     * objet déjà fabriqué, ou une classe qui existe (elle peut encore échouer à la
     * fabrication, s'il lui manque une valeur).
     */
    public function has(string $id): bool
    {
        return isset($this->factories[$id]) || array_key_exists($id, $this->instances) || class_exists($id);
    }

    /**
     * L'objet (ou la valeur) $id, fabriqué au premier appel puis partagé.
     *
     * @throws \LogicException classe inconnue, interface non liée, valeur impossible
     *         à deviner ou dépendance circulaire
     */
    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        if (in_array($id, $this->resolving, true)) {
            $chain = implode(' → ', [...$this->resolving, $id]);
            throw new \LogicException("Dépendance circulaire : $chain");
        }

        $this->resolving[] = $id;

        try {
            $instance = isset($this->factories[$id]) ? ($this->factories[$id])($this) : $this->build($id);
        } finally {
            array_pop($this->resolving);
        }

        $this->instances[$id] = $instance;

        return $instance;
    }

    /**
     * Fabrique la classe $class en lisant son constructeur (autowiring).
     */
    private function build(string $class): object
    {
        if (!class_exists($class) && !interface_exists($class)) {
            throw new \LogicException("Classe inconnue : $class" . $this->chain());
        }

        $reflection = new \ReflectionClass($class);

        if (!$reflection->isInstantiable()) {
            throw new \LogicException(
                "$class ne peut pas être fabriquée (interface, classe abstraite ou constructeur privé) :"
                . ' l\'enregistrer avec set() pour dire quelle classe utiliser.' . $this->chain()
            );
        }

        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            return $reflection->newInstance();
        }

        $arguments = [];

        foreach ($constructor->getParameters() as $parameter) {
            if ($parameter->isVariadic()) {
                // « ...$items » : impossible de deviner combien en donner ; il reste
                // vide (c'est toujours le dernier paramètre). Pour le remplir : set().
                break;
            }

            $arguments[] = $this->argument($class, $parameter);
        }

        return $reflection->newInstanceArgs($arguments);
    }

    /**
     * La valeur à donner à un paramètre du constructeur.
     */
    private function argument(string $class, \ReflectionParameter $parameter): mixed
    {
        $type = $parameter->getType();
        // Le nom d'une classe ou d'une interface ; null pour int, string, array, une union…
        $dependency = $type instanceof \ReflectionNamedType && !$type->isBuiltin() ? $type->getName() : null;
        // « self » désigne la classe en cours : une boucle sera signalée comme dépendance circulaire.
        $dependency = $dependency === 'self' ? $class : $dependency;

        if ($dependency !== null && (!$parameter->isDefaultValueAvailable() || isset($this->factories[$dependency]))) {
            return $this->get($dependency);
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        throw new \LogicException(sprintf(
            'Paramètre $%s de %s (type %s) : impossible à deviner, sans valeur par défaut.'
            . ' Enregistrer %s avec set().%s',
            $parameter->getName(),
            $class,
            $type === null ? 'absent' : (string) $type,
            $class,
            $this->chain(),
        ));
    }

    /**
     * Le chemin suivi jusqu'à l'erreur, pour savoir qui demandait quoi :
     * « (en fabriquant A → B) ».
     */
    private function chain(): string
    {
        return ' (en fabriquant ' . implode(' → ', $this->resolving) . ')';
    }
}
