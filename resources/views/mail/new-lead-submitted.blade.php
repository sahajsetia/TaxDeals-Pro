<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>New Lead Submitted</title>
<style>
    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f4f4f5; margin: 0; padding: 32px 16px; color: #111827; }
    .wrapper { max-width: 580px; margin: 0 auto; }
    .card { background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
    .header { background: #0c3160; padding: 28px 32px; }
    .header h1 { color: #ffffff; font-size: 20px; font-weight: 700; margin: 0; }
    .header p { color: rgba(255,255,255,0.7); font-size: 13px; margin: 6px 0 0; }
    .urgency-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; margin-top: 10px; }
    .urgency-critical { background: #fee2e2; color: #991b1b; }
    .urgency-high { background: #fef3c7; color: #92400e; }
    .urgency-normal { background: #dbeafe; color: #1e40af; }
    .urgency-low { background: #f3f4f6; color: #374151; }
    .body { padding: 28px 32px; }
    .row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f3f4f6; font-size: 14px; }
    .row:last-child { border-bottom: none; }
    .label { color: #6b7280; font-weight: 500; }
    .value { color: #111827; font-weight: 600; text-align: right; max-width: 60%; }
    .section-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #9ca3af; margin: 20px 0 8px; }
    .answer-block { background: #f9fafb; border-radius: 8px; padding: 12px 16px; margin-bottom: 8px; }
    .answer-q { font-size: 12px; color: #6b7280; margin-bottom: 4px; }
    .answer-a { font-size: 13px; color: #111827; font-weight: 600; }
    .cta { text-align: center; padding: 20px 32px 28px; }
    .btn { display: inline-block; background: #D42027; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 8px; font-weight: 700; font-size: 14px; }
    .footer { padding: 16px 32px; background: #f9fafb; border-top: 1px solid #e5e7eb; font-size: 12px; color: #9ca3af; text-align: center; }
</style>
</head>
<body>
<div class="wrapper">
    <div class="card">
        <div class="header">
            <h1>New Lead Submitted</h1>
            <p>A new inquiry has been received via the website intake form.</p>
            @php
                $urgencyClass = match($lead->urgency) {
                    'critical' => 'urgency-critical',
                    'high'     => 'urgency-high',
                    'normal'   => 'urgency-normal',
                    default    => 'urgency-low',
                };
                $urgencyLabel = match($lead->urgency) {
                    'critical' => '🚨 Critical — IRS Notice / Overdue',
                    'high'     => '⚠️ Urgent — Deadline Approaching',
                    'normal'   => 'Normal — Current Tax Season',
                    default    => 'Low — Planning Ahead',
                };
            @endphp
            <span class="urgency-badge {{ $urgencyClass }}">{{ $urgencyLabel }}</span>
        </div>

        <div class="body">
            <p class="section-title">Contact Details</p>
            <div class="row">
                <span class="label">Name</span>
                <span class="value">{{ $lead->first_name }} {{ $lead->last_name }}</span>
            </div>
            <div class="row">
                <span class="label">Email</span>
                <span class="value">{{ $lead->email }}</span>
            </div>
            @if($lead->phone)
            <div class="row">
                <span class="label">Phone</span>
                <span class="value">{{ $lead->phone }}</span>
            </div>
            @endif
            <div class="row">
                <span class="label">Service</span>
                <span class="value">{{ $lead->serviceType?->name ?? 'N/A' }}</span>
            </div>
            <div class="row">
                <span class="label">Submitted</span>
                <span class="value">{{ $lead->created_at->format('M j, Y g:ia') }} EST</span>
            </div>
            <div class="row">
                <span class="label">Lead ID</span>
                <span class="value" style="font-family: monospace; font-size: 12px;">{{ strtoupper(substr($lead->uuid, 0, 8)) }}</span>
            </div>

            @if(!empty($lead->intake_answers))
            <p class="section-title">Intake Answers</p>
            @foreach($lead->intake_answers as $answer)
                @if(!empty($answer['answer']) && $answer['answer'] !== '0' && $answer['answer'] !== false && $answer['answer'] !== '')
                <div class="answer-block">
                    <div class="answer-q">{{ $answer['question'] }}</div>
                    <div class="answer-a">
                        @if(is_array($answer['answer']))
                            {{ implode(', ', $answer['answer']) }}
                        @elseif($answer['answer'] === '1' || $answer['answer'] === true)
                            Yes
                        @else
                            {{ $answer['answer'] }}
                        @endif
                    </div>
                </div>
                @endif
            @endforeach
            @endif
        </div>

        <div class="cta">
            <a href="{{ url('/staff/leads/' . $lead->id) }}" class="btn">View Lead in Staff Portal</a>
        </div>

        <div class="footer">
            US Tax Deals &bull; {{ config('app.business_phone') }} &bull; {{ config('app.business_email') }}<br>
            This is an automated notification. Do not reply to this email.
        </div>
    </div>
</div>
</body>
</html>
