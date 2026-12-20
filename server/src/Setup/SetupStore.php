<?php

declare(strict_types=1);

namespace Malzimail\Setup;

use Malzimail\App\Config;
use Malzimail\App\Outside;
use Malzimail\App\Services;
use Malzimail\Configuration\InvalidInput;
use Malzimail\Database\Database;
use Malzimail\Database\Migrator;
use PDOException;

/** File system and database part of the setup. */
final readonly class SetupStore
{
    private const int WINDOW_SECONDS = 3600;
    private const array EXTENSIONS = ['curl', 'iconv', 'mbstring', 'openssl', 'pdo_mysql'];

    public function __construct(private string $root, private string $storage, private Outside $outside)
    {
    }

    public function configFile(): string
    {
        return $this->storage . '/config.php';
    }

    /**
     * A fresh upload can be set up for one hour, so that no stranger finds an
     * open setup later. The change time cannot be carried over by an upload program.
     */
    public function isWindowOpen(): bool
    {
        clearstatcache();
        $uploaded = filectime($this->root . '/public/index.php');

        return $uploaded !== false && intdiv($this->outside->clock->nowMs(), 1000) - $uploaded <= self::WINDOW_SECONDS;
    }

    /** @return array<string, string> checked item => what to do, '' when it is fine */
    public function webspaceProblems(): array
    {
        $missing = array_filter(self::EXTENSIONS, fn (string $name): bool => !extension_loaded($name));
        $canWrite = is_dir($this->storage) && is_writable($this->storage);

        return [
            'PHP-Version' => '',
            'Benötigte Funktionen' => $missing === [] && defined('PASSWORD_ARGON2ID') ? '' : 'Es fehlt: '
                . implode(', ', [...$missing, ...defined('PASSWORD_ARGON2ID') ? [] : ['Argon2id']])
                . '. Wähle bei deinem Hoster eine neuere PHP-Version oder frage dort nach diesen Erweiterungen.',
            'Schreibrechte' => $canWrite ? '' : 'Der Ordner „storage“ darf nicht beschrieben werden. Gib ihm im '
                . 'Upload-Programm die Rechte 750 oder 755 und lade diese Seite neu.',
        ];
    }

    /** @param array{host: string, name: string, user: string, password: string} $access */
    public function install(#[\SensitiveParameter] array $access): Services
    {
        try {
            $database = Database::connect($access['host'], $access['name'], $access['user'], $access['password']);
        } catch (PDOException $error) {
            throw new InvalidInput(self::explain($error));
        }
        (new Migrator($database, $this->root . '/migrations'))->migrate();
        if ($database->number("SELECT COUNT(*) FROM settings WHERE name = 'setup_completed' AND value = '1'") > 0) {
            throw new InvalidInput('In dieser Datenbank liegt schon ein fertig eingerichtetes malziMAIL. '
                . 'Lege eine neue, leere Datenbank an und trage deren Angaben ein.');
        }
        // The checks above can take long enough for the hour to end or for somebody else to finish first.
        if (!$this->isWindowOpen()) {
            throw new InvalidInput('Die Dateien wurden vor mehr als einer Stunde hochgeladen. Aus Sicherheitsgründen '
                . 'lässt sich die Einrichtung danach nicht mehr starten.');
        }
        $config = new Config($access, bin2hex(random_bytes(32)));
        if (!$config->create($this->configFile())) {
            return $this->joinRunningSetup($access, $database);
        }
        // Leftovers of an aborted setup are encrypted with a key that no longer exists.
        $database->execute('DELETE FROM settings');

        return new Services($config, $database, $this->outside);
    }

    /**
     * A double click sends step 1 twice. Whoever knows the database password as well is the same person.
     *
     * @param array{host: string, name: string, user: string, password: string} $access
     */
    private function joinRunningSetup(#[\SensitiveParameter] array $access, Database $database): Services
    {
        $config = Config::load($this->configFile());
        if ($config === null || $config->database !== $access) {
            throw new InvalidInput('Die Einrichtung wurde in einem anderen Browser begonnen und kann aus '
                . 'Sicherheitsgründen nur dort fortgesetzt werden.');
        }

        return new Services($config, $database, $this->outside);
    }

    private static function explain(PDOException $error): string
    {
        $driverCode = $error->errorInfo[1] ?? $error->getCode();
        $code = is_numeric($driverCode) ? (int) $driverCode : 0;

        return match ($code) {
            1045 => 'Benutzername oder Passwort der Datenbank stimmen nicht.',
            1044, 1049 => 'Die Datenbank mit diesem Namen wurde nicht gefunden. Vergleiche den Datenbank-Namen '
                . 'mit der Anzeige bei deinem Hoster.',
            2002, 2005, 2006 => 'Der Datenbank-Server ist nicht erreichbar. Vergleiche den Server-Namen. Eine ganz '
                . 'neue Datenbank braucht manchmal ein paar Minuten, bis sie bereit ist.',
            default => 'Die Verbindung zur Datenbank hat nicht geklappt (Fehler ' . $code . ').',
        };
    }
}
