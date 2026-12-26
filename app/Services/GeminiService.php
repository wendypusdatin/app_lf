<?php

namespace App\Services;

use App\Models\AiMessage;
use App\Services\Gemini\GeminiClientService;
use App\Services\Gemini\GeminiSessionService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class GeminiService
{
    public function __construct(
        private readonly GeminiSessionService $sessionService,
        private readonly GeminiClientService $clientService
    ) {}

    /**
     * @param  array{mime: string, data: string, name?: string, extracted_text?: string}|null  $fileAttachment
     *
     * @throws ValidationException
     * @throws RuntimeException
     */
    public function sendMessage(
        int $userId,
        string $prompt,
        ?int $sessionId = null,
        ?int $templateId = null,
        ?array $fileAttachment = null
    ): AiMessage {
        $cleanPrompt = $this->validateAndSanitizePrompt($userId, $prompt, $sessionId, $templateId);

        $session = $this->sessionService->resolveSession(
            userId: $userId,
            sessionId: $sessionId,
            templateId: $templateId,
            initialPrompt: $cleanPrompt
        );

        $fileLabel = $fileAttachment['name'] ?? 'Lampiran File';
        $storedLabel = $fileAttachment !== null
            ? "[Lampiran: {$fileLabel}]\n" . $cleanPrompt
            : $cleanPrompt;

        $this->sessionService->storeUserMessage($session, $storedLabel);

        $effectivePrompt = $cleanPrompt;
        if ($fileAttachment !== null && ! empty($fileAttachment['extracted_text'])) {
            $effectivePrompt .= "\n\nDATA MENTAH DARI FILE ({$fileLabel}):\n" . $fileAttachment['extracted_text'];
        }

        $payload = $this->clientService->buildPayload($session, $effectivePrompt);

        if ($fileAttachment !== null && empty($fileAttachment['extracted_text']) && ! empty($fileAttachment['data'])) {
            $lastIndex = count($payload['contents'] ?? []) - 1;
            if ($lastIndex >= 0) {
                $payload['contents'][$lastIndex]['parts'][] = [
                    'inlineData' => [
                        'mimeType' => $fileAttachment['mime'] ?: 'application/octet-stream',
                        'data' => $fileAttachment['data'],
                    ],
                ];
            }
        }

        $responseData = $this->clientService->generateContent($payload);
        $rawReplyText = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (empty($rawReplyText)) {
            throw new RuntimeException('Gemini AI tidak mengembalikan teks balasan.');
        }

        return $this->sessionService->storeModelReply($session, $rawReplyText, $responseData);
    }

    public function formatSafeHtml(string $markdownText): string
    {
        return $this->clientService->formatSafeHtml($markdownText);
    }

    /**
     * @throws ValidationException
     */
    private function validateAndSanitizePrompt(
        int $userId,
        string $prompt,
        ?int $sessionId,
        ?int $templateId
    ): string {
        $validated = Validator::make([
            'user_id' => $userId,
            'prompt' => trim($prompt),
            'session_id' => $sessionId,
            'template_id' => $templateId,
        ], [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'prompt' => ['required', 'string', 'min:1', 'max:25000'],
            'session_id' => ['nullable', 'integer', 'exists:ai_sessions,id'],
            'template_id' => ['nullable', 'integer', 'exists:ai_templates,id'],
        ])->validate();

        return strip_tags($validated['prompt']);
    }
}
