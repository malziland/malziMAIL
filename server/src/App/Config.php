<?php

declare(strict_types=1);

namespace Malzimail\App;

/** Instance configuration in storage/config.php: database access and the master key. */
final readonly class Config
{
    /** @param array{host: string, name: string, user: string, password: string} $database */
    public function __construct(
        #[\SensitiveParameter] public array $database,
        #[\SensitiveParameter] public string $key,
        public bool $forceHttps = true,
    ) {
    }

    public static function load(string $file): ?self
    {
        if (!is_file($file)) {
            return null;
        }
        $data = require $file;
        $database = is_array($data) ? ($data['database'] ?? null) : null;
        if (!is_array($data) || !is_array($database) || !is_string($data['key'] ?? null)) {
            throw new \RuntimeException('storage/config.php is damaged.');
        }
        $access = [];
        foreach (['host', 'name', 'user', 'password'] as $field) {
            $access[$field] = is_string($database[$field] ?? null) ? $database[$field] : '';
        }

        return new self($access, $data['key'], ($data['force_https'] ?? true) !== false);
    }

    /**
     * Never replaces an existing file: of two setups at the same moment only one can win.
     *
     * @return bool false when there already is a configuration
     */
    public function create(string $file): bool
    {
        $data = ['database' => $this->database, 'key' => $this->key, 'force_https' => $this->forceHttps];
        $code = "<?php\n\n// Created by the setup. Keep this file secret and include it in your backup.\nreturn "
            . var_export($data, true) . ";\n";
        $handle = @fopen($file, 'x');
        if ($handle === false) {
            clearstatcache();
            return is_file($file) ? false : throw new \RuntimeException('storage/config.php could not be written.');
        }
        $written = fwrite($handle, $code);
        if (!fclose($handle) || $written !== strlen($code) || !chmod($file, 0600)) {
            unlink($file);
            throw new \RuntimeException('storage/config.php could not be written.');
        }
        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($file, true);
        }

        return true;
    }
}
