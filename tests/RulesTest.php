<?php

/**
 * Tests for the SEO rules. No dependencies: run with `php tests/RulesTest.php`.
 */

require __DIR__ . '/../src/helpers/Rules.php';

use martinsmith\seo23point4\helpers\Rules;

$failures = 0;
$count = 0;
function check(string $name, mixed $expected, mixed $actual): void
{
    global $failures, $count;
    $count++;
    if ($expected !== $actual) {
        $failures++;
        echo "FAIL: $name\n  expected: " . var_export($expected, true) . "\n  actual:   " . var_export($actual, true) . "\n";
    }
}

$site = 'Deans Court Chambers';

// fixAmp
check('fixAmp single', 'A & B', Rules::fixAmp('A &amp; B'));
check('fixAmp double-encoded', 'A & B', Rules::fixAmp('A &amp;amp; B'));
check('fixAmp null', null, Rules::fixAmp(null));

// Raw title order
check('override wins', 'Blog', Rules::rawTitle('Blog', 'Own', 'Parent', 'Entry', false));
check('own title', 'Own', Rules::rawTitle(null, 'Own', 'Parent', 'Entry', false));
check('auto-built from ancestor', 'Care Quality Commission | Professional Discipline', Rules::rawTitle(null, null, 'Professional Discipline', 'Care Quality Commission', false));
check('entry title fallback', 'Contact Us', Rules::rawTitle(null, null, null, 'Contact Us', false));
check('homepage skips entry title', null, Rules::rawTitle(null, null, null, 'Homepage', true));
check('custom inherited separator', 'Child – Parent', Rules::rawTitle(null, null, 'Parent', 'Child', false, ' – '));

// Full title
check('site name after', 'Contact Us | Deans Court Chambers', Rules::fullTitle('Contact Us', $site, 'afterTitle', false));
check('site name before', 'Deans Court Chambers | Contact Us', Rules::fullTitle('Contact Us', $site, 'beforeTitle', false));
check('no site name', 'Contact Us', Rules::fullTitle('Contact Us', $site, 'noSiteName', false));
check('empty position defaults to after', 'Contact Us | Deans Court Chambers', Rules::fullTitle('Contact Us', $site, '', false));
check('homepage gets no suffix', 'Deans Court Chambers - Manchester and Preston', Rules::fullTitle('Deans Court Chambers - Manchester and Preston', $site, 'afterTitle', true));
check('homepage title without the site name gets suffix', 'Barristers in Manchester | Deans Court Chambers', Rules::fullTitle('Barristers in Manchester', $site, 'afterTitle', true));
check('title equal to site name', $site, Rules::fullTitle($site, $site, 'afterTitle', false));
check('headline mentioning the site still gets suffix', 'Fiona Horlick QC joins Deans Court Chambers | Deans Court Chambers', Rules::fullTitle('Fiona Horlick QC joins Deans Court Chambers', $site, 'afterTitle', false));

// Inheritance picks the nearest non-empty value
check('nearest ancestor wins', 'Parent', Rules::inherit([null, 'Parent', 'Grandparent']));
check('skips empty to grandparent', 'Grandparent', Rules::inherit(['', null, 'Grandparent']));
check('nothing to inherit', null, Rules::inherit([null, '']));

// Inherited schema
$parent = ['@context' => 'https://schema.org', '@type' => 'Service', '@id' => 'https://x.test/parent#service', 'name' => 'Parent', 'url' => 'https://x.test/parent', 'provider' => ['@id' => 'https://x.test/#org']];
$child = Rules::inheritSchema($parent, 'Child', 'https://x.test/parent/child');
check('schema name replaced', 'Child', $child['name']);
check('schema url replaced', 'https://x.test/parent/child', $child['url']);
check('schema @id keeps fragment', 'https://x.test/parent/child#service', $child['@id']);
check('schema other keys kept', $parent['provider'], $child['provider']);
check('schema key order kept', array_keys($parent), array_keys($child));
check('schema @id without fragment', 'https://x.test/c', Rules::inheritSchema(['@id' => 'https://x.test/p'], 'C', 'https://x.test/c')['@id']);
check('schema without @id', false, array_key_exists('@id', Rules::inheritSchema(['@type' => 'Service'], 'C', 'https://x.test/c')));

// Breadcrumbs
$crumbs = Rules::breadcrumbList([['Home', 'https://x.test/'], ['Areas', 'https://x.test/areas'], ['Family', 'https://x.test/areas/family']]);
check('breadcrumb type', 'BreadcrumbList', $crumbs['@type']);
check('breadcrumb positions', [1, 2, 3], array_column($crumbs['itemListElement'], 'position'));
check('breadcrumb last item', ['@type' => 'ListItem', 'position' => 3, 'name' => 'Family', 'item' => 'https://x.test/areas/family'], $crumbs['itemListElement'][2]);
check('crumb name uses the title', 'Family', Rules::crumbName('Family', 'areas/family'));
check('crumb name falls back to the readable slug', 'Why Choose Us', Rules::crumbName('', 'why-choose-us'));
check('crumb name falls back on a nested path', 'Employment Law', Rules::crumbName(null, 'areas/employment-law'));
check('crumb name is empty only with no title and no uri', '', Rules::crumbName(null, null));

echo $failures ? "\n$failures of $count checks failed\n" : "All $count checks passed\n";
exit($failures ? 1 : 0);
