<?php if (isset($component)) { $__componentOriginal166a02a7c5ef5a9331faf66fa665c256 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal166a02a7c5ef5a9331faf66fa665c256 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament-panels::components.page.index','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament-panels::page'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <div
        x-data="{ showSidebar: true }"
        :style="showSidebar
            ? 'display: grid; grid-template-columns: 225px 1fr; gap: 0.85rem; align-items: stretch;'
            : 'display: grid; grid-template-columns: 1fr; gap: 0.85rem; align-items: stretch;'"
    >
        
        <?php if (isset($component)) { $__componentOriginalee08b1367eba38734199cf7829b1d1e9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalee08b1367eba38734199cf7829b1d1e9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.section.index','data' => ['xShow' => 'showSidebar','style' => 'display: flex; flex-direction: column;']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['x-show' => 'showSidebar','style' => 'display: flex; flex-direction: column;']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

             <?php $__env->slot('heading', null, []); ?> 
                <span style="font-size: 0.9rem;">Riwayat Sesi</span>
             <?php $__env->endSlot(); ?>

             <?php $__env->slot('headerEnd', null, []); ?> 
                <?php if (isset($component)) { $__componentOriginal6330f08526bbb3ce2a0da37da512a11f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal6330f08526bbb3ce2a0da37da512a11f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.button.index','data' => ['size' => 'xs','icon' => 'heroicon-o-plus','wire:click' => 'startNewChat']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 'xs','icon' => 'heroicon-o-plus','wire:click' => 'startNewChat']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    Baru
                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal6330f08526bbb3ce2a0da37da512a11f)): ?>
<?php $attributes = $__attributesOriginal6330f08526bbb3ce2a0da37da512a11f; ?>
<?php unset($__attributesOriginal6330f08526bbb3ce2a0da37da512a11f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal6330f08526bbb3ce2a0da37da512a11f)): ?>
<?php $component = $__componentOriginal6330f08526bbb3ce2a0da37da512a11f; ?>
<?php unset($__componentOriginal6330f08526bbb3ce2a0da37da512a11f); ?>
<?php endif; ?>
             <?php $__env->endSlot(); ?>

            <div style="display: flex; flex-direction: column; gap: 0.4rem; max-height: 580px; overflow-y: auto; padding-right: 2px;">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $userSessions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $session): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <button
                        type="button"
                        <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'session-'.e($session['id']).''; ?>wire:key="session-<?php echo e($session['id']); ?>"
                        wire:click="selectSession(<?php echo e($session['id']); ?>)"
                        style="text-align: left; padding: 0.55rem 0.65rem; border-radius: 0.55rem; border: 1px solid <?php echo e($selectedSessionId === $session['id'] ? '#4f46e5' : 'rgba(148,163,184,0.28)'); ?>; background-color: <?php echo e($selectedSessionId === $session['id'] ? 'rgba(79, 70, 229, 0.1)' : 'transparent'); ?>; transition: all 0.15s;"
                    >
                        <div style="font-size: 0.8rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <?php echo e($session['title']); ?>

                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.2rem; font-size: 0.68rem; opacity: 0.7; gap: 0.25rem;">
                            <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo e($session['template_name']); ?></span>
                            <span style="flex-shrink: 0;"><?php echo e($session['updated_at']); ?></span>
                        </div>
                    </button>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    <div style="text-align: center; padding: 1.5rem 0.25rem; opacity: 0.65; font-size: 0.78rem;">
                        Belum ada riwayat chat. Klik <strong>Baru</strong>.
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalee08b1367eba38734199cf7829b1d1e9)): ?>
<?php $attributes = $__attributesOriginalee08b1367eba38734199cf7829b1d1e9; ?>
<?php unset($__attributesOriginalee08b1367eba38734199cf7829b1d1e9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalee08b1367eba38734199cf7829b1d1e9)): ?>
<?php $component = $__componentOriginalee08b1367eba38734199cf7829b1d1e9; ?>
<?php unset($__componentOriginalee08b1367eba38734199cf7829b1d1e9); ?>
<?php endif; ?>

        
        <?php if (isset($component)) { $__componentOriginalee08b1367eba38734199cf7829b1d1e9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalee08b1367eba38734199cf7829b1d1e9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.section.index','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

             <?php $__env->slot('heading', null, []); ?> 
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
                    <span><?php echo e($this->activeTemplate['name'] ?? 'Asisten Diskusi AI'); ?></span>
                </div>
             <?php $__env->endSlot(); ?>

             <?php $__env->slot('headerEnd', null, []); ?> 
                <div style="display: flex; align-items: center; gap: 0.45rem;">
                    <label for="template-select" style="font-size: 0.78rem; font-weight: 600; opacity: 0.8;">
                        Persona:
                    </label>
                    <select
                        id="template-select"
                        wire:model.live="selectedTemplateId"
                        <?php if($selectedSessionId !== null): echo 'disabled'; endif; ?>
                        class="fi-select-input rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-900"
                        style="padding: 0.3rem 0.65rem; border-radius: 0.55rem; border: 1px solid rgba(148,163,184,0.4);"
                    >
                        <option value="">Asisten AI (Default)</option>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $groupedTemplates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $categoryName => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <optgroup label="<?php echo e($categoryName); ?>">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tpl): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                    <option value="<?php echo e($tpl['id']); ?>"><?php echo e($tpl['name']); ?></option>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            </optgroup>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    </select>
                </div>
             <?php $__env->endSlot(); ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->activeTemplate): ?>
                <div style="padding: 0.5rem 0.8rem; margin-bottom: 0.7rem; border-radius: 0.6rem; border-left: 3px solid #4f46e5; background: rgba(79, 70, 229, 0.06); font-size: 0.78rem; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 220px;">
                        <strong><?php echo e($this->activeTemplate['name']); ?></strong>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! empty($this->activeTemplate['trusted_domains'])): ?>
                            <?php
                                $domainList = array_values(array_filter(array_map('trim', explode(',', $this->activeTemplate['trusted_domains']))));
                            ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(count($domainList) > 1): ?>
                                <select
                                    wire:model.live="selectedSearchDomain"
                                    style="margin-left: 0.4rem; padding: 0.12rem 0.45rem; border-radius: 0.4rem; border: 1px solid rgba(22,163,74,0.45); background: rgba(22,163,74,0.1); color: #15803d; font-weight: 600; font-size: 0.72rem;"
                                >
                                    <option value="all">🌐 Semua Sumber (<?php echo e(count($domainList)); ?> Instansi Sekaligus)</option>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $domainList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dom): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                        <option value="<?php echo e($dom); ?>">🎯 Hanya <?php echo e($dom); ?></option>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                </select>
                            <?php else: ?>
                                <span style="margin-left: 0.35rem; padding: 0.1rem 0.4rem; border-radius: 0.35rem; background: rgba(22,163,74,0.14); color: #15803d; font-weight: 600; font-size: 0.71rem;">
                                    Rujukan: <?php echo e($this->activeTemplate['trusted_domains']); ?>

                                </span>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! empty($this->activeTemplate['role_prompt'])): ?>
                            <span style="opacity: 0.8;"> — <?php echo e(\Illuminate\Support\Str::limit($this->activeTemplate['role_prompt'], 100)); ?></span>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! empty($this->activeTemplate['input_data_example'])): ?>
                        <?php if (isset($component)) { $__componentOriginal6330f08526bbb3ce2a0da37da512a11f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal6330f08526bbb3ce2a0da37da512a11f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.button.index','data' => ['size' => 'xs','color' => 'gray','wire:click' => 'useTemplateExample']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 'xs','color' => 'gray','wire:click' => 'useTemplateExample']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                            Isi Contoh Topik
                         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal6330f08526bbb3ce2a0da37da512a11f)): ?>
<?php $attributes = $__attributesOriginal6330f08526bbb3ce2a0da37da512a11f; ?>
<?php unset($__attributesOriginal6330f08526bbb3ce2a0da37da512a11f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal6330f08526bbb3ce2a0da37da512a11f)): ?>
<?php $component = $__componentOriginal6330f08526bbb3ce2a0da37da512a11f; ?>
<?php unset($__componentOriginal6330f08526bbb3ce2a0da37da512a11f); ?>
<?php endif; ?>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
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
                <?php
                    $assistantDisplayName = $this->activeTemplate['name'] ?? 'Asisten AI';
                ?>

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $chatMessages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $msg): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($msg['is_user']): ?>
                        <div <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'msg-'.e($msg['id']).''; ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'msg-'.e($msg['id']).''; ?>wire:key="msg-<?php echo e($msg['id']); ?>" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.25rem;">
                            <div style="max-width: 78%; padding: 0.65rem 0.95rem; border-radius: 1.1rem 1.1rem 0.25rem 1.1rem; background: linear-gradient(135deg, #4f46e5, #6366f1); color: #ffffff; box-shadow: 0 2px 8px rgba(79,70,229,0.18);">
                                <div style="font-size: 0.88rem; white-space: pre-wrap; line-height: 1.55;"><?php echo e($msg['plain_text']); ?></div>
                                <div style="text-align: right; font-size: 0.67rem; opacity: 0.75; margin-top: 0.2rem;"><?php echo e($msg['time']); ?></div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.35rem;" x-data="{ copiedQ: false }">
                                <button
                                    type="button"
                                    x-on:click="navigator.clipboard.writeText(<?php echo \Illuminate\Support\Js::from($msg['plain_text'])->toHtml() ?>); copiedQ = true; setTimeout(() => copiedQ = false, 1800);"
                                    style="font-size: 0.7rem; opacity: 0.75; padding: 0.12rem 0.45rem; border-radius: 0.35rem; border: 1px solid rgba(148,163,184,0.35); cursor: pointer;"
                                >
                                    <span x-show="!copiedQ">📋 Salin Pertanyaan</span>
                                    <span x-show="copiedQ" style="color: #16a34a; font-weight: 600;">✓ Tersalin</span>
                                </button>
                                <button
                                    type="button"
                                    x-on:click="$wire.set('prompt', <?php echo \Illuminate\Support\Js::from($msg['plain_text'])->toHtml() ?>); document.getElementById('gemini-prompt-input')?.focus();"
                                    style="font-size: 0.7rem; opacity: 0.75; padding: 0.12rem 0.45rem; border-radius: 0.35rem; border: 1px solid rgba(148,163,184,0.35); cursor: pointer;"
                                >
                                    ↩ Tempel ke Input
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <div <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'msg-'.e($msg['id']).''; ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'msg-'.e($msg['id']).''; ?>wire:key="msg-<?php echo e($msg['id']); ?>" style="display: flex; align-items: flex-start; gap: 0.6rem; max-width: 94%;">
                            <div style="width: 26px; height: 26px; border-radius: 50%; background: linear-gradient(135deg, #4f46e5, #06b6d4); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; flex-shrink: 0; margin-top: 2px;">
                                ✦
                            </div>
                            <div style="flex: 1; min-width: 0;">
                                <div style="display: flex; align-items: center; gap: 0.45rem; margin-bottom: 0.2rem; font-size: 0.74rem; opacity: 0.75;">
                                    <strong><?php echo e($assistantDisplayName); ?></strong>
                                    <span>• <?php echo e($msg['time']); ?></span>
                                </div>
                                <div class="fi-prose max-w-none text-sm leading-relaxed" style="overflow-x: auto;">
                                    <?php echo $msg['safe_html']; ?>

                                </div>
                                <div style="margin-top: 0.4rem; display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;" x-data="{ copiedA: false }">
                                    <button
                                        type="button"
                                        x-on:click="navigator.clipboard.writeText(<?php echo \Illuminate\Support\Js::from($msg['plain_text'])->toHtml() ?>); copiedA = true; setTimeout(() => copiedA = false, 1800);"
                                        style="font-size: 0.71rem; opacity: 0.75; padding: 0.15rem 0.5rem; border-radius: 0.35rem; border: 1px solid rgba(148,163,184,0.35); cursor: pointer;"
                                    >
                                        <span x-show="!copiedA">📋 Salin Jawaban</span>
                                        <span x-show="copiedA" style="color: #16a34a; font-weight: 600;">✓ Tersalin</span>
                                    </button>
                                    <button
                                        type="button"
                                        x-on:click="$wire.set('prompt', 'Tindak lanjuti poin berikut:\n' + <?php echo \Illuminate\Support\Js::from(\Illuminate\Support\Str::limit($msg['plain_text'], 800))->toHtml() ?>); document.getElementById('gemini-prompt-input')?.focus();"
                                        style="font-size: 0.71rem; opacity: 0.75; padding: 0.15rem 0.5rem; border-radius: 0.35rem; border: 1px solid rgba(148,163,184,0.35); cursor: pointer;"
                                    >
                                        ↩ Kutip ke Input
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    <div style="margin: auto; text-align: center; max-width: 490px; padding: 1rem;">
                        <div style="font-size: 1.75rem; color: #4f46e5; margin-bottom: 0.35rem;">✦</div>
                        <p style="font-weight: 700; font-size: 1.05rem; margin-bottom: 0.35rem;">
                            Halo, apa yang ingin kita bahas hari ini?
                        </p>
                        <p style="font-size: 0.83rem; opacity: 0.72;">
                            Ketik topik lalu klik <strong>🔍 Cari Referensi</strong> untuk memilih daftar artikel/tabel dari sumber resmi tanpa kuota AI, atau langsung kirim pesan / tempel file Excel &amp; gambar.
                        </p>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                <div wire:loading.flex wire:target="sendPrompt,analyzeSelectedReferences" style="align-items: center; gap: 0.6rem; padding: 0.2rem 0;">
                    <div style="width: 26px; height: 26px; border-radius: 50%; background: linear-gradient(135deg, #4f46e5, #06b6d4); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 0.8rem;">
                        ✦
                    </div>
                    <div style="font-size: 0.8rem; opacity: 0.75; font-style: italic;">
                        <?php echo e($assistantDisplayName); ?> sedang menyusun analisis...
                    </div>
                </div>
            </div>
            
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! empty($webSearchResults)): ?>
                <div style="padding: 0.75rem 0.9rem; margin-bottom: 0.8rem; border-radius: 0.75rem; border: 1px solid #4f46e5; background: rgba(79, 70, 229, 0.05);">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.55rem; flex-wrap: wrap;">
                        <div style="font-size: 0.82rem; font-weight: 700; color: #4f46e5;">
                            📚 Daftar Referensi Ditemukan (<?php echo e(count($webSearchResults)); ?> item) — Centang yang Ingin Dibedah:
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <?php if (isset($component)) { $__componentOriginal6330f08526bbb3ce2a0da37da512a11f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal6330f08526bbb3ce2a0da37da512a11f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.button.index','data' => ['type' => 'button','size' => 'xs','color' => 'success','icon' => 'heroicon-o-sparkles','wire:click' => 'analyzeSelectedReferences','wire:loading.attr' => 'disabled','wire:target' => 'analyzeSelectedReferences']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['type' => 'button','size' => 'xs','color' => 'success','icon' => 'heroicon-o-sparkles','wire:click' => 'analyzeSelectedReferences','wire:loading.attr' => 'disabled','wire:target' => 'analyzeSelectedReferences']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                                Analisis Item Terpilih (<?php echo e(count($selectedResultIndexes)); ?>)
                             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal6330f08526bbb3ce2a0da37da512a11f)): ?>
<?php $attributes = $__attributesOriginal6330f08526bbb3ce2a0da37da512a11f; ?>
<?php unset($__attributesOriginal6330f08526bbb3ce2a0da37da512a11f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal6330f08526bbb3ce2a0da37da512a11f)): ?>
<?php $component = $__componentOriginal6330f08526bbb3ce2a0da37da512a11f; ?>
<?php unset($__componentOriginal6330f08526bbb3ce2a0da37da512a11f); ?>
<?php endif; ?>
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
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $webSearchResults; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $idx => $resItem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <label
                                <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'search-res-'.e($idx).''; ?>wire:key="search-res-<?php echo e($idx); ?>"
                                style="display: flex; align-items: flex-start; gap: 0.55rem; padding: 0.5rem 0.65rem; border-radius: 0.55rem; border: 1px solid rgba(148,163,184,0.32); background: rgba(255,255,255,0.65); cursor: pointer;"
                            >
                                <input
                                    type="checkbox"
                                    value="<?php echo e($idx); ?>"
                                    wire:model.live="selectedResultIndexes"
                                    style="margin-top: 3px; accent-color: #4f46e5;"
                                />
                                <div style="flex: 1; min-width: 0; font-size: 0.79rem; line-height: 1.45;">
                                    <div>
                                        <span style="font-weight: 700; color: #4f46e5;">#<?php echo e($idx + 1); ?>.</span>
                                        <a
                                            href="<?php echo e($resItem['link']); ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            style="color: #2563eb; font-weight: 700; text-decoration: underline;"
                                        >
                                            <?php echo e($resItem['title']); ?>

                                        </a>
                                        <span style="font-size: 0.7rem; opacity: 0.68;"> (<?php echo e($resItem['source_domain']); ?>)</span>
                                    </div>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! empty($resItem['description'])): ?>
                                        <div style="opacity: 0.8; margin-top: 0.15rem;"><?php echo e(\Illuminate\Support\Str::limit($resItem['description'], 170)); ?></div>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>
                            </label>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    </div>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <form wire:submit="sendPrompt" id="gemini-chat-form">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($pastedImage): ?>
                    <?php
                        $isImgFile = str_starts_with((string) $pastedImage->getMimeType(), 'image/');
                    ?>
                    <div style="display: inline-flex; align-items: center; gap: 0.65rem; padding: 0.45rem 0.65rem; margin-bottom: 0.5rem; border-radius: 0.65rem; border: 1px solid #4f46e5; background: rgba(79, 70, 229, 0.08);">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($isImgFile): ?>
                            <img src="<?php echo e($pastedImage->temporaryUrl()); ?>" alt="Pratinjau" style="height: 54px; width: auto; border-radius: 0.4rem; border: 1px solid rgba(148,163,184,0.35);" />
                        <?php else: ?>
                            <div style="padding: 0.45rem 0.65rem; border-radius: 0.45rem; background: #4f46e5; color: #fff; font-weight: 700; font-size: 0.78rem;">
                                📊 <?php echo e(strtoupper(pathinfo($pastedImage->getClientOriginalName(), PATHINFO_EXTENSION))); ?>

                            </div>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <div style="font-size: 0.76rem;">
                            <div style="font-weight: 600;"><?php echo e($pastedImage->getClientOriginalName()); ?></div>
                            <div style="opacity: 0.7;">Siap dianalisis — ketik arahan lalu tekan Enter</div>
                        </div>
                        <button type="button" wire:click="removePastedImage" title="Hapus Lampiran" style="padding: 0.2rem 0.45rem; border-radius: 0.35rem; background: #ef4444; color: #fff; font-size: 0.72rem; font-weight: 700; cursor: pointer;">
                            ✕
                        </button>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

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
                        placeholder="<?php echo e($this->activeTemplate['input_data_label'] ?? 'Ketik topik lalu klik Cari Referensi, atau langsung kirim pesan...'); ?>"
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

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['pastedImage'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <span style="color: #dc2626; font-size: 0.8rem; display: block; margin-top: 0.3rem;"><?php echo e($message); ?></span>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.35rem; font-size: 0.71rem; opacity: 0.65; padding: 0 0.25rem;">
                    <span><strong>Cari Referensi</strong> = Daftar pilihan dulu (0 token) • <strong>Enter</strong> = Kirim langsung ke AI</span>
                    <span>Mendukung PNG, JPG, XLSX, CSV, PDF (Maks. 10 MB)</span>
                </div>
            </form>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalee08b1367eba38734199cf7829b1d1e9)): ?>
<?php $attributes = $__attributesOriginalee08b1367eba38734199cf7829b1d1e9; ?>
<?php unset($__attributesOriginalee08b1367eba38734199cf7829b1d1e9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalee08b1367eba38734199cf7829b1d1e9)): ?>
<?php $component = $__componentOriginalee08b1367eba38734199cf7829b1d1e9; ?>
<?php unset($__componentOriginalee08b1367eba38734199cf7829b1d1e9); ?>
<?php endif; ?>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal166a02a7c5ef5a9331faf66fa665c256)): ?>
<?php $attributes = $__attributesOriginal166a02a7c5ef5a9331faf66fa665c256; ?>
<?php unset($__attributesOriginal166a02a7c5ef5a9331faf66fa665c256); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal166a02a7c5ef5a9331faf66fa665c256)): ?>
<?php $component = $__componentOriginal166a02a7c5ef5a9331faf66fa665c256; ?>
<?php unset($__componentOriginal166a02a7c5ef5a9331faf66fa665c256); ?>
<?php endif; ?>
<?php /**PATH D:\Server\laragon\www\app_geminiai\resources\views/filament/pages/gemini-workspace.blade.php ENDPATH**/ ?>