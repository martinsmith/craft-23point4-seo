<?php

namespace martinsmith\seo23point4\services;

use Craft;
use craft\base\Component;
use craft\elements\Entry;
use craft\helpers\UrlHelper;
use martinsmith\seo23point4\models\Settings;
use martinsmith\seo23point4\Plugin;

/**
 * Lists the URLs for /sitemap.xml: every live entry in a section with URLs on the current site,
 * minus excluded sections, excluded entry types and entries hidden from the sitemap.
 */
class Sitemap extends Component
{
    /**
     * @return array<array{loc: string, lastmod: string}>
     */
    public function urls(): array
    {
        /** @var Settings $settings */
        $settings = Plugin::getInstance()->getSettings();
        $siteId = Craft::$app->getSites()->getCurrentSite()->id;

        $sectionIds = [];
        foreach (Craft::$app->getEntries()->getAllSections() as $section) {
            $siteSettings = $section->getSiteSettings()[$siteId] ?? null;
            if ($siteSettings?->hasUrls && !in_array($section->handle, $settings->sitemapExcludeSections, true)) {
                $sectionIds[] = $section->id;
            }
        }

        $urls = [];
        foreach ($settings->sitemapExtraUris as $uri) {
            $urls[] = ['loc' => UrlHelper::siteUrl($uri), 'lastmod' => (new \DateTime())->format('Y-m-d')];
        }
        if (!$sectionIds) {
            return $urls;
        }

        $query = Entry::find()->sectionId($sectionIds)->siteId($siteId)->status('live');
        if ($settings->sitemapExcludeTypes) {
            $query->type(array_merge(['not'], $settings->sitemapExcludeTypes));
        }
        $hideHandle = $settings->hideFromSitemapFieldHandle;
        if ($hideHandle && Craft::$app->getFields()->getFieldByHandle($hideHandle)) {
            $query->$hideHandle(false);
        }

        foreach ($query->all() as $entry) {
            if ($url = $entry->getUrl()) {
                $urls[] = ['loc' => $url, 'lastmod' => $entry->dateUpdated?->format('Y-m-d') ?? ''];
            }
        }
        return $urls;
    }
}
