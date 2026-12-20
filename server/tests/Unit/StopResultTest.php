<?php

declare(strict_types=1);

namespace Malzimail\Tests\Unit;

use Malzimail\Google\RemovalResult;
use Malzimail\Workshop\StopResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StopResultTest extends TestCase
{
    #[DataProvider('results')]
    public function testTheMessageNamesWhatIsLeft(int $deleted, int $failed, string $expected): void
    {
        $message = new StopResult(3, new RemovalResult($deleted, $failed, false))->toArray()['message'];
        self::assertIsString($message);
        self::assertStringContainsString($expected, $message);
        self::assertSame($failed > 0, str_contains($message, 'noch nicht gelöscht'));
    }

    /** @return iterable<string, array{int, int, string}> */
    public static function results(): iterable
    {
        yield 'all gone' => [3, 0, 'Alle Mails und 3 Google-Konten gelöscht'];
        yield 'one account' => [1, 0, 'Alle Mails und 1 Google-Konto gelöscht'];
        yield 'one left' => [2, 1, ' 1 Google-Konto konnte noch nicht gelöscht werden.'];
        yield 'some left' => [0, 2, ' 2 Google-Konten konnten noch nicht gelöscht werden.'];
    }
}
