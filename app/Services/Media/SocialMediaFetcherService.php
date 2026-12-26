<?php

namespace App\Services\Media;

use App\Models\MediaSource;
use Illuminate\Support\Carbon;

class SocialMediaFetcherService
{
    public function __construct(
        private readonly RssXmlParserService $rssParser
    ) {}

    /**
     * Menarik postingan & diskusi publik terkini dari X (Twitter), TikTok, atau kanal sosial media
     * melalui jembatan RSS tanpa memerlukan API Key berbayar.
     *
     * @return array<int, array{title: string, link: string, content: string, published_at: Carbon}>
     */
    public function fetchSocialItems(MediaSource $source): array
    {
        $rawInput = trim((string) $source->url);
        $sourceName = strtolower(trim((string) $source->name));

        $bridgeSource = clone $source;
        $bridgeSource->source_type = 'keyword_search';
        $bridgeSource->url = $this->buildSocialBridgeQuery($rawInput, $sourceName);

        return $this->rssParser->fetchItems($bridgeSource);
    }

    private function buildSocialBridgeQuery(string $input, string $sourceName): string
    {
        $combined = strtolower($input . ' ' . $sourceName);

        if (str_contains($combined, 'x.com') || str_contains($combined, 'twitter') || str_contains($combined, 'diskusi x')) {
            return '(site:x.com OR site:twitter.com) (Kemensos OR Bansos OR MBG OR Kopdes OR pemerintah)';
        }

        if (str_contains($combined, 'tiktok')) {
            return 'site:tiktok.com (Kemensos OR Bansos OR MBG OR Kopdes OR pemerintah)';
        }

        if (str_contains($combined, 'instagram')) {
            return 'site:instagram.com (Kemensos OR Bansos OR MBG OR Kopdes OR pemerintah)';
        }

        $topic = $input !== '' && ! str_starts_with(strtolower($input), 'http')
            ? $input
            : 'Kemensos OR Bansos OR MBG OR Kopdes OR pemerintah';

        return "(site:x.com OR site:tiktok.com OR site:instagram.com) ({$topic})";
    }
}