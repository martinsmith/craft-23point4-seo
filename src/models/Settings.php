<?php

namespace martinsmith\seo23point4\models;

use craft\base\Model;

/**
 * Plugin settings. Override in config/seo-23point4.php.
 */
class Settings extends Model
{
    /** Global set holding the site-wide SEO defaults */
    public string $globalSetHandle = 'gbl_genericSeo';

    /** Content Block field on the global set */
    public string $siteFieldHandle = 'siteSeo';

    /** Content Block field on entries */
    public string $pageFieldHandle = 'onPageSeo';

    /** Lightswitch field that removes an entry from the sitemap */
    public string $hideFromSitemapFieldHandle = 'hideFromSiteMap';

    /** Separator between the page title and the site name */
    public string $siteNameSeparator = ' | ';

    /** Separator in auto-built child titles ("<entry title> | <inherited title>") */
    public string $inheritedTitleSeparator = ' | ';

    /** Inherit meta title, description and schema from structure ancestors */
    public bool $inheritFromAncestors = true;

    /** Output BreadcrumbList schema */
    public bool $breadcrumbs = true;

    /** Name of the first breadcrumb */
    public string $breadcrumbHomeName = 'Home';

    /** Section handles that never get breadcrumbs (e.g. the 404 single) */
    public array $breadcrumbExcludeSections = ['pageNotFound'];

    /** Serve /sitemap.xml */
    public bool $sitemap = true;

    /** Section handles left out of the sitemap */
    public array $sitemapExcludeSections = ['pageNotFound'];

    /** Entry type handles left out of the sitemap */
    public array $sitemapExcludeTypes = [];

    /** Extra site-relative URIs to list in the sitemap (template-only pages, e.g. 'case-studies') */
    public array $sitemapExtraUris = [];

    /** Redirect old SEOmatic sitemap URLs (sitemaps-*.xml) to /sitemap.xml */
    public bool $redirectSeomaticSitemaps = true;

    /**
     * Serve /robots.txt when there is no static web/robots.txt. Production allows crawling and lists the sitemap;
     * every other environment disallows everything.
     */
    public bool $robotsTxt = true;

    /** Environments treated as production for robots.txt */
    public array $productionEnvironments = ['production'];

    /** Site template used by seoHead() instead of the plugin's own */
    public ?string $headTemplate = null;

    public function defineRules(): array
    {
        return [
            [['globalSetHandle', 'siteFieldHandle', 'pageFieldHandle', 'siteNameSeparator'], 'required'],
        ];
    }
}
