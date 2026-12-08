<?php

namespace martinsmith\seo23point4\helpers;

/**
 * The SEO rules, kept free of Craft dependencies so they can be tested on their own.
 */
class Rules
{
    public const POSITION_AFTER = 'afterTitle';
    public const POSITION_BEFORE = 'beforeTitle';
    public const POSITION_NONE = 'noSiteName';

    /**
     * Unwraps literal "&amp;" (up to three levels of double-encoding) back to "&",
     * so the value is escaped exactly once on output.
     */
    public static function fixAmp(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }
        for ($i = 0; $i < 3; $i++) {
            $value = str_replace('&amp;', '&', $value);
        }
        return $value;
    }

    /**
     * Returns the first non-empty value.
     */
    public static function first(mixed ...$values): mixed
    {
        foreach ($values as $value) {
            if ($value) {
                return $value;
            }
        }
        return null;
    }

    /**
     * Returns the first non-empty value from a list of values ordered nearest-first.
     */
    public static function inherit(array $values): mixed
    {
        return self::first(...array_values($values));
    }

    /**
     * Raw page title before the site name is added.
     * Order: override → own → "<entry title> | <inherited>" → entry title (not on the homepage).
     */
    public static function rawTitle(
        ?string $override,
        ?string $own,
        ?string $inherited,
        ?string $entryTitle,
        bool $isHome,
        string $separator = ' | ',
    ): ?string {
        if ($override) {
            return $override;
        }
        if ($own) {
            return $own;
        }
        if ($inherited && $entryTitle) {
            return $entryTitle . $separator . $inherited;
        }
        if ($entryTitle && !$isHome) {
            return $entryTitle;
        }
        return null;
    }

    /**
     * Adds the site name. Skipped when the title is the site name itself, or on the homepage when the title
     * already contains the site name. Inner pages always get it, even if the title mentions the site name.
     */
    public static function fullTitle(
        string $pageTitle,
        string $siteName,
        ?string $position,
        bool $isHome,
        string $separator = ' | ',
    ): string {
        if ($pageTitle === $siteName || $siteName === '' || $position === self::POSITION_NONE || ($isHome && str_contains($pageTitle, $siteName))) {
            return $pageTitle;
        }
        if ($position === self::POSITION_BEFORE) {
            return $siteName . $separator . $pageTitle;
        }
        return $pageTitle . $separator . $siteName;
    }

    /**
     * Rewrites inherited schema for the current page: top-level name and url, and @id keeps its fragment.
     */
    public static function inheritSchema(array $schema, string $name, string $url): array
    {
        $schema = array_merge($schema, ['name' => $name, 'url' => $url]);
        if (isset($schema['@id']) && is_string($schema['@id'])) {
            $fragment = str_contains($schema['@id'], '#') ? '#' . substr($schema['@id'], strrpos($schema['@id'], '#') + 1) : '';
            $schema['@id'] = $url . $fragment;
        }
        return $schema;
    }

    /**
     * Builds a BreadcrumbList from [name, url] pairs, root first.
     */
    public static function breadcrumbList(array $crumbs): array
    {
        $items = [];
        foreach (array_values($crumbs) as $i => [$name, $url]) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $url];
        }
        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }
}
