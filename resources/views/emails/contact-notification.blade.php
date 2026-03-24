<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            line-height: 1.6; 
            color: #333;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
        }
        .container { 
            max-width: 600px; 
            margin: 0 auto; 
            padding: 20px;
            background-color: white;
        }
        .header { 
            background-color: #f0f7ff; 
            padding: 20px; 
            border-radius: 8px; 
            margin-bottom: 20px;
            border-left: 4px solid #007bff;
        }
        .header h2 {
            margin: 0 0 10px 0;
            color: #007bff;
            font-size: 24px;
        }
        .content { 
            margin: 20px 0; 
        }
        .field { 
            margin: 15px 0; 
            padding: 10px; 
            background: #f9f9f9; 
            border-left: 4px solid #007bff;
            word-wrap: break-word;
        }
        .field-label { 
            font-weight: bold; 
            color: #007bff;
            font-size: 14px;
        }
        .field-value {
            margin-top: 5px;
            color: #333;
            font-size: 14px;
        }
        .availability { 
            background: #e8f5e9; 
            padding: 15px; 
            border-radius: 8px; 
            margin: 20px 0; 
            border-left: 4px solid #4caf50;
        }
        .availability-label {
            color: #2e7d32;
            font-weight: bold;
            font-size: 16px;
            margin-bottom: 10px;
        }
        .availability-item {
            margin: 8px 0;
            color: #1b5e20;
            font-size: 14px;
        }
        .availability strong {
            color: #2e7d32;
        }
        .footer { 
            text-align: center; 
            color: #999; 
            font-size: 11px; 
            margin-top: 40px; 
            padding-top: 20px; 
            border-top: 1px solid #eee;
        }
        .footer p {
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>New Contact Form Submission</h2>
            <p style="margin: 0; color: #666; font-size: 12px;">Received: {{ now()->format('M d, Y @ g:i A') }} EST</p>
        </div>

        <div class="content">
            <div class="field">
                <div class="field-label">📝 Name:</div>
                <div class="field-value">{{ $contact['name'] }}</div>
            </div>

            <div class="field">
                <div class="field-label">📧 Email:</div>
                <div class="field-value"><a href="mailto:{{ $contact['email'] }}" style="color: #007bff; text-decoration: none;">{{ $contact['email'] }}</a></div>
            </div>

            <div class="field">
                <div class="field-label">📞 Phone:</div>
                <div class="field-value"><a href="tel:{{ $contact['phone'] }}" style="color: #007bff; text-decoration: none;">{{ $contact['phone'] }}</a></div>
            </div>

            <div style="margin: 20px 0;">
                <div class="field-label">💬 Message:</div>
                <div style="white-space: pre-wrap; margin-top: 10px; padding: 10px; background: #f9f9f9; border-left: 4px solid #007bff; color: #333; font-size: 14px; word-wrap: break-word;">{{ $contact['message'] }}</div>
            </div>

            @if($contact['availability'])
            <div class="availability">
                <div class="availability-label">📅 Requested Availability (EST)</div>
                <div class="availability-item">
                    <strong>Time Slot:</strong> {{ $contact['availability']['slot'] }}
                </div>
                <div class="availability-item">
                    <strong>Date:</strong> {{ \Carbon\Carbon::parse($contact['availability']['date'])->format('l, F j, Y') }}
                </div>
                <div class="availability-item">
                    <strong>Timezone:</strong> {{ $contact['availability']['timezone'] }}
                </div>
            </div>
            @endif
        </div>

        <div class="footer">
            <p style="margin: 0;">{{ config('app.name') }} | Contact Management System</p>
            <p style="margin: 5px 0 0 0; font-size: 10px;">This is an automated message. Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>