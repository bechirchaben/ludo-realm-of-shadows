<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Action contraire aux règles. Le code est celui du contrat (docs/api.md).
 */
final class RuleException extends \RuntimeException
{
    public const string GAME_NOT_PLAYING = 'GAME_NOT_PLAYING';
    public const string NOT_YOUR_TURN = 'NOT_YOUR_TURN';
    public const string WRONG_STEP = 'WRONG_STEP';
    public const string ILLEGAL_MOVE = 'ILLEGAL_MOVE';
    public const string ILLEGAL_POWER = 'ILLEGAL_POWER';
    public const string ILLEGAL_CARD = 'ILLEGAL_CARD';

    public function __construct(public readonly string $ruleCode, string $message)
    {
        parent::__construct($message);
    }
}
