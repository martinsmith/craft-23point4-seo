<?php

namespace martinsmith\seo23point4\console\controllers;

use Craft;
use craft\console\Controller;
use craft\fieldlayoutelements\CustomField;
use craft\helpers\Console;
use craft\models\FieldLayoutTab;
use martinsmith\seo23point4\Plugin;
use yii\console\ExitCode;

/**
 * Setup helpers for 23point4 SEO.
 */
class SetupController extends Controller
{
    /** @var bool List the changes without saving them */
    public bool $dryRun = false;

    /** @var string Comma-separated section handles to skip */
    public string $skip = '';

    public function options($actionID): array
    {
        return array_merge(parent::options($actionID), ['dryRun', 'skip']);
    }

    /**
     * Adds an "SEO" tab with On Page SEO and Hide From Sitemap to every entry type in a section with URLs.
     */
    public function actionEntryTypes(): int
    {
        $settings = Plugin::getInstance()->getSettings();
        $fields = Craft::$app->getFields();
        $page = $fields->getFieldByHandle($settings->pageFieldHandle);
        $hide = $fields->getFieldByHandle($settings->hideFromSitemapFieldHandle);
        if (!$page) {
            $this->stderr("The {$settings->pageFieldHandle} field doesn't exist. Install the plugin first.\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        $skip = array_filter(array_map('trim', explode(',', $this->skip)));
        $entries = Craft::$app->getEntries();
        $done = [];

        foreach ($entries->getAllSections() as $section) {
            $siteSettings = $section->getSiteSettings();
            $hasUrls = (bool)array_filter($siteSettings, fn($s) => $s->hasUrls);
            if (!$hasUrls || in_array($section->handle, $skip, true)) {
                continue;
            }
            foreach ($section->getEntryTypes() as $type) {
                if (isset($done[$type->id])) {
                    continue;
                }
                $done[$type->id] = true;
                $layout = $type->getFieldLayout();
                if ($layout->getFieldById($page->id)) {
                    $this->stdout("  skip  {$section->handle} / {$type->handle} (already has SEO)\n");
                    continue;
                }
                if ($this->dryRun) {
                    $this->stdout("  would add  {$section->handle} / {$type->handle}\n", Console::FG_YELLOW);
                    continue;
                }
                $tab = new FieldLayoutTab(['layout' => $layout, 'name' => 'SEO']);
                $tab->setElements(array_filter([
                    new CustomField($page, ['width' => 100]),
                    $hide ? new CustomField($hide, ['width' => 50]) : null,
                ]));
                $layout->setTabs(array_merge($layout->getTabs(), [$tab]));
                $type->setFieldLayout($layout);
                if ($entries->saveEntryType($type)) {
                    $this->stdout("  added {$section->handle} / {$type->handle}\n", Console::FG_GREEN);
                } else {
                    $this->stderr("  FAILED {$section->handle} / {$type->handle}: " . json_encode($type->getErrors()) . "\n", Console::FG_RED);
                }
            }
        }

        return ExitCode::OK;
    }
}
