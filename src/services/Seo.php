<?php

namespace martinsmith\seo23point4\services;

use Craft;
use craft\base\Component;
use craft\base\ElementInterface;
use craft\elements\Asset;
use craft\elements\db\ElementQueryInterface;
use craft\elements\Entry;
use craft\fields\data\JsonData;
use craft\helpers\UrlHelper;
use martinsmith\seo23point4\helpers\Rules;
use martinsmith\seo23point4\models\SeoData;
use martinsmith\seo23point4\models\Settings;
use martinsmith\seo23point4\Plugin;

/**
 * Resolves SEO values for a page from the page field, its structure ancestors and the global defaults.
 */
class Seo extends Component
{
    private array $cache = [];

    /**
     * @param Entry|null $entry The page's entry, if it has one
     * @param array $overrides Template-level overrides: `title`, `description`
     */
    public function resolve(?Entry $entry = null, array $overrides = []): SeoData
    {
        $key = ($entry ? $entry->id . ':' . $entry->siteId : 'none') . ':' . md5(serialize($overrides));
        return $this->cache[$key] ??= $this->build($entry, $overrides);
    }

    private function build(?Entry $entry, array $overrides): SeoData
    {
        $settings = $this->settings();
        $data = new SeoData();

        $global = $this->globalBlock();
        $globalOg = $this->value($global, 'genericOpenGraph');
        $page = $entry ? $this->value($entry, $settings->pageFieldHandle) : null;
        $pageOg = $this->value($page, 'openGraph');
        $isHome = $entry && $entry->uri === Entry::HOMEPAGE_URI;

        // Ancestors, nearest first
        $ancestors = ($entry && $entry->level > 1) ? array_reverse($entry->getAncestors()->all()) : [];
        $inheritedTitle = $inheritedDescription = $inheritedSchema = null;
        if ($settings->inheritFromAncestors) {
            $blocks = array_map(fn($a) => $this->value($a, $settings->pageFieldHandle), $ancestors);
            $inheritedTitle = Rules::inherit(array_map(fn($b) => $this->value($b, 'pageSeoMetaTitle'), $blocks));
            $inheritedDescription = Rules::inherit(array_map(fn($b) => $this->value($b, 'pageMetaDescription'), $blocks));
            $inheritedSchema = Rules::inherit(array_map(fn($b) => $this->json($this->value($b, 'schema')), $blocks));
        }

        // Title
        $siteName = $global ? ($this->value($global, 'siteName') ?? Craft::$app->getSystemName()) : Craft::$app->getSystemName();
        $data->siteName = (string)$siteName;
        $ownTitle = $this->value($page, 'pageSeoMetaTitle');
        $raw = Rules::rawTitle(
            $overrides['title'] ?? null,
            $ownTitle,
            $inheritedTitle,
            $entry?->title,
            $isHome,
            $settings->inheritedTitleSeparator,
        );
        $globalTitle = Rules::fixAmp($this->value($global, 'genericSeoMetaTitle'));
        $data->pageTitle = trim((string)Rules::first($raw ? Rules::fixAmp($raw) : null, $globalTitle, $data->siteName));
        $data->titleSource = match (true) {
            !empty($overrides['title']) => 'override',
            (bool)$ownTitle => 'own',
            $inheritedTitle && $entry?->title => 'inherited',
            (bool)$raw => 'entry',
            (bool)$globalTitle => 'global',
            default => 'siteName',
        };
        $position = $this->value($this->value($global, 'siteNamePosition'), 'value') ?? Rules::POSITION_AFTER;
        $data->title = trim(Rules::fullTitle($data->pageTitle, $data->siteName, (string)$position, $isHome, $settings->siteNameSeparator));

        // Description
        $ownDescription = $this->value($page, 'pageMetaDescription');
        $rawDescription = Rules::first($overrides['description'] ?? null, $ownDescription, $inheritedDescription);
        $globalDescription = Rules::fixAmp($this->value($global, 'genericMetaDescription'));
        $data->description = trim((string)Rules::first($rawDescription ? Rules::fixAmp($rawDescription) : null, $globalDescription, ''));
        $data->descriptionSource = match (true) {
            !empty($overrides['description']) => 'override',
            (bool)$ownDescription => 'own',
            (bool)$inheritedDescription => 'inherited',
            (bool)$globalDescription => 'global',
            default => 'none',
        };

        // Open Graph
        $ogTitle = $this->value($pageOg, 'ogTitle');
        $data->ogTitle = $ogTitle ? Rules::fixAmp($ogTitle) : ($data->pageTitle ?: null);
        $ogDescription = $this->value($pageOg, 'ogDescription');
        $data->ogDescription = $ogDescription ? Rules::fixAmp($ogDescription) : ($data->description ?: null);
        $data->twitterSite = trim((string)Rules::first($this->value($pageOg, 'twitterTag'), $this->value($globalOg, 'twitterTag'))) ?: null;
        $image = $this->asset($this->value($pageOg, 'ogImage')) ?? $this->asset($this->value($globalOg, 'ogImage'));
        if ($image && ($url = $image->getUrl())) {
            $data->ogImage = str_starts_with($url, 'http') ? $url : Craft::$app->getRequest()->getHostInfo() . $url;
        }

        // Canonical and sitemap link
        $data->canonical = $entry?->getUrl() ?: (Craft::$app->getRequest()->getIsConsoleRequest() ? null : Craft::$app->getRequest()->getAbsoluteUrl());
        $data->sitemapUrl = $this->value($global, 'siteMap') ?: '/sitemap.xml';

        // Schema: own → inherited (this page's name/url/@id) → site-wide
        if ($own = $this->json($this->value($page, 'schema'))) {
            $data->schema = $own;
        } elseif ($inheritedSchema && $entry) {
            $data->schema = Rules::inheritSchema($inheritedSchema, Rules::crumbName($entry->title, $entry->uri), (string)$entry->getUrl());
        } elseif ($site = $this->json($this->value($global, 'businessSchema'))) {
            $data->schema = $site;
        }

        // Breadcrumbs: Home → ancestors with URLs → this entry
        if (
            $settings->breadcrumbs && $entry && $entry->getUrl() && !$isHome &&
            !in_array($entry->getSection()?->handle, $settings->breadcrumbExcludeSections, true)
        ) {
            $crumbs = [[$settings->breadcrumbHomeName, UrlHelper::siteUrl()]];
            foreach (array_reverse($ancestors) as $ancestor) {
                if ($ancestor->getUrl()) {
                    $crumbs[] = [Rules::crumbName($ancestor->title, $ancestor->uri), $ancestor->getUrl()];
                }
            }
            $crumbs[] = [Rules::crumbName($entry->title, $entry->uri), $entry->getUrl()];
            $data->breadcrumbs = Rules::breadcrumbList($crumbs);
        }

        return $data;
    }

    /**
     * The site-wide SEO Content Block from the global set, for the current site.
     */
    public function globalBlock(): ?ElementInterface
    {
        $settings = $this->settings();
        $set = Craft::$app->getGlobals()->getSetByHandle($settings->globalSetHandle);
        $block = $set ? $this->value($set, $settings->siteFieldHandle) : null;
        return $block instanceof ElementInterface ? $block : null;
    }

    /**
     * Reads a field value from an element when the field is in its layout, or a property from an object.
     */
    private function value(mixed $source, string $handle): mixed
    {
        if ($source === null) {
            return null;
        }
        if ($source instanceof ElementInterface) {
            return $source->getFieldLayout()?->getFieldByHandle($handle) ? $source->getFieldValue($handle) : null;
        }
        if (is_object($source)) {
            return $source->$handle ?? null;
        }
        return null;
    }

    private function json(mixed $value): ?array
    {
        $value = $value instanceof JsonData ? $value->getValue() : $value;
        return is_array($value) && $value ? $value : null;
    }

    private function asset(mixed $value): ?Asset
    {
        $asset = $value instanceof ElementQueryInterface ? $value->one() : $value;
        return $asset instanceof Asset ? $asset : null;
    }

    private function settings(): Settings
    {
        /** @var Settings */
        return Plugin::getInstance()->getSettings();
    }
}
