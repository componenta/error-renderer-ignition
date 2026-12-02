<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer;

use Componenta\Error\ErrorContextInterface;
use Componenta\Error\ErrorOccurrence;
use RuntimeException;
use Spatie\ErrorSolutions\Contracts\HasSolutionsForThrowable as SolutionProvider;
use Spatie\Ignition\Contracts\HasSolutionsForThrowable as LegacySolutionProvider;
use Spatie\Ignition\Ignition;

/** Development renderer: rendering alone does not report to Flare. */
final readonly class IgnitionRenderer implements ErrorRendererInterface
{
    /** @param array<int, SolutionProvider|LegacySolutionProvider|class-string<SolutionProvider|LegacySolutionProvider>> $solutionProviders */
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

        $level = ob_get_level();
        if (!ob_start()) {
            throw new RuntimeException('Unable to start the Ignition output buffer.');
        }
        try {
            $ignition->renderException($exception);
            if (ob_get_level() !== $level + 1) {
                throw new RuntimeException('Unexpected Ignition output buffer state.');
            }
            $content = ob_get_contents();
            if ($content === false) {
                throw new RuntimeException('Unable to read the Ignition output buffer.');
            }
            return new RenderedError($content, 'text/html; charset=utf-8');
        } finally {
            while (ob_get_level() > $level) {
                $before = ob_get_level();
                if (!@ob_end_clean() || ob_get_level() === $before) {
                    break;
                }
            }
        }
    }

    public function supports(ErrorOccurrence $error, ErrorContextInterface $context): bool
    {
        return true;
    }
}
