<?php

namespace App\Services\Gemini;

use App\Models\AiMessage;
use App\Models\AiSession;
use App\Models\AiTemplate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GeminiSessionService
{
    /**
     * Mengambil sesi milik user (Anti-IDOR) atau membuat sesi baru jika sessionId null.
     *
     * @throws ValidationException
     */
    public function resolveSession(
        int $userId,
        ?int $sessionId,
        ?int $templateId,
        string $initialPrompt
    ): AiSession {
        if ($sessionId !== null) {
            $session = AiSession::where('id', $sessionId)
                ->where('user_id', $userId)
                ->first();

            if (! $session) {
                throw ValidationException::withMessages([
                    'session_id' => 'Sesi percakapan tidak ditemukan atau Anda tidak memiliki akses.',
                ]);
            }

            return $session;
        }

        $activeTemplate = null;
        if ($templateId !== null) {
            $activeTemplate = AiTemplate::where('id', $templateId)
                ->where('is_active', true)
                ->first();
        }

        return AiSession::create([
            'user_id' => $userId,
            'ai_template_id' => $activeTemplate?->id,
            'title' => Str::limit($initialPrompt, 60),
            'context_data' => [
                'model' => config('services.gemini.model'),
            ],
        ]);
    }

    /**
     * Menyimpan pesan dari user ke tabel ai_messages.
     */
    public function storeUserMessage(AiSession $session, string $cleanPrompt): AiMessage
    {
        return AiMessage::create([
            'ai_session_id' => $session->id,
            'role' => 'user',
            'content' => $cleanPrompt,
            'metadata' => [
                'ip' => request()->ip(),
                'char_count' => mb_strlen($cleanPrompt),
            ],
        ]);
    }

    /**
     * Menyimpan balasan dari Gemini AI ke tabel ai_messages secara transaksional.
     */
    public function storeModelReply(AiSession $session, string $rawReplyText, array $responseData): AiMessage
    {
        return DB::transaction(function () use ($session, $rawReplyText, $responseData) {
            $session->touch();

            return AiMessage::create([
                'ai_session_id' => $session->id,
                'role' => 'model',
                'content' => $rawReplyText,
                'metadata' => [
                    'model' => config('services.gemini.model'),
                    'finish_reason' => $responseData['candidates'][0]['finishReason'] ?? null,
                    'usage' => $responseData['usageMetadata'] ?? null,
                ],
            ]);
        });
    }

    /**
     * Mengambil riwayat pesan terakhir dalam satu sesi untuk konteks percakapan.
     */
    public function getRecentHistory(AiSession $session, int $limit = 20): Collection
    {
        return AiMessage::where('ai_session_id', $session->id)
            ->orderBy('id', 'asc')
            ->limit($limit)
            ->get();
    }
}
