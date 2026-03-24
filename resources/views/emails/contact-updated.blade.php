<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #f5f5f5; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .content { margin: 20px 0; }
        .field { margin: 15px 0; padding: 10px; background: #f9f9f9; border-left: 4px solid #2196F3; }
        .field-label { font-weight: bold; color: #2196F3; }
        .availability { background: #e8f5e9; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #4caf50; }
        .footer { text-align: center; color: #666; font-size: 12px; margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Your Contact Information Has Been Updated</h2>
            <p>Hello {{ $contact['name'] }},</p>
        </div>

        <div class="content">
            <p>Your contact information and availability has been successfully updated in our system.</p>

            <div class="field">
                <div class="field-label">Name:</div>
                <div>{{ $contact['name'] }}</div>
            </div>

            <div class="field">
                <div class="field-label">Email:</div>
                <div>{{ $contact['email'] }}</div>
            </div>

            <div class="field">
                <div class="field-label">Phone:</div>
                <div>{{ $contact['phone'] }}</div>
            </div>

            <div style="margin: 20px 0;">
                <div class="field-label" style="color: #333;">Message:</div>
                <div style="white-space: pre-wrap; margin-top: 10px;">{{ $contact['message'] }}</div>
            </div>

            @if($contact['availability'])
            <div class="availability">
                <div class="field-label" style="color: #2e7d32;">Updated Availability (EST)</div>
                <div style="margin-top: 10px;">
                    <strong>Time Slot:</strong> {{ $contact['availability']['slot'] }}<br>
                    <strong>Date:</strong> {{ \Carbon\Carbon::parse($contact['availability']['date'])->format('l, F j, Y') }}<br>
                    <strong>Timezone:</strong> {{ $contact['availability']['timezone'] }}
                </div>
            </div>
            @endif

            <p style="margin-top: 20px; color: #d32f2f;">If you did not authorize this update or have any questions, please contact us immediately.</p>
        </div>

        <div class="footer">
            <p>{{ config('app.name') }} | Contact Management System</p>
        </div>
    </div>
</body>
</html>
