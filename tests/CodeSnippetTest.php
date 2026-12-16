<?php

namespace Spatie\Backtrace\Tests;

use Spatie\Backtrace\CodeSnippets\CodeSnippet;
use Spatie\Backtrace\CodeSnippets\FileSnippetProvider;
use Spatie\Backtrace\CodeSnippets\NullSnippetProvider;
use Spatie\Backtrace\CodeSnippets\SnippetProvider;
use Spatie\Snapshots\MatchesSnapshots;

class CodeSnippetTest extends TestCase
{
    use MatchesSnapshots;

    /** @test */
    public function it_can_get_a_file_code_snippet_as_a_string()
    {
        if ($this->runningOnWindows()) {
            $this->markAsSucceeded();

            return;
        }

        $snippetString = (new CodeSnippet())
            ->snippetLineCount(15)
            ->surroundingLine(10)
            ->getAsString(new FileSnippetProvider(__DIR__.'/TestClasses/TestClass.php'));

        $this->assertMatchesTextSnapshot($snippetString);
    }

    /** @test */
    public function it_can_get_a_null_code_snippet_as_a_string()
    {
        if ($this->runningOnWindows()) {
            $this->markAsSucceeded();

            return;
        }

        $snippetString = (new CodeSnippet())
            ->snippetLineCount(15)
            ->surroundingLine(10)
            ->getAsString(new NullSnippetProvider());

        $this->assertMatchesTextSnapshot($snippetString);
    }

    /** @test */
    public function it_does_not_cut_a_multibyte_character_in_half_when_shortening_a_long_line()
    {
        // 249 bytes of ASCII and then "é" (2 bytes), so the 250 byte limit falls inside "é".
        $longLine = '$text = "'.str_repeat('a', 240).'éé";';

        $provider = new class($longLine) implements SnippetProvider {
            /** @var string */
            protected $line;

            public function __construct(string $line)
            {
                $this->line = $line;
            }

            public function numberOfLines(): int
            {
                return 1;
            }

            public function getLine(?int $lineNumber = null): string
            {
                return $this->line;
            }

            public function getNextLine(): string
            {
                return '';
            }
        };

        $snippet = (new CodeSnippet())->snippetLineCount(1)->surroundingLine(1)->get($provider);

        $this->assertSame([1 => substr($longLine, 0, 249)], $snippet);
        $this->assertNotFalse(json_encode($snippet));
    }

    protected function runningOnWindows(): string
    {
        return strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
    }

    protected function markAsSucceeded()
    {
        $this->assertTrue(true);
    }
}
