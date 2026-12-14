<?php

namespace App\Support;

/**
 * Reads the visible page heading (the first <h1>) out of a rendered page body,
 * so the browser tab title matches what the visitor sees on the page.
 */
final class PageTitle
{
    public const SUFFIX = ' | My Leader Kenya';

    public static function fromHtml(string $html): ?string
    {
        if (! preg_match('/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $match)) {
            return null;
        }

        // A line break inside a heading separates words, e.g. "Privacy<br>Policy".
        $text = preg_replace('/<br\s*\/?>/i', ' ', $match[1]);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        return $text === '' ? null : $text;
    }

    /**
     * The heading with the site name, or null when the page has no heading.
     */
    public static function forPage(string $html): ?string
    {
        $heading = self::fromHtml($html);

        if ($heading === null) {
            return null;
        }

        return str_contains($heading, 'My Leader Kenya') ? $heading : $heading.self::SUFFIX;
    }
}
