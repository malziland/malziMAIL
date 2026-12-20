<?php

declare(strict_types=1);

namespace Malzimail\Google;

enum RemovalOutcome
{
    case Deleted;

    /** There was never an account of ours with this name. */
    case NotOurs;

    /** Google may still be creating the account; look again later. */
    case Unclear;
}
