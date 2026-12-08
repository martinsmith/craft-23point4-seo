# 23point4 SEO

SEO fields, meta tags, Open Graph, JSON-LD schema, breadcrumbs and an XML sitemap for Craft CMS 5.

> [!WARNING]
> **Built for 23point4's own client sites and published here for convenience. Use it entirely at your own risk.**
>
> - It is provided **as is, without warranty of any kind** (see the [MIT licence](LICENSE.md)).
> - There is **no support**. Issues and pull requests may be ignored or closed without comment.
> - There is **no commitment to updates, fixes, security patches or compatibility** with future versions of Craft, PHP or other plugins.
> - New versions may change behaviour, output, settings or fields **without notice**, including in minor releases.
> - The author accepts **no liability** for any loss or damage to your site, content, data, search rankings or business arising from its use.
>
> If you use it, review the code, pin an exact version in `composer.json`, and test every update on a staging site first.

## Requirements

- Craft CMS 5.12 or later
- PHP 8.2 or later

## Installation

```sh
composer require martinsmith/craft-23point4-seo
php craft plugin/install seo-23point4
```

On install the plugin creates the fields and global set below, skipping any that already exist (matched by handle):

| Field | Type | Purpose |
|---|---|---|
| `onPageSeo` (On Page SEO) | Content Block | Per-entry meta title, description, Open Graph and schema |
| `siteSeo` (Site SEO) | Content Block | Site-wide defaults, on the **Generic SEO** global set (`gbl_genericSeo`) |
| `openGraph` (Open Graph) | Content Block | OG title, OG description, OG image and Twitter account |
| `hideFromSiteMap` | Lightswitch | Leaves an entry out of the sitemap |
| `seoMetaTitle`, `seoMetaDescription`, `ogMetaTitle`, `ogMetaDescription`, `plainText`, `singleImage`, `schema`, `siteNamePosition` | Various | Used inside the Content Blocks |

Then add the SEO tab to your entry types (sections with URLs only):

```sh
php craft seo-23point4/setup/entry-types --dry-run
php craft seo-23point4/setup/entry-types --skip=pageNotFound
```

## Usage

Output every tag in your layout's `<head>`:

```twig
{{ seoHead() }}
```

`seoHead()` reads `entry` from the template context. Pages without an entry can set `pageTitle` and `pageDesc` before the layout renders them. To mark a page as not for indexing, add your own robots meta tag; the plugin doesn't output one.

Or read the values and write your own tags:

```twig
{% set seo = craft.seo.data(entry) %}
<title>{{ seo.title }}</title>
<meta name="description" content="{{ seo.description }}">
```

Available values: `title`, `pageTitle`, `siteName`, `description`, `ogTitle`, `ogDescription`, `ogImage`, `twitterSite`, `canonical`, `sitemapUrl`, `schema`, `breadcrumbs`, `titleSource`, `descriptionSource`.

## How values are chosen

| Value | Order |
|---|---|
| Meta title | Template override → entry's own → `<entry title> \| <nearest ancestor's meta title>` → entry title → global default → site name |
| Site name in `<title>` | Added to every page except the homepage, using **Site Name Position** |
| Meta description | Template override → entry's own → nearest ancestor's → global default |
| OG title / description | Entry's own OG value → the resolved meta title / description |
| OG image | Entry's own → global |
| Schema | Entry's own → nearest ancestor's (with this page's `name`, `url` and `@id`) → global **Business Schema** |
| Breadcrumbs | Home → structure ancestors with URLs → this entry. Not on the homepage |

Ancestor inheritance only applies in structure sections.

## Sitemap and robots.txt

- `/sitemap.xml` lists every live entry in sections with URLs, except excluded sections and entry types and entries with **Hide From Sitemap** switched on.
- Old SEOmatic sitemap URLs (`sitemaps-*.xml`) redirect to `/sitemap.xml`.
- `/robots.txt` is served only when there is no static `web/robots.txt`. Production allows crawling and lists the sitemap; every other environment disallows everything.

## Settings

Create `config/seo-23point4.php` to change any of these:

```php
<?php

return [
    'sitemapExcludeSections' => ['pageNotFound'],
    'sitemapExcludeTypes' => [],
    'sitemapExtraUris' => [],              // template-only pages, e.g. 'case-studies'
    'redirectSeomaticSitemaps' => true,
    'robotsTxt' => true,
    'productionEnvironments' => ['production'],
    'inheritFromAncestors' => true,
    'breadcrumbs' => true,
    'breadcrumbHomeName' => 'Home',
    'breadcrumbExcludeSections' => ['pageNotFound'],
    'siteNameSeparator' => ' | ',
    'inheritedTitleSeparator' => ' | ',
    'headTemplate' => null,                // a site template to use instead of the plugin's own
    'globalSetHandle' => 'gbl_genericSeo',
    'siteFieldHandle' => 'siteSeo',
    'pageFieldHandle' => 'onPageSeo',
    'hideFromSitemapFieldHandle' => 'hideFromSiteMap',
];
```

## Tests

```sh
php tests/RulesTest.php
```

## Licence

[MIT](LICENSE.md) © 2026 Martin Smith
