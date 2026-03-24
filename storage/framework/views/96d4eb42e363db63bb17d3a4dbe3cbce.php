<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => __('IRS-Registered Tax, Accounting & Outsourcing Services for CPA Firms | US Tax Deals'),'description' => __('US Tax Deals Inc. is an IRS-registered firm providing outsourced accounting, bookkeeping, tax filing, FBAR/FATCA, ITIN, and corporate tax services for CPA firms and businesses across the USA.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('IRS-Registered Tax, Accounting & Outsourcing Services for CPA Firms | US Tax Deals')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('US Tax Deals Inc. is an IRS-registered firm providing outsourced accounting, bookkeeping, tax filing, FBAR/FATCA, ITIN, and corporate tax services for CPA firms and businesses across the USA.'))]); ?>

<?php $__env->startPush('head'); ?>
    <link rel="canonical" href="<?php echo e(url('/')); ?>" />
    <meta name="robots" content="index, follow" />
    <meta name="keywords" content="outsourced accounting services, bookkeeping for CPA firms, tax filing USA, FBAR FATCA compliance, IRS registered tax firm, corporate tax filing, ITIN processing, entity formation, CPA outsourcing, accounting bookkeeping outsourcing" />
<?php $__env->stopPush(); ?>

<?php
    $trust = app(\App\Support\PublicTrustContent::class);
    $heroTechnology = collect($trust->softwareCategories())->take(4);
    $heroIndustryChips = collect($trust->industries())->take(8);
    $heroAi = $trust->aiPositioning();
    $serviceCards = [
        [
            'title' => 'Accounting & Bookkeeping',
            'copy' => 'Dedicated back-office accounting, reconciliations, reporting, and cleanup support for CPA firms and growth-stage businesses.',
            'href' => route('accounting-bookkeeping-services'),
            'icon' => asset('images/offer/accounting.svg'),
            'points' => ['Daily bookkeeping coverage', 'Month-end close support', 'Controller-level reporting'],
            'badge' => 'Most requested',
        ],
        [
            'title' => 'Federal & State Tax Filing',
            'copy' => 'Precision individual tax preparation, multi-state returns, amendments, and planning support with a compliance-first process.',
            'href' => route('federal-state-tax'),
            'icon' => asset('images/offer/fedral_state.svg'),
            'points' => ['1040 and state returns', 'Multi-state complexity', 'Planning and amendments'],
            'badge' => null,
        ],
        [
            'title' => 'Corporate Tax & Entity Work',
            'copy' => 'Business filings, entity setup, and ongoing tax compliance for LLCs, partnerships, S corps, and corporations.',
            'href' => route('corporate-tax'),
            'icon' => asset('images/offer/business.svg'),
            'points' => ['1120 / 1120-S / 1065', 'Entity formation support', 'Quarterly compliance'],
            'badge' => null,
        ],
        [
            'title' => 'Tax Representation',
            'copy' => 'Notice handling, audit support, amendments, and representation-related workflows with stronger documentation control.',
            'href' => route('tax-representation'),
            'icon' => asset('images/offer/represent.svg'),
            'points' => ['IRS and state notices', 'Amendments and corrections', 'Case communication'],
            'badge' => null,
        ],
        [
            'title' => 'FBAR / FATCA',
            'copy' => 'Foreign reporting support for U.S. persons and households that need clearer threshold and documentation guidance.',
            'href' => route('fbar-fatca-processing'),
            'icon' => asset('images/offer/fbar.svg'),
            'points' => ['Foreign account review', 'Threshold clarification', 'Cross-border coordination'],
            'badge' => null,
        ],
        [
            'title' => 'ITIN & Compliance Support',
            'copy' => 'ITIN application support, document coordination, and filing-readiness guidance for cross-border families and dependents.',
            'href' => route('itin-processing'),
            'icon' => asset('images/offer/itin.svg'),
            'points' => ['Application and renewal help', 'Documentation path', 'Filing coordination'],
            'badge' => null,
        ],
    ];

    $proofCards = [
        ['label' => 'CPA firms served', 'value' => '40+', 'detail' => 'Long-term outsourcing and filing relationships'],
        ['label' => 'Returns & projects', 'value' => '15K+', 'detail' => 'Tax filings, compliance work, and recurring accounting'],
        ['label' => 'Years in market', 'value' => '10+', 'detail' => 'Operational experience across tax and bookkeeping'],
        ['label' => 'Professionals', 'value' => '50+', 'detail' => 'Dedicated specialists supporting client delivery'],
    ];

?>

<div class="public-page">
    
    <section class="public-section pb-8">
        <div class="public-container">
            <div class="public-hero">
                <div class="public-hero-grid">
                    <div class="public-hero-copy-column">
                        <span class="public-kicker">IRS-registered tax, bookkeeping & compliance partner</span>
                        <h1 class="public-title">Premium tax and accounting operations for firms that need trust, speed, and zero confusion.</h1>
                        <p class="public-copy">
                            US Tax Deals helps CPA firms, businesses, and individual clients handle accounting, bookkeeping, tax filing, FBAR/FATCA, ITIN work, and entity support on a cleaner operational foundation.
                        </p>

                        <div class="public-hero-actions">
                            <a href="<?php echo e(route('get-started')); ?>" class="public-button public-button-primary">Start guided intake</a>
                            <a href="<?php echo e(route('refund-estimate')); ?>" class="public-button public-button-secondary">Get refund estimate</a>
                            <a href="<?php echo e(route('contact')); ?>" class="public-button public-button-ghost">Book consultation</a>
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <?php if (isset($component)) { $__componentOriginald62171ec7a93eaefc60eace939c26887 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald62171ec7a93eaefc60eace939c26887 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.badge','data' => ['tone' => 'success']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['tone' => 'success']); ?>IRS-registered <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginald62171ec7a93eaefc60eace939c26887)): ?>
<?php $attributes = $__attributesOriginald62171ec7a93eaefc60eace939c26887; ?>
<?php unset($__attributesOriginald62171ec7a93eaefc60eace939c26887); ?>
<?php endif; ?>
<?php if (isset($__componentOriginald62171ec7a93eaefc60eace939c26887)): ?>
<?php $component = $__componentOriginald62171ec7a93eaefc60eace939c26887; ?>
<?php unset($__componentOriginald62171ec7a93eaefc60eace939c26887); ?>
<?php endif; ?>
                            <?php if (isset($component)) { $__componentOriginald62171ec7a93eaefc60eace939c26887 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald62171ec7a93eaefc60eace939c26887 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.badge','data' => ['tone' => 'info']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['tone' => 'info']); ?>Nationwide support <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginald62171ec7a93eaefc60eace939c26887)): ?>
<?php $attributes = $__attributesOriginald62171ec7a93eaefc60eace939c26887; ?>
<?php unset($__attributesOriginald62171ec7a93eaefc60eace939c26887); ?>
<?php endif; ?>
<?php if (isset($__componentOriginald62171ec7a93eaefc60eace939c26887)): ?>
<?php $component = $__componentOriginald62171ec7a93eaefc60eace939c26887; ?>
<?php unset($__componentOriginald62171ec7a93eaefc60eace939c26887); ?>
<?php endif; ?>
                            <?php if (isset($component)) { $__componentOriginald62171ec7a93eaefc60eace939c26887 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald62171ec7a93eaefc60eace939c26887 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.badge','data' => ['tone' => 'warning']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['tone' => 'warning']); ?>Built for CPA firms <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginald62171ec7a93eaefc60eace939c26887)): ?>
<?php $attributes = $__attributesOriginald62171ec7a93eaefc60eace939c26887; ?>
<?php unset($__attributesOriginald62171ec7a93eaefc60eace939c26887); ?>
<?php endif; ?>
<?php if (isset($__componentOriginald62171ec7a93eaefc60eace939c26887)): ?>
<?php $component = $__componentOriginald62171ec7a93eaefc60eace939c26887; ?>
<?php unset($__componentOriginald62171ec7a93eaefc60eace939c26887); ?>
<?php endif; ?>
                        </div>
                    </div>

                    <div class="public-hero-visual">
                        <div class="public-hero-stack">
                            <div class="public-hero-board public-hero-spotlight">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-500">Operational depth</p>
                                        <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-950">A premium stack for tax, bookkeeping, filings, document control, and client follow-through.</p>
                                    </div>
                                    <span class="public-mini-chip"><?php echo e($heroAi['kicker']); ?></span>
                                </div>

                                <p class="mt-3 text-sm leading-7 text-slate-600">The site should feel like the business is strong because the business is strong. That means showing the software families, operating controls, industries, and AI-assisted workflow layers that sit behind the client experience.</p>

                                <div class="public-hero-board-grid mt-5">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $heroTechnology; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="public-hero-metric">
                                            <div class="public-hero-metric-value"><?php echo e(count($category['items'])); ?></div>
                                            <div class="public-hero-metric-label"><?php echo e($category['title']); ?></div>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>
                            </div>

                            <div class="grid gap-4 lg:grid-cols-2">
                                <div class="public-panel-subtle">
                                    <p class="public-section-kicker">Software environments</p>
                                    <p class="mt-3 text-sm leading-7 text-slate-600">A fuller mix of accounting, tax-prep, portal, review, and compliance-delivery contexts.</p>
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $heroTechnology->flatMap(fn (array $category) => collect($category['items'])->take(2))->take(8); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tool): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <span class="public-mini-chip"><?php echo e($tool['name']); ?></span>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </div>
                                </div>

                                <div class="public-panel-subtle">
                                    <p class="public-section-kicker">Claude-powered workflow layer</p>
                                    <div class="mt-3 space-y-3">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = collect($heroAi['stages'])->take(3); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stage): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <div class="rounded-[1rem] border border-slate-200/80 bg-white/85 px-3 py-3">
                                                <div class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700"><?php echo e($stage['mark']); ?></div>
                                                <div class="mt-1 text-sm font-semibold text-slate-900"><?php echo e($stage['title']); ?></div>
                                                <div class="mt-1 text-sm leading-6 text-slate-600"><?php echo e($stage['copy']); ?></div>
                                            </div>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="public-panel-subtle">
                                <p class="public-section-kicker">Industries that recognize themselves quickly</p>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $heroIndustryChips->take(6); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $industry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <span class="public-industry-pill"><?php echo e($industry); ?></span>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    
    <section class="public-section-dark">
        <div class="public-container">
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $proofCards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $card): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="rounded-[1.35rem] border border-white/10 bg-white/6 p-5 text-center">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-white/50"><?php echo e($card['label']); ?></p>
                        <p class="mt-2 text-4xl font-semibold tracking-tight text-white"><?php echo e($card['value']); ?></p>
                        <p class="mt-2 text-sm leading-6 text-white/58"><?php echo e($card['detail']); ?></p>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </div>
    </section>

    
    <section class="public-section">
        <div class="public-container">
            <div class="public-section-head-center">
                <p class="public-section-kicker">Service lines</p>
                <h2 class="public-title">Full-service coverage across tax, bookkeeping, and compliance.</h2>
                <p class="public-copy">Each service line is built around controlled intake, document discipline, and review-first delivery.</p>
            </div>

            <div class="mt-10 public-grid-3">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $serviceCards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="public-service-card">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($service['badge']): ?>
                            <div class="mb-5">
                                <?php if (isset($component)) { $__componentOriginald62171ec7a93eaefc60eace939c26887 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald62171ec7a93eaefc60eace939c26887 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.badge','data' => ['tone' => 'warning']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['tone' => 'warning']); ?><?php echo e($service['badge']); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginald62171ec7a93eaefc60eace939c26887)): ?>
<?php $attributes = $__attributesOriginald62171ec7a93eaefc60eace939c26887; ?>
<?php unset($__attributesOriginald62171ec7a93eaefc60eace939c26887); ?>
<?php endif; ?>
<?php if (isset($__componentOriginald62171ec7a93eaefc60eace939c26887)): ?>
<?php $component = $__componentOriginald62171ec7a93eaefc60eace939c26887; ?>
<?php unset($__componentOriginald62171ec7a93eaefc60eace939c26887); ?>
<?php endif; ?>
                            </div>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                        <div class="public-service-icon">
                            <img src="<?php echo e($service['icon']); ?>" alt="" class="h-10 w-10 object-contain" loading="lazy" />
                        </div>

                        <h2 class="public-card-title"><?php echo e($service['title']); ?></h2>
                        <p class="public-card-copy"><?php echo e($service['copy']); ?></p>

                        <div class="public-check-list">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $service['points']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $point): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="public-check-item">
                                    <span class="public-check-icon">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                    <span><?php echo e($point); ?></span>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>

                        <div class="mt-6">
                            <a href="<?php echo e($service['href']); ?>" class="public-button public-button-ghost">Explore service</a>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </div>
    </section>

    
    <section class="public-section-muted">
        <div class="public-container">
            <div class="public-section-head-center">
                <p class="public-section-kicker">Start here</p>
                <h2 class="public-title">Simple entry points into the right operational lane.</h2>
            </div>

            <div class="mt-10 grid gap-5 lg:grid-cols-3">
                <div class="rounded-[1.6rem] border border-slate-200/80 bg-white p-7 shadow-sm">
                    <p class="text-[1.15rem] font-semibold text-slate-900">Guided service intake</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">Best when you need the right service route first and want the team to direct the next step.</p>
                    <a href="<?php echo e(route('get-started')); ?>" class="public-button public-button-primary mt-5">Start intake</a>
                </div>

                <div class="rounded-[1.6rem] border border-slate-200/80 bg-white p-7 shadow-sm">
                    <p class="text-[1.15rem] font-semibold text-slate-900">Refund estimate request</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">Best when you already have a paystub or W-2 and want a quick estimate path.</p>
                    <a href="<?php echo e(route('refund-estimate')); ?>" class="public-button public-button-secondary mt-5">Open refund estimate</a>
                </div>

                <div class="rounded-[1.6rem] border border-slate-200/80 bg-white p-7 shadow-sm">
                    <p class="text-[1.15rem] font-semibold text-slate-900">Direct consultation</p>
                    <p class="mt-3 text-sm leading-7 text-slate-600">Best for CPA outsourcing, entity work, and higher-context questions.</p>
                    <a href="<?php echo e(route('contact')); ?>" class="public-button public-button-ghost mt-5">Contact the team</a>
                </div>
            </div>
        </div>
    </section>

    
    <?php if (isset($component)) { $__componentOriginalddc88cc15b52d04171b462770e58e701 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalddc88cc15b52d04171b462770e58e701 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.trust-showcase','data' => ['title' => 'Software depth, industry coverage, compliance posture, and Claude-powered workflow intelligence','copy' => 'The homepage now restores that depth in a more substantial, more memorable, more premium structure.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.trust-showcase'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Software depth, industry coverage, compliance posture, and Claude-powered workflow intelligence','copy' => 'The homepage now restores that depth in a more substantial, more memorable, more premium structure.']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.testimonials-section','data' => ['title' => 'What clients and firms say','copy' => 'Featured proof from the kinds of engagements US Tax Deals supports.','featuredOnly' => true,'limit' => 3]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.testimonials-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'What clients and firms say','copy' => 'Featured proof from the kinds of engagements US Tax Deals supports.','featured-only' => true,'limit' => 3]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.process-section','data' => ['title' => 'How work moves with less confusion','copy' => 'The process is designed to feel straightforward for clients while keeping document clarity and review discipline in place behind the scenes.','dark' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.process-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'How work moves with less confusion','copy' => 'The process is designed to feel straightforward for clients while keeping document clarity and review discipline in place behind the scenes.','dark' => true]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.cta-band','data' => ['kicker' => 'Ready to get started?','title' => 'Choose the clearest next step and we will take it from there.','copy' => 'Whether you need a refund estimate, tax filing support, bookkeeping help, or a broader outsourcing conversation, the next action should feel obvious.','primaryHref' => route('get-started'),'primaryLabel' => 'Start intake','secondaryHref' => route('contact'),'secondaryLabel' => 'Book consultation']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.cta-band'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['kicker' => 'Ready to get started?','title' => 'Choose the clearest next step and we will take it from there.','copy' => 'Whether you need a refund estimate, tax filing support, bookkeeping help, or a broader outsourcing conversation, the next action should feel obvious.','primary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('get-started')),'primary-label' => 'Start intake','secondary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('contact')),'secondary-label' => 'Book consultation']); ?>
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
<?php /**PATH /Users/sahajsetia/Desktop/TaxDeas Pro/.claude/worktrees/laughing-williamson/resources/views/welcome.blade.php ENDPATH**/ ?>