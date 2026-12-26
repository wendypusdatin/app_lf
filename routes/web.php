<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['web', 'auth'])->get('/admin/general-doc/pdf-preview', function () {
    $html = session('general_doc_pdf_preview_html');
    abort_if(empty($html), 404, 'Pratinjau dokumen belum tersedia. Silakan klik View PDF terlebih dahulu.');

    return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
})->name('general-doc.pdf-preview');

Route::get('/ekinerja/pdf-preview', function () {
    abort_unless(auth()->check(), 403);
    $html = session('ekinerja_pdf_preview_html');
    abort_if(blank($html), 404, 'Pratinjau laporan tidak ditemukan. Silakan klik tombol View / Pratinjau PDF dari halaman Generator eKinerja.');

    return response($html, 200)->header('Content-Type', 'text/html; charset=utf-8');
})->middleware('auth')->name('ekinerja.pdf-preview');

Route::get('/document/template-preview/{template}', function (\App\Models\AiTemplate $template, \App\Services\Document\UniversalDocumentExportService $exporter) {
    $savedRun = is_array($template->last_run_draft) ? $template->last_run_draft : [];
    $resultHtml = (string) ($savedRun['result_html'] ?? '');

    if (trim($resultHtml) === '') {
        abort(404, 'Belum ada hasil eksekusi template untuk dipratinjau.');
    }

    $html = $exporter->buildPrintablePdfHtml(
        (string) $template->name,
        $resultHtml,
        ['Kategori' => (string) ($template->category ?? 'Umum')]
    );

    return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
})->middleware('auth')->name('document.template-preview');