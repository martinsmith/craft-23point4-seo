<?php

namespace martinsmith\seo23point4\migrations;

use Craft;
use craft\base\FieldInterface;
use craft\db\Migration;
use craft\elements\GlobalSet;
use craft\fieldlayoutelements\CustomField;
use craft\fieldlayoutelements\Heading;
use craft\fields\Assets;
use craft\fields\ContentBlock;
use craft\fields\Json;
use craft\fields\Lightswitch;
use craft\fields\PlainText;
use craft\fields\RadioButtons;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;

/**
 * Creates the SEO fields and the Generic SEO global set, matching the Altius Lifts prototype.
 * Anything that already exists (by handle) is left untouched, so existing sites keep their fields.
 */
class Install extends Migration
{
    public function safeUp(): bool
    {
        // Project config changes coming from another environment already contain the fields.
        if (Craft::$app->getProjectConfig()->getIsApplyingExternalChanges()) {
            return true;
        }

        $seoMetaTitle = $this->field(PlainText::class, 'seoMetaTitle', 'Meta Title (SEO)', [
            'instructions' => 'Recommended max 49 characters. The site name is added automatically.',
        ]);
        $seoMetaDescription = $this->field(PlainText::class, 'seoMetaDescription', 'Meta Description (SEO)', [
            'instructions' => 'Recommended max 156 characters for search engine results.',
            'multiline' => true,
        ]);
        $ogMetaTitle = $this->field(PlainText::class, 'ogMetaTitle', 'OG Title', [
            'instructions' => 'Recommended max 60 characters for social sharing (Open Graph).',
        ]);
        $ogMetaDescription = $this->field(PlainText::class, 'ogMetaDescription', 'OG Description', [
            'instructions' => 'Recommended max 110 characters for social sharing (Open Graph).',
            'multiline' => true,
        ]);
        $plainText = $this->field(PlainText::class, 'plainText', 'Plain Text');
        $singleImage = $this->field(Assets::class, 'singleImage', 'Single Image', [
            'maxRelations' => 1,
            'sources' => '*',
            'selectionLabel' => 'Add Image',
            'viewMode' => 'thumbs',
        ]);
        $schema = $this->field(Json::class, 'schema', 'Schema');
        $siteNamePosition = $this->field(RadioButtons::class, 'siteNamePosition', 'Site Name Position', [
            'options' => [
                ['label' => 'No Site Name', 'value' => 'noSiteName', 'default' => ''],
                ['label' => 'Before Title -', 'value' => 'beforeTitle', 'default' => ''],
                ['label' => '- After Title', 'value' => 'afterTitle', 'default' => '1'],
            ],
        ]);
        $this->field(Lightswitch::class, 'hideFromSiteMap', 'Hide From Sitemap', [
            'instructions' => 'Sometimes there is a need to discourage Search Engines from finding pages.',
            'onLabel' => 'Remove from the Sitemap',
            'offLabel' => 'Include in the Sitemap',
        ]);

        $openGraph = $this->contentBlock('openGraph', 'Open Graph', [
            [$ogMetaTitle, 'ogTitle', 'Open Graph title (og:title)'],
            [$ogMetaDescription, 'ogDescription', 'Open Graph description'],
            [$singleImage, 'ogImage', 'Open Graph Image'],
            [$plainText, 'twitterTag', 'Twitter account (twitter:site), e.g. @handle'],
        ]);
        $this->contentBlock('onPageSeo', 'On Page SEO', [
            [$seoMetaTitle, 'pageSeoMetaTitle', 'Page Meta Title'],
            [$seoMetaDescription, 'pageMetaDescription', 'Page Meta Description'],
            [$openGraph, null, null],
            [$schema, null, null],
        ]);
        $siteSeo = $this->contentBlock('siteSeo', 'Site SEO', [
            [$plainText, 'siteName', 'Site Name', 25],
            [$seoMetaTitle, 'genericSeoMetaTitle', 'Generic SEO Meta Title', 75],
            [$seoMetaDescription, 'genericMetaDescription', 'Generic Meta Description'],
            [$siteNamePosition, null, 'Site Name Position'],
            [$schema, 'businessSchema', 'Business Schema'],
            [$openGraph, 'genericOpenGraph', 'Generic Open Graph'],
            'Technical',
            [$plainText, 'canonicalTag', 'Canonical Tag', 50],
            [$plainText, 'siteMap', 'Sitemap', 50],
        ]);

        $this->globalSet('gbl_genericSeo', 'Generic SEO', $siteSeo);

        return true;
    }

    public function safeDown(): bool
    {
        // Fields and content are left in place on uninstall.
        return true;
    }

    private function field(string $class, string $handle, string $name, array $config = []): FieldInterface
    {
        $fields = Craft::$app->getFields();
        if ($existing = $fields->getFieldByHandle($handle)) {
            return $existing;
        }
        $field = $fields->createField(['type' => $class, 'handle' => $handle, 'name' => $name] + $config);
        if (!$fields->saveField($field)) {
            throw new \RuntimeException("Couldn't create the $handle field: " . json_encode($field->getErrors()));
        }
        return $field;
    }

    /**
     * @param array $elements [field, handle override, label, width] rows, or a string for a heading
     */
    private function contentBlock(string $handle, string $name, array $elements): FieldInterface
    {
        $fields = Craft::$app->getFields();
        if ($existing = $fields->getFieldByHandle($handle)) {
            return $existing;
        }

        /** @var ContentBlock $field */
        $field = $fields->createField(['type' => ContentBlock::class, 'handle' => $handle, 'name' => $name]);
        $layout = $field->getFieldLayout();
        $tab = new FieldLayoutTab(['layout' => $layout, 'name' => 'Content']);
        $tab->setElements(array_map(function($row) {
            if (is_string($row)) {
                return new Heading(['heading' => $row]);
            }
            [$f, $handleOverride, $label] = $row;
            return new CustomField($f, array_filter([
                'handle' => $handleOverride,
                'label' => $label,
                'width' => $row[3] ?? 100,
            ], fn($v) => $v !== null));
        }, $elements));
        $layout->setTabs([$tab]);
        $field->setFieldLayout($layout);

        if (!$fields->saveField($field)) {
            throw new \RuntimeException("Couldn't create the $handle field: " . json_encode($field->getErrors()));
        }
        return $field;
    }

    private function globalSet(string $handle, string $name, FieldInterface $siteSeo): void
    {
        $globals = Craft::$app->getGlobals();
        if ($globals->getSetByHandle($handle)) {
            return;
        }
        $set = new GlobalSet(['name' => $name, 'handle' => $handle]);
        $layout = new FieldLayout(['type' => GlobalSet::class]);
        $tab = new FieldLayoutTab(['layout' => $layout, 'name' => 'SEO']);
        $tab->setElements([new CustomField($siteSeo)]);
        $layout->setTabs([$tab]);
        $set->setFieldLayout($layout);
        if (!$globals->saveSet($set)) {
            throw new \RuntimeException("Couldn't create the $handle global set: " . json_encode($set->getErrors()));
        }
    }
}
