<?php

namespace App\Enums;

/**
 * Types of actions a secretary can submit for manager approval.
 * Only user registration exists today; later modules add their own cases.
 */
enum ApprovalType: string
{
    case UserRegistration = 'user_registration';

    public function label(): string
    {
        return match ($this) {
            self::UserRegistration => 'User Registration',
        };
    }
}
