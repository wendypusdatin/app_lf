<?php /* > */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'category',
        'ai_topic_seed',
        'role_prompt',
        'context_prompt',
        'task_prompt',
        'constraints_prompt',
        'format_output_prompt',
        'input_data_label',
        'input_data_example',
        'output_widgets',
        'custom_output_structure',
        'system_instruction',
        'parameters',
        'last_run_draft',
        'is_active',
    ];

    protected $casts = [
        'output_widgets' => 'array',
        'parameters' => 'array',
        'last_run_draft' => 'array',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (AiTemplate $template): void {
            $compiled = $template->compileSystemInstruction();
            if ($compiled !== '') {
                $template->system_instruction = $compiled;
            }
        });
    }

    public function compileSystemInstruction(): string
    {
        $blocks = [];

        if (trim((string) $this->role_prompt) !== '') {
            $blocks[] = "### PERAN (ROLE)\n" . trim((string) $this->role_prompt);
        }

        if (trim((string) $this->context_prompt) !== '') {
            $blocks[] = "### KONTEKS & LATAR BELAKANG (CONTEXT)\n" . trim((string) $this->context_prompt);
        }

        if (trim((string) $this->task_prompt) !== '') {
            $blocks[] = "### TUGAS UTAMA (TASK)\n" . trim((string) $this->task_prompt);
        }

        if (trim((string) $this->constraints_prompt) !== '') {
            $blocks[] = "### BATASAN & ATURAN GAYA BAHASA (CONSTRAINTS)\n" . trim((string) $this->constraints_prompt);
        }

        $formatLines = [];
        if (trim((string) $this->format_output_prompt) !== '') {
            $formatLines[] = trim((string) $this->format_output_prompt);
        }

        $widgets = is_array($this->output_widgets) ? $this->output_widgets : [];
        if (! empty($widgets)) {
            $labels = [
                'narrative' => 'Narasi / Analisis Terstruktur yang mengalir alami',
                'table' => 'Tabel Matriks / Perbandingan Data Markdown yang rapi',
                'chart' => 'Grafik / Chart Visual berbasis inline SVG yang tajam dan terbaca jelas',
                'radar_chart' => 'Grafik Radar / Spider Chart perbandingan multi-aspek inline SVG',
                'spatial_board' => 'Papan Taktik / Peta Formasi / Denah 2D inline SVG yang presisi',
                'timeline' => 'Linimasa / Kronologi Momen Kunci ber-timestamp',
                'diagram' => 'Diagram Alur / Bagan Proses terstruktur',
                'executive_summary' => 'Kotak Ringkasan Eksekutif (Poin Keputusan Utama di bagian awal)',
            ];
            $selectedLabels = [];
            foreach ($widgets as $w) {
                if (isset($labels[$w])) {
                    $selectedLabels[] = $labels[$w];
                }
            }
            if (! empty($selectedLabels)) {
                $formatLines[] = 'Komponen Visual & Penyajian Wajib: ' . implode('; ', $selectedLabels) . '.';
            }
        }

        if (trim((string) $this->custom_output_structure) !== '') {
            $formatLines[] = "Struktur Bab / Kerangka Kustom Pengguna:\n" . trim((string) $this->custom_output_structure);
        }

        if (! empty($formatLines)) {
            $blocks[] = "### FORMAT & STRUKTUR OUTPUT (FORMAT_OUTPUT)\n" . implode("\n\n", $formatLines);
        }

        if (empty($blocks)) {
            return trim((string) $this->system_instruction);
        }

        return implode("\n\n", $blocks);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(AiSession::class);
    }
}
