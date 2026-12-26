<x-filament::section>
    <x-slot name="heading">
        3. Metodologi Skoring & Kalibrasi Sentimen (-1.00 s/d +1.00)
    </x-slot>
    <x-slot name="description">
        Geser pengukur skor di bawah ini untuk melihat bagaimana sistem mengklasifikasikan tingkat keparahan (severity) setiap berita.
    </x-slot>

    <div x-data="{ score: -0.65 }" style="padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.35); margin-bottom: 1.25rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
            <span style="font-weight: 600; font-size: 0.9rem;">Simulasi Geser Skor Polaritas AI:</span>
            <span
                style="padding: 0.3rem 0.85rem; border-radius: 9999px; font-weight: 700; font-size: 0.875rem;"
                :style="score >= 0.30 ? 'background:#dcfce7;color:#166534;' : (score <= -0.30 ? 'background:#fee2e2;color:#991b1b;' : 'background:#f1f5f9;color:#334155;')"
                x-text="(score > 0 ? '+' : '') + Number(score).toFixed(2) + ' — ' + (score >= 0.70 ? 'POSITIF KUAT (Apresiasi Tinggi)' : (score >= 0.30 ? 'POSITIF MODERAT (Kondusif)' : (score > -0.30 ? 'NETRAL (Informatif / Prosedural)' : (score > -0.70 ? 'NEGATIF MODERAT (Keluhan Teknis)' : 'NEGATIF KRITIS (Krisis / Perlu Mitigasi Segera)'))))"
            ></span>
        </div>

        <input type="range" min="-1" max="1" step="0.05" x-model="score" style="width: 100%; cursor: pointer;" />

        <div style="display: flex; justify-content: space-between; font-size: 0.75rem; opacity: 0.75; margin-top: 0.35rem;">
            <span>-1.00 (Sangat Negatif / Krisis)</span>
            <span>0.00 (Netral / Faktual)</span>
            <span>+1.00 (Sangat Positif / Apresiasi)</span>
        </div>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35);">
                    <th style="padding: 0.65rem;">Rentang Skor</th>
                    <th style="padding: 0.65rem;">Sentimen</th>
                    <th style="padding: 0.65rem;">Tingkat Keparahan</th>
                    <th style="padding: 0.65rem;">Kriteria Penilaian Gemini AI</th>
                </tr>
            </thead>
            <tbody>
                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                    <td style="padding: 0.65rem; font-weight: 700; color: #16a34a;">+0.70 s/d +1.00</td>
                    <td style="padding: 0.65rem;">Positif</td>
                    <td style="padding: 0.65rem;">Positif Kuat</td>
                    <td style="padding: 0.65rem;">Apresiasi publik tinggi, testimoni keberhasilan bansos/MBG/Kopdes, dukungan tokoh luas.</td>
                </tr>
                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                    <td style="padding: 0.65rem; font-weight: 700; color: #22c55e;">+0.30 s/d +0.69</td>
                    <td style="padding: 0.65rem;">Positif</td>
                    <td style="padding: 0.65rem;">Positif Moderat</td>
                    <td style="padding: 0.65rem;">Progres pelaksanaan kebijakan berjalan lancar tanpa keluhan berarti.</td>
                </tr>
                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                    <td style="padding: 0.65rem; font-weight: 700;">-0.29 s/d +0.29</td>
                    <td style="padding: 0.65rem;">Netral</td>
                    <td style="padding: 0.65rem;">Informatif / Faktual</td>
                    <td style="padding: 0.65rem;">Pengumuman jadwal, rapat koordinasi, atau liputan berimbang dua sisi.</td>
                </tr>
                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                    <td style="padding: 0.65rem; font-weight: 700; color: #f97316;">-0.30 s/d -0.69</td>
                    <td style="padding: 0.65rem;">Negatif</td>
                    <td style="padding: 0.65rem;">Negatif Moderat</td>
                    <td style="padding: 0.65rem;">Keluhan teknis lapangan (aplikasi DTKS/DTSEN lambat, keterlambatan distribusi).</td>
                </tr>
                <tr>
                    <td style="padding: 0.65rem; font-weight: 700; color: #dc2626;">-0.70 s/d -1.00</td>
                    <td style="padding: 0.65rem;">Negatif</td>
                    <td style="padding: 0.65rem;">Negatif Kritis</td>
                    <td style="padding: 0.65rem;">Dugaan korupsi/pemotongan bansos, keracunan MBG, atau penolakan keras kebijakan viral.</td>
                </tr>
            </tbody>
        </table>
    </div>
</x-filament::section>
