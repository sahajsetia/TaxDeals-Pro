<x-layouts.app 
    :title="__('Terms of Service | US Tax Deals')" 
    :description="__('Review the terms that govern use of the US Tax Deals website, intake flows, portal, and professional service engagement process.')"
>
    <div class="public-page">
        <section class="public-section">
            <div class="public-container max-w-5xl">
                <div class="public-section-head">
                    <span class="public-kicker">Terms of service</span>
                    <h1 class="public-title">The terms that govern our website, portal, and service engagement.</h1>
                    <p class="public-copy">These terms explain the conditions around site use, client responsibilities, fees, and professional service boundaries.</p>
                </div>
            </div>
        </section>

        <section class="public-section pt-0">
            <div class="public-container max-w-5xl">
                <article class="public-article public-prose">
                    <h2>1. Services</h2>
                    <p>US Tax Deals provides tax, bookkeeping, compliance, and related professional support. Services may vary based on engagement scope and availability.</p>
                    <h2>2. Client responsibilities</h2>
                    <p>Clients are responsible for providing accurate, complete, and timely information. Delays or errors caused by incomplete information may affect timing or outcomes.</p>
                    <h2>3. Fees and payment</h2>
                    <p>Pricing is set around the engagement scope. Work may be paused or withheld where fees remain unpaid under the service agreement.</p>
                    <h2>4. Confidentiality and privacy</h2>
                    <p>We handle information in line with our <a href="{{ route('privacy-policy') }}" class="public-inline-link">Privacy Policy</a> and applicable legal obligations.</p>
                    <h2>5. No guaranteed outcomes</h2>
                    <p>We do not guarantee a specific refund, tax outcome, or agency result. Filings and compliance submissions remain subject to agency review.</p>
                    <h2>6. Limitation of liability</h2>
                    <p>To the extent permitted by law, liability is limited to the fees paid for the relevant service engagement.</p>
                    <h2>7. Changes</h2>
                    <p>We may update these terms over time. Continued use of the site or services after updates constitutes acceptance of the revised terms.</p>
                    <h2>8. Contact</h2>
                    <p>Questions about these terms can be directed through our <a href="{{ route('contact') }}" class="public-inline-link">contact page</a>.</p>
                </article>
            </div>
        </section>
    </div>
</x-layouts.app>
