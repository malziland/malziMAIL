<?php

declare(strict_types=1);

namespace Malzimail\Address;

use Malzimail\Security\RandomText;

/** Creates mailbox names and the participant link token. */
final class NameGenerator
{
    /** Google needs 8 password characters: every word has 4 or more, plus 4 digits. */
    public const array LOGIN_WORDS = [
        'fuchs', 'adler', 'biber', 'igel', 'lemur', 'tiger', 'panda', 'otter',
        'dachs', 'luchs', 'falke', 'rabe', 'wolf', 'baer', 'hase', 'eule',
        'specht', 'kranich', 'molch', 'robbe', 'delfin', 'krebs', 'taube', 'gans',
    ];

    /** Deliberately disjoint from LOGIN_WORDS, so link and address never look alike. */
    public const array LINK_WORDS = [
        'hirsch', 'marder', 'reh', 'gams', 'biene', 'hummel', 'libelle', 'schnecke',
        'frosch', 'storch', 'reiher', 'schwan', 'ente', 'pinguin', 'fink', 'meise',
        'star', 'schwalbe', 'lerche', 'wiesel', 'seehund', 'orca', 'hummer', 'kauz',
    ];

    public function friendlyLogin(): string
    {
        return self::LOGIN_WORDS[random_int(0, count(self::LOGIN_WORDS) - 1)] . random_int(1000, 9999);
    }

    public function plainMailbox(): string
    {
        return 'ws-' . RandomText::generate(8);
    }

    public function linkToken(): string
    {
        $word = self::LINK_WORDS[random_int(0, count(self::LINK_WORDS) - 1)];

        return $word . random_int(1000, 9999) . '-' . RandomText::generate(3);
    }
}
