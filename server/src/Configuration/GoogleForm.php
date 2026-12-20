<?php

declare(strict_types=1);

namespace Malzimail\Configuration;

use Malzimail\App\Services;
use Malzimail\Google\ConnectionTest;
use Malzimail\Google\GoogleConfig;
use Malzimail\Google\GoogleDirectoryFactory;
use Malzimail\Http\Request;
use Malzimail\Status\ProblemLog;

/** Access to the Google accounts. The key is encrypted at rest and never shown again. */
final readonly class GoogleForm implements Form
{
    public function __construct(private Services $services)
    {
    }

    /** An empty key keeps the saved one. */
    public function save(Request $request): void
    {
        $settings = $this->services->settings;
        $subject = $request->form('subject');
        $domain = strtolower(ltrim($request->form('google_domain'), '@'));
        $newKey = $request->form('sa_key');
        $key = $newKey !== '' ? $newKey : $this->savedKey();
        if ($subject === '' || $domain === '' || $key === '') {
            throw new InvalidInput('Bitte Admin-Konto, Konto-Domain und Schlüsseldatei angeben.');
        }
        $config = GoogleConfig::create($key, $subject, $domain);
        if ($config === null) {
            throw new InvalidInput('Das ist keine gültige Schlüsseldatei. Öffne die heruntergeladene Datei '
                . 'und kopiere den ganzen Inhalt, von der ersten bis zur letzten geschweiften Klammer.');
        }
        $this->checkDomain($settings->get('google_account_domain'), $domain);
        $test = $this->test($config);
        // During the setup the entries stay, so the key has to be chosen only once.
        if ($test->ok || $settings->get('setup_completed') !== '1') {
            $settings->set('google_admin_subject', $subject);
            $settings->set('google_account_domain', $domain);
            $settings->set('google_sa_key_enc', $this->services->googleCipher->encrypt($key));
        }
        if (!$test->ok) {
            throw new InvalidInput($test->summary() . ' ' . self::advice($test->step));
        }
        $this->services->problems->forget(ProblemLog::GOOGLE_CREATE);
        $this->services->problems->forget(ProblemLog::GOOGLE_REMOVE);
        $this->services->problems->forget(ProblemLog::GOOGLE_ACCESS);
    }

    /** @return string empty when there is none or it can no longer be read */
    private function savedKey(): string
    {
        return $this->services->google->isKeyReadable()
            ? $this->services->googleCipher->decrypt($this->services->settings->get('google_sa_key_enc'))
            : '';
    }

    /** Login and mail address of a participant are the same, so there is only one domain. */
    private function checkDomain(string $saved, string $new): void
    {
        (new RunningWorkshop($this->services))->refuseChange($saved, $new);
        $hasAccounts = $this->services->addresses->countGoogle() > 0;
        if ($hasAccounts && $saved !== $new) {
            throw new InvalidInput('In deinem bisherigen Google-Bereich gibt es noch Wegwerf-Konten. Sie werden '
                . 'automatisch gelöscht. Danach kannst du die Konto-Domain ändern.');
        }
        // With accounts left in another domain a new key has to be possible, or nobody could delete them.
        if (!$hasAccounts && $new !== $this->services->mailbox->domain()) {
            throw new InvalidInput('Die Konto-Domain muss dieselbe sein wie bei den Mails: '
                . $this->services->mailbox->domain() . '.');
        }
    }

    public function saved(): array
    {
        return [
            'subject' => $this->services->settings->get('google_admin_subject'),
            'google_domain' => $this->services->settings->get('google_account_domain'),
        ];
    }

    private function test(GoogleConfig $config): ConnectionTest
    {
        $factory = new GoogleDirectoryFactory($this->services->outside->http, $this->services->clock);

        return $factory->create($config)->testConnection();
    }

    private static function advice(string $step): string
    {
        return $step === 'token'
            ? 'Google lehnt die Anmeldung ab. Prüfe das Admin-Konto und ob das Dienstkonto '
                . 'in der Admin-Konsole freigegeben ist (domainweite Delegierung). '
                . 'Eine neue Freigabe wirkt meist nach einigen Minuten, manchmal erst nach 24 Stunden.'
            : 'Die Anmeldung klappt, aber Google gibt die Konten nicht frei. Prüfe die Konto-Domain und ob die '
                . 'Admin SDK API im selben Projekt aktiviert ist.';
    }
}
