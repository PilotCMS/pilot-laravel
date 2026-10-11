<?php

namespace Pilot\Laravel\Support;

class ContentLink
{
    public static function url(mixed $link, array $parameters = []): string
    {
        if (is_array($link)) {
            return self::url($link['href'] ?? $link['url'] ?? null, $parameters);
        }

        $url = trim((string) ($link ?? ''));
        if ($url === '') {
            return '#';
        }
        if (! preg_match('#^(?:[a-z][a-z0-9+.-]*:|//|\#)#i', $url)) {
            $url = '/'.ltrim($url, '/');
        }
        if ($parameters === [] || str_starts_with($url, '#') || preg_match('#^(?!https?:)[a-z][a-z0-9+.-]*:#i', $url)) {
            return $url;
        }

        [$withoutFragment, $fragment] = array_pad(explode('#', $url, 2), 2, null);
        [$path, $queryString] = array_pad(explode('?', $withoutFragment, 2), 2, '');
        parse_str($queryString, $query);
        $query = http_build_query(array_replace($query, $parameters), '', '&', PHP_QUERY_RFC3986);

        return $path.($query !== '' ? '?'.$query : '').($fragment !== null ? '#'.$fragment : '');
    }

    public static function target(mixed $link): string
    {
        if (! is_array($link)) {
            return '_self';
        }

        return (string) ($link['target'] ?? (is_array($link['url'] ?? null) ? self::target($link['url']) : '_self'));
    }
}
