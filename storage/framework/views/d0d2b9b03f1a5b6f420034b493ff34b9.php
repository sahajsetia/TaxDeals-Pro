<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'kicker' => 'Ready to get started?',
    'title',
    'copy',
    'primaryHref',
    'primaryLabel',
    'secondaryHref' => null,
    'secondaryLabel' => null,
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
    'kicker' => 'Ready to get started?',
    'title',
    'copy',
    'primaryHref',
    'primaryLabel',
    'secondaryHref' => null,
    'secondaryLabel' => null,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<section <?php echo e($attributes->class(['public-cta-band'])); ?>>
    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-white/60"><?php echo e($kicker); ?></p>
            <h2 class="mt-4 text-3xl font-semibold tracking-tight md:text-4xl lg:text-[2.65rem]" style="line-height: 1.08"><?php echo e($title); ?></h2>
            <p class="mt-5 max-w-2xl text-[0.96rem] leading-7 text-white/78"><?php echo e($copy); ?></p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="<?php echo e($primaryHref); ?>" class="public-button public-button-ghost border-white/30 bg-white text-red-700 hover:bg-red-50"><?php echo e($primaryLabel); ?></a>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($secondaryHref && $secondaryLabel): ?>
                <a href="<?php echo e($secondaryHref); ?>" class="public-button public-button-secondary border-white/30 bg-white/12 text-white hover:bg-white/18"><?php echo e($secondaryLabel); ?></a>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    </div>
</section>
<?php /**PATH /Users/sahajsetia/Desktop/TaxDeas Pro/.claude/worktrees/laughing-williamson/resources/views/components/public/cta-band.blade.php ENDPATH**/ ?>