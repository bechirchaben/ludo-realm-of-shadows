<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

/**
 * Les cartes du Paquet Jour, avec leur nom dans l'API. Ce que fait chaque carte
 * est dans le fichier qui porte son nom (LoadedDice.php, DoubleSprint.php…) ;
 * la pose et le déclenchement des pièges sont dans le dossier Traps.
 */
enum Card: string
{
    case LoadedDice = 'loadedDice';
    case DoubleSprint = 'doubleSprint';
    case CursedRoll = 'cursedRoll';
    case ForcePush = 'forcePush';
    case PitTrap = 'pitTrap';
    case SpikeTrap = 'spikeTrap';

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
            self::PitTrap => 'la Fosse piégée',
            self::SpikeTrap => 'la Case à pics',
        };
    }

    /**
     * Un piège se pose sur une case du circuit au lieu d'agir tout de suite.
     */
    public function isTrap(): bool
    {
        return $this === self::PitTrap || $this === self::SpikeTrap;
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
