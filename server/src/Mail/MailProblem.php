<?php

declare(strict_types=1);

namespace Malzimail\Mail;

use Malzimail\Security\Unreadable;

/** Why mails could not be collected. */
enum MailProblem: string
{
    case Server = 'server';
    case Login = 'login';
    case Database = 'database';
    case Password = 'password_unreadable';
    case Internal = 'internal';

    /** The program was ended in the middle, so it could not store a reason. */
    case Aborted = 'aborted';

    public static function of(\Throwable $error): self
    {
        return match (true) {
            $error instanceof ImapFailure => str_contains($error->getMessage(), 'rejected LOGIN')
                ? self::Login
                : self::Server,
            $error instanceof \PDOException => self::Database,
            $error instanceof Unreadable => self::Password,
            default => self::Internal,
        };
    }
}
