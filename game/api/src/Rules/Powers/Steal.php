<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

use Ludo\Rules\Cards\Card;
use Ludo\Rules\GameRules;
use Ludo\Rules\PlayerState;
use Ludo\Rules\Randomness;
use Ludo\Rules\Turn;

/**
 * Vol à la tire (Voleur, règle 23) : il prend une carte au hasard à un adversaire
 * dont un personnage est à 4 cases ou moins de lui. La portée, la case protégée et
 * la Protection arcanique sont contrôlées par PowerFinder, comme pour les autres
 * pouvoirs ; ici, seulement ce qui concerne les mains. Avec une main pleine, le vol
 * reste permis : la carte volée attend le choix du Voleur (règle 39, StealChoice).
 */
final class Steal
{
    /**
     * Aperçu du vol : personne ne bouge, la carte n'est tirée qu'au moment du vol.
     *
     * @return PowerTarget|string le résultat, ou la raison du refus
     */
    public static function effect(PlayerState $thief, PlayerState $target, int $targetPawn): PowerTarget|string
    {
        if ($target->hand === []) {
            return "Ce joueur n'a aucune carte à voler.";
        }

        return new PowerTarget(
            $target->id,
            $targetPawn,
            $thief->pawns[GameRules::THIEF],
            $target->pawns[$targetPawn],
        );
    }

    /**
     * Prend une carte au hasard dans la main du volé et l'ajoute à la fin de celle
     * du Voleur ; si sa main est pleine, elle attend son choix dans le tour.
     */
    public static function take(PlayerState $thief, PlayerState $victim, Turn $turn, Randomness $random): Card
    {
        $index = $random->between(0, count($victim->hand) - 1);
        $card = $victim->hand[$index];

        array_splice($victim->hand, $index, 1);

        if (count($thief->hand) < GameRules::MAX_HAND) {
            $thief->hand[] = $card;
        } else {
            $turn->stealChoice = new StolenCard($card, $victim->id);
        }

        return $card;
    }
}
