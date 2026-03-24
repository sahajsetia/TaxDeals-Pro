<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => __('Services | US Tax Deals'),'description' => __('Explore US Tax Deals services across tax filing, bookkeeping, compliance, entity formation, and representation support.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Services | US Tax Deals')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Explore US Tax Deals services across tax filing, bookkeeping, compliance, entity formation, and representation support.'))]); ?>
    <?php
        $trust = app(\App\Support\PublicTrustContent::class);
        $serviceTechnology = collect($trust->softwareCategories())->take(4);
        $serviceIndustries = collect($trust->industryGroups())->take(3);
        $serviceAi = $trust->aiPositioning();
        $services = [
            ['title' => 'Accounting & bookkeeping', 'copy' => 'Monthly bookkeeping, reconciliations, reporting, and close support for businesses and firms.', 'href' => route('accounting-bookkeeping-services'), 'icon' => asset('images/services/2387635.png')],
            ['title' => 'Federal & state tax filing', 'copy' => 'Individual and business filing support with a clearer intake and document flow.', 'href' => route('federal-state-tax'), 'icon' => asset('images/services/fedral_and_state.svg')],
            ['title' => 'Tax representation', 'copy' => 'Professional support for IRS notices, audits, and issue resolution.', 'href' => route('tax-representation'), 'icon' => asset('images/services/tax_representaion.svg')],
            ['title' => 'ITIN processing', 'copy' => 'Application and renewal support with documentation guidance and compliance review.', 'href' => route('itin-processing'), 'icon' => asset('images/services/itin.svg')],
            ['title' => 'FBAR / FATCA', 'copy' => 'Foreign asset reporting guidance for U.S. persons and cross-border households.', 'href' => route('fbar-fatca-processing'), 'icon' => asset('images/services/FBAR_FATCA.svg')],
            ['title' => 'Entity formation', 'copy' => 'LLC and business setup support for new owners building the right structure.', 'href' => route('entity-formation'), 'icon' => asset('images/services/entity_formation.svg')],
            ['title' => 'Corporate tax', 'copy' => 'Operational tax support for growing businesses and multi-entity structures.', 'href' => route('corporate-tax'), 'icon' => asset('images/services/corporat_tax_filing.svg')],
            ['title' => 'Advanced tax planning', 'copy' => 'Higher-complexity planning, compliance coordination, and strategic tax support.', 'href' => route('advanced-tax'), 'icon' => asset('images/services/advance_tax_planning.svg')],
            ['title' => 'Indian tax support', 'copy' => 'Cross-border coordination for clients with U.S. and India tax considerations.', 'href' => route('indian-tax'), 'icon' => asset('images/services/indian_tax_files.svg')],
        ];
    ?>

    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <?php if (isset($component)) { $__componentOriginal7667e390c55120bda1fc27c0189959e9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7667e390c55120bda1fc27c0189959e9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.page-hero','data' => ['kicker' => 'Service lines','title' => 'Services designed for clear intake, disciplined execution, and premium client support.','copy' => 'From one-time tax work to recurring bookkeeping and compliance support, each service line is built to move clients through the right workflow with less ambiguity.','primaryHref' => route('get-started'),'primaryLabel' => 'Start guided intake','secondaryHref' => route('contact'),'secondaryLabel' => 'Talk to our team']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.page-hero'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['kicker' => 'Service lines','title' => 'Services designed for clear intake, disciplined execution, and premium client support.','copy' => 'From one-time tax work to recurring bookkeeping and compliance support, each service line is built to move clients through the right workflow with less ambiguity.','primary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('get-started')),'primary-label' => 'Start guided intake','secondary-href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('contact')),'secondary-label' => 'Talk to our team']); ?>
                     <?php $__env->slot('footer', null, []); ?> 
                        <div class="public-hero-support-strip xl:grid-cols-4">
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Service depth</p>
                                <p class="public-hero-support-title"><?php echo e(count($services)); ?> service lines</p>
                                <p class="public-hero-support-copy">From bookkeeping and filing to representation, cross-border work, and entity support.</p>
                            </div>
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Best fit</p>
                                <p class="public-hero-support-title">Tax + books</p>
                                <p class="public-hero-support-copy">The strongest engagements are built around clean intake, document control, and review-first execution.</p>
                            </div>
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Operating model</p>
                                <p class="public-hero-support-title">Portal-backed</p>
                                <p class="public-hero-support-copy">Client communication, file handling, and next-step visibility stay anchored to the workflow.</p>
                            </div>
                            <div class="public-hero-support-card">
                                <p class="public-hero-support-mark">Firm support</p>
                                <p class="public-hero-support-title">CPA-friendly</p>
                                <p class="public-hero-support-copy">Built for advisory teams, owner-led businesses, and clients who need clearer handoffs.</p>
                            </div>
                        </div>
                     <?php $__env->endSlot(); ?>

                    <div class="public-hero-stack">
                        <div class="public-panel">
                            <p class="public-section-kicker">Best fit</p>
                            <div class="mt-4 grid gap-3">
                                <div class="public-audience-card">
                                    <div class="text-sm font-semibold text-slate-900">Individuals and households</div>
                                    <p class="mt-2 text-sm leading-6 text-slate-600">Accurate filing, ITIN support, amendments, and clearer next steps once records are in.</p>
                                </div>
                                <div class="public-audience-card">
                                    <div class="text-sm font-semibold text-slate-900">Businesses and operators</div>
                                    <p class="mt-2 text-sm leading-6 text-slate-600">Bookkeeping, entity support, business returns, and recurring close discipline.</p>
                                </div>
                                <div class="public-audience-card">
                                    <div class="text-sm font-semibold text-slate-900">CPA firms and advisory teams</div>
                                    <p class="mt-2 text-sm leading-6 text-slate-600">Outsourced production, tax prep support, and compliance-heavy back-office capacity.</p>
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-4 lg:grid-cols-2">
                            <div class="public-panel-subtle">
                                <p class="public-section-kicker">Service stack</p>
                                <div class="public-hero-board-grid mt-4">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $serviceTechnology; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="public-hero-metric">
                                            <div class="public-hero-metric-value"><?php echo e(count($category['items'])); ?></div>
                                            <div class="public-hero-metric-label"><?php echo e($category['title']); ?></div>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>
                            </div>

                            <div class="public-panel-subtle">
                                <p class="public-section-kicker"><?php echo e($serviceAi['kicker']); ?></p>
                                <p class="mt-3 text-sm leading-7 text-slate-600">The services layer should look like a serious operating company: clear service lanes, stronger platform familiarity, and a visible assistive AI workflow layer with human review still in charge.</p>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $serviceAi['highlights']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $highlight): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <span class="public-mini-chip"><?php echo e($highlight); ?></span>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="public-panel-subtle">
                            <p class="public-section-kicker">Industries and case profiles</p>
                            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $serviceIndustries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="rounded-[1rem] border border-slate-200/80 bg-white/85 px-4 py-4">
                                        <div class="text-xs font-semibold uppercase tracking-[0.16em] text-red-600"><?php echo e($group['mark']); ?></div>
                                        <div class="mt-2 text-sm font-semibold text-slate-900"><?php echo e($group['title']); ?></div>
                                        <p class="mt-2 text-sm leading-6 text-slate-600"><?php echo e($group['copy']); ?></p>
                                    </div>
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
                <div class="public-grid-3">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e($service['href']); ?>" class="public-service-card block">
                            <div class="public-service-icon">
                                <img src="<?php echo e($service['icon']); ?>" alt="" class="h-10 w-10 object-contain" loading="lazy" />
                            </div>
                            <h2 class="public-card-title"><?php echo e($service['title']); ?></h2>
                            <p class="public-card-copy"><?php echo e($service['copy']); ?></p>
                            <span class="mt-6 inline-flex text-sm font-semibold text-blue-800">Explore service →</span>
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </div>
        </section>

        <?php if (isset($component)) { $__componentOriginalddc88cc15b52d04171b462770e58e701 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalddc88cc15b52d04171b462770e58e701 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.trust-showcase','data' => ['title' => 'Software familiarity, industries served, filing discipline, and modern workflow intelligence','copy' => 'The services layer restores the fuller credibility buyers expect: software coverage, industries served, filing posture, review controls, and the Claude-powered workflow layer supporting operations behind the scenes.','showAi' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.trust-showcase'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Software familiarity, industries served, filing discipline, and modern workflow intelligence','copy' => 'The services layer restores the fuller credibility buyers expect: software coverage, industries served, filing posture, review controls, and the Claude-powered workflow layer supporting operations behind the scenes.','show-ai' => true]); ?>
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

        <?php if (isset($component)) { $__componentOriginal3a5d788310da4aabc5cf83e98cc9cd63 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3a5d788310da4aabc5cf83e98cc9cd63 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.process-section','data' => ['title' => 'A clearer service path','copy' => 'Every service line is framed around intake clarity, document collection, review checkpoints, and visible next steps instead of scattered follow-up.','dark' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.process-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'A clearer service path','copy' => 'Every service line is framed around intake clarity, document collection, review checkpoints, and visible next steps instead of scattered follow-up.','dark' => true]); ?>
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

        <?php if (isset($component)) { $__componentOriginal7a7ffc1a990add0efce59dd68be27125 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7a7ffc1a990add0efce59dd68be27125 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.testimonials-section','data' => ['title' => 'Representative proof across service lines','copy' => 'Representative proof across tax, compliance, and monthly-operating engagements.','limit' => 3]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.testimonials-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Representative proof across service lines','copy' => 'Representative proof across tax, compliance, and monthly-operating engagements.','limit' => 3]); ?>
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
<?php /**PATH /Users/sahajsetia/Desktop/TaxDeas Pro/.claude/worktrees/laughing-williamson/resources/views/services.blade.php ENDPATH**/ ?>