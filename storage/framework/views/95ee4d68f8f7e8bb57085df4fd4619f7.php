<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => __('Tax Representation | US Tax Deals'),'description' => __('Get support for IRS notices, audit follow-up, and representation matters with US Tax Deals.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Tax Representation | US Tax Deals')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Get support for IRS notices, audit follow-up, and representation matters with US Tax Deals.'))]); ?>
    <?php
        $trust = app(\App\Support\PublicTrustContent::class);
        $representationTech = collect($trust->softwareCategories('representation'))->take(2);
        $representationSignals = collect($trust->trustSignals('representation'))->take(4);
        $items = ['IRS and state notice review', 'Audit response preparation', 'Documentation support and organization', 'Penalty and issue resolution guidance', 'Professional case communication'];
        $situations = [
            'IRS or state notices that need a documented response path',
            'Amendments or prior-period corrections tied to agency questions',
            'Penalty letters, issue-resolution follow-through, or missing-document cleanup',
            'Cases where communication, records, and deadlines need to stay organized',
        ];
    ?>
    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <?php if (isset($component)) { $__componentOriginal7667e390c55120bda1fc27c0189959e9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7667e390c55120bda1fc27c0189959e9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.page-hero','data' => ['kicker' => 'Representation','title' => 'Professional support when a filing issue turns into an agency problem.','copy' => 'We help clients respond to notices, organize documentation, and move through representation-related work with less confusion and more structure.','primaryHref' => route('contact'),'primaryLabel' => 'Talk to our team','secondaryHref' => route('faq'),'secondaryLabel' => 'Read FAQ']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.page-hero'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['kicker' => 'Representation','title' => 'Professional support when a filing issue turns into an agency problem.','copy' => 'We help clients respond to notices, organize documentation, and move through representation-related work with less confusion and more structure.','primary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('contact')),'primary-label' => 'Talk to our team','secondary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('faq')),'secondary-label' => 'Read FAQ']); ?>
                     <?php $__env->slot('footer', null, []); ?> 
                        <div class="public-hero-support-strip xl:grid-cols-3">
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Issue control</p>
                                <p class="public-hero-support-title">Notice-first triage</p>
                                <p class="public-hero-support-copy">Agency work starts by clarifying the problem, timeline, and records before the next response moves forward.</p>
                            </div>
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Documentation</p>
                                <p class="public-hero-support-title">Record discipline</p>
                                <p class="public-hero-support-copy">Supporting files, deadlines, and corrections stay organized instead of living across scattered threads.</p>
                            </div>
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Communication</p>
                                <p class="public-hero-support-title">Calmer follow-through</p>
                                <p class="public-hero-support-copy">Representation matters are strongest when every handoff, update, and requested file is clearly tracked.</p>
                            </div>
                        </div>
                     <?php $__env->endSlot(); ?>

                    <div class="public-hero-stack">
                        <div class="public-panel">
                            <h2 class="public-card-title">Typical support</h2>
                            <div class="public-check-list">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="public-check-item"><span class="public-check-icon">✓</span><span><?php echo e($item); ?></span></div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </div>
                        </div>

                        <div class="grid gap-4 lg:grid-cols-2">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $representationTech; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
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
                            <p class="public-section-kicker">Representation guardrails</p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $representationSignals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $signal): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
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
                        <h2 class="public-card-title">When this support is the right fit</h2>
                        <div class="public-check-list">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $situations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $situation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="public-check-item">
                                    <span class="public-check-icon">✓</span>
                                    <span><?php echo e($situation); ?></span>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    </div>

                    <div class="public-proof-card">
                        <span class="public-badge-warning">Higher stakes</span>
                        <h2 class="public-card-title mt-4">Representation work needs calmer communication and stronger record discipline.</h2>
                        <p class="public-card-copy">Notice and agency matters tend to deteriorate when deadlines, supporting records, and follow-up sit across too many channels. This lane is designed to reduce that confusion.</p>
                    </div>
                </div>
            </div>
        </section>

        <?php if (isset($component)) { $__componentOriginal82941a7a4930812d99f2b739f775e043 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal82941a7a4930812d99f2b739f775e043 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.service-confidence-stack','data' => ['serviceLine' => 'representation','trustTitle' => 'Representation trust signals and documentation discipline','trustCopy' => 'Higher-stakes matters need professional credibility, compliance discipline, and clearer documentation handling than a thin generic landing page.','showAi' => true,'processTitle' => 'How notice and representation work is handled','processCopy' => 'The representation lane emphasizes record collection, issue clarification, staff review, and visible next steps before responses or corrections move forward.','testimonialTitle' => 'Representation proof','testimonialCopy' => 'A representative sample of client confidence in higher-stakes support work.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.service-confidence-stack'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['service-line' => 'representation','trust-title' => 'Representation trust signals and documentation discipline','trust-copy' => 'Higher-stakes matters need professional credibility, compliance discipline, and clearer documentation handling than a thin generic landing page.','show-ai' => true,'process-title' => 'How notice and representation work is handled','process-copy' => 'The representation lane emphasizes record collection, issue clarification, staff review, and visible next steps before responses or corrections move forward.','testimonial-title' => 'Representation proof','testimonial-copy' => 'A representative sample of client confidence in higher-stakes support work.']); ?>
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
<?php /**PATH /Users/sahajsetia/Desktop/TaxDeas Pro/.claude/worktrees/laughing-williamson/resources/views/tax-representation.blade.php ENDPATH**/ ?>