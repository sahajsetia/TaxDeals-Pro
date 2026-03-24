<?php
    $businessPhone = config('app.business_phone');
    $businessPhoneHref = $businessPhone ? preg_replace('/[^0-9+]/', '', $businessPhone) : null;
    $businessEmail = config('app.business_email');

    $serviceLinks = [
        [
            'title' => 'Accounting & Bookkeeping',
            'copy' => 'Dedicated back-office support and reporting for CPA firms and growing businesses.',
            'href' => route('accounting-bookkeeping-services'),
        ],
        [
            'title' => 'Federal & State Tax',
            'copy' => 'Accurate filing, planning, and multi-state support for individual returns.',
            'href' => route('federal-state-tax'),
        ],
        [
            'title' => 'FBAR / FATCA',
            'copy' => 'Cross-border compliance and foreign account reporting handled by specialists.',
            'href' => route('fbar-fatca-processing'),
        ],
        [
            'title' => 'Corporate Tax',
            'copy' => 'Entity returns, partnership filings, and business compliance workflows.',
            'href' => route('corporate-tax'),
        ],
        [
            'title' => 'ITIN Services',
            'copy' => 'Certified support for new ITIN applications and renewals.',
            'href' => route('itin-processing'),
        ],
        [
            'title' => 'Entity Formation',
            'copy' => 'Start the right business structure with tax-aware setup guidance.',
            'href' => route('entity-formation'),
        ],
    ];

    $dashboardHref = null;
    $dashboardLabel = null;

    if (auth()->check()) {
        if (auth()->user()->hasAnyRole(['Admin', 'Staff', 'Preparer', 'Reviewer'])) {
            $dashboardHref = route('staff.dashboard');
            $dashboardLabel = 'Staff Panel';
        } elseif (auth()->user()->hasRole('Client')) {
            $dashboardHref = route('portal.dashboard');
            $dashboardLabel = 'Client Portal';
        } elseif (auth()->user()->hasRole('Editor')) {
            $dashboardHref = route('dashboard');
            $dashboardLabel = 'Legacy Admin';
        }
    }
?>

<div class="public-topbar">
    <div class="public-topbar-inner">
        <div class="flex flex-wrap items-center gap-4 text-xs text-white/75">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($businessPhone && $businessPhoneHref): ?>
                <a href="tel:<?php echo e($businessPhoneHref); ?>" class="transition hover:text-white"><?php echo e($businessPhone); ?></a>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($businessEmail): ?>
                <a href="mailto:<?php echo e($businessEmail); ?>" class="transition hover:text-white"><?php echo e($businessEmail); ?></a>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
        <div class="hidden items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-white/70 sm:flex">
            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
            IRS-registered professionals
        </div>
    </div>
</div>

<header class="public-header">
    <div class="public-header-inner">
        <a href="<?php echo e(route('home')); ?>" class="public-logo">
            <span class="public-logo-mark">
                <img src="<?php echo e(asset('images/logo.svg')); ?>" alt="US Tax Deals" class="h-7 w-auto">
            </span>
            <span class="public-logo-copy">
                <span class="public-logo-name">US Tax Deals</span>
                <span class="public-logo-subtitle">TaxDeas Pro</span>
            </span>
        </a>

        <nav class="public-nav" aria-label="Primary">
            <a href="<?php echo e(route('home')); ?>" class="public-nav-link" data-current="<?php echo e(request()->routeIs('home') ? 'true' : 'false'); ?>">Home</a>
            <a href="<?php echo e(route('about')); ?>" class="public-nav-link" data-current="<?php echo e(request()->routeIs('about') ? 'true' : 'false'); ?>">Company</a>

            <div class="relative" id="public-services">
                <button type="button" class="public-nav-button" id="public-services-toggle" aria-expanded="false" aria-controls="public-services-menu">
                    Services
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div class="public-nav-dropdown" id="public-services-menu" data-open="false">
                    <div class="public-nav-grid">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $serviceLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <a href="<?php echo e($link['href']); ?>" class="public-nav-card">
                                <p class="public-nav-card-title"><?php echo e($link['title']); ?></p>
                                <p class="public-nav-card-copy"><?php echo e($link['copy']); ?></p>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                    <div class="mt-5 flex items-center justify-between gap-4 rounded-[1.4rem] border border-slate-200 bg-slate-50/90 px-5 py-4">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Need help choosing the right service?</p>
                            <p class="mt-1 text-xs text-slate-500">Start with a guided intake and we will route you correctly.</p>
                        </div>
                        <a href="<?php echo e(route('get-started')); ?>" class="public-button public-button-primary shrink-0">Get started</a>
                    </div>
                </div>
            </div>

            <a href="<?php echo e(route('refund-estimate')); ?>" class="public-nav-link" data-current="<?php echo e(request()->routeIs('refund-estimate') ? 'true' : 'false'); ?>">Refund Estimate</a>
            <a href="<?php echo e(route('blog.index')); ?>" class="public-nav-link" data-current="<?php echo e(request()->routeIs('blog.*') ? 'true' : 'false'); ?>">Resources</a>
            <a href="<?php echo e(route('contact')); ?>" class="public-nav-link" data-current="<?php echo e(request()->routeIs('contact') ? 'true' : 'false'); ?>">Contact</a>
        </nav>

        <div class="public-nav-auth">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->guard()->check()): ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($dashboardHref): ?>
                    <a href="<?php echo e($dashboardHref); ?>" class="public-button public-button-ghost"><?php echo e($dashboardLabel); ?></a>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <form method="POST" action="<?php echo e(route('logout')); ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="public-button public-button-secondary">Logout</button>
                </form>
            <?php else: ?>
                <a href="<?php echo e(route('login')); ?>" class="public-button public-button-ghost">Log in</a>
                <a href="<?php echo e(route('get-started')); ?>" class="public-button public-button-primary">Get started</a>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>

        <button type="button" class="public-mobile-toggle" id="public-mobile-toggle" aria-expanded="false" aria-controls="public-mobile-menu">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>

    <div class="public-mobile-menu" id="public-mobile-menu" data-open="false">
        <div class="public-container py-4">
            <div class="space-y-2">
                <a href="<?php echo e(route('home')); ?>" class="public-mobile-link">Home</a>
                <a href="<?php echo e(route('about')); ?>" class="public-mobile-link">Company</a>
                <a href="<?php echo e(route('refund-estimate')); ?>" class="public-mobile-link">Refund Estimate</a>
                <a href="<?php echo e(route('accounting-bookkeeping-services')); ?>" class="public-mobile-link">Accounting & Bookkeeping</a>
                <a href="<?php echo e(route('federal-state-tax')); ?>" class="public-mobile-link">Federal & State Tax</a>
                <a href="<?php echo e(route('fbar-fatca-processing')); ?>" class="public-mobile-link">FBAR / FATCA</a>
                <a href="<?php echo e(route('corporate-tax')); ?>" class="public-mobile-link">Corporate Tax</a>
                <a href="<?php echo e(route('entity-formation')); ?>" class="public-mobile-link">Entity Formation</a>
                <a href="<?php echo e(route('blog.index')); ?>" class="public-mobile-link">Resources</a>
                <a href="<?php echo e(route('contact')); ?>" class="public-mobile-link">Contact</a>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->guard()->check()): ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($dashboardHref): ?>
                        <a href="<?php echo e($dashboardHref); ?>" class="public-button public-button-ghost justify-center"><?php echo e($dashboardLabel); ?></a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <form method="POST" action="<?php echo e(route('logout')); ?>">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="public-button public-button-secondary w-full justify-center">Logout</button>
                    </form>
                <?php else: ?>
                    <a href="<?php echo e(route('login')); ?>" class="public-button public-button-ghost justify-center">Log in</a>
                    <a href="<?php echo e(route('get-started')); ?>" class="public-button public-button-primary justify-center">Get started</a>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </div>
    </div>
</header>

<script>
(() => {
    const toggle = document.getElementById('public-mobile-toggle');
    const menu = document.getElementById('public-mobile-menu');
    const servicesWrap = document.getElementById('public-services');
    const servicesToggle = document.getElementById('public-services-toggle');
    const servicesMenu = document.getElementById('public-services-menu');

    if (toggle && menu) {
        toggle.addEventListener('click', () => {
            const open = menu.dataset.open === 'true';
            menu.dataset.open = open ? 'false' : 'true';
            toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
        });
    }

    if (servicesToggle && servicesMenu && servicesWrap) {
        servicesToggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const open = servicesMenu.dataset.open === 'true';
            servicesMenu.dataset.open = open ? 'false' : 'true';
            servicesToggle.setAttribute('aria-expanded', open ? 'false' : 'true');
        });

        document.addEventListener('click', (event) => {
            if (!servicesWrap.contains(event.target)) {
                servicesMenu.dataset.open = 'false';
                servicesToggle.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                servicesMenu.dataset.open = 'false';
                servicesToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }
})();
</script>
<?php /**PATH /Users/sahajsetia/Desktop/TaxDeas Pro/.claude/worktrees/laughing-williamson/resources/views/partials/navbar.blade.php ENDPATH**/ ?>