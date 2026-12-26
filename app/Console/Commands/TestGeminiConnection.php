<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\GeminiService;
use Illuminate\Console\Command;
use Throwable;

class TestGeminiConnection extends Command
{
    protected $signature = 'gemini:test {prompt=Halo, sebutkan 3 kelebihan PostgreSQL dalam 1 paragraf singkat.}';

    protected $description = 'Menguji integrasi GeminiService dan penyimpanan relasi ke PostgreSQL';

    public function handle(GeminiService $geminiService): int
    {
        $user = User::first();

        if (! $user) {
            $this->error('Belum ada data user di tabel users. Buat user terlebih dahulu.');
            return self::FAILURE;
        }

        $prompt = (string) $this->argument('prompt');
        $this->info("Mengirim prompt sebagai user: {$user->email}...");

        try {
            $reply = $geminiService->sendMessage(
                userId: $user->id,
                prompt: $prompt
            );

            $this->newLine();
            $this->info('=== BERHASIL TERHUBUNG & TERSIMPAN KE POSTGRESQL ===');
            $this->line("Session ID : {$reply->ai_session_id}");
            $this->line("Message ID : {$reply->id}");
            $this->newLine();
            $this->warn('Balasan Gemini AI:');
            $this->line($reply->content);

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Terjadi Error: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
