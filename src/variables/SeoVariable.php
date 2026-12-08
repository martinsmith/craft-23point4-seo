<?php

namespace martinsmith\seo23point4\variables;

use craft\elements\Entry;
use martinsmith\seo23point4\models\SeoData;
use martinsmith\seo23point4\Plugin;
use Twig\Markup;

/**
 * `craft.seo` — resolved SEO values for templates that write their own tags.
 *
 * {% set seo = craft.seo.data(entry) %}  {{ seo.title }}  {{ seo.description }}
 */
class SeoVariable
{
    public function data(?Entry $entry = null, array $overrides = []): SeoData
    {
        return Plugin::getInstance()->seo->resolve($entry, $overrides);
    }

    public function head(?Entry $entry = null, array $overrides = []): Markup
    {
        return Plugin::getInstance()->renderHead($entry, $overrides);
    }

    public function title(?Entry $entry = null, array $overrides = []): string
    {
        return $this->data($entry, $overrides)->title;
    }

    public function description(?Entry $entry = null, array $overrides = []): string
    {
        return $this->data($entry, $overrides)->description;
    }
}
