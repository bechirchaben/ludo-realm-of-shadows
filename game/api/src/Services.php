<?php

declare(strict_types=1);

namespace Ludo;

use App\Lib\Container\Container;
use App\Lib\Database\Database;
use Ludo\Dice\SecureRandomness;
use Ludo\Rules\Randomness;

/**
 * Prépare le conteneur du framework pour le serveur du jeu : il fabrique chaque
 * contrôleur avec ses dépendances en lisant les constructeurs. On ne lui dit ici
 * que ce qu'il ne peut pas deviner :
 * - la connexion à la base, ouverte seulement au premier besoin : une adresse
 *   inconnue n'ouvre aucune connexion ;
 * - le vrai hasard pour les cartes (l'interface Randomness).
 *
 * Tout ce qu'il fabrique est partagé pendant la requête : une seule connexion,
 * un seul exemplaire de chaque service.
 *
 * Règle pour la suite : un service ajouté ne doit garder aucun état entre deux
 * appels. Sinon, ne pas le faire fabriquer tel quel : enregistrer avec set() une
 * fabrique (fonction qui crée un objet neuf à chaque appel) et l'appeler là où il
 * sert. Attention : set() seul ne suffit pas, l'objet qu'il rend est partagé aussi.
 */
final class Services
{
    /**
     * @param \Closure(): Database $connect ouvre la connexion (Database::fromEnvironment(...) en vrai)
     */
    public static function container(\Closure $connect): Container
    {
        $container = new Container();
        $container->set(Database::class, fn (): Database => $connect());
        $container->set(Randomness::class, fn (Container $c): Randomness => $c->get(SecureRandomness::class));

        return $container;
    }
}
