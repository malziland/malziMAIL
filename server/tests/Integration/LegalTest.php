<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Legal\Operator;
use Malzimail\Tests\WebTestCase;

final class LegalTest extends WebTestCase
{
    private const array PAGES = ['/impressum', '/datenschutz', '/nutzungsbedingungen'];
    private const string TEMPLATE = __DIR__ . '/../../storage/legal/angaben-vorlage.txt';

    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
    }

    public function testDeliveredWithoutOperatorData(): void
    {
        $this->legalFile('angaben.txt', (string) file_get_contents(self::TEMPLATE));
        $imprint = $this->main('/impressum');
        self::assertStringContainsString('[Vor- und Nachname]', $imprint);
        self::assertStringContainsString('[Straße und Hausnummer], [PLZ] [Ort], Österreich', $imprint);
        self::assertStringNotContainsString('UID', $imprint);
        self::assertStringContainsString('[Webhoster]', $this->main('/datenschutz'));
        self::assertStringContainsString('[Kontakt-E-Mail]', $this->main('/nutzungsbedingungen'));
        self::assertStringContainsString('Stand: [Stand]', $this->main('/datenschutz'));
        self::assertStringContainsString('Stand: [Stand]', $this->main('/nutzungsbedingungen'));
        foreach (self::PAGES as $page) {
            self::assertStringNotContainsStringIgnoringCase('malziland', $this->main($page), $page);
        }
    }

    public function testTheTemplateAloneLeavesEveryGapVisible(): void
    {
        $this->legalFile('angaben.txt', '');
        foreach (self::PAGES as $page) {
            self::assertStringContainsString('[Vor- und Nachname]', $this->main($page), $page);
        }
        // The delivered folder holds the template under another name, so there are no entries yet.
        $missing = Operator::fromFile(dirname(self::TEMPLATE) . '/does-not-exist.txt');
        self::assertSame('[Name des Dienstes]', $missing->required('Name des Dienstes'));
        self::assertSame('', $missing->furtherLines());
        self::assertNotSame('angaben.txt', basename(self::TEMPLATE));
    }

    public function testEveryLabelOfTheDeliveredFileIsUnderstood(): void
    {
        $file = (string) file_get_contents(self::TEMPLATE);
        $filled = preg_replace('/^([^#\n][^:\n]*):.*$/m', '$1: Wert-$1', $file);
        $this->legalFile('angaben.txt', (string) $filled);
        $all = implode('', array_map($this->main(...), self::PAGES));
        preg_match_all('/^([^#\n][^:\n]*):/m', $file, $labels);
        self::assertCount(16, $labels[1]);
        foreach ($labels[1] as $label) {
            self::assertStringContainsString("Wert-$label", $all);
        }
    }

    public function testPrivatePersonAndCompanyWithAnotherRole(): void
    {
        $this->legalFile('angaben.txt', self::OPERATOR . "\nFunktion: Geschäftsführerin");
        self::assertStringContainsString('Geschäftsführerin: Maria Muster', $this->main('/impressum'));
        $this->legalFile('angaben.txt', str_replace('Firma: Muster GmbH', 'Firma:', self::OPERATOR));
        foreach (self::PAGES as $page) {
            self::assertStringContainsString('Maria Muster', $this->main($page), $page);
            self::assertStringNotContainsString('Inhaber', $this->main($page), $page);
            self::assertStringNotContainsString('malziMAIL', $this->main($page), $page);
        }
    }

    public function testFileFromAnOldWindowsEditor(): void
    {
        $windows = mb_convert_encoding(str_replace("\n", "\r\n", self::OPERATOR), 'Windows-1252', 'UTF-8');
        $this->legalFile('angaben.txt', $windows);
        self::assertStringContainsString('Weg 1, 4020 Linz, Österreich', $this->main('/impressum'));
        $this->legalFile('angaben.txt', "\u{FEFF}Vor- und Nachname: Jörg Süß\r\n");
        self::assertStringContainsString('Jörg Süß', $this->main('/impressum'));
    }

    public function testGoogleRulesAppearOnlyWithGoogleAccounts(): void
    {
        self::assertStringContainsString('<strong>Gemini:</strong> ab 18 Jahren', $this->main('/nutzungsbedingungen'));
        self::assertStringContainsString('von Menschen prüfen lassen', $this->main('/datenschutz'));
        self::assertStringContainsString('fuchs2407@x.test', $this->main('/datenschutz'));
        $this->services()->settings->delete('google_sa_key_enc');
        foreach (['/datenschutz', '/nutzungsbedingungen'] as $page) {
            self::assertStringNotContainsString('Gemini', $this->main($page), $page);
        }
        self::assertStringContainsString('unter 14 Jahren dürfen', $this->main('/nutzungsbedingungen'));
        self::assertStringContainsString('ws-abc12345@x.test', $this->main('/datenschutz'));
    }

    public function testPrivacyTextNamesRightsStorageAndServerLog(): void
    {
        $this->legalFile('angaben.txt', self::OPERATOR . "\nStand: 1. Mai 2027");
        $page = $this->main('/datenschutz');
        self::assertStringContainsString('Stand: 1. Mai 2027', $page);
        foreach ([15, 16, 17, 18, 20, 21, 77] as $article) {
            self::assertStringContainsString("Art. $article DSGVO", $page);
        }
        foreach (['mzm_t', 'mzm_admin', 'mzm_known', 'mzm_setup', 'localStorage', 'Server-Protokoll'] as $name) {
            self::assertStringContainsString($name, $page);
        }
        self::assertStringContainsString('bis zu 20 Tage</a> auf. Danach ist es endgültig gelöscht.', $page);
        foreach (['/datenschutz', '/nutzungsbedingungen'] as $path) {
            self::assertStringContainsString('kann sich damit bei Google anmelden', $this->main($path), $path);
        }
        $this->services()->settings->delete('google_sa_key_enc');
        self::assertStringNotContainsString('Google-Konto', $this->main('/datenschutz'));
        self::assertStringNotContainsString('Google-Konto', $this->main('/nutzungsbedingungen'));
    }

    public function testOwnTextReplacesTheTemplate(): void
    {
        $own = '<h1>Datenschutz</h1><section><h2>Mein Text</h2><p><?= $e($c[\'owner\']) ?></p></section>';
        $this->legalFile('datenschutz.php', $own);
        $page = $this->main('/datenschutz');
        self::assertStringContainsString('<p>Maria Muster</p>', $page);
        self::assertStringNotContainsString('Was passiert konkret?', $page);
        self::assertStringContainsString('Geltungsbereich', $this->main('/nutzungsbedingungen'));
    }

    public function testTheStartPageShowsTheOwnDomain(): void
    {
        $this->cookies = [];
        self::assertStringContainsString('fuchs2407@x.test', $this->call('/')->body);
    }

    private function main(string $path): string
    {
        return explode('</main>', explode('<main', $this->call($path)->body)[1])[0];
    }
}
