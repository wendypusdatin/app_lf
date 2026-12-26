<x-filament-panels::page>
    <div
        x-data="{ showSidebar: true }"
        :style="showSidebar
            ? 'display: grid; grid-template-columns: 225px 1fr; gap: 0.85rem; align-items: stretch;'
            : 'display: grid; grid-template-columns: 1fr; gap: 0.85rem; align-items: stretch;'"
    >
        {{-- Panel Kiri: Daftar Sesi Rapat & Dapat Dilipat --}}
        <x-filament::section x-show="showSidebar" style="display: flex; flex-direction: column;">
            <x-slot name="heading">
                <span style="font-size: 0.9rem;">Riwayat Sesi</span>
            </x-slot>

            <x-slot name="headerEnd">
                <x-filament::button size="xs" icon="heroicon-o-plus" wire:click="startNewChat">
                    Baru
                </x-filament::button>
            </x-slot>

            <div style="display: flex; flex-direction: column; gap: 0.4rem; max-height: 580px; overflow-y: auto; padding-right: 2px;">
                @forelse ($userSessions as $session)
                    <button
                        type="button"
                        wire:key="session-{{ $session['id'] }}"
                        wire:click="selectSession({{ $session['id'] }})"
                        style="text-align: left; padding: 0.55rem 0.65rem; border-radius: 0.55rem; border: 1px solid {{ $selectedSessionId === $session['id'] ? '#4f46e5' : 'rgba(148,163,184,0.28)' }}; background-color: {{ $selectedSessionId === $session['id'] ? 'rgba(79, 70, 229, 0.1)' : 'transparent' }}; transition: all 0.15s;"
                    >
                        <div style="font-size: 0.8rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            {{ $session['title'] }}
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.2rem; font-size: 0.68rem; opacity: 0.7; gap: 0.25rem;">
                            <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $session['template_name'] }}</span>
                            <span style="flex-shrink: 0;">{{ $session['updated_at'] }}</span>
                        </div>
                    </button>
                @empty
                    <div style="text-align: center; padding: 1.5rem 0.25rem; opacity: 0.65; font-size: 0.78rem;">
                        Belum ada riwayat chat. Klik <strong>Baru</strong>.
                    </div>
                @endforelse
            </div>
        </x-filament::section>

        {{-- Panel Kanan: Ruang Diskusi Interaktif + Panel Checklist Pencarian --}}
        <x-filament::section>
            <x-slot name="heading">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <button
                        type="button"
                        x-on:click="showSidebar = !showSidebar"
                        title="Tampilkan / Sembunyikan Riwayat Sesi"
                        style="padding: 0.2rem 0.45rem; border-radius: 0.4rem; border: 1px solid rgba(148,163,184,0.35); font-size: 0.75rem; cursor: pointer;"
                    >
                        <span x-show="showSidebar">«</span>
                        <span x-show="!showSidebar">» Riwayat</span>
                    </button>
                    <span style="color: #4f46e5;">✦</span>
                    <span>{{ $this->activeTemplate['name'] ?? 'Asisten Diskusi AI' }}</span>
                </div>
            </x-slot>

            <x-slot name="headerEnd">
                <div style="display: flex; align-items: center; gap: 0.45rem;">
                    <label for="template-select" style="font-size: 0.78rem; font-weight: 600; opacity: 0.8;">
                        Persona:
                    </label>
                    <select
                        id="template-select"
                        wire:model.live="selectedTemplateId"
                        @disabled($selectedSessionId !== null)
                        class="fi-select-input rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-900"
                        style="padding: 0.3rem 0.65rem; border-radius: 0.55rem; border: 1px solid rgba(148,163,184,0.4);"
                    >
                        <option value="">Asisten AI (Default)</option>
                        @foreach ($groupedTemplates as $categoryName => $items)
                            <optgroup label="{{ $categoryName }}">
                                @foreach ($items as $tpl)
                                    <option value="{{ $tpl['id'] }}">{{ $tpl['name'] }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
            </x-slot>

            @if ($this->activeTemplate)
                <div style="padding: 0.5rem 0.8rem; margin-bottom: 0.7rem; border-radius: 0.6rem; border-left: 3px solid #4f46e5; background: rgba(79, 70, 229, 0.06); font-size: 0.78rem; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 220px;">
                        <strong>{{ $this->activeTemplate['name'] }}</strong>
                        @if (! empty($this->activeTemplate['trusted_domains']))
                            @php
                                $domainList = array_values(array_filter(array_map('trim', explode(',', $this->activeTemplate['trusted_domains']))));
                            @endphp
                            @if (count($domainList) > 1)
                                <select
                                    wire:model.live="selectedSearchDomain"
                                    style="margin-left: 0.4rem; padding: 0.12rem 0.45rem; border-radius: 0.4rem; border: 1px solid rgba(22,163,74,0.45); background: rgba(22,163,74,0.1); color: #15803d; font-weight: 600; font-size: 0.72rem;"
                                >
                                    <option value="all">🌐 Semua Sumber ({{ count($domainList) }} Instansi Sekaligus)</option>
                                    @foreach ($domainList as $dom)
                                        <option value="{{ $dom }}">🎯 Hanya {{ $dom }}</option>
                                    @endforeach
                                </select>
                            @else
                                <span style="margin-left: 0.35rem; padding: 0.1rem 0.4rem; border-radius: 0.35rem; background: rgba(22,163,74,0.14); color: #15803d; font-weight: 600; font-size: 0.71rem;">
                                    Rujukan: {{ $this->activeTemplate['trusted_domains'] }}
                                </span>
                            @endif
                        @endif
                        @if (! empty($this->activeTemplate['role_prompt']))
                            <span style="opacity: 0.8;"> — {{ \Illuminate\Support\Str::limit($this->activeTemplate['role_prompt'], 100) }}</span>
                        @endif
                    </div>
                    @if (! empty($this->activeTemplate['input_data_example']))
                        <x-filament::button size="xs" color="gray" wire:click="useTemplateExample">
                            Isi Contoh Topik
                        </x-filament::button>
                    @endif
                </div>
            @endif
            <div
                id="gemini-chat-scroll"
                x-data="{
                    scrollToBottom() {
                        this.$nextTick(() => {
                            this.$el.scrollTop = this.$el.scrollHeight;
                        });
                    }
                }"
                x-init="scrollToBottom()"
                x-on:gemini-chat-updated.window="scrollToBottom()"
                style="display: flex; flex-direction: column; gap: 1.1rem; height: 420px; overflow-y: auto; padding: 0.9rem; border-radius: 0.8rem; border: 1px solid rgba(148,163,184,0.28); margin-bottom: 0.8rem; scroll-behavior: smooth;"
            >
                @php
                    $assistantDisplayName = $this->activeTemplate['name'] ?? 'Asisten AI';
                @endphp

                @forelse ($chatMessages as $msg)
                    @if ($msg['is_user'])
                        <div wire:key="msg-{{ $msg['id'] }}" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.25rem;">
                            <div style="max-width: 78%; padding: 0.65rem 0.95rem; border-radius: 1.1rem 1.1rem 0.25rem 1.1rem; background: linear-gradient(135deg, #4f46e5, #6366f1); color: #ffffff; box-shadow: 0 2px 8px rgba(79,70,229,0.18);">
                                <div style="font-size: 0.88rem; white-space: pre-wrap; line-height: 1.55;">{{ $msg['plain_text'] }}</div>
                                <div style="text-align: right; font-size: 0.67rem; opacity: 0.75; margin-top: 0.2rem;">{{ $msg['time'] }}</div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.35rem;" x-data="{ copiedQ: false }">
                                <button
                                    type="button"
                                    x-on:click="navigator.clipboard.writeText(@js($msg['plain_text'])); copiedQ = true; setTimeout(() => copiedQ = false, 1800);"
                                    style="font-size: 0.7rem; opacity: 0.75; padding: 0.12rem 0.45rem; border-radius: 0.35rem; border: 1px solid rgba(148,163,184,0.35); cursor: pointer;"
                                >
                                    <span x-show="!copiedQ">📋 Salin Pertanyaan</span>
                                    <span x-show="copiedQ" style="color: #16a34a; font-weight: 600;">✓ Tersalin</span>
                                </button>
                                <button
                                    type="button"
                                    x-on:click="$wire.set('prompt', @js($msg['plain_text'])); document.getElementById('gemini-prompt-input')?.focus();"
                                    style="font-size: 0.7rem; opacity: 0.75; padding: 0.12rem 0.45rem; border-radius: 0.35rem; border: 1px solid rgba(148,163,184,0.35); cursor: pointer;"
                                >
                                    ↩ Tempel ke Input
                                </button>
                            </div>
                        </div>
                    @else
                        <div wire:key="msg-{{ $msg['id'] }}" style="display: flex; align-items: flex-start; gap: 0.6rem; max-width: 94%;">
                            <div style="width: 26px; height: 26px; border-radius: 50%; background: linear-gradient(135deg, #4f46e5, #06b6d4); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; flex-shrink: 0; margin-top: 2px;">
                                ✦
                            </div>
                            <div style="flex: 1; min-width: 0;">
                                <div style="display: flex; align-items: center; gap: 0.45rem; margin-bottom: 0.2rem; font-size: 0.74rem; opacity: 0.75;">
                                    <strong>{{ $assistantDisplayName }}</strong>
                                    <span>• {{ $msg['time'] }}</span>
                                </div>
                                <div class="fi-prose max-w-none text-sm leading-relaxed" style="overflow-x: auto;">
                                    {!! $msg['safe_html'] !!}
                                </div>
                                <div style="margin-top: 0.4rem; display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;" x-data="{ copiedA: false }">
                                    <button
                                        type="button"
                                        x-on:click="navigator.clipboard.writeText(@js($msg['plain_text'])); copiedA = true; setTimeout(() => copiedA = false, 1800);"
                                        style="font-size: 0.71rem; opacity: 0.75; padding: 0.15rem 0.5rem; border-radius: 0.35rem; border: 1px solid rgba(148,163,184,0.35); cursor: pointer;"
                                    >
                                        <span x-show="!copiedA">📋 Salin Jawaban</span>
                                        <span x-show="copiedA" style="color: #16a34a; font-weight: 600;">✓ Tersalin</span>
                                    </button>
                                    <button
                                        type="button"
                                        x-on:click="$wire.set('prompt', 'Tindak lanjuti poin berikut:\n' + @js(\Illuminate\Support\Str::limit($msg['plain_text'], 800))); document.getElementById('gemini-prompt-input')?.focus();"
                                        style="font-size: 0.71rem; opacity: 0.75; padding: 0.15rem 0.5rem; border-radius: 0.35rem; border: 1px solid rgba(148,163,184,0.35); cursor: pointer;"
                                    >
                                        ↩ Kutip ke Input
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif
                @empty
                    <div style="margin: auto; text-align: center; max-width: 490px; padding: 1rem;">
                        <div style="font-size: 1.75rem; color: #4f46e5; margin-bottom: 0.35rem;">✦</div>
                        <p style="font-weight: 700; font-size: 1.05rem; margin-bottom: 0.35rem;">
                            Halo, apa yang ingin kita bahas hari ini?
                        </p>
                        <p style="font-size: 0.83rem; opacity: 0.72;">
                            Ketik topik lalu klik <strong>🔍 Cari Referensi</strong> untuk memilih daftar artikel/tabel dari sumber resmi tanpa kuota AI, atau langsung kirim pesan / tempel file Excel &amp; gambar.
                        </p>
                    </div>
                @endforelse

                <div wire:loading.flex wire:target="sendPrompt,analyzeSelectedReferences" style="align-items: center; gap: 0.6rem; padding: 0.2rem 0;">
                    <div style="width: 26px; height: 26px; border-radius: 50%; background: linear-gradient(135deg, #4f46e5, #06b6d4); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 0.8rem;">
                        ✦
                    </div>
                    <div style="font-size: 0.8rem; opacity: 0.75; font-style: italic;">
                        {{ $assistantDisplayName }} sedang menyusun analisis...
                    </div>
                </div>
            </div>
            {{-- Panel GUI Daftar Hasil Pencarian Referensi (Checklist Interaktif 0 Token AI) --}}
            @if (! empty($webSearchResults))
                <div style="padding: 0.75rem 0.9rem; margin-bottom: 0.8rem; border-radius: 0.75rem; border: 1px solid #4f46e5; background: rgba(79, 70, 229, 0.05);">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.55rem; flex-wrap: wrap;">
                        <div style="font-size: 0.82rem; font-weight: 700; color: #4f46e5;">
                            📚 Daftar Referensi Ditemukan ({{ count($webSearchResults) }} item) — Centang yang Ingin Dibedah:
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <x-filament::button
                                type="button"
                                size="xs"
                                color="success"
                                icon="heroicon-o-sparkles"
                                wire:click="analyzeSelectedReferences"
                                wire:loading.attr="disabled"
                                wire:target="analyzeSelectedReferences"
                            >
                                Analisis Item Terpilih ({{ count($selectedResultIndexes) }})
                            </x-filament::button>
                            <button
                                type="button"
                                wire:click="clearSearchResults"
                                style="padding: 0.22rem 0.5rem; border-radius: 0.4rem; border: 1px solid rgba(148,163,184,0.4); font-size: 0.74rem; cursor: pointer;"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.45rem; max-height: 230px; overflow-y: auto; padding-right: 4px;">
                        @foreach ($webSearchResults as $idx => $resItem)
                            <label
                                wire:key="search-res-{{ $idx }}"
                                style="display: flex; align-items: flex-start; gap: 0.55rem; padding: 0.5rem 0.65rem; border-radius: 0.55rem; border: 1px solid rgba(148,163,184,0.32); background: rgba(255,255,255,0.65); cursor: pointer;"
                            >
                                <input
                                    type="checkbox"
                                    value="{{ $idx }}"
                                    wire:model.live="selectedResultIndexes"
                                    style="margin-top: 3px; accent-color: #4f46e5;"
                                />
                                <div style="flex: 1; min-width: 0; font-size: 0.79rem; line-height: 1.45;">
                                    <div>
                                        <span style="font-weight: 700; color: #4f46e5;">#{{ $idx + 1 }}.</span>
                                        <a
                                            href="{{ $resItem['link'] }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            style="color: #2563eb; font-weight: 700; text-decoration: underline;"
                                        >
                                            {{ $resItem['title'] }}
                                        </a>
                                        <span style="font-size: 0.7rem; opacity: 0.68;"> ({{ $resItem['source_domain'] }})</span>
                                    </div>
                                    @if (! empty($resItem['description']))
                                        <div style="opacity: 0.8; margin-top: 0.15rem;">{{ \Illuminate\Support\Str::limit($resItem['description'], 170) }}</div>
                                    @endif
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif
            <form wire:submit="sendPrompt" id="gemini-chat-form">
                @if ($pastedImage)
                    @php
                        $isImgFile = str_starts_with((string) $pastedImage->getMimeType(), 'image/');
                    @endphp
                    <div style="display: inline-flex; align-items: center; gap: 0.65rem; padding: 0.45rem 0.65rem; margin-bottom: 0.5rem; border-radius: 0.65rem; border: 1px solid #4f46e5; background: rgba(79, 70, 229, 0.08);">
                        @if ($isImgFile)
                            <img src="{{ $pastedImage->temporaryUrl() }}" alt="Pratinjau" style="height: 54px; width: auto; border-radius: 0.4rem; border: 1px solid rgba(148,163,184,0.35);" />
                        @else
                            <div style="padding: 0.45rem 0.65rem; border-radius: 0.45rem; background: #4f46e5; color: #fff; font-weight: 700; font-size: 0.78rem;">
                                📊 {{ strtoupper(pathinfo($pastedImage->getClientOriginalName(), PATHINFO_EXTENSION)) }}
                            </div>
                        @endif
                        <div style="font-size: 0.76rem;">
                            <div style="font-weight: 600;">{{ $pastedImage->getClientOriginalName() }}</div>
                            <div style="opacity: 0.7;">Siap dianalisis — ketik arahan lalu tekan Enter</div>
                        </div>
                        <button type="button" wire:click="removePastedImage" title="Hapus Lampiran" style="padding: 0.2rem 0.45rem; border-radius: 0.35rem; background: #ef4444; color: #fff; font-size: 0.72rem; font-weight: 700; cursor: pointer;">
                            ✕
                        </button>
                    </div>
                @endif

                <div wire:loading.flex wire:target="pastedImage" style="align-items: center; gap: 0.4rem; font-size: 0.76rem; color: #4f46e5; margin-bottom: 0.4rem;">
                    <span>Memuat file / gambar lampiran...</span>
                </div>

                <div style="display: flex; align-items: flex-end; gap: 0.45rem; padding: 0.45rem 0.65rem; border-radius: 0.85rem; border: 1px solid rgba(148,163,184,0.45); background: rgba(148,163,184,0.05);">
                    <label title="Lampirkan Gambar, Excel (.xlsx), CSV, TXT, atau PDF" style="padding: 0.35rem 0.5rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.35); cursor: pointer; font-size: 0.85rem; opacity: 0.85; flex-shrink: 0;">
                        📎
                        <input type="file" wire:model="pastedImage" accept="image/*,.csv,.xlsx,.xls,.txt,.json,.pdf" style="display: none;" />
                    </label>

                    <button
                        type="button"
                        title="Tempel Teks dari Clipboard"
                        x-on:click="navigator.clipboard.readText().then(t => { if (t) { $wire.set('prompt', ($wire.prompt ? $wire.prompt + '\n' : '') + t); document.getElementById('gemini-prompt-input')?.focus(); } })"
                        style="padding: 0.35rem 0.5rem; border-radius: 0.5rem; border: 1px solid rgba(148,163,184,0.35); cursor: pointer; font-size: 0.8rem; opacity: 0.85; flex-shrink: 0;"
                    >
                        📋
                    </button>

                    <textarea
                        id="gemini-prompt-input"
                        wire:model="prompt"
                        rows="1"
                        placeholder="{{ $this->activeTemplate['input_data_label'] ?? 'Ketik topik lalu klik Cari Referensi, atau langsung kirim pesan...' }}"
                        maxlength="25000"
                        x-data="{
                            resize() {
                                $el.style.height = 'auto';
                                $el.style.height = Math.min($el.scrollHeight, 160) + 'px';
                            },
                            handlePaste(e) {
                                const files = (e.clipboardData || window.clipboardData)?.files || [];
                                if (files.length > 0) {
                                    e.preventDefault();
                                    $wire.upload('pastedImage', files[0]);
                                }
                            }
                        }"
                        x-init="resize()"
                        x-on:input="resize()"
                        x-on:paste="handlePaste($event)"
                        x-on:keydown.enter="
                            if (! $event.shiftKey) {
                                $event.preventDefault();
                                if ($el.value.trim() !== '' || $wire.pastedImage !== null) {
                                    $wire.sendPrompt().then(() => {
                                        $el.style.height = 'auto';
                                        window.dispatchEvent(new CustomEvent('gemini-chat-updated'));
                                    });
                                }
                            }
                        "
                        style="flex: 1; min-width: 140px; border: none; outline: none; background: transparent; padding: 0.32rem 0.25rem; font-size: 0.88rem; line-height: 1.5; resize: none; max-height: 160px; overflow-y: auto;"
                    ></textarea>
                    <div style="display: flex; align-items: center; gap: 0.35rem; flex-shrink: 0;">
                        <button
                            type="button"
                            wire:click="searchWebReferences"
                            wire:loading.attr="disabled"
                            wire:target="searchWebReferences,sendPrompt"
                            style="padding: 0.42rem 0.7rem; border-radius: 0.55rem; background: #0284c7; color: #ffffff; font-size: 0.78rem; font-weight: 600; cursor: pointer; white-space: nowrap;"
                        >
                            <span wire:loading.remove wire:target="searchWebReferences">🔍 Cari Referensi</span>
                            <span wire:loading wire:target="searchWebReferences">Mencari...</span>
                        </button>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="sendPrompt,pastedImage,searchWebReferences"
                            style="padding: 0.42rem 0.8rem; border-radius: 0.55rem; background: #4f46e5; color: #ffffff; font-size: 0.78rem; font-weight: 600; cursor: pointer; white-space: nowrap;"
                        >
                            <span wire:loading.remove wire:target="sendPrompt">Kirim ➤</span>
                            <span wire:loading wire:target="sendPrompt">...</span>
                        </button>
                    </div>
                </div>

                @error('pastedImage')
                    <span style="color: #dc2626; font-size: 0.8rem; display: block; margin-top: 0.3rem;">{{ $message }}</span>
                @enderror

                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.35rem; font-size: 0.71rem; opacity: 0.65; padding: 0 0.25rem;">
                    <span><strong>Cari Referensi</strong> = Daftar pilihan dulu (0 token) • <strong>Enter</strong> = Kirim langsung ke AI</span>
                    <span>Mendukung PNG, JPG, XLSX, CSV, PDF (Maks. 10 MB)</span>
                </div>
            </form>
        </x-filament::section>
    </div>
</x-filament-panels::page>
