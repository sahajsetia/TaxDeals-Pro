<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => __('Accounting & Bookkeeping Services | US Tax Deals'),'description' => __('Explore monthly bookkeeping, reconciliations, reporting, and close support for firms and businesses with US Tax Deals.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Accounting & Bookkeeping Services | US Tax Deals')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Explore monthly bookkeeping, reconciliations, reporting, and close support for firms and businesses with US Tax Deals.'))]); ?>
    <?php
        $trust = app(\App\Support\PublicTrustContent::class);
        $bookkeepingTech = collect($trust->softwareCategories('bookkeeping'))->take(2);
        $bookkeepingSignals = collect($trust->trustSignals('bookkeeping'))->take(3);
        $deliverables = ['Transaction posting and cleanup', 'Bank and credit-card reconciliation', 'Monthly reporting and close support', 'AP / AR coordination', 'Bookkeeping request tracking by period', 'Operational close readiness visibility'];
    ?>

    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <?php if (isset($component)) { $__componentOriginal7667e390c55120bda1fc27c0189959e9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7667e390c55120bda1fc27c0189959e9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.page-hero','data' => ['kicker' => 'Accounting & bookkeeping','title' => 'Monthly bookkeeping support with clearer ownership, period control, and close discipline.','copy' => 'We support recurring bookkeeping work with a process designed around monthly inputs, review loops, client requests, and conservative close readiness.','primaryHref' => route('contact'),'primaryLabel' => 'Book a bookkeeping consultation','secondaryHref' => route('pricing'),'secondaryLabel' => 'See pricing guidance']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.page-hero'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['kicker' => 'Accounting & bookkeeping','title' => 'Monthly bookkeeping support with clearer ownership, period control, and close discipline.','copy' => 'We support recurring bookkeeping work with a process designed around monthly inputs, review loops, client requests, and conservative close readiness.','primary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('contact')),'primary-label' => 'Book a bookkeeping consultation','secondary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('pricing')),'secondary-label' => 'See pricing guidance']); ?>
                     <?php $__env->slot('footer', null, []); ?> 
                        <div class="public-hero-support-strip xl:grid-cols-3">
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Monthly rhythm</p>
                                <p class="public-hero-support-title">Input control</p>
                                <p class="public-hero-support-copy">Recurring request loops, upload review, and period-aware follow-through before close.</p>
                            </div>
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Ownership</p>
                                <p class="public-hero-support-title">Review-first staffing</p>
                                <p class="public-hero-support-copy">Cleaner handoff between bookkeeper, reviewer, and client-facing follow-up.</p>
                            </div>
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Close discipline</p>
                                <p class="public-hero-support-title">Readiness visibility</p>
                                <p class="public-hero-support-copy">Month-end status stays clear before work is treated as final or client-ready.</p>
                            </div>
                        </div>
                     <?php $__env->endSlot(); ?>

                    <div class="public-hero-stack">
                        <div class="public-panel-subtle">
                            <p class="public-section-kicker">Best fit</p>
                            <p class="mt-4 text-sm leading-7 text-slate-600">Businesses and firms that need a cleaner monthly operating rhythm, better document follow-up, and clearer close readiness before each month is finalized.</p>
                        </div>

                        <div class="grid gap-4 lg:grid-cols-2">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $bookkeepingTech; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="public-panel-subtle">
                                    <p class="public-section-kicker"><?php echo e($category['title']); ?></p>
                                    <p class="mt-3 text-sm leading-7 text-slate-600"><?php echo e($category['copy']); ?></p>
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = array_slice($category['items'], 0, 4); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <span class="public-mini-chip"><?php echo e($item['name']); ?></span>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>

                        <div class="public-panel-subtle">
                            <p class="public-section-kicker">Monthly control highlights</p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $bookkeepingSignals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $signal): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <span class="public-industry-pill"><?php echo e($signal['title']); ?></span>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </div>
                        </div>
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

        <section class="public-section-muted">
            <div class="public-container">
                <div class="public-grid-2 items-start">
                    <div class="public-panel">
                        <h2 class="public-card-title">What the engagement covers</h2>
                        <div class="public-check-list">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $deliverables; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $deliverable): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="public-check-item"><span class="public-check-icon">✓</span><span><?php echo e($deliverable); ?></span></div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    </div>
                    <div class="public-proof-card">
                        <span class="public-badge-info">Review-first</span>
                        <h2 class="public-card-title mt-4">Built for recurring bookkeeping discipline.</h2>
                        <p class="public-card-copy">The same product family that supports tax cases and portal requests now supports monthly bookkeeping request loops, upload review, and period-aware close visibility.</p>
                    </div>
                </div>
            </div>
        </section>

        <?php if (isset($component)) { $__componentOriginal82941a7a4930812d99f2b739f775e043 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal82941a7a4930812d99f2b739f775e043 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.service-confidence-stack','data' => ['serviceLine' => 'bookkeeping','trustTitle' => 'Bookkeeping software coverage, monthly control, and close discipline','trustCopy' => 'Restore the credibility buyers expect around software familiarity, recurring month-end control, and review-first close discipline without burying the page in clutter.','showAi' => true,'processTitle' => 'How monthly bookkeeping stays under control','processCopy' => 'The bookkeeping lane is structured around cleaner monthly inputs, request loops, upload review, and explicit close-readiness checkpoints.','testimonialTitle' => 'Bookkeeping proof','testimonialCopy' => 'Representative proof from recurring bookkeeping and back-office engagements.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.service-confidence-stack'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['service-line' => 'bookkeeping','trust-title' => 'Bookkeeping software coverage, monthly control, and close discipline','trust-copy' => 'Restore the credibility buyers expect around software familiarity, recurring month-end control, and review-first close discipline without burying the page in clutter.','show-ai' => true,'process-title' => 'How monthly bookkeeping stays under control','process-copy' => 'The bookkeeping lane is structured around cleaner monthly inputs, request loops, upload review, and explicit close-readiness checkpoints.','testimonial-title' => 'Bookkeeping proof','testimonial-copy' => 'Representative proof from recurring bookkeeping and back-office engagements.']); ?>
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
<?php /**PATH /Users/sahajsetia/Desktop/TaxDeas Pro/.claude/worktrees/laughing-williamson/resources/views/accounting-bookkeeping-services.blade.php ENDPATH**/ ?>