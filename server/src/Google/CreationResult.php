<?php

declare(strict_types=1);

namespace Malzimail\Google;

enum CreationResult
{
    case Created;
    case NameTaken;
    case LimitReached;
    case Failed;

    /** The workshop was stopped in the meantime. */
    case AddressEnded;
}
