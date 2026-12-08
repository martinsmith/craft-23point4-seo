<?php

namespace martinsmith\seo23point4\twig;

use craft\elements\Entry;
use martinsmith\seo23point4\Plugin;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;

/**
 * `{{ seoHead() }}` renders the SEO tags for the current page. It picks up `entry`, and the optional
 * template overrides `pageTitle` and `pageDesc`, from the template context.
 */
class Extension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('seoHead', [$this, 'head'], ['needs_context' => true, 'is_safe' => ['html']]),
        ];
    }

    public function head(array $context, ?Entry $entry = null, array $overrides = []): Markup
    {
        $entry ??= ($context['entry'] ?? null) instanceof Entry ? $context['entry'] : null;
        $overrides += array_filter([
            'title' => $context['pageTitle'] ?? null,
            'description' => $context['pageDesc'] ?? null,
        ]);
        return Plugin::getInstance()->renderHead($entry, $overrides);
    }
}
