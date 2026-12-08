<?php

namespace martinsmith\seo23point4\controllers;

use Craft;
use craft\helpers\UrlHelper;
use craft\web\Controller;
use martinsmith\seo23point4\models\Settings;
use martinsmith\seo23point4\Plugin;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class SitemapController extends Controller
{
    protected array|bool|int $allowAnonymous = true;

    public function actionIndex(): Response
    {
        $xml = new \XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        foreach (Plugin::getInstance()->sitemap->urls() as $url) {
            $xml->startElement('url');
            $xml->writeElement('loc', $url['loc']);
            if ($url['lastmod'] !== '') {
                $xml->writeElement('lastmod', $url['lastmod']);
            }
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endDocument();

        $response = Craft::$app->getResponse();
        $response->format = Response::FORMAT_RAW;
        $response->getHeaders()->set('Content-Type', 'application/xml; charset=UTF-8');
        $response->content = $xml->outputMemory();
        return $response;
    }

    public function actionSeomatic(): Response
    {
        return $this->redirect(UrlHelper::siteUrl('sitemap.xml'), 301);
    }

    public function actionRobots(): Response
    {
        /** @var Settings $settings */
        $settings = Plugin::getInstance()->getSettings();
        if (!$settings->robotsTxt) {
            throw new NotFoundHttpException();
        }

        if (in_array(Craft::$app->env, $settings->productionEnvironments, true)) {
            $lines = ['User-agent: *', 'Allow: /'];
            $cpTrigger = Craft::$app->getConfig()->getGeneral()->cpTrigger;
            if ($cpTrigger) {
                $lines[] = 'Disallow: /' . trim($cpTrigger, '/') . '/';
            }
            if ($settings->sitemap) {
                $lines[] = 'Sitemap: ' . UrlHelper::siteUrl('sitemap.xml');
            }
        } else {
            $lines = ['User-agent: *', 'Disallow: /'];
        }

        $response = Craft::$app->getResponse();
        $response->format = Response::FORMAT_RAW;
        $response->getHeaders()->set('Content-Type', 'text/plain; charset=UTF-8');
        $response->content = implode("\n", $lines) . "\n";
        return $response;
    }
}
