<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Événement d'exemple : un message de contact vient d'être enregistré.
 * Il ne porte que l'identifiant : un écouteur qui veut plus le relit.
 */
final class ContactCreated
{
    public function __construct(public readonly string $id)
    {
    }
}
