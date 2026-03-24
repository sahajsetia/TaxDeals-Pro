<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'kicker' => null,
    'title',
    'copy' => null,
    'primaryHref' => null,
    'primaryLabel' => null,
    'secondaryHref' => null,
    'secondaryLabel' => null,
    'tone' => 'default',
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
    'kicker' => null,
    'title',
    'copy' => null,
    'primaryHref' => null,
    'primaryLabel' => null,
    'secondaryHref' => null,
    'secondaryLabel' => null,
    'tone' => 'default',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $heroClass = $tone === 'accent'
        ? 'public-hero bg-[linear-gradient(135deg,rgba(12,49,96,0.98),rgba(214,40,40,0.92))] text-white border-0'
        : 'public-hero';
    $titleClass = $tone === 'accent' ? 'mt-6 text-4xl font-semibold tracking-tight text-white md:text-5xl' : 'public-title';
    $copyClass = $tone === 'accent' ? 'mt-5 max-w-2xl text-[1.02rem] leading-8 text-white/82' : 'public-copy';
    $kickerClass = $tone === 'accent'
        ? 'inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-4 py-2 text-[11px] font-semibold uppercase tracking-[0.2em] text-white/80'
        : 'public-kicker';
?>

<section <?php echo e($attributes->class([$heroClass])); ?>>
    <div class="public-hero-grid">
        <div class="public-hero-copy-column">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($kicker): ?>
                <div class="<?php echo e($kickerClass); ?>"><?php echo e($kicker); ?></div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <h1 class="<?php echo e($titleClass); ?>"><?php echo e($title); ?></h1>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($copy): ?>
                <p class="<?php echo e($copyClass); ?>"><?php echo e($copy); ?></p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(($primaryHref && $primaryLabel) || ($secondaryHref && $secondaryLabel)): ?>
                <div class="public-hero-actions">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($primaryHref && $primaryLabel): ?>
                        <a href="<?php echo e($primaryHref); ?>" class="<?php echo e($tone === 'accent' ? 'public-button public-button-ghost border-white/20 bg-white text-red-700 hover:bg-red-50' : 'public-button public-button-primary'); ?>"><?php echo e($primaryLabel); ?></a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($secondaryHref && $secondaryLabel): ?>
                        <a href="<?php echo e($secondaryHref); ?>" class="<?php echo e($tone === 'accent' ? 'public-button public-button-secondary border-white/20 bg-white/12 text-white hover:bg-white/18' : 'public-button public-button-ghost'); ?>"><?php echo e($secondaryLabel); ?></a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($footer)): ?>
                <div>
                    <?php echo e($footer); ?>

                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>

        <div class="public-hero-side-column">
            <?php echo e($slot); ?>

        </div>
    </div>
</section>
<?php /**PATH /Users/sahajsetia/Desktop/TaxDeas Pro/.claude/worktrees/laughing-williamson/resources/views/components/public/page-hero.blade.php ENDPATH**/ ?>