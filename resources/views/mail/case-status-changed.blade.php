<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Your Case Has Been Updated</title>
<style>
    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f4f4f5; margin: 0; padding: 32px 16px; color: #111827; }
    .wrapper { max-width: 580px; margin: 0 auto; }
    .card { background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
    .header { background: #0c3160; padding: 28px 32px; }
    .header h1 { color: #ffffff; font-size: 20px; font-weight: 700; margin: 0; }
    .header p { color: rgba(255,255,255,0.7); font-size: 13px; margin: 6px 0 0; }
    .status-pill { display: inline-block; background: #ffffff; color: #0c3160; padding: 5px 14px; border-radius: 20px; font-size: 13px; font-weight: 700; margin-top: 12px; }
    .body { padding: 28px 32px; }
    .greeting { font-size: 16px; font-weight: 600; color: #111827; margin-bottom: 12px; }
    .message { font-size: 14px; color: #4b5563; line-height: 1.7; margin-bottom: 20px; }
    .action-box { background: #eff6ff; border-left: 4px solid #0c3160; border-radius: 6px; padding: 14px 18px; margin: 20px 0; font-size: 14px; color: #1e3a5f; line-height: 1.6; }
    .row { display: flex; justify-content: space-between; padding: 9px 0; border-bottom: 1px solid #f3f4f6; font-size: 13px; }
    .row:last-child { border-bottom: none; }
    .label { color: #6b7280; }
    .value { color: #111827; font-weight: 600; }
    .section-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #9ca3af; margin: 20px 0 8px; }
    .cta { text-align: center; padding: 20px 32px 28px; }
    .btn { display: inline-block; background: #D42027; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 8px; font-weight: 700; font-size: 14px; }
    .footer { padding: 16px 32px; background: #f9fafb; border-top: 1px solid #e5e7eb; font-size: 12px; color: #9ca3af; text-align: center; }
</style>
</head>
<body>
<div class="wrapper">
    <div class="card">
        <div class="header">
            <h1>Your Case Has Been Updated</h1>
            <p>Case #{{ $taxCase->case_number }}</p>
            <span class="status-pill">{{ $currentStatusLabel }}</span>
        </div>

        <div class="body">
            <p class="greeting">Hi {{ $taxCase->client?->first_name ?? $taxCase->client?->name ?? 'there' }},</p>
            <p class="message">
                Your tax case with US Tax Deals has been updated. Here's what you need to know.
            </p>

            <div class="action-box">
                {{ $clientAction }}
            </div>

            <p class="section-title">Case Details</p>
            <div class="row">
                <span class="label">Case Number</span>
                <span class="value">{{ $taxCase->case_number }}</span>
            </div>
            <div class="row">
                <span class="label">Service</span>
                <span class="value">{{ $taxCase->serviceType?->name ?? 'N/A' }}</span>
            </div>
            @if($taxCase->tax_year)
            <div class="row">
                <span class="label">Tax Year</span>
                <span class="value">{{ $taxCase->tax_year }}</span>
            </div>
            @endif
            <div class="row">
                <span class="label">Previous Status</span>
                <span class="value">{{ $oldStatusLabel }}</span>
            </div>
            <div class="row">
                <span class="label">New Status</span>
                <span class="value">{{ $newStatusLabel }}</span>
            </div>
            <div class="row">
                <span class="label">Updated</span>
                <span class="value">{{ now()->format('M j, Y g:ia') }} EST</span>
            </div>
        </div>

        <div class="cta">
            <a href="{{ url('/portal') }}" class="btn">View My Portal</a>
        </div>

        <div class="footer">
            US Tax Deals &bull; {{ config('app.business_phone') }} &bull; {{ config('app.business_email') }}<br>
            Questions? Reply to this email or call us directly.
        </div>
    </div>
</div>
</body>
</html>
