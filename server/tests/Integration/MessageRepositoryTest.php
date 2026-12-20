<?php

declare(strict_types=1);

namespace Malzimail\Tests\Integration;

use Malzimail\Mail\Body;
use Malzimail\Mail\Message;
use Malzimail\Mail\MessageRepository;
use Malzimail\Mail\StoredMeta;
use Malzimail\Security\Cipher;
use Malzimail\Tests\DatabaseTestCase;

final class MessageRepositoryTest extends DatabaseTestCase
{
    public function testTheProbeLeavesNothingBehind(): void
    {
        $messages = new MessageRepository($this->database, new Cipher(str_repeat('k', 32), 'mail'));
        self::assertTrue($messages->canStore());
        self::assertSame(0, $this->database->number('SELECT COUNT(*) FROM messages'));
    }

    public function testAMailIsFoundOnlyForItsOwnAddress(): void
    {
        $messages = new MessageRepository($this->database, new Cipher(str_repeat('k', 32), 'mail'));
        foreach (['a@x.test', 'b@x.test'] as $address) {
            $message = new Message([[$address]], 's@y.test', "For $address", new Body('Text', ''));
            self::assertTrue($messages->store('77:1', $address, $message, new StoredMeta(10, 1000)));
        }
        $id = $messages->headers('a@x.test', 10)[0]['id'];
        self::assertIsInt($id);
        self::assertSame('For a@x.test', $messages->find($id, 'a@x.test')['subject'] ?? null);
        self::assertNull($messages->find($id, 'b@x.test'));
        self::assertNull($messages->find($id, ''));
        self::assertNotNull($messages->complete($id, 'a@x.test'));
        self::assertNull($messages->complete($id, 'b@x.test'));
    }
}
