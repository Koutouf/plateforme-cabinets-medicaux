<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;

/**
 * Changement de langue (français par défaut, anglais, arabe). Testé sur la page de connexion, qui n'utilise pas la base.
 */
class LangueTest extends WebTestCase
{
    public function testLeSiteEstEnFrancaisParDefaut(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');

        self::assertSelectorExists('html[lang="fr"][dir="ltr"]');
        self::assertSelectorTextContains('main h1', 'Connexion');
    }

    public function testAnglais(): void
    {
        $client = $this->clientEnLangue('en');
        $client->request('GET', '/login');

        self::assertSelectorExists('html[lang="en"][dir="ltr"]');
        self::assertSelectorTextContains('main h1', 'Log in');
    }

    public function testArabeDeDroiteAGauche(): void
    {
        $client = $this->clientEnLangue('ar');
        $client->request('GET', '/login');

        self::assertSelectorExists('html[lang="ar"][dir="rtl"]');
        self::assertSelectorExists('link[href*="bootstrap.rtl.min.css"]');
        self::assertSelectorTextContains('main h1', 'تسجيل الدخول');
    }

    public function testUneLangueInconnueEstIgnoree(): void
    {
        $client = static::createClient();
        $client->getCookieJar()->set(new Cookie('langue', '../../etc/passwd'));
        $client->request('GET', '/login');
        self::assertSelectorExists('html[lang="fr"]');

        $client->request('POST', '/langue/de');
        self::assertResponseStatusCodeSame(404);
    }

    public function testPasDeRedirectionVersUnAutreSite(): void
    {
        $client = static::createClient();
        $client->request('POST', '/langue/en', server: ['HTTP_REFERER' => 'http://localhost.pirate.example/']);

        self::assertResponseRedirects('/');
    }

    private function clientEnLangue(string $code): KernelBrowser
    {
        $client = static::createClient();
        $client->request('POST', '/langue/'.$code, server: ['HTTP_REFERER' => 'http://localhost/']);
        self::assertResponseRedirects('http://localhost/');

        return $client;
    }
}
