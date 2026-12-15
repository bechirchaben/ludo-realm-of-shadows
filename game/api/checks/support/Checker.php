<?php

declare(strict_types=1);

namespace Ludo\Checks;

use App\Lib\Http\HttpException;
use Ludo\Rules\RuleException;

/**
 * Petit outil de vérification : lance des cas, compte et affiche les échecs.
 */
final class Checker
{
    private int $passed = 0;
    private int $failed = 0;

    /**
     * @param \Closure(self): void $case
     */
    public function run(string $title, \Closure $case): void
    {
        try {
            $case($this);
            $this->passed++;
            echo "  [OK]    $title", PHP_EOL;
        } catch (\Throwable $exception) {
            $this->failed++;
            echo "  [ÉCHEC] $title", PHP_EOL;
            echo '          ', $exception->getMessage(), PHP_EOL;

            // Ligne du cas qui a échoué, pas celle de cet outil.
            foreach ([['file' => $exception->getFile(), 'line' => $exception->getLine()], ...$exception->getTrace()] as $call) {
                if (isset($call['file']) && !str_contains($call['file'], 'support')) {
                    echo '          ', basename($call['file']), ':', $call['line'], PHP_EOL;
                    break;
                }
            }
        }
    }

    /**
     * Affiche le bilan et donne le code de sortie du programme.
     */
    public function finish(): int
    {
        echo PHP_EOL, "{$this->passed} réussies, {$this->failed} en échec", PHP_EOL;

        return $this->failed === 0 && $this->passed > 0 ? 0 : 1;
    }

    public function same(mixed $expected, mixed $actual, string $label): void
    {
        if ($expected !== $actual) {
            throw new \RuntimeException(sprintf(
                '%s : attendu %s, obtenu %s',
                $label,
                json_encode($expected, JSON_UNESCAPED_UNICODE),
                json_encode($actual, JSON_UNESCAPED_UNICODE),
            ));
        }
    }

    /**
     * Comme same(), pour des données JSON : l'ordre des champs d'un objet n'a pas
     * de sens (la base le change), celui d'une liste en a un.
     */
    public function sameJson(mixed $expected, mixed $actual, string $label): void
    {
        $this->same($this->sortFields($expected), $this->sortFields($actual), $label);
    }

    public function true(bool $condition, string $label): void
    {
        $this->same(true, $condition, $label);
    }

    /**
     * Vérifie qu'une action est refusée avec ce code d'erreur.
     *
     * @param list<string>|null $fields champs en cause attendus dans les détails
     */
    public function refused(string $expectedCode, \Closure $action, ?array $fields = null): void
    {
        try {
            $action();
        } catch (RuleException $exception) {
            $this->same($expectedCode, $exception->ruleCode, 'code de refus');

            return;
        } catch (HttpException $exception) {
            $this->same($expectedCode, $exception->errorCode, 'code de refus');

            if ($fields !== null) {
                $this->same($fields, $exception->details['fields'], 'champs en cause');
            }

            return;
        }

        throw new \RuntimeException("L'action devait être refusée avec $expectedCode.");
    }

    private function sortFields(mixed $data): mixed
    {
        if (!is_array($data)) {
            return $data;
        }

        if (!array_is_list($data)) {
            ksort($data);
        }

        return array_map($this->sortFields(...), $data);
    }
}
