<?php

namespace martinsmith\seo23point4;

use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\elements\Entry;
use craft\events\RegisterTemplateRootsEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\web\twig\variables\CraftVariable;
use craft\web\UrlManager;
use craft\web\View;
use martinsmith\seo23point4\models\Settings;
use martinsmith\seo23point4\services\Seo;
use martinsmith\seo23point4\services\Sitemap;
use martinsmith\seo23point4\twig\Extension;
use martinsmith\seo23point4\variables\SeoVariable;
use Twig\Markup;
use yii\base\Event;

/**
 * 23point4 SEO
 *
 * @property-read Seo $seo
 * @property-read Sitemap $sitemap
 * @method Settings getSettings()
 */
class Plugin extends BasePlugin
{
    public const HANDLE = 'seo-23point4';

    public string $schemaVersion = '1.0.0';

    public static function config(): array
    {
        return [
            'components' => [
                'seo' => Seo::class,
                'sitemap' => Sitemap::class,
            ],
        ];
    }

    public function init(): void
    {
        parent::init();

        if (Craft::$app->getRequest()->getIsConsoleRequest()) {
            $this->controllerNamespace = 'martinsmith\\seo23point4\\console\\controllers';
        }

        Event::on(CraftVariable::class, CraftVariable::EVENT_INIT, function(Event $event) {
            $event->sender->set('seo', SeoVariable::class);
        });

        Event::on(View::class, View::EVENT_REGISTER_SITE_TEMPLATE_ROOTS, function(RegisterTemplateRootsEvent $event) {
            $event->roots[self::HANDLE] = __DIR__ . '/templates';
        });

        Craft::$app->onInit(function() {
            Craft::$app->getView()->registerTwigExtension(new Extension());
        });

        // Prepended, so catch-all rules registered by other plugins (e.g. redirect managers) can't claim these URLs.
        Event::on(UrlManager::class, UrlManager::EVENT_REGISTER_SITE_URL_RULES, function(RegisterUrlRulesEvent $event) {
            $settings = $this->getSettings();
            $rules = [];
            if ($settings->sitemap) {
                $rules['sitemap.xml'] = self::HANDLE . '/sitemap/index';
                if ($settings->redirectSeomaticSitemaps) {
                    $rules['<seomaticSitemap:sitemaps-[^/]+\.xml>'] = self::HANDLE . '/sitemap/seomatic';
                }
            }
            if ($settings->robotsTxt) {
                $rules['robots.txt'] = self::HANDLE . '/sitemap/robots';
            }
            $event->rules = $rules + $event->rules;
        });
    }

    /**
     * Renders the SEO tags for a page, using the site's own template when `headTemplate` is set.
     */
    public function renderHead(?Entry $entry = null, array $overrides = []): Markup
    {
        $seo = $this->seo->resolve($entry, $overrides);
        $template = $this->getSettings()->headTemplate ?: self::HANDLE . '/_head';
        $html = Craft::$app->getView()->renderTemplate($template, ['seo' => $seo, 'entry' => $entry], View::TEMPLATE_MODE_SITE);
        return new Markup($html, Craft::$app->charset);
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }
}
