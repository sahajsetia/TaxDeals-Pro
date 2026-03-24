<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Staff\ClientAccountControlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientControlController extends Controller
{
    public function index(Request $request, ClientAccountControlService $control)
    {
        return view('staff.clients.index', $control->listData($request));
    }

    public function show(User $client, ClientAccountControlService $control)
    {
        abort_unless($client->hasRole('Client'), 404);

        return view('staff.clients.show', array_merge(
            ['client' => $client->load('organization', 'roles')],
            $control->detailData($client)
        ));
    }

    public function update(User $client, Request $request): RedirectResponse
    {
        abort_unless($client->hasRole('Client'), 404);
        abort_unless($request->user()?->hasAnyRole(['Admin', 'Staff']), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($client->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'organization_id' => ['nullable', 'exists:organizations,id'],
            'ssn_last_four' => ['nullable', 'regex:/^[0-9]{4}$/'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'zip' => ['nullable', 'string', 'max:20'],
            'filing_status' => ['nullable', Rule::in(['single', 'married_joint', 'married_separate', 'head_of_household', 'widow'])],
            'timezone' => ['nullable', 'string', 'max:120'],
            'portal_onboarded' => ['nullable', 'boolean'],
            'admin_override_note' => ['nullable', 'string', 'max:500'],
        ]);

        $oldValues = $client->only([
            'name',
            'email',
            'phone',
            'organization_id',
            'ssn_last_four',
            'date_of_birth',
            'address',
            'city',
            'state',
            'zip',
            'filing_status',
            'timezone',
            'portal_onboarded',
        ]);

        $client->update([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'organization_id' => $validated['organization_id'] ?? null,
            'ssn_last_four' => $validated['ssn_last_four'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'zip' => $validated['zip'] ?? null,
            'filing_status' => $validated['filing_status'] ?? null,
            'timezone' => $validated['timezone'] ?? 'America/New_York',
            'portal_onboarded' => (bool) ($validated['portal_onboarded'] ?? false),
        ]);

        AuditLog::record(
            'client.profile_updated',
            $client,
            $oldValues,
            array_merge(
                $client->only(array_keys($oldValues)),
                ['admin_override_note' => trim((string) ($validated['admin_override_note'] ?? '')) ?: null]
            )
        );

        return redirect()
            ->route('staff.clients.show', $client)
            ->with('workspace_success', 'Client control profile updated.');
    }
}
