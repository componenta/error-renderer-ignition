# Componenta Error Renderer Ignition

Интеграция рендерера Spatie Ignition для `componenta/error-handler`. Пакет адаптирует страницы ошибок Ignition к `ErrorRendererInterface`.

## Установка

```bash
composer require componenta/error-renderer-ignition
```

## Основной API

```php
use Componenta\Error\Renderer\IgnitionRenderer;

$renderer = new IgnitionRenderer();
$error = (new \Componenta\Error\ErrorOccurrenceFactory())->create($exception);
$result = $renderer->render($error, $context);
$html = (string) $result;
$contentType = $result->contentType;
```

Рендерер предназначен для подробного вывода ошибок в разработке.

Ignition получает диагностический контекст из текущего процесса PHP и локальных
настроек. Темы и провайдеры подсказок относятся к доверенной конфигурации
приложения. Переданные объекты провайдеров сохраняют своё состояние между вызовами.

## Граница пакета

Пакет предоставляет только `IgnitionRenderer`. Обработка ошибок приложения, слушатели, отправка ответа и безопасные страницы для боевого окружения находятся вне этого пакета.

Метод `render()` возвращает объект `RenderedError` из ядра с полями `content`, `contentType` и преобразованием в строку. Для изоляции вывода адаптер использует `RenderBuffer` из `componenta/error-handler ^2.1`. Провайдеры подсказок реализуют `Spatie\ErrorSolutions\Contracts\HasSolutionsForThrowable`.

Адаптер вызывает API рендера Ignition. При инициализации клиент Flare регистрирует
callback завершения PHP для очереди отчётов. Обычный рендер оставляет очередь
пустой. При повторной инициализации callbacks накапливаются до выхода процесса PHP.
