<?php

declare(strict_types=1);

namespace App\Lib\Cli;

/**
 * Une commande de la console : un nom, une aide, et ce qu'elle fait.
 */
interface Command
{
    /**
     * Le mot tapé après « console » : « migrate », « make:migration »…
     */
    public function name(): string;

    /**
     * Les arguments attendus, pour l'aide : « <dossier> ».
     */
    public function usage(): string;

    /**
     * Ce que fait la commande, en une phrase.
     */
    public function description(): string;

    /**
     * @param list<string> $arguments ce qui suit le nom de la commande
     * @return int code de sortie : 0 si tout va bien, 1 sinon
     * @throws \InvalidArgumentException si les arguments ne conviennent pas (la console affiche l'usage)
     */
    public function run(array $arguments, Output $output): int;
}
