<x-mail::message>
# New Message Received

Hello,

The client **{{ $taxCase->client->name ?? 'Unassigned' }}** has just posted a new message regarding **Case #{{ $taxCase->case_number }}**.

To ensure client privacy and data security, the message content is kept securely within the CRM. 

Please log in to the Staff Workbench to review and respond to the client's message:

<x-mail::button :url="route('staff.cases.show', $taxCase->id)" color="primary">
View Case & Reply
</x-mail::button>

Thanks,<br>
TaxDeas Portal Admin
</x-mail::message>
