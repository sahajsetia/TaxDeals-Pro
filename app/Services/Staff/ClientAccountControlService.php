<?php

namespace App\Services\Staff;

use App\Models\Communication;
use App\Models\Document;
use App\Models\MissingItem;
use App\Models\Organization;
use App\Models\PortalQuestion;
use App\Models\TaxCase;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ClientAccountControlService
{
    public function listData(Request $request): array
    {
        $search = trim((string) $request->string('search')->value());
        $portal = trim((string) $request->string('portal')->value());
        $serviceTypeId = is_numeric($request->query('service_type_id')) ? (int) $request->query('service_type_id') : null;

        $clients = User::role('Client')
            ->with('organization')
            ->withCount([
                'cases',
                'cases as active_cases_count' => fn (Builder $query) => $query->whereNotIn('status', ['completed', 'cancelled']),
            ])
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhere('phone', 'like', '%' . $search . '%');
                });
            })
            ->when($portal === 'active', fn (Builder $query) => $query->where('portal_onboarded', true))
            ->when($portal === 'inactive', fn (Builder $query) => $query->where('portal_onboarded', false))
            ->when($serviceTypeId, fn (Builder $query, int $id) => $query->whereHas('cases', fn (Builder $related) => $related->where('service_type_id', $id)))
            ->orderBy('name')
            ->paginate(18)
            ->withQueryString();

        return [
            'clients' => $clients,
            'filters' => [
                'search' => $search,
                'portal' => $portal,
                'service_type_id' => $serviceTypeId,
            ],
            'serviceTypes' => \App\Models\ServiceType::active()->get(['id', 'name']),
        ];
    }

    public function detailData(User $client): array
    {
        $cases = TaxCase::query()
            ->with(['serviceType', 'assignedPreparer', 'assignedReviewer', 'organization'])
            ->where('client_id', $client->id)
            ->latest('updated_at')
            ->get();

        $documents = Document::query()
            ->with(['taxCase.serviceType', 'uploader', 'category', 'replacedDocument', 'duplicateOfDocument', 'replacementDocuments'])
            ->whereHas('taxCase', fn (Builder $query) => $query->where('client_id', $client->id))
            ->latest('created_at')
            ->take(24)
            ->get();

        $communications = Communication::query()
            ->with(['taxCase.serviceType', 'sender', 'recipient'])
            ->whereHas('taxCase', fn (Builder $query) => $query->where('client_id', $client->id))
            ->latest('sent_at')
            ->take(20)
            ->get();

        $missingItems = MissingItem::query()
            ->with(['taxCase.serviceType'])
            ->whereHas('taxCase', fn (Builder $query) => $query->where('client_id', $client->id))
            ->missing()
            ->latest('updated_at')
            ->take(12)
            ->get();

        $portalQuestions = PortalQuestion::query()
            ->with('taxCase.serviceType')
            ->whereHas('taxCase', fn (Builder $query) => $query->where('client_id', $client->id))
            ->unanswered()
            ->latest('created_at')
            ->take(12)
            ->get();

        $stats = [
            'total_cases' => $cases->count(),
            'active_services' => $cases->whereNotIn('status', ['completed', 'cancelled'])->count(),
            'documents' => $documents->count(),
            'awaiting_review_documents' => $documents->whereIn('status', ['uploaded', 'pending', 'classified'])->count(),
            'open_missing_items' => $missingItems->count(),
            'unanswered_questions' => $portalQuestions->count(),
            'communications' => $communications->count(),
            'awaiting_staff_reply' => $communications->where('direction', 'inbound')->whereNull('read_at')->count(),
        ];

        return [
            'cases' => $cases,
            'documents' => $documents,
            'communications' => $communications,
            'missingItems' => $missingItems,
            'portalQuestions' => $portalQuestions,
            'stats' => $stats,
            'serviceGroups' => $this->serviceGroups($cases),
            'summary' => $this->summary($client, $cases, $documents, $communications, $missingItems, $portalQuestions, $stats),
            'organizations' => Organization::query()->orderBy('name')->get(['id', 'name']),
        ];
    }

    private function serviceGroups(Collection $cases): Collection
    {
        return $cases
            ->groupBy(fn (TaxCase $case) => $case->serviceType?->name ?? 'Unassigned service')
            ->map(function (Collection $group, string $label) {
                return [
                    'label' => $label,
                    'count' => $group->count(),
                    'open_count' => $group->whereNotIn('status', ['completed', 'cancelled'])->count(),
                    'latest_case' => $group->sortByDesc('updated_at')->first(),
                ];
            })
            ->values();
    }

    private function summary(
        User $client,
        Collection $cases,
        Collection $documents,
        Collection $communications,
        Collection $missingItems,
        Collection $portalQuestions,
        array $stats,
    ): array {
        $activeServiceNames = $cases
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->pluck('serviceType.name')
            ->filter()
            ->unique()
            ->values();

        $latestInbound = $communications->firstWhere('direction', 'inbound');
        $latestOutbound = $communications->firstWhere('direction', 'outbound');
        $aiSignals = $documents->filter(fn (Document $document) => $document->ai_classification || $document->ai_confidence)->count();

        return [
            'headline' => $activeServiceNames->isNotEmpty()
                ? 'Active services: ' . $activeServiceNames->take(3)->implode(', ')
                : 'No active services are currently linked to this client.',
            'bullets' => array_values(array_filter([
                $stats['documents'] > 0
                    ? $stats['documents'] . ' recent document(s) in the archive, with ' . $stats['awaiting_review_documents'] . ' still awaiting review.'
                    : 'No documents have been archived for this client yet.',
                ($missingItems->count() + $portalQuestions->count()) > 0
                    ? $missingItems->count() . ' open missing-item request(s) and ' . $portalQuestions->count() . ' unanswered portal question(s) still need attention.'
                    : 'No open missing-item or portal-question obligations are currently visible.',
                $latestInbound
                    ? 'Latest client reply: ' . $latestInbound->created_at->diffForHumans() . '.'
                    : 'No inbound client replies are currently on record.',
                $latestOutbound
                    ? 'Latest staff message: ' . $latestOutbound->created_at->diffForHumans() . '.'
                    : 'No outbound staff message is currently on record.',
                $client->portal_onboarded
                    ? 'Portal onboarding is active for this account.'
                    : 'Portal onboarding has not been completed for this account yet.',
            ])),
            'signals' => [
                [
                    'label' => 'AI-classified docs',
                    'value' => $aiSignals,
                    'tone' => $aiSignals > 0 ? 'ai' : 'neutral',
                ],
                [
                    'label' => 'Awaiting staff reply',
                    'value' => $stats['awaiting_staff_reply'],
                    'tone' => $stats['awaiting_staff_reply'] > 0 ? 'warning' : 'success',
                ],
                [
                    'label' => 'Portal access',
                    'value' => $client->portal_onboarded ? 'Active' : 'Pending',
                    'tone' => $client->portal_onboarded ? 'success' : 'warning',
                ],
            ],
        ];
    }
}
