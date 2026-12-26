<div style="display: flex; flex-direction: row; align-items: center; justify-content: center; width: 100%; gap: 0.625rem; margin: -0.25rem 0;">
    <div style="overflow: hidden; border-radius: 0.5rem; border: 1px solid #cbd5e1; background-color: #f1f5f9;">
        <img
            src="<?php echo e($this->captchaImage); ?>"
            alt="Kode Keamanan Captcha"
            style="display: block; width: 165px; height: 44px; object-fit: contain; user-select: none;"
        />
    </div>

    <?php if (isset($component)) { $__componentOriginal6330f08526bbb3ce2a0da37da512a11f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal6330f08526bbb3ce2a0da37da512a11f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.button.index','data' => ['type' => 'button','color' => 'gray','size' => 'sm','icon' => 'heroicon-o-arrow-path','wire:click' => 'refreshCaptcha']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['type' => 'button','color' => 'gray','size' => 'sm','icon' => 'heroicon-o-arrow-path','wire:click' => 'refreshCaptcha']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        Ganti Kode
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
</div>
<?php /**PATH D:\Server\laragon\www\app_geminiai\resources\views/filament/components/captcha-field.blade.php ENDPATH**/ ?>