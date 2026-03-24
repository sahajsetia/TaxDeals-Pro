<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'title' => 'Trust, tooling context, and operating discipline',
    'copy' => 'Restore the trust signals clients expect, but in a cleaner structure than the older site.',
    'compact' => false,
    'showAi' => true,
    'serviceLine' => null,
    'softwareLimit' => null,
    'industryLimit' => null,
    'signalLimit' => null,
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
    'title' => 'Trust, tooling context, and operating discipline',
    'copy' => 'Restore the trust signals clients expect, but in a cleaner structure than the older site.',
    'compact' => false,
    'showAi' => true,
    'serviceLine' => null,
    'softwareLimit' => null,
    'industryLimit' => null,
    'signalLimit' => null,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $trust = app(\App\Support\PublicTrustContent::class);
    $softwareCategories = collect($trust->softwareCategories($serviceLine));
    $industryGroups = collect($trust->industryGroups($serviceLine));
    $signals = collect($trust->trustSignals($serviceLine));
    $allSoftwareCategories = collect($trust->softwareCategories());
    $allIndustryGroups = collect($trust->industryGroups());
    $allSignals = collect($trust->trustSignals());

    if ($compact) {
        if ($serviceLine) {
            if ($softwareCategories->count() < 4) {
                $softwareCategories = $softwareCategories->concat(
                    $allSoftwareCategories
                        ->reject(fn (array $category) => $softwareCategories->contains('title', $category['title']))
                        ->take(4 - $softwareCategories->count())
                );
            }

            if ($industryGroups->count() < 3) {
                $industryGroups = $industryGroups->concat(
                    $allIndustryGroups
                        ->reject(fn (array $group) => $industryGroups->contains('title', $group['title']))
                        ->take(3 - $industryGroups->count())
                );
            }

            if ($signals->count() < 5) {
                $signals = $signals->concat(
                    $allSignals
                        ->reject(fn (array $signal) => $signals->contains('title', $signal['title']))
                        ->take(5 - $signals->count())
                );
            }
        }

        $softwareCategories = $softwareCategories
            ->take($softwareLimit ?? 4)
            ->map(function (array $category): array {
                $category['items'] = array_slice($category['items'], 0, 4);

                return $category;
            });

        $industryGroups = $industryGroups->take($industryLimit ?? 3)->map(function (array $group): array {
            $group['items'] = array_slice($group['items'], 0, 4);

            return $group;
        });

        $signals = $signals->take($signalLimit ?? 5);
    } else {
        if ($softwareLimit) {
            $softwareCategories = $softwareCategories
                ->take($softwareLimit)
                ->map(function (array $category): array {
                    $category['items'] = array_slice($category['items'], 0, 5);

                    return $category;
                });
        }

        if ($industryLimit) {
            $industryGroups = $industryGroups->take($industryLimit);
        }

        if ($signalLimit) {
            $signals = $signals->take($signalLimit);
        }
    }

    $softwareFamilies = $softwareCategories->count();
    $softwareItemCount = $softwareCategories->sum(fn (array $category) => count($category['items']));
    $industryProfileCount = $industryGroups->sum(fn (array $group) => count($group['items']));
    $ai = $trust->aiPositioning();
?>


<section class="public-section-dark">
    <div class="public-container">
        <div class="public-section-head-center">
            <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-white/55">Platform depth</p>
            <h2 class="public-title-light"><?php echo e($title); ?></h2>
            <p class="public-copy-light"><?php echo e($copy); ?></p>
        </div>

        <div class="mt-10 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-[1.35rem] border border-white/10 bg-white/6 p-5">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/55">Platform families</p>
                <div class="mt-3 text-3xl font-semibold tracking-tight text-white"><?php echo e($softwareFamilies); ?></div>
                <p class="mt-2 text-sm leading-6 text-white/62">Grouped around accounting, tax, document delivery, operational control, and assistive intelligence.</p>
            </div>
            <div class="rounded-[1.35rem] border border-white/10 bg-white/6 p-5">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/55">Named tools and layers</p>
                <div class="mt-3 text-3xl font-semibold tracking-tight text-white"><?php echo e($softwareItemCount); ?></div>
                <p class="mt-2 text-sm leading-6 text-white/62">A materially fuller operating stack than a token logo strip or a vague "software we use" claim.</p>
            </div>
            <div class="rounded-[1.35rem] border border-white/10 bg-white/6 p-5">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/55">Industry profiles</p>
                <div class="mt-3 text-3xl font-semibold tracking-tight text-white"><?php echo e($industryProfileCount); ?></div>
                <p class="mt-2 text-sm leading-6 text-white/62">Coverage broad enough for buyers to quickly recognize the kinds of firms and cases already supported.</p>
            </div>
            <div class="rounded-[1.35rem] border border-white/10 bg-white/6 p-5">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/55">Control layers</p>
                <div class="mt-3 text-3xl font-semibold tracking-tight text-white"><?php echo e($signals->count() + count($ai['stages'])); ?></div>
                <p class="mt-2 text-sm leading-6 text-white/62">Professional safeguards, review checkpoints, and AI-assisted workflow layers presented in plain English.</p>
            </div>
        </div>
    </div>
</section>


<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($showAi): ?>
    <section class="public-section-tight">
        <div class="public-container">
            <div class="public-ai-band">
                <div class="public-ai-grid">
                    <div>
                        <p class="public-ai-kicker"><?php echo e($ai['kicker']); ?></p>
                        <h3 class="public-ai-title"><?php echo e($ai['title']); ?></h3>
                        <p class="public-ai-copy"><?php echo e($ai['copy']); ?></p>

                        <div class="mt-6 grid gap-3 md:grid-cols-3">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $ai['highlights']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $highlight): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="public-ai-chip"><?php echo e($highlight); ?></div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>

                        <div class="mt-5 flex flex-wrap gap-2">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $ai['guardrails']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $guardrail): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <span class="public-ai-guardrail"><?php echo e($guardrail); ?></span>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    </div>

                    <div class="public-ai-console">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-white/68">How the AI layer helps</p>
                                <h4 class="mt-2 text-xl font-semibold tracking-tight text-white">Built into the workflow, not bolted on as marketing copy.</h4>
                            </div>
                            <?php if (isset($component)) { $__componentOriginald62171ec7a93eaefc60eace939c26887 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald62171ec7a93eaefc60eace939c26887 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.badge','data' => ['tone' => 'neutral']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['tone' => 'neutral']); ?>Assistive only <?php echo $__env->renderComponent(); ?>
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

                        <div class="mt-5 space-y-3">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $ai['stages']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stage): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="public-ai-stage">
                                    <div class="public-ai-stage-mark"><?php echo e($stage['mark']); ?></div>
                                    <div>
                                        <div class="text-sm font-semibold text-white"><?php echo e($stage['title']); ?></div>
                                        <p class="mt-1 text-sm leading-6 text-white/74"><?php echo e($stage['copy']); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>

                        <p class="mt-5 text-xs leading-6 text-white/68"><?php echo e($ai['note']); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>


<section class="public-section-muted">
    <div class="public-container">
        <div class="grid gap-8 xl:grid-cols-[minmax(0,1.08fr)_minmax(0,0.92fr)]">
            <div class="space-y-6">
                <div>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div class="min-w-0">
                            <p class="public-section-kicker">Software, platforms, and workflow layers</p>
                            <h3 class="mt-3 text-2xl font-semibold tracking-tight text-slate-950">A deeper technology wall that shows how the work actually gets done.</h3>
                        </div>
                        <?php if (isset($component)) { $__componentOriginald62171ec7a93eaefc60eace939c26887 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald62171ec7a93eaefc60eace939c26887 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.badge','data' => ['tone' => 'neutral']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['tone' => 'neutral']); ?>Used within client and firm environments <?php echo $__env->renderComponent(); ?>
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

                    <div class="public-tech-category-grid">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $softwareCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="public-tech-category">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-700"><?php echo e($category['mark']); ?> · <?php echo e($category['title']); ?></div>
                                        <h4 class="mt-2 text-lg font-semibold tracking-tight text-slate-950"><?php echo e($category['title']); ?></h4>
                                    </div>
                                    <?php if (isset($component)) { $__componentOriginald62171ec7a93eaefc60eace939c26887 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald62171ec7a93eaefc60eace939c26887 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.badge','data' => ['tone' => 'neutral']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['tone' => 'neutral']); ?><?php echo e(count($category['items'])); ?> layers <?php echo $__env->renderComponent(); ?>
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

                                <p class="mt-3 text-sm leading-6 text-slate-600"><?php echo e($category['copy']); ?></p>

                                <div class="public-tech-pill-grid">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $category['items']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="public-tech-pill">
                                            <div class="public-tech-pill-mark"><?php echo e($item['short']); ?></div>
                                            <div class="min-w-0">
                                                <div class="truncate text-sm font-semibold text-slate-900"><?php echo e($item['name']); ?></div>
                                            </div>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>

                    <p class="mt-4 text-xs leading-5 text-slate-500"><?php echo e($trust->softwareDisclaimer()); ?></p>
                </div>
            </div>

            <div class="space-y-6">
                <div>
                    <p class="public-section-kicker">Industries and client profiles</p>
                    <h3 class="mt-3 text-2xl font-semibold tracking-tight text-slate-950">Grouped more like a premium capability map than a thin audience list.</h3>

                    <div class="public-industry-grid">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $industryGroups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="public-industry-card">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-semibold uppercase tracking-[0.18em] text-red-600"><?php echo e($group['mark']); ?></div>
                                        <h4 class="mt-2 text-lg font-semibold tracking-tight text-slate-950"><?php echo e($group['title']); ?></h4>
                                    </div>
                                    <?php if (isset($component)) { $__componentOriginald62171ec7a93eaefc60eace939c26887 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald62171ec7a93eaefc60eace939c26887 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.badge','data' => ['tone' => 'neutral']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['tone' => 'neutral']); ?><?php echo e(count($group['items'])); ?> profiles <?php echo $__env->renderComponent(); ?>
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
                                <p class="mt-3 text-sm leading-6 text-slate-600"><?php echo e($group['copy']); ?></p>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $group['items']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <span class="public-industry-pill"><?php echo e($item); ?></span>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>


<section class="public-section">
    <div class="public-container">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="public-section-kicker">Trust, compliance, and control</p>
                <h3 class="mt-3 text-2xl font-semibold tracking-tight text-slate-950">The safeguards behind delivery, filing, and ongoing client work.</h3>
            </div>
            <?php if (isset($component)) { $__componentOriginald62171ec7a93eaefc60eace939c26887 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald62171ec7a93eaefc60eace939c26887 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.public.badge','data' => ['tone' => 'info']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('public.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['tone' => 'info']); ?>Audit-first language, not empty claims <?php echo $__env->renderComponent(); ?>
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

        <div class="public-trust-signal-grid">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $signals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $signal): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="public-signal-card">
                    <div class="flex items-start gap-4">
                        <div class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                            'public-signal-mark',
                            'bg-blue-50 text-blue-700' => ($signal['tone'] ?? 'info') === 'info',
                            'bg-emerald-50 text-emerald-700' => ($signal['tone'] ?? null) === 'success',
                            'bg-amber-50 text-amber-700' => ($signal['tone'] ?? null) === 'warning',
                            'bg-slate-100 text-slate-700' => ($signal['tone'] ?? null) === 'neutral',
                        ]); ?>">
                            <?php echo e(str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT)); ?>

                        </div>
                        <div>
                            <h3 class="text-lg font-semibold tracking-tight text-slate-950"><?php echo e($signal['title']); ?></h3>
                            <p class="mt-2 text-sm leading-7 text-slate-600"><?php echo e($signal['copy']); ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    </div>
</section>
<?php /**PATH /Users/sahajsetia/Desktop/TaxDeas Pro/.claude/worktrees/laughing-williamson/resources/views/components/public/trust-showcase.blade.php ENDPATH**/ ?>