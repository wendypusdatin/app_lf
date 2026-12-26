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

    <style>
        .gen-doc-prose h1, .gen-doc-prose h2 { font-size: 1.12rem; font-weight: 700; margin: 1.1rem 0 0.5rem 0; color: #1e3a8a; }
        .gen-doc-prose h3, .gen-doc-prose h4 { font-size: 0.98rem; font-weight: 700; margin: 0.9rem 0 0.4rem 0; }
        .gen-doc-prose p { margin: 0.45rem 0; line-height: 1.65; }
        .gen-doc-prose ul, .gen-doc-prose ol { margin: 0.45rem 0 0.65rem 1.35rem; }
        .gen-doc-prose table { width: 100%; border-collapse: collapse; margin: 0.85rem 0; font-size: 0.85rem; }
        .gen-doc-prose th, .gen-doc-prose td { border: 1px solid rgba(148,163,184,0.45); padding: 0.5rem 0.65rem; text-align: left; vertical-align: top; }
        .gen-doc-prose th { background: rgba(79,70,229,0.08); font-weight: 700; }
    </style>

    <?php echo $__env->make('filament.components.sequential-stepper', [
        'steps' => [
            1 => '1. Input Dokumen / Visual',
            2 => '2. Identifikasi & Kerangka',
            3 => '3. Edit & Arahan Tambahan',
            4 => '4. Dokumen Final & Ekspor',
        ],
        'currentStep' => $this->currentStep,
        'maxUnlockedStep' => $this->maxUnlockedStep,
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($this->currentStep === 1): ?>
        <?php echo $__env->make('filament.pages.general-steps.step-1-input', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php elseif($this->currentStep === 2): ?>
        <?php echo $__env->make('filament.pages.general-steps.step-2-analysis', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php elseif($this->currentStep === 3): ?>
        <?php echo $__env->make('filament.pages.general-steps.step-3-edit', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php else: ?>
        <?php echo $__env->make('filament.pages.general-steps.step-4-final', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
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
<?php /**PATH D:\Server\laragon\www\app_geminiai\resources\views/filament/pages/general-document-analyzer.blade.php ENDPATH**/ ?>