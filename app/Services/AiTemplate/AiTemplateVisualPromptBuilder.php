<?php

namespace App\Services\AiTemplate;

class AiTemplateVisualPromptBuilder
{
    /**
     * Daftar katalog 12 komponen visual & statistika universal (dipakai bersama oleh form & eksekutor).
     *
     * @return array<string, string>
     */
    public static function catalogOptions(): array
    {
        return [
            'executive_summary' => 'Kotak Ringkasan Eksekutif (Intisari Utama di Awal)',
            'kpi_cards' => 'Kartu Skor & Angka Kunci (KPI Metric Cards)',
            'narrative' => 'Narasi Analisis Terstruktur (Gaya Bahasa Manusia)',
            'table' => 'Tabel Matriks / Tabulasi Statistik Data',
            'bar_chart' => 'Grafik Batang Perbandingan (Bar Chart SVG)',
            'line_chart' => 'Grafik Garis & Tren / Momentum (Line Chart SVG)',
            'pie_donut_chart' => 'Grafik Bulat & Donat Proporsi (Pie / Donut SVG)',
            'radar_chart' => 'Grafik Radar Multi-Aspek (Spider Chart SVG)',
            'heatmap' => 'Peta Panas / Matriks Intensitas & Risiko (Heatmap)',
            'spatial_board' => 'Papan Taktik / Peta Formasi / Denah 2D (SVG)',
            'timeline' => 'Linimasa / Kronologi Momen Kunci (Timeline)',
            'diagram' => 'Diagram Alur / Bagan Proses (Flowchart SVG)',
        ];
    }

    /**
     * @param  array<int, string>  $widgets
     */
    public function buildVisualInstructions(array $widgets): string
    {
        $rules = [];

        if (in_array('executive_summary', $widgets, true)) {
            $rules[] = '- Sertakan kotak Ringkasan Eksekutif (<div style="padding:12px 16px;background:#f8fafc;border-left:4px solid #2563eb;margin-bottom:14px;">...</div>) berisi intisari kesimpulan utama di bagian paling awal.';
        }
        if (in_array('kpi_cards', $widgets, true)) {
            $rules[] = '- Sertakan 3 hingga 4 Kartu Angka Kunci (<div style="display:flex;flex-wrap:wrap;gap:10px;margin:12px 0;">) berisi metrik utama dari data (angka besar tebal + label keterangan singkat di bawahnya).';
        }
        if (in_array('narrative', $widgets, true)) {
            $rules[] = '- Sajikan narasi analisis yang mengalir alami seperti tulisan manusia profesional (lugas, langsung ke inti, hindari kata klise AI seperti komprehensif, secara dini, optimal, guna memastikan).';
        }
        if (in_array('table', $widgets, true)) {
            $rules[] = '- Sertakan tabel HTML (<table style="width:100%;border-collapse:collapse;margin:12px 0;">) lengkap dengan <thead> dan <tbody> yang rapi untuk membandingkan angka, indikator, atau langkah kerja.';
        }
        if (in_array('bar_chart', $widgets, true) || in_array('chart', $widgets, true)) {
            $rules[] = '- Sertakan Grafik Batang inline <svg viewBox="0 0 640 250" width="640" height="250" style="max-width:100%;height:auto;border:1px solid #cbd5e1;border-radius:6px;background:#ffffff;margin:12px 0;"> lengkap dengan judul grafik, label sumbu, batang berwarna kontras, dan angka nilai nyata di atas tiap batang.';
        }
        if (in_array('line_chart', $widgets, true)) {
            $rules[] = '- Sertakan Grafik Garis / Tren inline <svg viewBox="0 0 640 240" width="640" height="240" style="max-width:100%;height:auto;border:1px solid #cbd5e1;border-radius:6px;background:#ffffff;margin:12px 0;"> dengan garis tren, titik data, label waktu/urutan di sumbu X, dan nilai di sumbu Y.';
        }
        if (in_array('pie_donut_chart', $widgets, true)) {
            $rules[] = '- Sertakan Grafik Bulat / Donat Proporsi inline <svg viewBox="0 0 560 250" width="560" height="250" style="max-width:100%;height:auto;border:1px solid #cbd5e1;border-radius:6px;background:#ffffff;margin:12px 0;"> dengan segmen warna berbeda yang akurat, teks total di tengah donat, dan legenda persentase (%) di samping kanan.';
        }
        if (in_array('radar_chart', $widgets, true)) {
            $rules[] = '- Sertakan Grafik Radar perbandingan multi-aspek inline <svg viewBox="0 0 540 320" width="540" height="320" style="max-width:100%;height:auto;border:1px solid #cbd5e1;border-radius:6px;background:#ffffff;margin:12px 0;"> dengan jaring segi-5/segi-6, label tiap sumbu metrik, poligon transparan warna kontras, dan legenda.';
        }
        if (in_array('heatmap', $widgets, true)) {
            $rules[] = '- Sertakan Peta Panas / Matriks Intensitas dalam bentuk tabel bergradasi warna sel (misal hijau #dcfce7 untuk rendah, kuning #fef9c3 untuk sedang, merah #fee2e2 untuk tinggi) lengkap dengan nilai dan keterangan skala intensitas.';
        }
        if (in_array('spatial_board', $widgets, true)) {
            $rules[] = '- Sertakan Papan Taktik / Peta Formasi / Denah 2D inline <svg viewBox="0 0 720 420" width="720" height="420" style="max-width:100%;height:auto;border:1px solid #cbd5e1;border-radius:8px;margin:12px 0;">. Untuk sepak bola/olahraga lapangan, gambar lapangan hijau (#15803d) dengan garis putih lapangan, 11 titik pemain Tim A melawan 11 titik pemain Tim B sesuai formasi, serta panah putus-putus arah serangan. Untuk sistem/organisasi, gambar denah topologi/arsitektur 2D yang presisi.';
        }
        if (in_array('timeline', $widgets, true)) {
            $rules[] = '- Sertakan Linimasa / Kronologi Momen Kunci ber-timestamp atau menit kejadian secara berurutan dengan penanda titik balik utama.';
        }
        if (in_array('diagram', $widgets, true)) {
            $rules[] = '- Sertakan Diagram Alur tahapan berbasis inline <svg viewBox="0 0 680 180" width="680" height="180" style="max-width:100%;height:auto;margin:12px 0;"> dengan kotak tahapan berurutan dan panah penghubung yang jelas.';
        }

        if (empty($rules)) {
            return '';
        }

        return "\nINSTRUKSI KOMPONEN VISUAL & STATISTIKA:\n" . implode("\n", $rules);
    }
}
