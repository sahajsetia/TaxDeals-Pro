<x-mail::message>
# Welcome to TaxDeas

Hello {{ $client->name }},

Your new Client Portal account has been securely provisioned. 

Through the portal, you will be able to:
- Securely communicate with your dedicated preparer.
- Upload and review documents for **Case #{{ $taxCase->case_number }}**.
- Track the progress of your active tax filings.

To get started, please activate your account and establish a secure password by clicking the button below:

<x-mail::button :url="$activationUrl" color="primary">
Activate Account & Set Password
</x-mail::button>

If you have any questions, simply reply to this email or contact the firm directly.

Sincerely,<br>
The TaxDeas Team
</x-mail::message>
