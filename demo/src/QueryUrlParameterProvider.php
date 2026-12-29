<?php

declare(strict_types=1);

namespace Demo;

use Yiisoft\Yii\DataView\Url\UrlParameterProviderInterface;
use Yiisoft\Yii\DataView\Url\UrlParameterType;

/**
 * Reads widget URL parameters from the query string.
 */
final class QueryUrlParameterProvider implements UrlParameterProviderInterface
{
    public function get(string $name, UrlParameterType $type): ?string
    {
        if ($type !== UrlParameterType::Query || !isset($_GET[$name]) || !is_string($_GET[$name])) {
            return null;
        }

        return $_GET[$name];
    }
}
