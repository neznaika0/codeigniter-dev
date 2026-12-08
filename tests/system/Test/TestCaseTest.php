<?php

declare(strict_types=1);

/**
 * This file is part of CodeIgniter 4 framework.
 *
 * (c) CodeIgniter Foundation <admin@codeigniter.com>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace CodeIgniter\Test;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Events\Events;
use Override;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\Test\TestForReflectionHelper;

/**
 * @internal
 */
#[Group('Others')]
final class TestCaseTest extends CIUnitTestCase
{
    use StreamFilterTrait;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        CLI::resetLastWrite();
    }

    public function testGetPrivatePropertyWithObject(): void
    {
        $obj    = new TestForReflectionHelper();
        $actual = $this->getPrivateProperty($obj, 'private');
        $this->assertSame('secret', $actual);
    }

    public function testLogging(): void
    {
        log_message('error', 'Some variable did not contain a value.');
        $this->assertLogged('error', 'Some variable did not contain a value.');
    }

    public function testAssertLogContains(): void
    {
        log_message('error', 'Some variable did not contain a value.');
        $this->assertLogContains('error', 'variable did not');
    }

    public function testEventTriggering(): void
    {
        $result = '';

        Events::on('foo', static function ($arg) use (&$result): void {
            $result = $arg;
        });

        Events::trigger('foo', 'bar');

        $this->assertEventTriggered('foo');
        $this->assertSame('bar', $result);
    }

    public function testStreamFilter(): void
    {
        CLI::write('first.');
        $expected = PHP_EOL . 'first.' . PHP_EOL;
        $this->assertSame($expected, $this->getStreamFilterBuffer());
    }

    public function testCloseEnough(): void
    {
        $this->assertCloseEnough(1, 1);
        $this->assertCloseEnough(1, 0);
        $this->assertCloseEnough(1, 2);
    }

    public function testCloseEnoughString(): void
    {
        $this->assertCloseEnoughString(strtotime('10:00:00'), strtotime('09:59:59'));
        $this->assertCloseEnoughString(strtotime('10:00:00'), strtotime('10:00:00'));
        $this->assertCloseEnoughString(strtotime('10:00:00'), strtotime('10:00:01'));
    }

    public function testCloseEnoughStringBadLength(): void
    {
        $result = $this->assertCloseEnoughString('apples & oranges', 'apples');
        $this->assertFalse($result, 'Different string lengths should have returned false');
    }

    public function testAssertSameSqlIgnoresNewlinesInActualSql(): void
    {
        $expected = 'SELECT * FROM "jobs" WHERE "id" = 1';
        $actual   = <<<'SQL'
            SELECT * FROM "jobs"
            WHERE "id" = 1
            SQL;

        $this->assertSameSql($expected, $actual);
    }

    public function testAssertSameSqlIgnoresCrLfInActualSql(): void
    {
        $expected = 'SELECT * FROM "jobs" WHERE "id" = 1';
        $actual   = "SELECT * FROM \"jobs\"\r\nWHERE \"id\" = 1";

        $this->assertSameSql($expected, $actual);
    }

    public function testTearDownResetsIsWindowsMock(): void
    {
        $testCase = new class ('test') extends CIUnitTestCase {
            protected $tearDownMethods = ['customTearDown'];

            protected function customTearDown(): void
            {
                // Intentionally empty: invoked dynamically via $tearDownMethods.
            }

            public function triggerTearDown(): void
            {
                $this->tearDown();
            }
        };

        $default = DIRECTORY_SEPARATOR === '\\';

        is_windows(! $default);
        $this->assertSame(! $default, is_windows());

        $testCase->triggerTearDown();

        $this->assertSame($default, is_windows());
    }

    /**
     * @param array<array-key, int|string>|string $expected
     * @param array<array-key, int|string>|string $actual
     */
    #[DataProvider('provideAssertSamePath')]
    public function testAssertSamePath(array|string $expected, array|string $actual, bool $mustFail = false): void
    {
        if ($mustFail) {
            $this->expectException(AssertionFailedError::class);
        }

        $this->assertSamePath($expected, $actual);
    }

    /**
     * @return iterable<array<array-key, mixed>>
     */
    public static function provideAssertSamePath(): iterable
    {
        // Passed tests
        if (DIRECTORY_SEPARATOR === '\\') {
            yield 'An equal real file, case-sensitive' => [
                SUPPORTPATH . 'Files/able/apple.php',
                SUPPORTPATH . 'Files/Able/Apple.PHP',
            ];

            yield 'An equal real file with a mixed slash' => [
                SUPPORTPATH . 'Files\able\apple.php',
                SUPPORTPATH . 'Files/able/apple.php',
            ];

            yield 'An equal real file with a mixed slash (reverse)' => [
                SUPPORTPATH . 'Files/able/apple.php',
                SUPPORTPATH . 'Files\able\apple.php',
            ];

            yield 'An equal real file with a mixed slash, case‑sensitive' => [
                SUPPORTPATH . 'Files/able/apple.php',
                SUPPORTPATH . 'Files\Able\Apple.PHP',
            ];

            yield 'An equal real file with a mixed slash, case‑sensitive (reverse)' => [
                SUPPORTPATH . 'Files\Able\Apple.PHP',
                SUPPORTPATH . 'Files/able/apple.php',
            ];
        } else {
            yield '"/tmp" normalizes with a redundant "." segment' => [
                rtrim(TESTPATH, '/'),
                TESTPATH . '.',
            ];

            yield '"/tmp" normalizes with a trailing slash' => [
                rtrim(TESTPATH, '/'),
                TESTPATH,
            ];

            yield 'Root "/" is the same as "/.."' => [
                '/',
                '/..',
            ];

            yield 'Root "/" is the same as "/./"' => [
                '/',
                '/./',
            ];
        }

        yield 'An equal real catalog' => [
            SUPPORTPATH . 'Files',
            SUPPORTPATH . 'Files',
        ];

        yield 'An equal real catalog with a trailing slash.' => [
            SUPPORTPATH . 'Files/',
            SUPPORTPATH . 'Files/',
        ];

        yield 'An equal real catalog with a trailing backslash' => [
            SUPPORTPATH . 'Files\\',
            SUPPORTPATH . 'Files\\',
        ];

        yield 'An equal real file' => [
            SUPPORTPATH . 'Files/able/apple.php',
            SUPPORTPATH . 'Files/able/apple.php',
        ];

        yield 'An equal real file via a relative path, with "."' => [
            './composer.json',
            '././composer.json',
        ];

        yield 'An equal real file via a relative path' => [
            './composer.json',
            'composer.json',
        ];

        yield 'An equal dummy catalog' => [
            '../Dummy',
            '../Dummy',
        ];

        yield 'An equal dummy catalog with a trailing slash.' => [
            '../Dummy/',
            '../Dummy/',
        ];

        yield 'An equal dummy catalog with a trailing backslash' => [
            '../Dummy\\',
            '../Dummy\\',
        ];

        yield 'An equal dummy file' => [
            '../Dummy/able/apple.php',
            '../Dummy/able/apple.php',
        ];

        yield 'An equal empty path' => [
            '',
            '',
        ];

        yield 'An equal empty path (array)' => [
            [],
            [],
        ];

        yield 'An equal paths via realpath(): CWD and "."' => [
            getcwd(),
            '.',
        ];

        yield 'An equal real file (array)' => [
            [SUPPORTPATH . 'Files/able/apple.php', SUPPORTPATH . 'Files/baker/banana.php'],
            [SUPPORTPATH . 'Files/able/apple.php', SUPPORTPATH . 'Files/baker/banana.php'],
        ];

        // Fallen tests
        yield 'An equal dummy file with a mixed slash' => [
            '../Dummy\able\apple.php',
            '../Dummy/able/apple.php',
            true,
        ];

        yield 'An equal dummy file with a mixed slash, case‑sensitive' => [
            '../Dummy\Able\Apple.PHP',
            '../Dummy/able/apple.php',
            true,
        ];

        yield 'Different input types in the method' => [
            ['../Dummy/able/apple.php'],
            '../Dummy/able/apple.php',
            true,
        ];

        yield 'The array has a different number of keys' => [
            [SUPPORTPATH . 'Files/able/apple.php'],
            [SUPPORTPATH . 'Files/able/apple.php', SUPPORTPATH . 'Files/baker/banana.php'],
            true,
        ];

        yield 'The path is not a string' => [
            [10_000],
            [10_000],
            true,
        ];
    }
}
