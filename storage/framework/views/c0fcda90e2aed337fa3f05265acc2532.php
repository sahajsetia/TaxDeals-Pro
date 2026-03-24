<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => __('About US Tax Deals | Premium Tax, Bookkeeping & Compliance Support'),'description' => __('Learn how US Tax Deals combines IRS-registered expertise, disciplined operations, and premium client support across tax, bookkeeping, and compliance services.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('About US Tax Deals | Premium Tax, Bookkeeping & Compliance Support')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Learn how US Tax Deals combines IRS-registered expertise, disciplined operations, and premium client support across tax, bookkeeping, and compliance services.'))]); ?>
    <?php
        $trust = app(\App\Support\PublicTrustContent::class);
        $aboutTechnology = collect($trust->softwareCategories())->take(3);
        $aboutIndustries = collect($trust->industries())->take(10);
        $aboutAi = $trust->aiPositioning();
        $values = [
            ['mark' => '01', 'title' => 'Accuracy-first delivery', 'copy' => 'Reviewed outputs, documented workflows, and consistent execution across recurring client work.'],
            ['mark' => '02', 'title' => 'Cross-functional support', 'copy' => 'Tax, bookkeeping, compliance, and client coordination under one operational roof.'],
            ['mark' => '03', 'title' => 'Secure client operations', 'copy' => 'Portal-driven intake, staff review loops, and auditable handoffs across the firm.'],
        ];
        $capabilities = [
            'Individual and business tax preparation',
            'Monthly bookkeeping and close discipline',
            'IRS notices, amendments, and representation support',
            'Entity formation and ongoing compliance guidance',
            'Cross-border and foreign asset reporting help',
            'CPA-firm back-office and coordination support',
            'ITIN and dependent-documentation support',
            'Multi-state filing and follow-through',
            'Portal-backed client communication after engagement',
        ];
    ?>

    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <?php if (isset($component)) { $__componentOriginal7667e390c55120bda1fc27c0189959e9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7667e390c55120bda1fc27c0189959e9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.page-hero','data' => ['kicker' => 'About the firm','title' => 'A modern tax and bookkeeping team built for clarity, control, and trust.','copy' => 'US Tax Deals combines professional tax expertise with disciplined operations, secure document handling, and clear client coordination. The result is a firm experience that feels calm for clients and controlled for staff.','primaryHref' => route('contact'),'primaryLabel' => 'Book a consultation','secondaryHref' => route('services'),'secondaryLabel' => 'Explore services']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.page-hero'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['kicker' => 'About the firm','title' => 'A modern tax and bookkeeping team built for clarity, control, and trust.','copy' => 'US Tax Deals combines professional tax expertise with disciplined operations, secure document handling, and clear client coordination. The result is a firm experience that feels calm for clients and controlled for staff.','primary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('contact')),'primary-label' => 'Book a consultation','secondary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('services')),'secondary-label' => 'Explore services']); ?>
                     <?php $__env->slot('footer', null, []); ?> 
                        <div class="public-hero-support-strip xl:grid-cols-3">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $values; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="public-hero-support-card">
                                    <p class="public-hero-support-mark"><?php echo e($value['mark']); ?></p>
                                    <p class="public-hero-support-title"><?php echo e($value['title']); ?></p>
                                    <p class="public-hero-support-copy"><?php echo e($value['copy']); ?></p>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                     <?php $__env->endSlot(); ?>

                    <div class="public-hero-stack">
                        <div class="public-hero-board">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <?php if (isset($component)) { $__componentOriginal513aa3a3012ffd5e29706b951e32f28d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal513aa3a3012ffd5e29706b951e32f28d = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.stat','data' => ['label' => 'States served','value' => '50']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'States served','value' => '50']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal513aa3a3012ffd5e29706b951e32f28d)): ?>
<?php $attributes = $__attributesOriginal513aa3a3012ffd5e29706b951e32f28d; ?>
<?php unset($__attributesOriginal513aa3a3012ffd5e29706b951e32f28d); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal513aa3a3012ffd5e29706b951e32f28d)): ?>
<?php $component = $__componentOriginal513aa3a3012ffd5e29706b951e32f28d; ?>
<?php unset($__componentOriginal513aa3a3012ffd5e29706b951e32f28d); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginal513aa3a3012ffd5e29706b951e32f28d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal513aa3a3012ffd5e29706b951e32f28d = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.stat','data' => ['label' => 'Primary lanes','value' => 'Tax + books']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Primary lanes','value' => 'Tax + books']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal513aa3a3012ffd5e29706b951e32f28d)): ?>
<?php $attributes = $__attributesOriginal513aa3a3012ffd5e29706b951e32f28d; ?>
<?php unset($__attributesOriginal513aa3a3012ffd5e29706b951e32f28d); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal513aa3a3012ffd5e29706b951e32f28d)): ?>
<?php $component = $__componentOriginal513aa3a3012ffd5e29706b951e32f28d; ?>
<?php unset($__componentOriginal513aa3a3012ffd5e29706b951e32f28d); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginal513aa3a3012ffd5e29706b951e32f28d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal513aa3a3012ffd5e29706b951e32f28d = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.stat','data' => ['label' => 'Delivery model','value' => 'Review-first']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Delivery model','value' => 'Review-first']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal513aa3a3012ffd5e29706b951e32f28d)): ?>
<?php $attributes = $__attributesOriginal513aa3a3012ffd5e29706b951e32f28d; ?>
<?php unset($__attributesOriginal513aa3a3012ffd5e29706b951e32f28d); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal513aa3a3012ffd5e29706b951e32f28d)): ?>
<?php $component = $__componentOriginal513aa3a3012ffd5e29706b951e32f28d; ?>
<?php unset($__componentOriginal513aa3a3012ffd5e29706b951e32f28d); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginal513aa3a3012ffd5e29706b951e32f28d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal513aa3a3012ffd5e29706b951e32f28d = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.stat','data' => ['label' => 'AI posture','value' => 'Human-controlled']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'AI posture','value' => 'Human-controlled']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal513aa3a3012ffd5e29706b951e32f28d)): ?>
<?php $attributes = $__attributesOriginal513aa3a3012ffd5e29706b951e32f28d; ?>
<?php unset($__attributesOriginal513aa3a3012ffd5e29706b951e32f28d); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal513aa3a3012ffd5e29706b951e32f28d)): ?>
<?php $component = $__componentOriginal513aa3a3012ffd5e29706b951e32f28d; ?>
<?php unset($__componentOriginal513aa3a3012ffd5e29706b951e32f28d); ?>
<?php endif; ?>
                            </div>
                        </div>

                        <div class="public-panel">
                            <p class="public-section-kicker">Why clients stay</p>
                            <h2 class="public-card-title mt-3">Professional depth without operational confusion.</h2>
                            <p class="public-card-copy">Clients get expert guidance, faster document handling, clear next steps, and a portal-backed workflow that removes guesswork from the process.</p>
                            <div class="mt-5 flex flex-wrap gap-2">
                                <span class="public-mini-chip">Software-familiar teams</span>
                                <span class="public-mini-chip">Human-reviewed delivery</span>
                                <span class="public-mini-chip">Claude-powered internal workflows</span>
                            </div>
                        </div>

                        <div class="grid gap-4 lg:grid-cols-2">
                            <div class="public-panel-subtle">
                                <p class="public-section-kicker">Platform families</p>
                                <div class="mt-4 space-y-3">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $aboutTechnology; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="rounded-[1rem] border border-slate-200/80 bg-white/85 px-4 py-3">
                                            <div class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700"><?php echo e($category['mark']); ?></div>
                                            <div class="mt-1 text-sm font-semibold text-slate-900"><?php echo e($category['title']); ?></div>
                                            <div class="mt-1 text-sm leading-6 text-slate-600"><?php echo e($category['copy']); ?></div>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>
                            </div>

                            <div class="public-panel-subtle">
                                <p class="public-section-kicker"><?php echo e($aboutAi['kicker']); ?></p>
                                <p class="mt-3 text-sm leading-7 text-slate-600">The AI layer is strongest when it looks like disciplined operations, not hype. That means clear assistive use, visible guardrails, and human review still owning the outcome.</p>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = collect($aboutAi['guardrails']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $guardrail): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <span class="public-mini-chip"><?php echo e($guardrail); ?></span>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $aboutIndustries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $industry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <span class="public-industry-pill"><?php echo e($industry); ?></span>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>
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

        
        <section class="public-section-dark">
            <div class="public-container">
                <div class="public-section-head-center">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-white/55">Our principles</p>
                    <h2 class="public-title-light">What drives execution across every engagement.</h2>
                </div>
                <div class="mt-10 grid gap-5 md:grid-cols-3">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $values; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="rounded-[1.5rem] border border-white/10 bg-white/6 p-6">
                            <div class="inline-flex rounded-full border border-white/14 bg-white/10 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/72"><?php echo e($value['mark']); ?></div>
                            <h2 class="mt-4 text-[1.35rem] font-semibold tracking-tight text-white"><?php echo e($value['title']); ?></h2>
                            <p class="mt-3 text-sm leading-7 text-white/68"><?php echo e($value['copy']); ?></p>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </div>
        </section>

        
        <section class="public-section">
            <div class="public-container">
                <div class="public-grid-2 items-start">
                    <div class="public-section-head">
                        <p class="public-section-kicker">What we handle</p>
                        <h2 class="public-title">One product family across tax, bookkeeping, and compliance work.</h2>
                        <p class="public-copy">We support both one-time and recurring engagements, with a workflow designed to reduce delays, surface missing items quickly, and keep every case moving in a review-first way.</p>
                    </div>
                    <div class="public-panel">
                        <div class="public-check-list">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $capabilities; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $capability): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="public-check-item">
                                    <span class="public-check-icon">✓</span>
                                    <span><?php echo e($capability); ?></span>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <?php if (isset($component)) { $__componentOriginalddc88cc15b52d04171b462770e58e701 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalddc88cc15b52d04171b462770e58e701 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.trust-showcase','data' => ['title' => 'Firm credibility, software familiarity, industry breadth, and compliance posture','copy' => 'The about page now restores the deeper business substance buyers expect: the accounting and tax environments we work in, the industries we commonly support, the controls behind delivery, and the AI-supported operating model behind the scenes.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.trust-showcase'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Firm credibility, software familiarity, industry breadth, and compliance posture','copy' => 'The about page now restores the deeper business substance buyers expect: the accounting and tax environments we work in, the industries we commonly support, the controls behind delivery, and the AI-supported operating model behind the scenes.']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.testimonials-section','data' => ['title' => 'Client proof','copy' => 'Representative examples of the kind of confidence we aim to build across tax, bookkeeping, and compliance work.','limit' => 3,'featuredOnly' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.testimonials-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Client proof','copy' => 'Representative examples of the kind of confidence we aim to build across tax, bookkeeping, and compliance work.','limit' => 3,'featured-only' => true]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.process-section','data' => ['title' => 'How engagements stay controlled','copy' => 'Clarity up front, disciplined document handling, review before delivery, and visible next steps after each milestone.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.process-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'How engagements stay controlled','copy' => 'Clarity up front, disciplined document handling, review before delivery, and visible next steps after each milestone.']); ?>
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

        <section class="public-section">
            <div class="public-container">
                <?php if (isset($component)) { $__componentOriginalfc77e8a744561a7193e2903a291b8b2b = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalfc77e8a744561a7193e2903a291b8b2b = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.cta-band','data' => ['kicker' => 'Work with a team that keeps things clear','title' => 'Need help with taxes, bookkeeping, or compliance?','copy' => 'Start with the right entry point and we will route your matter into the correct workflow without adding extra friction.','primaryHref' => route('get-started'),'primaryLabel' => 'Start guided intake','secondaryHref' => route('refund-estimate'),'secondaryLabel' => 'Request refund estimate']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.cta-band'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['kicker' => 'Work with a team that keeps things clear','title' => 'Need help with taxes, bookkeeping, or compliance?','copy' => 'Start with the right entry point and we will route your matter into the correct workflow without adding extra friction.','primary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('get-started')),'primary-label' => 'Start guided intake','secondary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('refund-estimate')),'secondary-label' => 'Request refund estimate']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalfc77e8a744561a7193e2903a291b8b2b)): ?>
<?php $attributes = $__attributesOriginalfc77e8a744561a7193e2903a291b8b2b; ?>
<?php unset($__attributesOriginalfc77e8a744561a7193e2903a291b8b2b); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalfc77e8a744561a7193e2903a291b8b2b)): ?>
<?php $component = $__componentOriginalfc77e8a744561a7193e2903a291b8b2b; ?>
<?php unset($__componentOriginalfc77e8a744561a7193e2903a291b8b2b); ?>
<?php endif; ?>
            </div>
        </section>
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
<?php /**PATH /Users/sahajsetia/Desktop/TaxDeas Pro/.claude/worktrees/laughing-williamson/resources/views/about.blade.php ENDPATH**/ ?>