<?php
    $businessPhone = config('app.business_phone');
    $businessPhoneHref = $businessPhone ? preg_replace('/[^0-9+]/', '', $businessPhone) : null;
    $businessEmail = config('app.business_email');
?>

<footer class="public-footer">
    <div class="public-container py-12">
        <div class="public-cta-band">
            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-white/70">Ready to move faster?</p>
                    <h2 class="mt-3 text-3xl font-semibold tracking-tight md:text-4xl">Talk to an IRS-registered team that can handle tax, bookkeeping, and compliance end to end.</h2>
                    <p class="mt-4 max-w-2xl text-sm leading-7 text-white/80">Start with a guided intake, a direct consultation, or a refund-estimate request. We will route you to the right service without adding confusion.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="<?php echo e(route('get-started')); ?>" class="public-button public-button-ghost border-white/30 bg-white text-red-700 hover:bg-red-50">Start intake</a>
                    <a href="<?php echo e(route('refund-estimate')); ?>" class="public-button public-button-secondary border-white/30 bg-white/12 text-white hover:bg-white/18">Refund estimate</a>
                </div>
            </div>
        </div>

        <div class="mt-12 grid gap-10 lg:grid-cols-[minmax(0,1.3fr)_repeat(3,minmax(0,1fr))]">
            <div>
                <a href="<?php echo e(route('home')); ?>" class="public-logo text-white">
                    <span class="public-logo-mark border-white/10 bg-white/5">
                        <img src="<?php echo e(asset('images/us_white_logo.svg')); ?>" alt="US Tax Deals" class="h-7 w-auto">
                    </span>
                    <span class="public-logo-copy">
                        <span class="public-logo-name text-white">US Tax Deals</span>
                        <span class="public-logo-subtitle text-white/55">TaxDeas Pro</span>
                    </span>
                </a>

                <p class="mt-5 max-w-md text-sm leading-7 text-white/68">
                    Premium tax, accounting, bookkeeping, and compliance support for individuals, businesses, and CPA firms across the United States.
                </p>

                <div class="mt-5 space-y-2 text-sm text-white/70">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($businessPhone && $businessPhoneHref): ?>
                        <a href="tel:<?php echo e($businessPhoneHref); ?>" class="block transition hover:text-white"><?php echo e($businessPhone); ?></a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($businessEmail): ?>
                        <a href="mailto:<?php echo e($businessEmail); ?>" class="block transition hover:text-white"><?php echo e($businessEmail); ?></a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <p>Serving all 50 states</p>
                </div>
            </div>

            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-white/45">Company</p>
                <div class="mt-4 space-y-3">
                    <a href="<?php echo e(route('about')); ?>" class="public-footer-link block">About</a>
                    <a href="<?php echo e(route('blog.index')); ?>" class="public-footer-link block">Resources</a>
                    <a href="<?php echo e(route('referral')); ?>" class="public-footer-link block">Referral Program</a>
                    <a href="<?php echo e(route('contact')); ?>" class="public-footer-link block">Contact</a>
                </div>
            </div>

            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-white/45">Services</p>
                <div class="mt-4 space-y-3">
                    <a href="<?php echo e(route('accounting-bookkeeping-services')); ?>" class="public-footer-link block">Accounting & Bookkeeping</a>
                    <a href="<?php echo e(route('federal-state-tax')); ?>" class="public-footer-link block">Federal & State Tax</a>
                    <a href="<?php echo e(route('fbar-fatca-processing')); ?>" class="public-footer-link block">FBAR / FATCA</a>
                    <a href="<?php echo e(route('corporate-tax')); ?>" class="public-footer-link block">Corporate Tax</a>
                    <a href="<?php echo e(route('entity-formation')); ?>" class="public-footer-link block">Entity Formation</a>
                </div>
            </div>

            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-white/45">Client Access</p>
                <div class="mt-4 space-y-3">
                    <a href="<?php echo e(route('get-started')); ?>" class="public-footer-link block">Start Intake</a>
                    <a href="<?php echo e(route('refund-estimate')); ?>" class="public-footer-link block">Refund Estimate</a>
                    <a href="<?php echo e(route('login')); ?>" class="public-footer-link block">Login</a>
                    <a href="<?php echo e(route('privacy-policy')); ?>" class="public-footer-link block">Privacy Policy</a>
                    <a href="<?php echo e(route('terms')); ?>" class="public-footer-link block">Terms of Service</a>
                </div>
            </div>
        </div>

        <div class="mt-10 flex flex-col gap-4 border-t border-white/8 pt-6 text-sm text-white/45 md:flex-row md:items-center md:justify-between">
            <p>&copy; <?php echo e(date('Y')); ?> US Tax Deals Inc. All rights reserved.</p>
            <div class="flex items-center gap-4">
                <a href="https://www.linkedin.com/company/us-tax-deals/" target="_blank" rel="noopener" class="public-footer-link">LinkedIn</a>
                <a href="https://www.instagram.com/ustaxdeals" target="_blank" rel="noopener" class="public-footer-link">Instagram</a>
                <a href="https://wa.me/15706048877" target="_blank" rel="noopener" class="public-footer-link">WhatsApp</a>
            </div>
        </div>
    </div>
</footer>
<?php /**PATH /Users/sahajsetia/Desktop/TaxDeas Pro/.claude/worktrees/laughing-williamson/resources/views/partials/footer.blade.php ENDPATH**/ ?>