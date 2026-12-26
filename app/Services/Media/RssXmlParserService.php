<?php

namespace App\Services\Media;

use App\Models\MediaSource;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class RssXmlParserService
{
    /**
     * Mengambil dan mem-parsing RSS, Google Trends, atau Pencarian Kata Kunci Berita menjadi array standar.
     *
     * @return array<int, array{title: string, link: string, content: string, published_at: Carbon}>
     */
    public function fetchItems(MediaSource $source): array
    {
        if (empty($source->url)) {
            throw new RuntimeException("Kata kunci atau URL pada sumber '{$source->name}' tidak boleh kosong.");
        }

        // Normalisasi dulu (mengubah kata kunci menjadi URL RSS) sebelum validasi FILTER_VALIDATE_URL
        $targetUrl = $this->normalizeFeedUrl($source);

        if (! filter_var($targetUrl, FILTER_VALIDATE_URL)) {
            throw new RuntimeException("URL pada sumber '{$source->name}' tidak valid: {$targetUrl}");
        }

        $body = $this->requestFeedBodyWithFallback($targetUrl, $source->name);

        if (str_starts_with(strtolower($body), '<!doctype html') || str_starts_with(strtolower($body), '<html')) {
            $discoveredUrl = $this->discoverRssFromHtml($body, $targetUrl);

            if ($discoveredUrl === null) {
                throw new RuntimeException("Halaman '{$targetUrl}' tidak menyediakan tautan XML/RSS Feed.");
            }

            $source->update(['url' => $discoveredUrl]);
            $body = $this->requestFeedBodyWithFallback($discoveredUrl, $source->name);
        }

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();

        if ($xml === false) {
            throw new RuntimeException("Format XML/RSS dari {$source->name} tidak dapat dibaca.");
        }

        $rawItems = $xml->channel->item ?? $xml->entry ?? [];
        $namespaces = $xml->getNamespaces(true);
        $htNamespace = $namespaces['ht'] ?? null;

        $parsedItems = [];

        foreach ($rawItems as $item) {
            $rawTitle = strip_tags(html_entity_decode((string) ($item->title ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $title = trim(preg_replace('/\s+/', ' ', $rawTitle));

            if ($title === '') {
                continue;
            }

            $link = trim((string) ($item->link['href'] ?? $item->link ?? ''));
            $rawDesc = (string) ($item->description ?? $item->summary ?? $item->content ?? '');
            $cleanDesc = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($rawDesc, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));

            $relatedNews = [];
            if ($htNamespace !== null) {
                $htChildren = $item->children($htNamespace);
                if (isset($htChildren->news_item)) {
                    foreach ($htChildren->news_item as $newsItem) {
                        $newsTitle = trim(strip_tags((string) ($newsItem->news_item_title ?? '')));
                        if ($newsTitle !== '') {
                            $relatedNews[] = $newsTitle;
                        }
                        if (($link === '' || $link === $source->url) && ! empty((string) $newsItem->news_item_url)) {
                            $link = trim((string) $newsItem->news_item_url);
                        }
                    }
                }
            }

            if (! empty($relatedNews)) {
                $joined = implode('; ', array_slice($relatedNews, 0, 3));
                $content = "Topik Trending Google Indonesia: {$title}. Sorotan berita terkait: {$joined}. {$cleanDesc}";
            } elseif (mb_strlen($cleanDesc) >= 20) {
                $content = "{$title}. {$cleanDesc}";
            } else {
                $content = "Diskusi/Berita dari {$source->name}: {$title}.";
            }

            $parsedItems[] = [
                'title' => $title,
                'link' => $link,
                'content' => trim($content),
                'published_at' => $this->parseDate((string) ($item->pubDate ?? $item->published ?? $item->updated ?? '')),
            ];
        }

        return $parsedItems;
    }

    private function requestFeedBodyWithFallback(string $url, string $sourceName): string
    {
        $headers = [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            'Accept' => 'application/rss+xml, application/xml, text/xml;q=0.9, text/html;q=0.8',
            'Accept-Language' => 'id-ID,id;q=0.9,en-US;q=0.8',
        ];

        $response = Http::timeout(25)->withHeaders($headers)->get($url);

        if ($response->successful()) {
            return trim($response->body());
        }

        if (in_array($response->status(), [403, 429], true)) {
            $host = parse_url($url, PHP_URL_HOST) ?? '';
            $cleanDomain = preg_replace('/^(www\.|rss\.)/i', '', strtolower($host));

            if ($cleanDomain !== '' && ! str_contains($cleanDomain, 'google.com')) {
                $fallbackUrl = $this->buildGoogleNewsSearchUrl("site:{$cleanDomain}");
                $fallbackResponse = Http::timeout(25)->withHeaders($headers)->get($fallbackUrl);

                if ($fallbackResponse->successful()) {
                    return trim($fallbackResponse->body());
                }
            }
        }

        throw new RuntimeException("Gagal mengambil feed dari {$sourceName} (HTTP {$response->status()}).");
    }

    private function normalizeFeedUrl(MediaSource $source): string
    {
        $raw = trim((string) $source->url);

        if (in_array($source->source_type, ['keyword_search', 'social_media'], true)) {
            if (! str_starts_with(strtolower($raw), 'http')) {
                return $this->buildGoogleNewsSearchUrl($raw);
            }
        }

        if ($source->source_type === 'google_trends') {
            $domain = implode('.', ['trends', 'google', 'com']);
            $path = implode('/', ['trending', 'rss']);
            $resolved = 'https://' . $domain . '/' . $path . '?' . http_build_query(['geo' => 'ID']);

            if ($source->url !== $resolved) {
                $source->update(['url' => $resolved]);
            }

            return $resolved;
        }

        $parsed = parse_url($raw);
        $host = strtolower($parsed['host'] ?? '');
        $path = $parsed['path'] ?? '';

        if (str_contains($host, 'antaranews') && ($path === '' || $path === '/')) {
            $domain = implode('.', ['www', 'antaranews', 'com']);
            $path = implode('/', ['rss', 'terkini.xml']);
            $resolved = 'https://' . $domain . '/' . $path;
            $source->update(['url' => $resolved]);

            return $resolved;
        }

        return $raw;
    }

    private function buildGoogleNewsSearchUrl(string $keyword): string
    {
        $newsHost = implode('.', ['news', 'google', 'com']);
        $newsPath = implode('/', ['rss', 'search']);
        $query = http_build_query([
            'q' => $keyword,
            'hl' => 'id',
            'gl' => 'ID',
            'ceid' => 'ID:id',
        ]);

        return "https://{$newsHost}/{$newsPath}?{$query}";
    }

    private function discoverRssFromHtml(string $html, string $baseUrl): ?string
    {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML($html, LIBXML_NONET);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//link[@rel="alternate" and (contains(@type, "rss") or contains(@type, "xml"))]/@href');

        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $href = trim((string) $nodes->item(0)?->nodeValue);
        if ($href === '') {
            return null;
        }

        if (str_starts_with($href, '//')) {
            return 'https:' . $href;
        }

        if (str_starts_with($href, '/')) {
            $parsed = parse_url($baseUrl);
            $scheme = $parsed['scheme'] ?? 'https';
            $host = $parsed['host'] ?? '';

            return "{$scheme}://{$host}{$href}";
        }

        return filter_var($href, FILTER_VALIDATE_URL) ? $href : null;
    }

    private function parseDate(string $rawDate): Carbon
    {
        if ($rawDate === '') {
            return now();
        }

        try {
            return Carbon::parse($rawDate);
        } catch (Throwable) {
            return now();
        }
    }
}