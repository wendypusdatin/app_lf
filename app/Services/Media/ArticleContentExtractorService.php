<?php

namespace App\Services\Media;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class ArticleContentExtractorService
{
    /**
     * Mengambil isi paragraf berita lengkap dari URL artikel asli.
     * Jika gagal atau terblokir, mengembalikan fallback ringkasan RSS.
     */
    public function extractFullText(?string $url, string $fallbackContent): string
    {
        if (empty($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return $fallbackContent;
        }

        // Lewati jika URL masih mengarah ke redirect Google News
        if (str_contains(strtolower($url), 'https://google.com')) {
            return $fallbackContent;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml',
                ])
                ->get($url);

            if ($response->failed()) {
                return $fallbackContent;
            }

            $html = $response->body();
            if (empty($html)) {
                return $fallbackContent;
            }

            libxml_use_internal_errors(true);
            $dom = new DOMDocument();
            $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET);
            libxml_clear_errors();

            $xpath = new DOMXPath($dom);

            // Hapus elemen script, style, nav, footer, header agar teks bersih
            foreach ($xpath->query('//script|//style|//nav|//footer|//header|//aside') as $noise) {
                $noise->parentNode?->removeChild($noise);
            }

            $paragraphs = [];
            $nodes = $xpath->query('//article//p | //div[contains(@class, "content") or contains(@class, "article") or contains(@class, "detail")]//p | //p');

            if ($nodes !== false) {
                foreach ($nodes as $p) {
                    $text = trim(preg_replace('/\s+/', ' ', strip_tags($p->textContent ?? '')));
                    if (mb_strlen($text) >= 45 && ! str_contains(strtolower($text), 'baca juga')) {
                        $paragraphs[] = $text;
                    }
                }
            }

            $uniqueParagraphs = array_unique($paragraphs);
            $fullText = implode("\n\n", array_slice($uniqueParagraphs, 0, 12));

            if (mb_strlen($fullText) > mb_strlen($fallbackContent) + 80) {
                return Str::limit($fullText, 12000);
            }
        } catch (Throwable) {
            return $fallbackContent;
        }

        return $fallbackContent;
    }
}
