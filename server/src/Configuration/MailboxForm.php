<?php

declare(strict_types=1);

namespace Malzimail\Configuration;

use Malzimail\App\Services;
use Malzimail\Http\Request;
use Malzimail\Mail\ImapFailure;
use Malzimail\Status\ProblemLog;

/** Access to the catch-all mailbox. */
final readonly class MailboxForm implements Form
{
    public function __construct(private Services $services)
    {
    }

    public function save(Request $request): void
    {
        $domain = strtolower(ltrim($request->form('domain'), '@'));
        $host = strtolower($request->form('imap'));
        $user = $request->form('user');
        if (!self::isHostName($domain)) {
            throw new InvalidInput('Die E-Mail-Domain stimmt so nicht. Trage nur den Teil nach dem @ ein, '
                . 'zum Beispiel deine-domain.at.');
        }
        if (!self::isHostName($host)) {
            throw new InvalidInput('Der Posteingangs-Server stimmt so nicht. '
                . 'Er sieht zum Beispiel so aus: imap.ionos.de.');
        }
        $typed = $request->password('password');
        $password = $typed !== '' ? $typed : $this->services->mailbox->savedPassword($host, $user);
        if ($user === '' || $password === '') {
            throw new InvalidInput('Bitte Benutzername und Passwort des Postfachs eintragen. '
                . 'Das Passwort ist auch nötig, wenn sich Server oder Benutzername ändern.');
        }
        (new RunningWorkshop($this->services))->refuseChange($this->services->mailbox->domain(), $domain);
        $this->connect($domain, $host, $user, $password);
        $this->services->settings->set('mail_sync_failed', '0');
        $this->services->problems->forget(ProblemLog::MAIL);
    }

    public function saved(): array
    {
        $settings = $this->services->settings;

        return [
            'domain' => $settings->get('mail_domain'),
            'imap' => $settings->get('mail_host'),
            'user' => $settings->get('mail_user'),
        ];
    }

    private function connect(
        string $domain,
        string $host,
        string $user,
        #[\SensitiveParameter] string $password,
    ): void {
        try {
            $this->services->mailbox->testAndSave($domain, $host, $user, $password);
        } catch (ImapFailure $failure) {
            throw new InvalidInput(str_contains($failure->getMessage(), 'rejected')
                ? 'Der Mail-Server hat die Anmeldung abgelehnt. Prüfe Benutzername und Passwort des Postfachs.'
                : 'Der Posteingangs-Server ist nicht erreichbar. Vergleiche den Server-Namen mit der Hilfe '
                    . 'deines Hosters.');
        }
    }

    private static function isHostName(string $name): bool
    {
        return str_contains($name, '.')
            && filter_var($name, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }
}
