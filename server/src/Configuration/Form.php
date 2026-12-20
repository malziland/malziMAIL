<?php

declare(strict_types=1);

namespace Malzimail\Configuration;

use Malzimail\Http\Request;

/** One group of settings. The setup and the admin area use the same forms. */
interface Form
{
    /** Checks first and saves only valid entries; throws InvalidInput otherwise. */
    public function save(Request $request): void;

    /** @return array<string, string> field name => saved value, never a password or key */
    public function saved(): array;
}
