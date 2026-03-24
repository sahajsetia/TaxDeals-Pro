<x-layouts.app :title="__('Refund Status Links | US Tax Deals')" :description="__('Federal and state refund lookup resources presented in a cleaner public directory.')">
    @php
        $federal = [['name' => 'IRS Where’s My Refund', 'href' => 'https://www.irs.gov/wheres-my-refund', 'status' => 'Federal lookup']];
        $states = [
            ['state' => 'New Jersey', 'href' => 'https://www16.state.nj.us/TYTR_TGI_INQ/servlet/COMMON/prompt', 'label' => 'Check refund'],
            ['state' => 'Alabama', 'href' => 'https://myalabamataxes.alabama.gov/_/#5', 'label' => 'Check refund'],
            ['state' => 'Alaska', 'href' => null, 'label' => 'Tax free'],
            ['state' => 'Arkansas', 'href' => 'https://atap.arkansas.gov/_/#1', 'label' => 'Check refund'],
            ['state' => 'California', 'href' => 'https://webapp.ftb.ca.gov/refund/login.aspx?Lang=en-US', 'label' => 'Check refund'],
            ['state' => 'Colorado', 'href' => 'https://www.colorado.gov/revenueonline/_/#1', 'label' => 'Check refund'],
            ['state' => 'Connecticut', 'href' => 'https://drsindtax.ct.gov/AUT/welcomeindividual.aspx', 'label' => 'Check refund'],
            ['state' => 'Delaware', 'href' => 'https://dorweb.revenue.delaware.gov/scripts/refinq/refinq.dll', 'label' => 'Check refund'],
            ['state' => 'Florida', 'href' => null, 'label' => 'Tax free'],
            ['state' => 'Hawaii', 'href' => 'https://tax.ehawaii.gov/hoihoi/refund.html', 'label' => 'Check refund'],
            ['state' => 'Idaho', 'href' => 'https://idahotap.gentax.com/TAP/_/', 'label' => 'Check refund'],
            ['state' => 'Illinois', 'href' => 'https://mytax.illinois.gov/_/', 'label' => 'Check refund'],
            ['state' => 'Indiana', 'href' => 'https://secure.in.gov/apps/dor/tax/refund/', 'label' => 'Check refund'],
            ['state' => 'Kentucky', 'href' => 'https://iitrefundstatus.ky.gov/TRFWeb/', 'label' => 'Check refund'],
            ['state' => 'Maine', 'href' => 'https://portal.maine.gov/refundstatus/refund', 'label' => 'Check refund'],
            ['state' => 'Maryland', 'href' => 'https://interactive.marylandtaxes.com/INDIV/refundstatus/home.aspx', 'label' => 'Check refund'],
            ['state' => 'Massachusetts', 'href' => 'https://www.mass.gov/dor/e-services/masstaxconnect.html', 'label' => 'Check refund'],
            ['state' => 'Michigan', 'href' => 'https://treas-secure.treas.state.mi.us/eservice_enu/start.swe?SWECmd=Start&SWEHo=treas-secure.treas.state.mi.us', 'label' => 'Check refund'],
            ['state' => 'Minnesota', 'href' => 'https://www.mndor.state.mn.us/tp/refund/_/#1', 'label' => 'Check refund'],
            ['state' => 'Mississippi', 'href' => 'https://tap.dor.ms.gov/_/#2', 'label' => 'Check refund'],
            ['state' => 'Missouri', 'href' => 'https://dors.mo.gov/tax/taxinq/welcome.jsp', 'label' => 'Check refund'],
            ['state' => 'Montana', 'href' => 'https://tap.dor.mt.gov/_/#1', 'label' => 'Check refund'],
            ['state' => 'Nebraska', 'href' => 'https://ndr-refundstatus.ne.gov/refundstatus/public/search.faces', 'label' => 'Check refund'],
            ['state' => 'Nevada', 'href' => null, 'label' => 'Tax free'],
            ['state' => 'New Hampshire', 'href' => null, 'label' => 'Tax free'],
            ['state' => 'New York', 'href' => 'https://www8.tax.ny.gov/PRIS/prisStart', 'label' => 'Check refund'],
            ['state' => 'North Carolina', 'href' => 'https://eservices.dor.nc.gov/wheresmyrefund/refundinput.jsp', 'label' => 'Check refund'],
            ['state' => 'North Dakota', 'href' => 'https://apps.nd.gov/tax/tap/_/#1', 'label' => 'Check refund'],
            ['state' => 'Oregon', 'href' => 'https://revenueonline.dor.oregon.gov/tap/_/', 'label' => 'Check refund'],
            ['state' => 'Rhode Island', 'href' => 'https://www.ri.gov/taxation/refund/', 'label' => 'Check refund'],
            ['state' => 'South Carolina', 'href' => 'https://dor.sc.gov/tax/refund-call', 'label' => 'Check refund'],
            ['state' => 'South Dakota', 'href' => null, 'label' => 'Tax free'],
            ['state' => 'Tennessee', 'href' => null, 'label' => 'Tax free'],
            ['state' => 'Texas', 'href' => null, 'label' => 'Tax free'],
            ['state' => 'Utah', 'href' => 'https://tap.tax.utah.gov/TaxExpress/_/', 'label' => 'Check refund'],
            ['state' => 'Vermont', 'href' => 'https://myvtax.vermont.gov/_/', 'label' => 'Check refund'],
            ['state' => 'Virginia', 'href' => 'https://www.individual.tax.virginia.gov/IOP/', 'label' => 'Check refund'],
            ['state' => 'Washington', 'href' => null, 'label' => 'Tax free'],
            ['state' => 'West Virginia', 'href' => 'https://mytaxes.wvtax.gov/_/', 'label' => 'Check refund'],
            ['state' => 'Wisconsin', 'href' => 'https://tap.revenue.wi.gov/RefundStatus/', 'label' => 'Check refund'],
            ['state' => 'Wyoming', 'href' => null, 'label' => 'Tax free'],
        ];
    @endphp

    <div class="public-page">
        <section class="public-section">
            <div class="public-container">
                <div class="public-section-head">
                    <span class="public-kicker">Refund resources</span>
                    <h1 class="public-title">Federal and state refund links in one cleaner reference page.</h1>
                    <p class="public-copy">These are public lookup resources. If you need help with the filing itself, use guided intake or contact our team directly.</p>
                </div>
            </div>
        </section>

        <section class="public-section pt-0">
            <div class="public-container space-y-8">
                <div class="public-panel">
                    <p class="public-section-kicker">Federal refund status</p>
                    <div class="mt-4 space-y-3">
                        @foreach($federal as $item)
                            <a href="{{ $item['href'] }}" target="_blank" rel="noopener" class="public-pill-link">{{ $item['name'] }} →</a>
                        @endforeach
                    </div>
                </div>

                <div class="public-table-shell">
                    <table class="public-table">
                        <thead>
                            <tr>
                                <th>State</th>
                                <th>Status link</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($states as $state)
                                <tr>
                                    <td class="font-medium text-slate-900">{{ $state['state'] }}</td>
                                    <td>
                                        @if($state['href'])
                                            <a href="{{ $state['href'] }}" target="_blank" rel="noopener" class="public-inline-link">{{ $state['label'] }}</a>
                                        @else
                                            <span class="text-emerald-700">{{ $state['label'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
