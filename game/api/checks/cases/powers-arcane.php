<?php

// Règle 15 : Protection arcanique. Un Mage (personnage 2) posé sur une case
// protégée protège les personnages de SON joueur à 3 cases ou moins, lui compris,
// contre les pouvoirs adverses. Pas contre une capture par un déplacement.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Rules\PlayerState;
use Ludo\Rules\Powers\ArcaneShield;

/** Personnages protégés d'un joueur de la place 1 avec ces positions. */
$shielded = function (array $pawns): array {
    $player = new PlayerState(10, 1, 'Joueur 1', $pawns);

    return array_map(fn (int $pawn) => ArcaneShield::covers($player, $pawn), [0, 1, 2, 3]);
};

return [
    'Mage sur une étoile : lui et ses personnages à 3 cases ou moins' => function (Checker $check) use ($shielded): void {
        // Mage sur l'étoile 9 : Cheval à 3 cases derrière, Chevalier à 3 devant, Voleur à 4.
        $check->same([true, true, true, false], $shielded([6, 12, 9, 13]), 'étoile 9');
        $check->same([false, true, true, false], $shielded([5, 10, 9, 60]), 'à 4 cases, et arrivé');
        // Sur sa case de départ (0) : la case 54 est à 2 cases, en passant par 55.
        $check->same([true, true, true, false], $shielded([54, 53, 0, 52]), 'départ, à travers la case 0');
    },
    'Mage ailleurs (case non protégée, écurie, couloir, arrivée) : personne' => function (Checker $check) use (
        $shielded,
    ): void {
        foreach ([10, null, 56, 60] as $mage) {
            $check->same([false, false, false, false], $shielded([11, 12, $mage, 8]), "Mage en $mage");
        }
        $check->same([false, false, true, false], $shielded([null, 57, 9, 60]), 'les autres hors du circuit');
    },
    "Seulement les personnages de son joueur" => function (Checker $check): void {
        // Mage de la place 1 sur l'étoile 9 ; Cheval de la place 2 en 54 (case 12, à 3 cases).
        // Le Chevalier de la place 1 (en 11) peut le viser : il recule en 51 (étoile 9).
        $table = new Table([1 => [null, 11, 9, null], 2 => [54, null, null, null]]);
        $check->same(false, ArcaneShield::covers($table->state->players[2], 0), 'adversaire non protégé');
        $check->same([[2, 0, 11, 51]], $table->targets('shieldBash'), 'il peut être visé');
    },
    "Elle ne protège pas d'une capture par un déplacement" => function (Checker $check): void {
        // Mage de la place 2 sur l'étoile 23 (en 9), Voleur en 11 (case 25) : protégé.
        $table = new Table([1 => [null, null, null, 21], 2 => [null, null, 9, 11]]);
        $check->true(ArcaneShield::covers($table->state->players[2], 3), 'Voleur protégé');
        $table->roll(4)->move(3);
        $check->same([['playerId' => 20, 'pawn' => 3]], $table->events[0]->data['captured'], 'capturé quand même');
    },
];
