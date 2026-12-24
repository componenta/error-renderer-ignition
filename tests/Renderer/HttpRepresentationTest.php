<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer\Ignition\Tests\Renderer;

use Componenta\Error\ErrorOccurrence;
use Componenta\Error\Context\HttpContext;
use Componenta\Error\Renderer\IgnitionRenderer;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Spatie\ErrorSolutions\Contracts\HasSolutionsForThrowable;
use Throwable;

final class HttpRepresentationTest extends TestCase
{
    public function testRenderingPreservesOutputBufferDepth(): void
    {
        $level = ob_get_level();
        $result = (new IgnitionRenderer())->render(
            new ErrorOccurrence(new RuntimeException('ignition test'), 'ERR-test'),
            new HttpContext(new ServerRequest('GET', '/')),
        );
        self::assertSame($level, ob_get_level());
        self::assertSame('text/html; charset=utf-8', $result->contentType);
        self::assertNotEmpty($result->content);
        self::assertSame($result->content, (string) $result);
    }

    public function testConfiguredRendererKeepsTheCallersBufferedContent(): void
    {
        $provider = new class implements HasSolutionsForThrowable {
            public bool $called = false;

            public function canSolve(Throwable $throwable): bool
            {
                return true;
            }

            public function getSolutions(Throwable $throwable): array
            {
                $this->called = true;
                return [];
            }
        };
        $renderer = new IgnitionRenderer(editor: 'vscode', theme: 'dark', solutionProviders: [$provider]);
        $context = new HttpContext(new ServerRequest('GET', '/'));
        $error = new ErrorOccurrence(new RuntimeException('Configured Ignition renderer'), 'ERR-configured');

        $level = ob_get_level();
        ob_start();
        try {
            echo 'caller buffer';
            $result = $renderer->render($error, $context);

            self::assertTrue($renderer->supports($error, $context));
            self::assertSame($level + 1, ob_get_level());
            self::assertTrue(ob_get_contents() === 'caller buffer');
            self::assertTrue($provider->called);
            self::assertTrue(str_contains($result->content, 'class="dark"'));
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testThrowingOutputHandlerDoesNotLeaveIgnitionBufferOpen(): void
    {
        $provider = new class implements HasSolutionsForThrowable {
            public function canSolve(Throwable $throwable): bool
            {
                return true;
            }

            public function getSolutions(Throwable $throwable): array
            {
                ob_start(static fn (): never => throw new RuntimeException('Cleanup failed'));
                return [];
            }
        };
        $level = ob_get_level();
        ob_start();
        try {
            echo 'caller';
            try {
                (new IgnitionRenderer(solutionProviders: [$provider]))->render(
                    new ErrorOccurrence(new RuntimeException(), 'ERR-buffer'),
                    new HttpContext(new ServerRequest('GET', '/')),
                );
                self::fail('An unbalanced output buffer must fail rendering.');
            } catch (RuntimeException $failure) {
                self::assertSame('Unexpected Ignition output buffer state.', $failure->getMessage());
            }
            self::assertSame($level + 1, ob_get_level());
            self::assertSame('caller', ob_get_contents());
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }
}
