<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

/**
 * Les cartes du Paquet Jour, avec leur nom dans l'API. Ce que fait chaque carte
 * est dans le fichier qui porte son nom (LoadedDice.php, DoubleSprint.php…).
 */
enum Card: string
{
    case LoadedDice = 'loadedDice';
    case DoubleSprint = 'doubleSprint';
    case CursedRoll = 'cursedRoll';
    case ForcePush = 'forcePush';

    /**
     * Nom français de la carte, pour les messages.
     */
    public function label(): string
    {
        return match ($this) {
            self::LoadedDice => 'le Dé pipé',
            self::DoubleSprint => 'le Sprint double',
            self::CursedRoll => 'le Lancer maudit',
            self::ForcePush => 'la Poussée de force',
        };
    }

    /**
     * Noms des cartes dans l'API, dans le même ordre (pour la base et le JSON).
     *
     * @param list<self> $cards
     * @return list<string>
     */
    public static function names(array $cards): array
    {
        return array_map(fn (self $card) => $card->value, $cards);
    }

    /**
     * Inverse de names().
     *
     * @param list<string> $names
     * @return list<self>
     */
    public static function fromNames(array $names): array
    {
        return array_map(fn (string $name) => self::from($name), $names);
    }
}
