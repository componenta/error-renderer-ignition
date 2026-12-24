# Componenta Error Renderer Ignition

Spatie Ignition renderer integration for `componenta/error-handler`. It adapts Ignition error pages to `ErrorRendererInterface`.

## Installation

```bash
composer require componenta/error-renderer-ignition
```

## Main API

```php
use Componenta\Error\Renderer\IgnitionRenderer;

$renderer = new IgnitionRenderer();
$error = (new \Componenta\Error\ErrorOccurrenceFactory())->create($exception);
$result = $renderer->render($error, $context);
$html = (string) $result;
$contentType = $result->contentType;
```

The renderer is intended for detailed development error output.

Ignition builds its diagnostic context from the current PHP process and local
preferences. Themes and solution providers are trusted application settings.
Provider instances retain their own state across calls.

## Boundary

This package only provides `IgnitionRenderer`. Application error handling, listeners, response emission, and safe production pages are outside this package.

`render()` returns the core `RenderedError` value, with `content`, `contentType`, and explicit string conversion. The adapter uses `RenderBuffer` from `componenta/error-handler ^2.1` to isolate output during rendering. Solution providers implement `Spatie\ErrorSolutions\Contracts\HasSolutionsForThrowable`.

The adapter calls the render-only Ignition API. During initialization, the
upstream Flare client registers a shutdown callback for its report queue. A
normal render leaves that queue empty. Repeated initialization adds callbacks
until the PHP process exits.
