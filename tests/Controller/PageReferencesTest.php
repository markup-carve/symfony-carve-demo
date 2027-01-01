<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * A page shows several separately rendered texts. Their ids must not collide, and every link and
 * label must reach its target.
 */
final class PageReferencesTest extends WebTestCase
{
    /** Attributes that hold one or more ids of the same document, separated by spaces. */
    private const ID_ATTRIBUTES = [
        'aria-activedescendant', 'aria-controls', 'aria-describedby', 'aria-details', 'aria-errormessage',
        'aria-flowto', 'aria-labelledby', 'aria-owns', 'commandfor', 'for', 'form', 'headers', 'list', 'popovertarget',
    ];

    /** @return iterable<string, array{string}> */
    public static function routes(): iterable
    {
        $pages = require dirname(__DIR__, 2).'/config/demo_pages.php';
        foreach (array_keys($pages) as $name) {
            yield $name => [$name];
        }
    }

    #[DataProvider('routes')]
    public function testEveryIdIsUniqueAndEveryReferenceHasATarget(string $route): void
    {
        $client = static::createClient();
        $client->request('GET', $client->getContainer()->get('router')->generate($route));

        self::assertResponseIsSuccessful();
        self::assertSame([], self::problems((string) $client->getResponse()->getContent()));
    }

    public function testTheFormPreviewKeepsItsPartsApart(): void
    {
        $client = static::createClient();
        $client->request('POST', $client->getContainer()->get('router')->generate('form'), ['article' => [
            'title' => 'T',
            'body' => "{#article_title}\nIntro.\n\n{#same}\nBody.\n",
            'comment' => "{#same}\nComment.\n",
        ]]);

        self::assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('<p>Body.</p>', preg_replace('/ id="[^"]*"/', '', $html));
        self::assertStringContainsString('<p>Comment.</p>', preg_replace('/ id="[^"]*"/', '', $html));
        self::assertSame([], self::problems($html));
    }

    #[TestWith(['<p id="a"></p><p id="a"></p>', 'duplicate id: a'])]
    #[TestWith(['<a href="#a">x</a>', 'href without a target: a'])]
    #[TestWith(['<p id="a" aria-labelledby="a b"></p>', 'aria-labelledby without a target: b'])]
    #[TestWith(['<div aria-controls="a"></div>', 'aria-controls without a target: a'])]
    #[TestWith(['<label for="a">x</label>', 'for without a target: a'])]
    public function testTheCheckReportsAProblem(string $html, string $problem): void
    {
        self::assertSame([$problem], self::problems('<!DOCTYPE html><body>'.$html));
    }

    public function testTheCheckAcceptsEncodedFragmentsAndEscapedExamples(): void
    {
        $html = '<h1 id="Größe"><a href="#Gr%C3%B6%C3%9Fe">x</a></h1><a href="#">top</a><code>&lt;a href="#b"&gt;</code>';

        self::assertSame([], self::problems('<!DOCTYPE html><meta charset="utf-8"><body>'.$html));
    }

    /** @return list<string> */
    private static function problems(string $html): array
    {
        $crawler = new Crawler($html);
        $ids = $crawler->filterXPath('//*[@id]')->extract(['id']);
        $problems = [];
        foreach (array_count_values($ids) as $id => $count) {
            if ($count > 1) {
                $problems[] = "duplicate id: {$id}";
            }
        }
        $references = [];
        foreach ($crawler->filterXPath('//*[starts-with(@href, "#")]')->extract(['href']) as $href) {
            $references[] = ['href', rawurldecode(substr($href, 1))];
        }
        foreach (self::ID_ATTRIBUTES as $attribute) {
            foreach ($crawler->filterXPath("//*[@{$attribute}]")->extract([$attribute]) as $value) {
                foreach (preg_split('/\s+/', $value, flags: PREG_SPLIT_NO_EMPTY) as $id) {
                    $references[] = [$attribute, $id];
                }
            }
        }
        foreach ($references as [$attribute, $id]) {
            if ($id !== '' && ! in_array($id, $ids, true)) {
                $problems[] = "{$attribute} without a target: {$id}";
            }
        }

        return $problems;
    }
}
