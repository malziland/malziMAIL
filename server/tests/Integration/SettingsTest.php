<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Http\HttpResult;
use Malzimail\Tests\FakeHttp;
use Malzimail\Tests\WebTestCase;

final class SettingsTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
    }

    public function testOnlyTheAdminCanSeeOrChangeAnything(): void
    {
        $this->cookies = [];
        foreach (['mailbox', 'google', 'password'] as $page) {
            self::assertStringContainsString('Anmelden', $this->call("/admin/$page")->body);
            self::assertSame(401, $this->call("/admin/$page", [...self::mailbox(), 'user' => 'fremd@x.test'])->status);
        }
        self::assertSame('*@x.test', $this->saved('mail_user'));
    }

    public function testEveryFieldSaysWhetherItIsRequired(): void
    {
        foreach (['mailbox' => 4, 'google' => 3, 'password' => 3] as $page => $count) {
            $body = $this->call("/admin/$page")->body;
            self::assertSame($count, substr_count($body, '>Pflicht<') + substr_count($body, '>freiwillig<'), $page);
        }
    }

    public function testEveryPageLeadsBackToTheOverview(): void
    {
        $logo = '<a class="brand" href="/admin">';
        self::assertStringContainsString($logo, $this->call('/admin')->body);
        foreach (['mailbox', 'google', 'password'] as $page) {
            $body = $this->call("/admin/$page")->body;
            self::assertStringContainsString($logo, $body, $page);
            self::assertMatchesRegularExpression('~<a class="back-link" href="/admin">.*Zurück~', $body, $page);
        }
        self::assertStringContainsString('<a class="brand" href="/">', $this->call('/impressum')->body);
        $this->cookies = [];
        self::assertStringContainsString('<a class="brand" href="/">', $this->call('/admin')->body);
    }

    public function testMailboxIsCheckedBeforeSaving(): void
    {
        $page = $this->call('/admin/mailbox')->body;
        self::assertStringContainsString('value="imap.x.test"', $page);
        self::assertStringNotContainsString('se&quot;cret', $page);
        $before = $this->saved('mail_password_enc');
        $wrong = $this->call('/admin/mailbox', [...self::mailbox(), 'user' => 'neu@x.test', 'password' => 'falsch']);
        self::assertSame(400, $wrong->status);
        self::assertStringContainsString('Anmeldung abgelehnt', $wrong->body);
        self::assertStringContainsString('value="neu@x.test"', $wrong->body);
        self::assertStringNotContainsString('falsch', $wrong->body);
        $empty = $this->call('/admin/mailbox', [...self::mailbox(), 'imap' => 'imap.evil.test', 'password' => '']);
        self::assertSame(400, $empty->status);
        $otherUser = $this->call('/admin/mailbox', [...self::mailbox(), 'user' => 'neu@x.test', 'password' => '']);
        self::assertSame(400, $otherUser->status);
        self::assertSame([$before, '*@x.test'], [$this->saved('mail_password_enc'), $this->saved('mail_user')]);
        $kept = $this->call('/admin/mailbox', [...self::mailbox(), 'domain' => 'neu.test', 'password' => '']);
        self::assertSame(303, $kept->status);
        self::assertSame('neu.test', $this->saved('mail_domain'));
        $this->services()->settings->set('mail_sync_failed', '1');
        self::assertStringContainsString('Beim Mail-Empfang gibt es ein Problem', $this->call('/admin')->body);
        self::assertSame(303, $this->call('/admin/mailbox', self::mailbox())->status);
        self::assertStringContainsString('hier ist nichts zu tun', $this->call('/admin')->body);
    }

    public function testDomainsStayWhileAWorkshopIsRunning(): void
    {
        $this->startWorkshop();
        $mailbox = $this->call('/admin/mailbox', [...self::mailbox(), 'domain' => 'neu.test']);
        self::assertStringContainsString('Gerade läuft ein Workshop', $mailbox->body);
        $google = $this->call('/admin/google', ['subject' => 'admin@x.test', 'google_domain' => 'neu.test']);
        self::assertStringContainsString('Gerade läuft ein Workshop', $google->body);
        self::assertSame(['x.test', 'x.test'], [$this->saved('mail_domain'), $this->saved('google_account_domain')]);
        self::assertSame(303, $this->call('/admin/mailbox', self::mailbox())->status);
        $this->call('/admin', ['action' => 'stop']);
        self::assertSame(303, $this->call('/admin/mailbox', [...self::mailbox(), 'domain' => 'neu.test'])->status);
    }

    public function testGoogleIsCheckedBeforeSaving(): void
    {
        $form = ['subject' => 'neu"@x.test', 'google_domain' => 'x.test', 'sa_key' => ''];
        $key = fn (): string => $this->services()->googleCipher->decrypt($this->saved('google_sa_key_enc'));
        $before = $key();
        $bad = $this->call('/admin/google', [...$form, 'sa_key' => 'kaputt']);
        self::assertStringContainsString('keine gültige Schlüsseldatei', $bad->body);
        $this->http = new FakeHttp(['GET' => [new HttpResult(403, 'verboten')]]);
        $refused = $this->call('/admin/google', [...$form, 'sa_key' => self::serviceAccountKey()]);
        self::assertSame(400, $refused->status);
        self::assertStringContainsString('Admin SDK API', $refused->body);
        self::assertStringContainsString('neu&quot;@x.test', $refused->body);
        self::assertStringNotContainsString('BEGIN PRIVATE KEY', $refused->body);
        self::assertSame([$before, 'admin@x.test'], [$key(), $this->saved('google_admin_subject')]);
        $this->http = new FakeHttp();
        self::assertSame(303, $this->call('/admin/google', $form)->status);
        self::assertSame([$before, 'neu"@x.test'], [$key(), $this->saved('google_admin_subject')]);
        $new = self::serviceAccountKey();
        self::assertSame(303, $this->call('/admin/google', [...$form, 'sa_key' => $new])->status);
        self::assertSame($new, $key());
    }

    public function testMessagesComeFromTheProgramOnly(): void
    {
        $foreign = $this->call('/admin?flash=' . rawurlencode('Ruf 0900 an'))->body;
        self::assertStringNotContainsString('0900', $foreign);
        self::assertStringNotContainsString('alert-accent', $foreign);
        $new = ['current' => self::PASSWORD, 'password' => self::PASSWORD, 'password2' => self::PASSWORD];
        $google = ['subject' => 'admin@x.test', 'google_domain' => 'x.test', 'sa_key' => ''];
        foreach (
            [
                ['/admin/mailbox', self::mailbox(), 'Postfach gespeichert.'],
                ['/admin/google', $google, 'Google-Zugang gespeichert.'],
                ['/admin/password', $new, 'Passwort geändert.'],
                ['/admin', ['action' => 'quatsch'], 'Unbekannte Aktion.'],
            ] as [$path, $form, $text]
        ) {
            $page = $this->call($this->call($path, $form)->headers['location'])->body;
            self::assertStringContainsString('<p class="alert-accent__text">' . $text . '</p>', $page);
        }
    }

    public function testAnIncompleteStopIsExplainedOnce(): void
    {
        $this->startWorkshop();
        $this->call('/admin', ['action' => 'stop']);
        self::assertStringNotContainsString('alert-accent', $this->call('/admin?flash=stop')->body);
        $link = ['HTTP_X_TRAINER_TOKEN' => $this->startWorkshop()];
        $this->call('/api/address', ['x' => '1'], $link);
        $this->http = new FakeHttp([], 500);
        $this->quietly(fn () => $this->call('/admin', ['action' => 'stop']));
        $page = $this->call('/admin?flash=stop')->body;
        self::assertStringContainsString('1 Google-Konto konnte noch nicht gelöscht werden', $page);
        self::assertStringNotContainsString('alert-accent', $this->call('/admin?flash=stop')->body);
    }

    public function testBrokenCharactersAreAnOrdinaryMistake(): void
    {
        $google = $this->call('/admin/google', ['subject' => "admin\xFC@x.test", 'google_domain' => 'x.test']);
        $mailbox = $this->call('/admin/mailbox', [...self::mailbox(), 'user' => "\xFC@x.test"]);
        self::assertNotContains(500, [$google->status, $mailbox->status]);
        self::assertSame('admin@x.test', $this->saved('google_admin_subject'));
    }

    private function saved(string $name): string
    {
        return $this->services()->settings->get($name);
    }
}
