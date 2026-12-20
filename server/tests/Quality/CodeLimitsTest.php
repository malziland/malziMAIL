<?php

declare(strict_types=1);

namespace Malzimail\Tests\Quality;

use PhpParser\Node\FunctionLike;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PHPUnit\Framework\TestCase;

/** Enforces: files up to 300 lines, functions up to 50 lines, up to 4 parameters. */
final class CodeLimitsTest extends TestCase
{
    public function testSourceStaysWithinTheLimits(): void
    {
        $checked = 0;
        $problems = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/src'));
        foreach ($files as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === 'php') {
                $checked++;
                $code = (string) file_get_contents($file->getPathname());
                $problems = [...$problems, ...self::problems($file->getFilename(), $code)];
            }
        }
        self::assertGreaterThan(0, $checked);
        self::assertSame([], $problems);
    }

    public function testTheCheckDetectsEveryViolation(): void
    {
        $body = str_repeat("\n", 300);
        $found = self::problems('bad.php', "<?php function f(\$a, \$b, \$c, \$d, \$e) {{$body}}");
        self::assertCount(3, $found);
    }

    public function testTheLimitsThemselvesAreStillAllowed(): void
    {
        $function = 'function f($a, $b, $c, $d) {' . str_repeat("\n", 49) . '}';
        self::assertSame([], self::problems('ok.php', '<?php ' . $function . str_repeat("\n", 250)));
    }

    /** @return list<string> */
    private static function problems(string $name, string $code): array
    {
        $problems = [];
        $lines = substr_count(rtrim($code, "\n"), "\n") + 1;
        if ($lines > 300) {
            $problems[] = "$name: $lines lines";
        }
        $tree = (new ParserFactory())->createForHostVersion()->parse($code) ?? [];
        foreach ((new NodeFinder())->findInstanceOf($tree, FunctionLike::class) as $function) {
            $length = $function->getEndLine() - $function->getStartLine() + 1;
            $parameters = count($function->getParams());
            if ($length > 50) {
                $problems[] = "$name:{$function->getStartLine()}: function has $length lines";
            }
            if ($parameters > 4) {
                $problems[] = "$name:{$function->getStartLine()}: function has $parameters parameters";
            }
        }

        return $problems;
    }
}
