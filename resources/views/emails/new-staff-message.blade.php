<x-mail::message>
# New Message from your Preparer

Hello {{ $taxCase->client->name ?? 'Client' }},

You have a new message from your tax preparation team regarding **Case #{{ $taxCase->case_number }}**.

For your security and privacy, we keep all correspondence encrypted inside your dedicated client portal. 

Please log in to your portal below to read the message and reply to your preparer:

<x-mail::button :url="route('portal.cases.show', $taxCase->id)" color="primary">
Log in to your Portal
</x-mail::button>

Sincerely,<br>
The TaxDeas Team
</x-mail::message>
