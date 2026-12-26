<?php

namespace App\Services\AiTemplate;

use App\Models\AiTemplate;
use App\Services\Gemini\GeminiClientService;
use App\Services\Gemini\WebContentFetcherService;
use RuntimeException;

class AiTemplateStudioService
{
    public function __construct(
        private readonly GeminiClientService $clientService,
        private readonly AiTemplateArchitectService $architect,
        private readonly AiTemplateVisualPromptBuilder $visualBuilder,
        private readonly AiTemplateSectionMerger $sectionMerger,
        private readonly WebContentFetcherService $webFetcher
    ) {}

    public function draftSixElementsFromTopic(string $topicOrGoal, string $category = 'Umum & Produktivitas'): array
    {
        return $this->architect->draftSixElements($topicOrGoal, $category);
    }

    public function recommendOutputStructure(array $elements): array
    {
        return $this->architect->recommendStructure($elements);
    }

    public function extractSectionHeadings(string $html): array
    {
        return $this->sectionMerger->extractSectionHeadings($html);
    }

    public function mergeDeepenedResult(string $existingHtml, string $newContentHtml, string $targetSectionKey = 'new_section'): string
    {
        return $this->sectionMerger->mergeContent($existingHtml, $newContentHtml, $targetSectionKey);
    }

    public function executeTemplate(AiTemplate $template, string $inputData, array $overrideWidgets = [], string $overrideCustomStructure = ''): string
    {
        @set_time_limit(300);

        $widgets = ! empty($overrideWidgets) ? $overrideWidgets : ($template->output_widgets ?? []);
        $customStructure = trim($overrideCustomStructure) !== '' ? trim($overrideCustomStructure) : trim((string) $template->custom_output_structure);

        $params = is_array($template->parameters) ? $template->parameters : [];
        $temp = (float) ($params['temperature'] ?? 0.35);
        $maxTokens = max(8192, (int) ($params['max_tokens'] ?? 8192));
        $depth = (string) ($params['output_depth'] ?? 'standard');
        $dataMode = (string) ($params['data_source_mode'] ?? 'strict_input');

        $depthInstruction = match ($depth) {
            'concise' => 'Tulis secara ringkas, padat, dan langsung ke poin inti (setara 1 halaman eksekutif).',
            'deep' => 'Tulis secara mendalam, rinci, dan tuntas dengan penjabaran teknis/strategis pada setiap bab.',
            default => 'Tulis dengan kedalaman seimbang, terstruktur, dan jelas pada setiap bab.',
        };

        $webReferenceBlock = $this->webFetcher->extractWebContextFromText($inputData);

        $sourceInstruction = $dataMode === 'general_knowledge'
            ? 'Anda boleh memperkaya analisis dengan pengetahuan umum yang relevan serta isi referensi tautan lampiran selama tetap dalam ruang lingkup template.'
            : 'MODE DATA KETAT & REFERENSI TAUTAN: Gunakan HANYA angka, skor, fakta pada {input_data} serta isi tautan artikel yang dilampirkan pengguna. Dilarang mengarang statistik di luar data tersebut, dan cantumkan URL sumber jika merujuk tautan.';

        $visualBlock = $this->visualBuilder->buildVisualInstructions($widgets);
        $structureBlock = $customStructure !== '' ? "\nKERANGKA / STRUKTUR BAGIAN YANG WAJIB DIIKUTI:\n{$customStructure}\n" : '';

        $prompt = "Jalankan instruksi sistem dan kerangka template berikut terhadap {input_data} pengguna secara lengkap dari bab pertama hingga bab penutup.\n"
            . "- Kedalaman Output: {$depthInstruction}\n"
            . "- Kebijakan Sumber Data: {$sourceInstruction}\n"
            . "{$visualBlock}\n{$structureBlock}\n"
            . "ATURAN OUTPUT:\n"
            . "- Keluarkan langsung potongan HTML bersih (<h2>, <h3>, <p>, <ul>, <ol>, <li>, <table>, <div>, <strong>, <svg>) tanpa blok kode markdown dan tanpa tag <html>/<body>/<script>.\n"
            . "- Cukup 1 kotak Ringkasan Eksekutif di bagian paling atas lalu lanjutkan ke bab utama (1., 2., 3., dst.) sampai tuntas.\n\n"
            . "DATA INPUT PENGGUNA ({input_data}):\n\"{$inputData}\"{$webReferenceBlock}";

        $res = $this->clientService->generateContent([
            'systemInstruction' => ['parts' => [['text' => $template->compileSystemInstruction()]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'temperature' => max(0.0, min(1.5, $temp)),
                'maxOutputTokens' => $maxTokens,
            ],
        ]);

        $raw = (string) ($res['candidates'][0]['content']['parts'][0]['text'] ?? '');
        if (trim($raw) === '') {
            throw new RuntimeException('Gemini AI tidak mengembalikan hasil eksekusi template.');
        }

        $sanitized = $this->sanitizeRichOutputHtml($raw);

        return $this->sectionMerger->renumberAllMainHeadings($sanitized);
    }

    public function deepenExecutionResult(AiTemplate $template, string $inputData, string $existingResultHtml, string $followUpInstruction = '', string $targetSectionKey = 'new_section', string $targetSectionTitle = ''): string
    {
        @set_time_limit(300);

        $isInside = $targetSectionKey !== 'new_section' && trim($targetSectionTitle) !== '';
        $directive = trim($followUpInstruction) !== '' ? "Arahan khusus pengguna: \"{$followUpInstruction}\"" : 'Perdalam pembahasan ke aspek detail berikutnya.';

        $taskSpec = $isInside
            ? "Perdalam HANYA isi di dalam bagian \"{$targetSectionTitle}\". JANGAN membuat nomor bab utama baru (<h2>/<h3> ber-nomor) dan JANGAN menulis ulang judul bagian maupun kesimpulan; langsung tulis paragraf/sub-poin/tabel lanjutan di dalam bagian tersebut."
            : 'Susun 1 bab baru (diawali heading <h2> atau <h3>) yang menyambung logis dari hasil sebelumnya, TANPA menulis kesimpulan penutup.';

        $prompt = "Template: \"{$template->name}\" | Data Input: \"{$inputData}\"\n\nHasil yang SUDAH ADA:\n{$existingResultHtml}\n\nTUGAS: {$taskSpec}\n{$directive}\n\nKeluarkan HANYA potongan HTML bersih tanpa blok markdown dan tanpa <script>.";

        $res = $this->clientService->generateContent([
            'systemInstruction' => ['parts' => [['text' => $template->compileSystemInstruction()]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => ['temperature' => 0.35, 'maxOutputTokens' => 8192],
        ]);

        return $this->sanitizeRichOutputHtml((string) ($res['candidates'][0]['content']['parts'][0]['text'] ?? ''));
    }

    public function sanitizeRichOutputHtml(string $raw): string
    {
        $clean = trim($raw);
        $fence = chr(96) . chr(96) . chr(96);
        $clean = preg_replace('/^' . $fence . '[a-z]*\s*/i', '', $clean) ?? $clean;
        $clean = preg_replace('/\s*' . $fence . '$/', '', $clean) ?? $clean;
        $clean = preg_replace('/<script\b[^>]*>[\s\S]*?<\/script>/i', '', $clean) ?? $clean;
        $clean = preg_replace('/\son\w+\s*=\s*["\'][^"\']*["\']/i', '', $clean) ?? $clean;

        return trim($clean);
    }
}
