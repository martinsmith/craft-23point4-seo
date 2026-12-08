<?php

namespace martinsmith\seo23point4\models;

use craft\base\Model;

/**
 * Resolved SEO values for one page.
 */
class SeoData extends Model
{
    /** Full <title>, including the site name */
    public string $title = '';

    /** Page title without the site name */
    public string $pageTitle = '';

    public string $siteName = '';
    public string $description = '';
    public ?string $ogTitle = null;
    public ?string $ogDescription = null;
    public ?string $ogImage = null;
    public ?string $twitterSite = null;
    public ?string $canonical = null;
    public string $sitemapUrl = '/sitemap.xml';

    /** Page, inherited or site-wide schema */
    public ?array $schema = null;

    /** BreadcrumbList schema */
    public ?array $breadcrumbs = null;

    /** Where the title came from: override, own, inherited, entry, global or siteName */
    public string $titleSource = '';

    /** Where the description came from: override, own, inherited, global or none */
    public string $descriptionSource = '';
}
