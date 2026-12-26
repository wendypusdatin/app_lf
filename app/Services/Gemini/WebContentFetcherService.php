<?php

namespace App\Services\Gemini;

use Illuminate\Support\Facades\Http;
use Throwable;

class WebContentFetcherService
{
    /**
     * Menghasilkan daftar terstruktur (maksimal 12 item) untuk ditampilkan sebagai checklist di GUI Workspace.
     *
     * @return array<int, array{title: string, link: string, description: string, source_domain: string}>
     */
    public function searchStructuredItems(string $userQuery, string $trustedDomains = '', int $limit = 12): array
    {
        $domains = [];
        if (preg_match_all('/\b([a-z0-9\-]+\.(?:go\.id|or\.id|ac\.id|co\.id|id|com|org|net))\b/i', $userQuery, $dMatch)) {
            $domains = array_merge($domains, $dMatch[1]);
        }
        if (trim($trustedDomains) !== '') {
            foreach (explode(',', $trustedDomains) as $d) {
                $cleanD = strtolower(trim($d));
                if ($cleanD !== '') {
                    $domains[] = $cleanD;
                }
            }
        }

        $domains = array_values(array_unique(array_map('strtolower', $domains)));

        $cleanKeywords = preg_replace('/\b(sekarang|sudah|saya|upgrade|fitur|kamu|dengan|menyertakan|info|dari|sumber|coba|cari|apakah|bisa|tolong|carikan|lagi|link|apa|saja)\b/iu', ' ', $userQuery) ?? $userQuery;
        $cleanKeywords = trim(preg_replace('/\s+/u', ' ', $cleanKeywords) ?? $cleanKeywords);
        $baseQuery = mb_substr($cleanKeywords !== '' ? $cleanKeywords : $userQuery, 0, 120);

        $targetSite = ! empty($domains) ? $domains[0] : '';
        if ($targetSite !== '' && substr_count($targetSite, '.') === 2 && str_ends_with($targetSite, '.go.id')) {
            $googleQuery = 'site:www.' . $targetSite . ' ' . $baseQuery;
        } else {
            $googleQuery = $targetSite !== '' ? "site:{$targetSite} {$baseQuery}" : $baseQuery;
        }

        $googleHost = implode('.', ['news', 'google', 'com']);
        $googleNewsUrl = "https://{$googleHost}/rss/search?q=" . urlencode($googleQuery) . '&hl=id&gl=ID&ceid=ID:id';
        $items = $this->fetchRssItems($googleNewsUrl, $domains);

        if (empty($items) && $targetSite !== '') {
            $fallbackQuery = "site:{$targetSite} {$baseQuery}";
            $fallbackUrl = "https://{$googleHost}/rss/search?q=" . urlencode($fallbackQuery) . '&hl=id&gl=ID&ceid=ID:id';
            $items = $this->fetchRssItems($fallbackUrl, $domains);
        }

        return array_slice($items, 0, $limit);
    }
    public function extractWebContextFromText(string $text, string $trustedDomains = '', int $maxUrls = 3): string
    {
        $blocks = [];

        if (preg_match_all('/https?:\/\/[^\s<>"\'\)\]]+/iu', $text, $matches)) {
            $urls = array_slice(array_values(array_unique($matches[0])), 0, $maxUrls);
            foreach ($urls as $url) {
                $cleanUrl = rtrim($url, '.,;:!?');
                if (! $this->isSafePublicUrl($cleanUrl)) {
                    continue;
                }
                $content = $this->fetchReadableText($cleanUrl);
                if ($content !== '') {
                    $blocks[] = "### SUMBER ARTIKEL / LINK: {$cleanUrl}\n{$content}";
                }
            }
        }

        if (empty($blocks)) {
            return '';
        }

        return "\n\n=== ISI REFERENSI TAUTAN ===\n" . implode("\n\n", $blocks) . "\n=== AKHIR REFERENSI ===";
    }

    /**
     * @param  array<int, string>  $allowedDomains
     * @return array<int, array{title: string, link: string, description: string, source_domain: string}>
     */
    private function fetchRssItems(string $rssUrl, array $allowedDomains = []): array
    {
        try {
            $response = Http::withoutVerifying()
                ->connectTimeout(8)
                ->timeout(12)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0 Safari/537.36',
                    'Accept' => 'application/rss+xml, application/xml, text/xml, */*',
                ])
                ->get($rssUrl);

            if (! $response->successful()) {
                return [];
            }

            $xml = @simplexml_load_string((string) $response->body(), 'SimpleXMLElement', LIBXML_NOCDATA);
            if (! $xml || ! isset($xml->channel->item)) {
                return [];
            }

            $results = [];
            foreach ($xml->channel->item as $item) {
                $title = trim(strip_tags((string) ($item->title ?? '')));
                $link = trim((string) ($item->link ?? ''));
                $desc = trim(strip_tags((string) ($item->description ?? '')));
                $sourceUrl = trim((string) ($item->source['url'] ?? ''));

                if ($title === '' || $link === '') {
                    continue;
                }

                $linkHost = strtolower((string) parse_url($link, PHP_URL_HOST));
                $sourceHost = strtolower((string) parse_url($sourceUrl, PHP_URL_HOST));
                $effectiveHost = $sourceHost !== '' ? $sourceHost : $linkHost;

                if (! empty($allowedDomains)) {
                    $matched = false;
                    foreach ($allowedDomains as $domain) {
                        $inHost = ($effectiveHost === $domain || str_ends_with($effectiveHost, '.' . $domain));
                        $inText = str_contains(mb_strtolower($title . ' ' . $desc), $domain);
                        if ($inHost || $inText) {
                            $matched = true;
                            $effectiveHost = $sourceHost !== '' ? $sourceHost : $domain;
                            break;
                        }
                    }
                    if (! $matched) {
                        continue;
                    }
                }

                $results[] = [
                    'title' => $title,
                    'link' => $sourceUrl !== '' ? $sourceUrl : $link,
                    'description' => mb_substr(preg_replace('/\s+/u', ' ', $desc) ?? $desc, 0, 500),
                    'source_domain' => $effectiveHost,
                ];
            }

            usort($results, function (array $a, array $b): int {
                $aNat = str_starts_with($a['source_domain'], 'www.') ? 0 : 1;
                $bNat = str_starts_with($b['source_domain'], 'www.') ? 0 : 1;

                return $aNat <=> $bNat;
            });

            return $results;
        } catch (Throwable) {
            return [];
        }
    }

    private function fetchReadableText(string $url): string
    {
        try {
            $response = Http::withoutVerifying()
                ->connectTimeout(6)
                ->timeout(12)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; EkinerjaAiBot/1.0)',
                    'Accept' => 'text/html,application/xhtml+xml,text/plain;q=0.9',
                ])
                ->get($url);

            if (! $response->successful()) {
                return '';
            }

            $html = (string) $response->body();
            if (trim($html) === '') {
                return '';
            }

            $cleaned = preg_replace('/<(script|style|nav|footer|header|aside|svg|noscript)\b[^>]*>[\s\S]*?<\/\1>/iu', ' ', $html) ?? $html;
            $plain = html_entity_decode(strip_tags($cleaned), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $normalized = trim(preg_replace('/\s+/u', ' ', $plain) ?? $plain);

            return mb_substr($normalized, 0, 8000);
        } catch (Throwable) {
            return '';
        }
    }

    private function isSafePublicUrl(string $url): bool
    {
        $parsed = parse_url($url);
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true) || str_ends_with($host, '.local')) {
            return false;
        }

        $ip = @gethostbyname($host);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            $isPrivate = filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            ) === false;

            if ($isPrivate) {
                return false;
            }
        }

        return true;
    }
}
