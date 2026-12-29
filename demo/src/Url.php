<?php

declare(strict_types=1);

namespace Demo;

use Closure;

/**
 * Builds URLs for the demo application.
 */
final class Url
{
    /**
     * @param array<string, scalar|null> $parameters
     */
    public static function to(string $view, array $parameters = []): string
    {
        return '?' . http_build_query(['view' => $view] + $parameters);
    }

    /**
     * Creates a URL creator suitable for the data view widgets.
     */
    public static function creator(string $view): Closure
    {
        return static function (array $arguments, array $queryParameters) use ($view): string {
            $parameters = $_GET;

            foreach (array_merge($arguments, $queryParameters) as $name => $value) {
                if ($value === null) {
                    unset($parameters[$name]);
                } else {
                    $parameters[$name] = $value;
                }
            }

            unset($parameters['view']);

            $parameters = array_filter(
                $parameters,
                static fn(mixed $value): bool => $value !== null && $value !== '',
            );

            return self::to($view, $parameters);
        };
    }
}
