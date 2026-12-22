<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class DeviceControllerTest extends WebTestCase
{
    public function testIndexListsTheXdjRr(): void
    {
        $client = self::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.device-list', 'Pioneer XDJ-RR');
        self::assertSelectorExists('.device-list a[href="/devices/xdj-rr"]');
    }

    public function testDevicePageEmbedsDeviceDataAndApiUrl(): void
    {
        $client = self::createClient();
        $crawler = $client->request('GET', '/devices/xdj-rr');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'XDJ-RR Test Run');
        self::assertSelectorExists('.steps .key', 'The steps are trusted HTML and must not be escaped.');
        self::assertSame('/api/devices/xdj-rr/checks', $crawler->filter('main[data-checklist]')->attr('data-api-url'));
        self::assertStringContainsString('--map-areas: "d1 sc d2" "d1 mx d2"', (string) $crawler->filter('#mapScroller')->attr('style'));

        $data = json_decode($crawler->filter('#device-data')->text(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('xdj-rr', $data['slug']);
        self::assertCount(6, $data['modes']);
        self::assertCount(4, $data['map']['panels']);
    }

    public function testDeviceDataCannotCloseTheScriptElement(): void
    {
        $client = self::createClient();
        $client->request('GET', '/devices/xdj-rr');

        $content = (string) $client->getResponse()->getContent();
        $json = substr($content, (int) strpos($content, '<script type="application/json" id="device-data">'));
        $json = substr($json, 0, (int) strpos($json, '</script>'));

        // Hints hold <b> tags; inside the JSON they must arrive hex-escaped, never as a raw "<"
        self::assertStringNotContainsString('<b>', $json);
        self::assertStringContainsString(trim(json_encode('<b>', \JSON_HEX_TAG | \JSON_THROW_ON_ERROR), '"'), $json);
    }

    public function testUnknownDeviceIs404(): void
    {
        $client = self::createClient();
        $client->request('GET', '/devices/no-such-device');

        self::assertResponseStatusCodeSame(404);
    }
}
