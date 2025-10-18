<?php

namespace App\Services;

use GuzzleHttp\Client;
use Symfony\Component\DomCrawler\Crawler;

class ScrapeService
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client([
            'timeout' => 20,
            'headers' => [
                'User-Agent' => 'EmailCrawler/1.0 (+contact: youremail@example.com)'
            ],
        ]);
    }

    public function search(string $query, int $count): array
    {
        $urls = [];

        $googleKey = env('GOOGLE_API_KEY');
        $cseId = env('GOOGLE_CSE_ID');

        if (!$googleKey || !$cseId) {
            return []; // no provider configured
        }

        $remaining = $count;
        $start = 1;
        while ($remaining > 0) {
            $num = min(10, $remaining);
            $res = $this->client->get('https://www.googleapis.com/customsearch/v1', [
                'query' => [
                    'key' => $googleKey,
                    'cx' => $cseId,
                    'q' => $query,
                    'num' => $num,
                    'start' => $start,
                ]
            ]);
            $json = json_decode($res->getBody()->getContents(), true);
            $items = $json['items'] ?? [];
            foreach ($items as $it) {
                $urls[] = $it['link'];
            }
            $got = count($items);
            if ($got === 0)
                break;
            $remaining -= $got;
            $start += $got;
        }

        // clean + limit
        $urls = array_values(array_unique($urls));
        return array_slice($urls, 0, $count);
    }

    public function fetchHtml(string $url): ?string
    {
        try {
            $res = $this->client->get($url);
            $ct = $res->getHeaderLine('Content-Type');
            if (!str_contains($ct, 'text/html')) {
                return null;
            }
            return (string) $res->getBody();
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function extractEmails(string $html): array
    {
        $emails = [];

        // A) mailto: links
        try {
            $crawler = new Crawler($html);
            $crawler->filter('a[href^="mailto:"]')->each(function ($node) use (&$emails) {
                $href = $node->attr('href');
                if ($href) {
                    $emails[] = urldecode(preg_replace('/^mailto:/i', '', $href));
                }
            });
        } catch (\Throwable $e) {
        }

        // B) raw emails in HTML
        $regex = '/[a-zA-Z0-9._%+\-]{1,64}@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/';
        preg_match_all($regex, $html, $matches);
        $raw = $matches[0] ?? [];

        $all = array_values(array_unique(array_map('trim', array_merge($emails, $raw))));
        // tiny noise filter
        $all = array_values(array_filter($all, function ($e) {
            return strlen($e) <= 254
                && !str_contains($e, '.png')
                && !str_contains($e, '.jpg')
                && !str_contains($e, '.jpeg')
                && !str_contains($e, '.gif');
        }));

        return $all;
    }
}