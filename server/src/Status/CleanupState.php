<?php

declare(strict_types=1);

namespace Malzimail\Status;

enum CleanupState
{
    case Ok;

    /** Has never run, for example right after the setup. */
    case Never;

    /** Has not run for more than a day: nobody visits the pages and the cron job is missing. */
    case Late;

    /** A run was ended in the middle, for example by the time limit of the web host. */
    case Aborted;

    /** The last run could not finish every step. */
    case Failing;
}
