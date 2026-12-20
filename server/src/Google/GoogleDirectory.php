<?php

declare(strict_types=1);

namespace Malzimail\Google;

use Malzimail\Http\HttpFailure;

/** Admin SDK client: creates and deletes managed accounts via domain-wide delegation. */
final readonly class GoogleDirectory
{
    public const string CREATE = 'create';
    public const string FIND = 'find';
    public const string DELETE = 'delete';

    private const string USERS_URL = 'https://admin.googleapis.com/admin/directory/v1/users';
    private const string GIVEN_NAME = 'Workshop';

    public function __construct(private GoogleConfig $config, private GoogleApi $api)
    {
    }

    public function domain(): string
    {
        return $this->config->domain;
    }

    /** Finds out early whether Google can be used at all. */
    public function signIn(): void
    {
        $this->api->signIn();
    }

    /** @param string $login full e-mail address; the part before the @ is also the name of the account */
    public function createUser(string $login, #[\SensitiveParameter] string $password): void
    {
        $this->api->signIn();
        $body = json_encode([
            'primaryEmail' => $login,
            'name' => ['givenName' => self::GIVEN_NAME, 'familyName' => self::nameOf($login)],
            'password' => $password,
            'changePasswordAtNextLogin' => false,
        ], JSON_THROW_ON_ERROR);
        try {
            $result = $this->api->send('POST', self::USERS_URL, $body, repeatsBusy: true);
        } catch (HttpFailure) {
            throw new GoogleFailure(self::CREATE);
        }
        if (!$result->isSuccess()) {
            throw new GoogleFailure(self::CREATE, $result->status, $result->body, $this->api->isRepeated);
        }
    }

    /**
     * Was this account made by us at about this time? Protects accounts of real people that happen
     * to have the same name.
     *
     * @return bool|null null when there is no such account
     */
    public function isOwnAccount(string $login, int $notBeforeMs): ?bool
    {
        try {
            $result = $this->api->send('GET', self::userUrl($login));
        } catch (HttpFailure) {
            throw new GoogleFailure(self::FIND);
        }
        if ($result->status === 404) {
            return null;
        }
        if (!$result->isSuccess()) {
            throw new GoogleFailure(self::FIND, $result->status, $result->body);
        }
        $user = $result->json();
        $created = self::milliseconds($user['creationTime'] ?? null);
        $name = is_array($user['name'] ?? null) ? $user['name'] : [];

        return $created >= $notBeforeMs
            && ($name['givenName'] ?? null) === self::GIVEN_NAME
            && ($name['familyName'] ?? null) === self::nameOf($login);
    }

    /** @return bool false when there was no such account */
    public function deleteUser(string $login): bool
    {
        try {
            $result = $this->api->send('DELETE', self::userUrl($login));
        } catch (HttpFailure) {
            throw new GoogleFailure(self::DELETE);
        }
        if (!$result->isSuccess() && $result->status !== 404) {
            throw new GoogleFailure(self::DELETE, $result->status, $result->body);
        }

        return $result->isSuccess();
    }

    /** Read-only check of key, delegation, admin account and domain. Asks for no data about any person. */
    public function testConnection(): ConnectionTest
    {
        try {
            $url = self::USERS_URL . '?maxResults=1&fields=kind&domain=' . rawurlencode($this->config->domain);
            $result = $this->api->send('GET', $url);
        } catch (GoogleFailure | HttpFailure $failure) {
            return new ConnectionTest(false, 'token', detail: $failure->getMessage());
        }

        return $result->isSuccess()
            ? new ConnectionTest(true)
            : new ConnectionTest(false, 'list', $result->status, $result->body);
    }

    /** Google's own examples show both a date with time and milliseconds as a number. */
    private static function milliseconds(mixed $time): int
    {
        return match (true) {
            !is_string($time) => 0,
            ctype_digit($time) => (int) $time,
            default => (int) strtotime($time) * 1000,
        };
    }

    private static function userUrl(string $login): string
    {
        return self::USERS_URL . '/' . rawurlencode($login);
    }

    private static function nameOf(string $login): string
    {
        return explode('@', $login)[0];
    }
}
