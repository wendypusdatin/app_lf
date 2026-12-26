<?php

namespace App\Services\Ekinerja;

use App\Services\Gemini\GeminiClientService;

class EkinerjaUiBlueprintService
{
    public function __construct(
        private readonly GeminiClientService $clientService
    ) {}

    /**
     * @param  array<int, string>  $existingCaptions
     * @return array{caption: string, html_code: string}
     */
    public function buildOfficialToolHtml(
        string $dayLabel,
        string $rhkReference,
        string $narrative,
        int $shotNumber,
        string $themeMode = 'auto',
        array $existingCaptions = [],
        string $toolHint = ''
    ): array {
        $themeSpec = match ($themeMode) {
            'light' => 'TEMA TERANG (LIGHT MODE): Latar terang (#f3f4f6 / #ffffff) dipadukan dengan header/sidebar asli software resmi tersebut.',
            'dark' => 'TEMA GELAP (DARK MODE): Latar gelap (#111217 / #181b1f) dipadukan dengan header/sidebar asli software resmi tersebut.',
            default => 'TEMA BAWAAN ASLI SOFTWARE (NATIVE OFFICIAL THEME): Gunakan tema warna asli paling ikonik dari software terpilih (Grafana/Terminal/Wazuh/NGINX gelap; Kubernetes/Zabbix/Metabase/JMeter/Wireshark terang).',
        };

        $priorityInstruction = trim($toolHint) !== ''
            ? "\nPRIORITAS MUTLAK DARI USER (WAJIB DIIKUTI 100%):\nUser secara eksplisit meminta tampilan antarmuka resmi untuk: \"{$toolHint}\". Abaikan pemilihan otomatis dan bangun antarmuka resmi persis sesuai acuan user tersebut dengan memadukan data metrik dari uraian pekerjaan!\n"
            : '';

        $alreadyUsedBlock = '';
        if (trim($toolHint) === '' && ! empty($existingCaptions)) {
            $usedList = implode("\n- ", $existingCaptions);
            $alreadyUsedBlock = "\nDAFTAR BUKTI YANG SUDAH DIBUAT SEBELUMNYA (DILARANG MENGULANG SOFTWARE YANG SAMA):\n- {$usedList}\n"
                . "WAJIB PILIH SOFTWARE / TOOLS BERIKUTNYA YANG DISEBUT DI URAIAN PEKERJAAN DAN BELUM ADA DI DAFTAR DI ATAS!\n";
        }

        $prompt = <<<PROMPT
Anda adalah Principal Frontend UI Engineer. Bangun **DOKUMEN HTML5 + CSS3 LENGKAP (`1280px x 720px`)** yang merekonstruksi **ANTARMUKA RESMI SOFTWARE ENTERPRISE** secara sangat realistis, padat informasi, dan tajam untuk Bukti ke-{$shotNumber}.

- TANGGAL: {$dayLabel}
- RHK: {$rhkReference}
- {$themeSpec}
{$priorityInstruction}{$alreadyUsedBlock}
- URAIAN PEKERJAAN (SUMBER DATA METRIK & HOST):
"{$narrative}"

ATURAN WAJIB KEASLIAN VISUAL & KOMPONEN:
1. **Viewport Ketat (`1280px x 720px`)**:
   - Wajib tulis: `html, body { margin: 0; padding: 0; width: 1280px; height: 720px; overflow: hidden; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; box-sizing: border-box; } *, *::before, *::after { box-sizing: inherit; }`.
2. **Jangan Pernah Membiarkan Panel Grafik Kosong**:
   - Setiap panel grafik/chart WAJIB berisi elemen `<svg width="100%" height="100%" viewBox="0 0 500 180" preserveAspectRatio="none">` yang di dalamnya berisi **garis grid horizontal (`<line>`), area fill gradient (`<polygon>`), kurva metrik tebal (`<polyline stroke-width="2.5">`), serta label angka sumbu Y & waktu sumbu X** (jangan pernah meninggalkan kotak grafik kosong!).
3. **Gunakan Struktur Menu & Identitas Asli Software**:
   - **Kubernetes Official**: Top bar `#1a1a1a` (logo `kubernetes`, dropdown namespace, search) + sub-header biru `#326ce5` (`Overview`), sidebar kiri (`Cluster, Namespaces, Nodes, Workloads: Cron Jobs, Daemon Sets, Deployments, Jobs, Pods, Replica Sets, Stateful Sets, Ingresses, Services, Config Maps, Secrets`), 2 grafik area SVG (`CPU Usage` & `Memory Usage`), 6 lingkaran donut hijau `conic-gradient` (`Workload Status`), & tabel `Pods`.
   - **Grafana Official**: Top breadcrumb + variabel dropdown (`Cluster`, `Namespace`, `Pod`) + time picker (`Last 1 hour`), kartu Stat warna-warni (`#56a64b`, `#e0b400`, `#3274d9`, `#ff780a`) dengan sparkline SVG mini, dan panel grafik time-series SVG lengkap dengan grid & tabel legenda `Min / Max / Avg / Current`.
   - **Zabbix Official**: Sidebar navy `#0a243d` dengan kotak logo merah `#d40000` `ZABBIX`, menu asli (`Dashboard, Problems, Hosts, Latest data, Maps, Discovery, Services, Inventory, Reports`), widget `System information`, `Host availability`, 6 kotak `Problems by severity`, grafik traffic jaringan berisi kurva SVG hijau/biru, & tabel `Latest data`.
   - **Wireshark Official**: Menu bar desktop (`File Edit View Go Capture Analyze Statistics`), display filter hijau `#e6f4ea`, 3 panel bertumpuk: tabel Packet List (baris hijau `#e6f4ea` & biru `#e8f0fe`), Packet Details tree, & Hex Dump 2 kolom monospace.
   - **Apache JMeter Official**: Menu bar desktop (`File Edit Search Run Options Tools Help`), pohon `Test Plan` di kiri, & tabel `Summary Report` + grafik kurva di kanan.
   - **Acunetix / Metabase / ArgoCD / Wazuh / Software Lain**: Rekonstruksi ciri khas asli software tersebut secara penuh dan padat.
4. **Data Nyata & Caption Bersih**:
   - Masukkan angka metrik aktual, ambang batas (threshold), hostname, namespace, atau URL dari URAIAN PEKERJAAN.
   - Pada field `caption`, tulis kalimat deskripsi langsung **TANPA awalan nomor** seperti "Gambar 1." atau "Gambar 2.".
5. **Offline Self-Contained**:
   - Semua CSS wajib ditulis inline di `<style>...</style>`, tanpa CDN eksternal dan tanpa `<script>`.
PROMPT;

        $payload = [
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'temperature' => 0.25,
                'maxOutputTokens' => 16384,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'selected_software' => ['type' => 'STRING'],
                        'caption' => ['type' => 'STRING'],
                        'html_code' => ['type' => 'STRING'],
                    ],
                    'required' => ['selected_software', 'caption', 'html_code'],
                ],
            ],
        ];

        $res = $this->clientService->generateContent($payload);
        $parsed = json_decode($res['candidates'][0]['content']['parts'][0]['text'] ?? '', true);

        if (is_array($parsed) && ! empty($parsed['caption'])) {
            $parsed['caption'] = preg_replace('/^Gambar\s+\d+\.\s*/i', '', trim((string) $parsed['caption'])) ?? trim((string) $parsed['caption']);
        }

        return is_array($parsed) ? $parsed : [];
    }
}
