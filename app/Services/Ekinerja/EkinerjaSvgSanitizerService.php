<?php

namespace App\Services\Ekinerja;

class EkinerjaSvgSanitizerService
{
    public function sanitize(string $svg, string $dayLabel, string $title, string $theme = 'light'): string
    {
        $trimmed = trim($svg);

        $svgStart = stripos($trimmed, '<svg');
        if ($svgStart === false) {
            return $this->buildFallback($dayLabel, $title, $theme);
        }

        $trimmed = substr($trimmed, $svgStart);
        $svgEnd = strripos($trimmed, '</svg>');
        if ($svgEnd !== false) {
            $trimmed = substr($trimmed, 0, $svgEnd + 6);
        } else {
            $trimmed = preg_replace('/<[^>]*$/', '', $trimmed) ?? $trimmed;
            $trimmed .= '</svg>';
        }

        $trimmed = preg_replace('/<script[\s\S]*?<\/script>/i', '', $trimmed) ?? $trimmed;
        $trimmed = preg_replace('/<foreignObject[\s\S]*?<\/foreignObject>/i', '', $trimmed) ?? $trimmed;
        $trimmed = preg_replace('/\son\w+\s*=\s*["\'][^"\']*["\']/i', '', $trimmed) ?? $trimmed;
        $trimmed = preg_replace('/&(?!(amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/i', '&amp;', $trimmed) ?? $trimmed;

        $svgNs = 'http://' . 'www.w3.org/2000/svg';

        $trimmed = preg_replace_callback('/^<svg\b([^>]*)>/i', function (array $matches) use ($svgNs): string {
            $attrs = $matches[1];
            $attrs = preg_replace('/\b(xmlns|viewBox|width|height|preserveAspectRatio)\s*=\s*["\'][^"\']*["\']/i', '', $attrs) ?? $attrs;
            $attrs = trim($attrs);

            return '<svg xmlns="' . $svgNs . '" viewBox="0 0 1200 675" width="1200" height="675" preserveAspectRatio="xMidYMid meet"' . ($attrs !== '' ? ' ' . $attrs : '') . '>';
        }, $trimmed, 1) ?? $trimmed;

        $prev = \libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        $valid = $doc->loadXML($trimmed);
        \libxml_clear_errors();
        \libxml_use_internal_errors($prev);

        if (! $valid || ! $doc->documentElement) {
            return $this->buildFallback($dayLabel, $title, $theme);
        }

        $saved = $doc->saveXML($doc->documentElement);

        return is_string($saved) && str_contains($saved, '<rect')
            ? $saved
            : $this->buildFallback($dayLabel, $title, $theme);
    }

    public function buildFallback(string $dayLabel, string $title, string $theme = 'light'): string
    {
        $safeDate = htmlspecialchars($dayLabel, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $safeTitle = htmlspecialchars(mb_substr($title, 0, 85), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $svgNs = 'http://' . 'www.w3.org/2000/svg';
        $isLight = $theme === 'light';

        $bg = $isLight ? '#f1f5f9' : '#1e1e1e';
        $cardBg = $isLight ? '#ffffff' : '#252526';
        $stroke = $isLight ? '#cbd5e1' : '#333333';
        $textColor = $isLight ? '#0f172a' : '#10b981';

        return <<<SVG
<svg xmlns="{$svgNs}" viewBox="0 0 1200 675" width="1200" height="675" preserveAspectRatio="xMidYMid meet">
  <rect x="0" y="0" width="1200" height="675" fill="{$bg}"/>
  <rect x="0" y="0" width="1200" height="42" fill="#1e2430"/>
  <text x="20" y="27" fill="#ffffff" font-family="Arial, sans-serif" font-size="14" font-weight="bold">Enterprise System Console — {$safeTitle}</text>
  <rect x="20" y="60" width="1160" height="590" rx="6" fill="{$cardBg}" stroke="{$stroke}"/>
  <text x="44" y="102" fill="{$textColor}" font-family="monospace" font-size="14">TANGGAL: {$safeDate} | STATUS OPERASIONAL: NORMAL / TERVERIFIKASI</text>
</svg>
SVG;
    }
}
