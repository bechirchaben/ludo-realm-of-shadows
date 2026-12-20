<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Tous les réglages du jeu, au même endroit.
 */
final class GameRules
{
    // Joueurs
    public const int MIN_PLAYERS = 2;
    public const int MAX_PLAYERS = 4;

    /** Ordre dans lequel les places sont données : à deux, les camps sont face à face. */
    public const array SEAT_ORDER = [1, 3, 2, 4];

    /** Camp de chaque place. */
    public const array CAMPS = [1 => 'red', 2 => 'blue', 3 => 'green', 4 => 'pink'];

    // Personnages : leur numéro, le même pour chaque joueur
    public const int HORSE = 0;
    public const int KNIGHT = 1;
    public const int MAGE = 2;
    public const int THIEF = 3;

    /** Nom de chaque personnage dans l'API. */
    public const array CHARACTERS = [
        self::HORSE => 'horse',
        self::KNIGHT => 'knight',
        self::MAGE => 'mage',
        self::THIEF => 'thief',
    ];

    // Trot du Cheval : avec ces faces, il avance de quelques cases de plus
    public const array TROT_FACES = [1, 3, 5];
    public const int TROT_BONUS = 1;

    /** Armure du Chevalier : seule face qui permet de le capturer. */
    public const int ARMOR_PIERCING_FACE = 6;

    /**
     * Personnages d'un même joueur qui forment un blocage sur une case du circuit.
     * C'est aussi le maximum qu'il peut y mettre.
     */
    public const int BLOCKADE_SIZE = 2;

    // Pouvoirs des héros (un seul par tour). Distances en cases du circuit commun.
    /** Coup de bouclier : distance exacte entre le Chevalier et l'adversaire visé. */
    public const int SHIELD_BASH_DISTANCE = 1;
    /** Coup de bouclier : nombre de cases dont l'adversaire recule. */
    public const int SHIELD_BASH_PUSH = 3;
    /** Échange téléporté : distance minimale entre le Mage et le personnage visé (sur sa case, rien ne bougerait). */
    public const int SWAP_MIN_DISTANCE = 1;
    /** Échange téléporté : distance maximale entre le Mage et le personnage visé. */
    public const int SWAP_RANGE = 10;
    /** Protection arcanique : distance maximale entre le Mage et les personnages qu'il protège. */
    public const int ARCANE_SHIELD_RANGE = 3;
    /** Vol à la tire : distance maximale entre le Voleur et l'adversaire visé. */
    public const int STEAL_RANGE = 4;
    /**
     * Recharge (règle 38), par personnage : nombre de ses tours avant de réutiliser
     * son pouvoir. Cheval 0 (le Saut n'a pas de recharge), Chevalier 2, Mage 3, Voleur 3.
     * La migration 20261220_1200_power_cooldown.sql écrit ces maximums dans ses contraintes.
     */
    public const array POWER_COOLDOWNS = [self::HORSE => 0, self::KNIGHT => 2, self::MAGE => 3, self::THIEF => 3];

    // Cartes Jour (règles 16 à 22) et pièges (règles 24 à 29)
    /**
     * Paquet Jour : nombre d'exemplaires de chaque carte, par nom dans l'API (15 cartes).
     * Une partie lancée avant les pièges garde ses 11 cartes (sans les deux pièges).
     */
    public const array DAY_DECK = [
        'loadedDice' => 3,
        'doubleSprint' => 2,
        'cursedRoll' => 3,
        'forcePush' => 3,
        'pitTrap' => 2,
        'spikeTrap' => 2,
    ];
    /** Cartes reçues par chaque joueur au lancement de la partie. */
    public const int STARTING_HAND = 2;
    /** Cartes piochées au début de chaque tour, et après une capture par un déplacement. */
    public const int TURN_DRAW = 1;
    public const int CAPTURE_DRAW = 1;
    /** Cartes en main au plus : avec ce nombre, on ne pioche pas. */
    public const int MAX_HAND = 4;
    /** Poussée de force : nombre de cases dont l'adversaire recule. */
    public const int FORCE_PUSH_DISTANCE = 2;
    /** Lancer maudit : la face est divisée par ce nombre (arrondi en dessous, au moins MIN_FACE). */
    public const int CURSE_DIVISOR = 2;
    /** Case à pics : nombre de cases dont le personnage piégé recule. */
    public const int SPIKE_TRAP_DISTANCE = 5;

    // Dé
    public const int MIN_FACE = 1;
    public const int MAX_FACE = 6;
    public const int EXIT_FACE = 6;
    public const int EXTRA_ROLL_FACE = 6;
    public const int MAX_SIXES_IN_A_ROW = 3;

    // Parcours d'un personnage, en cases depuis SA case de départ (« progress »)
    public const int START = 0;
    /** Dernière case du circuit : « devant le couloir ». */
    public const int LAST_CIRCUIT = 54;
    /** Case 1 du couloir, la seule par laquelle on entre. */
    public const int FIRST_LANE = 55;
    public const int HOME = 60;

    // Circuit commun
    public const int CIRCUIT_LENGTH = 56;
    public const int SQUARES_BETWEEN_STARTS = 14;

    /** Cases protégées : les départs et les étoiles, comptés depuis n'importe quel départ. */
    public const array SAFE_SQUARES = [0, 9, 14, 23, 28, 37, 42, 51];

    // Tour Nocturne (règles 30 à 37)
    /** Tours complets de jour, puis de nuit, en boucle. */
    public const int DAY_ROUNDS = 5;
    public const int NIGHT_ROUNDS = 2;
    /** Marche de l'ombre : la nuit, le Voleur avance de ce nombre de cases en plus. */
    public const int SHADOW_BONUS = 2;

    // Temps
    public const int TURN_DURATION_MS = 60_000;
}
