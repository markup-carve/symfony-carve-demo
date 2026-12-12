<?php

declare(strict_types=1);

namespace App\Tests;

use MarkupCarve\Carve\Ast\Node\Document;
use MarkupCarve\Carve\Carve;
use MarkupCarve\Carve\Option\HeadingIds;
use MarkupCarve\Carve\Options;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class Upgrade021Test extends WebTestCase
{
    public function testTypedEngineExamplesAndAstContractAreVisible(): void
    {
        $client = static::createClient();
        $client->request('GET', '/service');
        self::assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('AST contract 3.0', $html);
        self::assertStringContainsString('&quot;astVersion&quot;: &quot;3.0&quot;', $html);
        self::assertStringContainsString('&quot;id&quot;: null', $html);
        self::assertStringContainsString('HeadingIds::AsciiLower', $html);
        self::assertStringContainsString('&lt;h1 id=&quot;enum-option&quot;&gt;Enum option&lt;/h1&gt;', $html);

        $tree = Carve::parse('= Identity');
        self::assertInstanceOf(Document::class, $tree);
        self::assertSame('3.0', $tree->astVersion);
        self::assertNull($tree->id);
        self::assertSame('<h1 id="enum-option">Enum option</h1>', Carve::render('= Enum option', new Options(sections: false, headingIds: HeadingIds::AsciiLower)));
    }

    public function testLongArrowSourceIsShownAsLiteralTextAndRendersAsPunctuation(): void
    {
        $client = static::createClient();
        $client->request('GET', '/syntax');
        self::assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('literal --&gt;, ==&gt;, &lt;==&gt; and &lt;=&gt;', $html);
        self::assertStringContainsString('literal →, ⇒, ⇔ and &lt;=&gt;', $html);
    }
}
