<?php

declare(strict_types=1);

namespace Malzimail\Status;

enum GoogleState
{
    case Ok;

    /** Everything works, but Google gives no more accounts at the moment. */
    case LimitReached;

    case NotSetUp;

    /** A key is saved but cannot be decrypted: storage/config.php does not belong to this database. */
    case KeyUnreadable;

    /** Accounts would get another domain than the mail addresses, so none are created. */
    case DomainMismatch;

    /** The last request failed; details in the problem. */
    case Failing;

    /** Google answers, but accounts that should be gone still exist. */
    case Overdue;
}
