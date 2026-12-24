<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer;

use Componenta\Error\ErrorContextInterface;
use Componenta\Error\ErrorOccurrence;
use Spatie\ErrorSolutions\Contracts\HasSolutionsForThrowable as SolutionProvider;
use Spatie\Ignition\Ignition;

/** Development renderer: rendering alone does not report to Flare. */
final readonly class IgnitionRenderer implements ErrorRendererInterface
{
    /** @param array<int, SolutionProvider|class-string<SolutionProvider>> $solutionProviders */
    public function __construct(
        private ?string $editor = null,
        private ?string $theme = 'auto',
        private array $solutionProviders = [],
    ) {
    }

    public function render(ErrorOccurrence $error, ErrorContextInterface $context): RenderedError
    {
        $exception = $error->exception;
        $ignition = Ignition::make()->applicationPath(getcwd() ?: '');
        if ($this->editor !== null) {
            $ignition->setEditor($this->editor);
        }
        if ($this->theme !== null) {
            $ignition->setTheme($this->theme);
        }
        if ($this->solutionProviders !== []) {
            $ignition->addSolutionProviders($this->solutionProviders);
        }

        $content = RenderBuffer::capture(static function () use ($ignition, $exception): void {
            $ignition->renderException($exception);
        }, 'Ignition');

        return new RenderedError($content, 'text/html; charset=utf-8');
    }

    public function supports(ErrorOccurrence $error, ErrorContextInterface $context): bool
    {
        return true;
    }
}
