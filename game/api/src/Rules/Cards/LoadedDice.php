<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\Turn;

/**
 * Dé pipé (loadedDice, 3 cartes, règle 19) : vous choisissez le résultat de votre
 * prochain lancer de ce tour (1 à 6). Un 6 choisi sort de l'écurie, avance de 6 et
 * perce l'armure du Chevalier, mais ne donne pas de relance et ne compte pas dans
 * les 6 de suite. Le Cheval ne trotte pas : il avance exactement de la face
 * choisie (Turn::$faceLoaded le retient jusqu'au déplacement). Il annule un
 * Lancer maudit qui vous attendait.
 */
final class LoadedDice
{
    /**
     * Faces que l'on peut choisir.
     *
     * @return list<int>
     */
    public static function faces(): array
    {
        return range(GameRules::MIN_FACE, GameRules::MAX_FACE);
    }

    /**
     * Raison du refus, ou null si la face demandée est permise.
     */
    public static function refusal(?int $face): ?string
    {
        return in_array($face, self::faces(), true)
            ? null
            : sprintf('Le Dé pipé donne une face de %d à %d.', GameRules::MIN_FACE, GameRules::MAX_FACE);
    }

    /**
     * Retient la face pour le prochain lancer et lève la malédiction.
     *
     * @return array<string, mixed> champs de l'événement « cardPlayed »
     */
    public static function play(GameState $state, int $face): array
    {
        $state->turn->loadedFace = $face;
        $state->activePlayer()->cursed = false;

        return ['face' => $face];
    }

    /**
     * Au lancer : la face choisie, qui ne sert qu'une fois, ou null sans Dé pipé.
     */
    public static function takeFace(Turn $turn): ?int
    {
        $face = $turn->loadedFace;
        $turn->loadedFace = null;

        return $face;
    }
}
