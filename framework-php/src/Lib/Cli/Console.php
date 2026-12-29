<?php

declare(strict_types=1);

namespace App\Lib\Cli;

/**
 * Le répartiteur de la ligne de commande : il lit le nom de la commande,
 * lance la bonne, et transforme toute erreur en message clair (sur STDERR) avec
 * le code de sortie 1. « help » (ou rien) affiche la liste des commandes.
 */
final class Console
{
    private const string HELP = 'help';

    /** @var array<string, Command> nom => commande */
    private array $commands = [];

    /**
     * @param list<Command> $commands
     * @param string $program comment lancer la console, pour l'aide (« php bin/console »)
     */
    public function __construct(array $commands, private readonly string $program = 'php bin/console')
    {
        foreach ($commands as $command) {
            $this->commands[$command->name()] = $command;
        }
    }

    /**
     * @param list<string> $arguments les arguments, sans le nom du programme
     * @return int code de sortie : 0 si tout va bien, 1 sinon
     */
    public function run(array $arguments, Output $output): int
    {
        $name = $arguments[0] ?? self::HELP;

        if ($name === self::HELP) {
            $this->help($output);

            return 0;
        }

        $command = $this->commands[$name] ?? null;

        if ($command === null) {
            $output->error("Commande inconnue : $name (voir « {$this->program} help »).");

            return 1;
        }

        try {
            return $command->run(array_slice($arguments, 1), $output);
        } catch (\InvalidArgumentException $exception) {
            $output->error('Erreur : ' . $exception->getMessage());
            $output->error("Usage : {$this->program} {$command->name()} {$command->usage()}");
        } catch (\Throwable $exception) {
            $output->error('Erreur : ' . $exception->getMessage());
        }

        return 1;
    }

    private function help(Output $output): void
    {
        $output->line("Usage : {$this->program} <commande> [arguments]");
        $output->line();
        $output->line('Commandes :');

        $lines = [[self::HELP, 'Affiche cette aide.']];

        foreach ($this->commands as $command) {
            $lines[] = [trim($command->name() . ' ' . $command->usage()), $command->description()];
        }

        $width = max(array_map(fn (array $line): int => mb_strlen($line[0]), $lines));

        foreach ($lines as [$call, $description]) {
            $output->line('  ' . mb_str_pad($call, $width + 2) . $description);
        }
    }
}
