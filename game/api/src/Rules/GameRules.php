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

    /** Place de l'hôte : il crée la partie, la lance et joue en premier. */
    public const int HOST_SEAT = 1;

    /** Ordre dans lequel les places sont données : à deux, les camps sont face à face. */
    public const array SEAT_ORDER = [1, 3, 2, 4];

    /** Camp de chaque place. */
    public const array CAMPS = [1 => 'red', 2 => 'blue', 3 => 'green', 4 => 'pink'];

    /** Personnage de chaque numéro de pion. */
    public const array CHARACTERS = ['horse', 'knight', 'mage', 'thief'];

    // Dé
    public const int MIN_FACE = 1;
    public const int MAX_FACE = 6;
    public const int EXIT_FACE = 6;
    public const int EXTRA_ROLL_FACE = 6;
    public const int MAX_SIXES_IN_A_ROW = 3;

    // Parcours d'un personnage, en cases depuis SA case de départ (« progress »)
    public const int START = 0;
    /** Dernière case du circuit : « devant le couloir ». */
    public const int LAST_CIRCUIT = 50;
    /** Case 1 du couloir, la seule par laquelle on entre. */
    public const int FIRST_LANE = 51;
    public const int HOME = 56;

    // Circuit commun
    public const int CIRCUIT_LENGTH = 52;
    public const int SQUARES_BETWEEN_STARTS = 13;

    /** Cases protégées : les départs et les étoiles, comptés depuis n'importe quel départ. */
    public const array SAFE_SQUARES = [0, 8, 13, 21, 26, 34, 39, 47];

    // Temps
    public const int TURN_DURATION_MS = 60_000;
}
