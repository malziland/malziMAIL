<?php

declare(strict_types=1);

namespace Malzimail\Setup;

use Malzimail\Admin\AdminSession;
use Malzimail\App\Services;
use Malzimail\Configuration\GoogleForm;
use Malzimail\Configuration\InvalidInput;
use Malzimail\Configuration\MailboxForm;
use Malzimail\Http\Request;

/** Checks and saves steps 2 to 4. Every problem is thrown as InvalidInput. */
final readonly class SetupSteps
{
    public function __construct(private Services $services)
    {
    }

    /** @return int first step that is not done yet */
    public function current(): int
    {
        return match (true) {
            !$this->services->mailbox->isComplete() => 2,
            !(new AdminSession($this->services))->hasPassword() => 3,
            default => 4,
        };
    }

    public function save(int $step, Request $request): void
    {
        match ($step) {
            2 => (new MailboxForm($this->services))->save($request),
            3 => $this->savePassword($request),
            4 => $this->finish($request),
            default => throw new InvalidInput('Diesen Schritt gibt es nicht.'),
        };
    }

    private function savePassword(Request $request): void
    {
        $session = new AdminSession($this->services);
        $problem = $session->change($request->password('password'), $request->password('password2'));
        if ($problem !== null) {
            throw new InvalidInput($problem);
        }
    }

    /** @return array<string, string> earlier entries, for going back a step */
    public function saved(): array
    {
        return [
            ...(new MailboxForm($this->services))->saved(),
            ...(new GoogleForm($this->services))->saved(),
        ];
    }

    private function finish(Request $request): void
    {
        (new GoogleForm($this->services))->save($request);
        $this->services->settings->set('setup_completed', '1');
    }
}
