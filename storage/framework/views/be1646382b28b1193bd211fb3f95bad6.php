<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'serviceLine' => null,
    'trustTitle' => 'Software coverage, industries served, and filing discipline',
    'trustCopy' => 'Restore the trust layer buyers expect around software familiarity, compliance posture, and review discipline without reverting to clutter.',
    'processTitle' => 'How the engagement stays controlled',
    'processCopy' => 'Clients get clearer routing, document collection, review checkpoints, and next-step visibility throughout the engagement.',
    'testimonialTitle' => 'Client proof',
    'testimonialCopy' => 'Representative confidence from the kinds of engagements this service line supports.',
    'showAi' => false,
    'testimonialLimit' => 3,
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
    'serviceLine' => null,
    'trustTitle' => 'Software coverage, industries served, and filing discipline',
    'trustCopy' => 'Restore the trust layer buyers expect around software familiarity, compliance posture, and review discipline without reverting to clutter.',
    'processTitle' => 'How the engagement stays controlled',
    'processCopy' => 'Clients get clearer routing, document collection, review checkpoints, and next-step visibility throughout the engagement.',
    'testimonialTitle' => 'Client proof',
    'testimonialCopy' => 'Representative confidence from the kinds of engagements this service line supports.',
    'showAi' => false,
    'testimonialLimit' => 3,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php if (isset($component)) { $__componentOriginalddc88cc15b52d04171b462770e58e701 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalddc88cc15b52d04171b462770e58e701 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.trust-showcase','data' => ['compact' => true,'showAi' => $showAi,'serviceLine' => $serviceLine,'title' => $trustTitle,'copy' => $trustCopy]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.trust-showcase'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['compact' => true,'show-ai' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($showAi),'service-line' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($serviceLine),'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($trustTitle),'copy' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($trustCopy)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalddc88cc15b52d04171b462770e58e701)): ?>
<?php $attributes = $__attributesOriginalddc88cc15b52d04171b462770e58e701; ?>
<?php unset($__attributesOriginalddc88cc15b52d04171b462770e58e701); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalddc88cc15b52d04171b462770e58e701)): ?>
<?php $component = $__componentOriginalddc88cc15b52d04171b462770e58e701; ?>
<?php unset($__componentOriginalddc88cc15b52d04171b462770e58e701); ?>
<?php endif; ?>

<?php if (isset($component)) { $__componentOriginal7a7ffc1a990add0efce59dd68be27125 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7a7ffc1a990add0efce59dd68be27125 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.testimonials-section','data' => ['title' => $testimonialTitle,'copy' => $testimonialCopy,'serviceLine' => $serviceLine,'limit' => $testimonialLimit]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.testimonials-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($testimonialTitle),'copy' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($testimonialCopy),'service-line' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($serviceLine),'limit' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($testimonialLimit)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7a7ffc1a990add0efce59dd68be27125)): ?>
<?php $attributes = $__attributesOriginal7a7ffc1a990add0efce59dd68be27125; ?>
<?php unset($__attributesOriginal7a7ffc1a990add0efce59dd68be27125); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7a7ffc1a990add0efce59dd68be27125)): ?>
<?php $component = $__componentOriginal7a7ffc1a990add0efce59dd68be27125; ?>
<?php unset($__componentOriginal7a7ffc1a990add0efce59dd68be27125); ?>
<?php endif; ?>

<?php if (isset($component)) { $__componentOriginal3a5d788310da4aabc5cf83e98cc9cd63 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3a5d788310da4aabc5cf83e98cc9cd63 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.process-section','data' => ['compact' => true,'dark' => true,'title' => $processTitle,'copy' => $processCopy]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.process-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['compact' => true,'dark' => true,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($processTitle),'copy' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($processCopy)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3a5d788310da4aabc5cf83e98cc9cd63)): ?>
<?php $attributes = $__attributesOriginal3a5d788310da4aabc5cf83e98cc9cd63; ?>
<?php unset($__attributesOriginal3a5d788310da4aabc5cf83e98cc9cd63); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3a5d788310da4aabc5cf83e98cc9cd63)): ?>
<?php $component = $__componentOriginal3a5d788310da4aabc5cf83e98cc9cd63; ?>
<?php unset($__componentOriginal3a5d788310da4aabc5cf83e98cc9cd63); ?>
<?php endif; ?>
<?php /**PATH /Users/sahajsetia/Desktop/TaxDeas Pro/.claude/worktrees/laughing-williamson/resources/views/components/public/service-confidence-stack.blade.php ENDPATH**/ ?>