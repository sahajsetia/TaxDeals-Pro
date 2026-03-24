<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => __('Corporate Tax Services | US Tax Deals'),'description' => __('Corporate tax support for businesses that need cleaner coordination, filing support, and operational clarity.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Corporate Tax Services | US Tax Deals')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Corporate tax support for businesses that need cleaner coordination, filing support, and operational clarity.'))]); ?>
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <?php if (isset($component)) { $__componentOriginal7667e390c55120bda1fc27c0189959e9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7667e390c55120bda1fc27c0189959e9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.page-hero','data' => ['kicker' => 'Corporate tax','title' => 'Corporate tax support with a stronger operational backbone.','copy' => 'We help businesses and teams coordinate tax preparation, required support documents, and ongoing communication around corporate filing work.','primaryHref' => route('contact'),'primaryLabel' => 'Discuss business tax needs','secondaryHref' => route('pricing'),'secondaryLabel' => 'Pricing guidance']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.page-hero'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['kicker' => 'Corporate tax','title' => 'Corporate tax support with a stronger operational backbone.','copy' => 'We help businesses and teams coordinate tax preparation, required support documents, and ongoing communication around corporate filing work.','primary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('contact')),'primary-label' => 'Discuss business tax needs','secondary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('pricing')),'secondary-label' => 'Pricing guidance']); ?>
                    <div class="public-panel">
                        <p class="public-card-copy">Useful when the business needs better coordination between bookkeeping inputs, tax preparation, and document readiness.</p>
                    </div>
                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7667e390c55120bda1fc27c0189959e9)): ?>
<?php $attributes = $__attributesOriginal7667e390c55120bda1fc27c0189959e9; ?>
<?php unset($__attributesOriginal7667e390c55120bda1fc27c0189959e9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7667e390c55120bda1fc27c0189959e9)): ?>
<?php $component = $__componentOriginal7667e390c55120bda1fc27c0189959e9; ?>
<?php unset($__componentOriginal7667e390c55120bda1fc27c0189959e9); ?>
<?php endif; ?>
            </div>
        </section>

        <?php if (isset($component)) { $__componentOriginal82941a7a4930812d99f2b739f775e043 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal82941a7a4930812d99f2b739f775e043 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.service-confidence-stack','data' => ['serviceLine' => 'tax_filing','trustTitle' => 'Corporate-tax coordination, software context, and filing controls','trustCopy' => 'Business-return buyers expect more than a short promise. This section restores software familiarity, industry breadth, and review-first filing posture.','processTitle' => 'How corporate-tax work stays controlled','processCopy' => 'Corporate-tax engagements are routed around bookkeeping condition, required records, review checkpoints, and clear next steps before filing is completed.','testimonialTitle' => 'Business-tax proof','testimonialCopy' => 'Representative confidence from firms and businesses that needed stronger coordination around recurring or annual business tax work.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.service-confidence-stack'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['service-line' => 'tax_filing','trust-title' => 'Corporate-tax coordination, software context, and filing controls','trust-copy' => 'Business-return buyers expect more than a short promise. This section restores software familiarity, industry breadth, and review-first filing posture.','process-title' => 'How corporate-tax work stays controlled','process-copy' => 'Corporate-tax engagements are routed around bookkeeping condition, required records, review checkpoints, and clear next steps before filing is completed.','testimonial-title' => 'Business-tax proof','testimonial-copy' => 'Representative confidence from firms and businesses that needed stronger coordination around recurring or annual business tax work.']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal82941a7a4930812d99f2b739f775e043)): ?>
<?php $attributes = $__attributesOriginal82941a7a4930812d99f2b739f775e043; ?>
<?php unset($__attributesOriginal82941a7a4930812d99f2b739f775e043); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal82941a7a4930812d99f2b739f775e043)): ?>
<?php $component = $__componentOriginal82941a7a4930812d99f2b739f775e043; ?>
<?php unset($__componentOriginal82941a7a4930812d99f2b739f775e043); ?>
<?php endif; ?>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5863877a5171c196453bfa0bd807e410)): ?>
<?php $attributes = $__attributesOriginal5863877a5171c196453bfa0bd807e410; ?>
<?php unset($__attributesOriginal5863877a5171c196453bfa0bd807e410); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5863877a5171c196453bfa0bd807e410)): ?>
<?php $component = $__componentOriginal5863877a5171c196453bfa0bd807e410; ?>
<?php unset($__componentOriginal5863877a5171c196453bfa0bd807e410); ?>
<?php endif; ?>
<?php /**PATH /Users/sahajsetia/Desktop/TaxDeas Pro/.claude/worktrees/laughing-williamson/resources/views/corporate-tax.blade.php ENDPATH**/ ?>