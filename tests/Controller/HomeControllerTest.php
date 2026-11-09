<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomeControllerTest extends WebTestCase
{
    public function testHomeUsesProgressusLayout(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertPageTitleSame('Accueil | Cola & Gingembre');
        self::assertSelectorTextContains('h1', 'Cola & Gingembre');
        self::assertSelectorExists('nav a[href="/"]');
        self::assertSelectorExists('link[href="/progressus/assets/css/main.css"]');
        self::assertSelectorExists('img[src="/progressus/assets/images/cola-gingembre.svg"]');
        self::assertSelectorExists('script[src="/progressus/assets/js/boutique.js"][defer]');
        self::assertSelectorTextContains('footer', 'Cola & Gingembre');
        self::assertSelectorNotExists('body > script[src*="jquery"]');
        self::assertSelectorTextContains('nav a[aria-current="page"]', 'Accueil');

        $client->clickLink('Nos boissons');
        self::assertResponseIsSuccessful();
        self::assertPageTitleSame('Nos boissons | Cola & Gingembre');
        self::assertSelectorCount(2, 'article.drink-card');
        self::assertSelectorTextContains('nav a[aria-current="page"]', 'Nos boissons');

        $client->clickLink('À propos');
        self::assertResponseIsSuccessful();
        self::assertPageTitleSame('À propos | Cola & Gingembre');
        self::assertSelectorTextContains('h1', 'À propos');
        self::assertSelectorTextContains('nav a[aria-current="page"]', 'À propos');
    }
}
