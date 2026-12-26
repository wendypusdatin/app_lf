<?php /* > */

namespace App\Services\AiTemplate;

use DOMDocument;

class AiTemplateSectionMerger
{
    /**
     * @return array<string, string>
     */
    public function extractSectionHeadings(string $html): array
    {
        $options = [
            'new_section' => 'Tambah Bab Baru (Otomatis Sebelum Kesimpulan)',
        ];

        if (preg_match_all('/<h([23])[^>]*>(.*?)<\/h\1>/isu', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $idx => $m) {
                $cleanTitle = trim(strip_tags($m[2]));
                if ($cleanTitle !== '') {
                    $options["section_{$idx}"] = "Perdalam Bagian: {$cleanTitle}";
                }
            }
        }

        return $options;
    }

    public function mergeContent(
        string $existingHtml,
        string $newContentHtml,
        string $targetSectionKey = 'new_section'
    ): string {
        $balancedNewHtml = $this->closeUnclosedHtmlTags($newContentHtml);

        // MODE 1: Memperdalam ISI di dalam bagian tertentu (ubah heading baru menjadi sub-bab <h4>)
        if (str_starts_with($targetSectionKey, 'section_')) {
            $targetIndex = (int) substr($targetSectionKey, strlen('section_'));

            if (preg_match_all('/<h([23])[^>]*>(.*?)<\/h\1>/isu', $existingHtml, $matches, PREG_OFFSET_CAPTURE)) {
                if (isset($matches[0][$targetIndex])) {
                    $nextIndex = $targetIndex + 1;
                    $insertOffset = isset($matches[0][$nextIndex])
                        ? (int) $matches[0][$nextIndex][1]
                        : strlen($existingHtml);

                    $subSectionHtml = preg_replace(
                        '/<h[23]([^>]*)>\s*(?:\d+(?:\.\d+)*\.?\s*)?(.*?)<\/h[23]>/isu',
                        '<h4$1>$2</h4>',
                        $balancedNewHtml
                    ) ?? $balancedNewHtml;

                    $before = substr($existingHtml, 0, $insertOffset);
                    $after = substr($existingHtml, $insertOffset);

                    return $this->renumberAllMainHeadings(
                        rtrim($before) . "\n\n" . trim($subSectionHtml) . "\n\n" . ltrim($after)
                    );
                }
            }
        }

        // MODE 2: Tambah Bab Baru tepat SEBELUM bab Kesimpulan/Penutup
        $conclusionPattern = '/<h([23])[^>]*>\s*(?:\d+\.?\s*)?(?:Kesimpulan|Penutup|Evaluasi|Rekomendasi Akhir|Ringkasan Akhir|Conclusion)[^<]*<\/h\1>/iu';

        if (preg_match_all($conclusionPattern, $existingHtml, $cMatches, PREG_OFFSET_CAPTURE)) {
            $lastIdx = count($cMatches[0]) - 1;
            $offset = (int) $cMatches[0][$lastIdx][1];

            $beforeConclusion = substr($existingHtml, 0, $offset);
            $conclusionAndAfter = substr($existingHtml, $offset);

            return $this->renumberAllMainHeadings(
                rtrim($beforeConclusion) . "\n\n" . trim($balancedNewHtml) . "\n\n" . ltrim($conclusionAndAfter)
            );
        }

        return $this->renumberAllMainHeadings(
            rtrim($existingHtml) . "\n\n" . trim($balancedNewHtml)
        );
    }

    /**
     * Mengurutkan ulang seluruh bab utama (<h2> atau <h3>) menjadi 1., 2., 3., 4., 5... dari atas ke bawah.
     */
    public function renumberAllMainHeadings(string $html): string
    {
        if (! preg_match_all('/<h([23])([^>]*)>(.*?)<\/h\1>/isu', $html, $matches, PREG_SET_ORDER)) {
            return $html;
        }

        $hasH2 = false;
        foreach ($matches as $m) {
            if ($m[1] === '2') {
                $hasH2 = true;
                break;
            }
        }
        $mainTag = $hasH2 ? '2' : '3';

        $counter = 1;

        return (string) preg_replace_callback(
            '/<h' . $mainTag . '([^>]*)>(.*?)<\/h' . $mainTag . '>/isu',
            function (array $m) use (&$counter, $mainTag): string {
                $attrs = $m[1];
                $inner = trim($m[2]);

                $cleanTitle = preg_replace('/^(?:<[^>]+>\s*)*\d+(?:\.\d+)*\.?\s*/u', '', $inner) ?? $inner;

                $numbered = "<h{$mainTag}{$attrs}>{$counter}. {$cleanTitle}</h{$mainTag}>";
                $counter++;

                return $numbered;
            },
            $html
        );
    }

    private function closeUnclosedHtmlTags(string $htmlFragment): string
    {
        $trimmed = trim($htmlFragment);
        if ($trimmed === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $prevErrors = libxml_use_internal_errors(true);

        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="ekinerja-frag-wrap">'
            . $trimmed
            . '</div></body></html>';

        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        $wrapper = $dom->getElementById('ekinerja-frag-wrap');
        if (! $wrapper) {
            return $trimmed;
        }

        $output = '';
        foreach ($wrapper->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output) !== '' ? trim($output) : $trimmed;
    }
}
