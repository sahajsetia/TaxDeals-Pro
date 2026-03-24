<?php

namespace App\Services\Staff;

use App\Models\Communication;
use App\Models\Contact;
use App\Models\Document;
use App\Models\Lead;
use App\Models\TaxCase;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StaffUniversalSearchService
{
    public function __construct(
        private readonly StaffWorkspacePersonalizationService $personalization,
    ) {
    }

    public function search(User $user, ?string $query = null): array
    {
        $term = trim((string) $query);
        $commands = $this->commandSection($user, $term);
        $personalSections = $this->personalization->savedViewSearchSections($user, $term);

        if ($term === '' || mb_strlen($term) < 2) {
            return [
                'query' => $term,
                'sections' => array_values(array_filter(array_merge([$commands], $personalSections))),
                'note' => 'Type at least 2 characters to search leads, cases, clients, documents, contacts, and communications.',
                'total_items' => collect(array_merge([$commands], $personalSections))
                    ->filter()
                    ->sum(fn (array $section) => count($section['items'] ?? [])),
            ];
        }

        $sections = array_values(array_filter([
            $commands,
            ...$personalSections,
            $this->entitySection('leads', 'Leads', $this->leadResults($term)),
            $this->entitySection('cases', 'Cases', $this->caseResults($term)),
            $this->entitySection('clients', 'Clients', $this->clientResults($term)),
            $this->entitySection('documents', 'Documents', $this->documentResults($term)),
            $this->entitySection('contacts', 'Contacts', $this->contactResults($term)),
            $this->entitySection('communications', 'Communications', $this->communicationResults($term)),
        ]));

        return [
            'query' => $term,
            'sections' => $sections,
            'note' => empty($sections)
                ? 'No matching routes or entities were found. Try a broader name, email, case number, or document filename.'
                : 'Use arrow keys to move through results and press Enter to open the selected item.',
            'total_items' => collect($sections)->sum(fn (array $section) => count($section['items'] ?? [])),
        ];
    }

    private function commandSection(User $user, string $query): ?array
    {
        $items = collect($this->commandItems($user))
            ->filter(function (array $item) use ($query) {
                if ($query === '') {
                    return true;
                }

                $haystack = mb_strtolower(implode(' ', [
                    $item['title'],
                    $item['subtitle'] ?? '',
                    implode(' ', $item['keywords'] ?? []),
                ]));

                return str_contains($haystack, mb_strtolower($query));
            })
            ->take($query === '' ? 8 : 6)
            ->values()
            ->all();

        if ($items === []) {
            return null;
        }

        return [
            'key' => 'commands',
            'label' => $query === '' ? 'Quick Navigation' : 'Matching Navigation',
            'items' => $items,
        ];
    }

    private function commandItems(User $user): array
    {
        $items = [
            $this->commandItem(
                'command-center',
                'Command',
                'Go to Command Center',
                'Firm overview, queues, and workload visibility.',
                route('staff.dashboard'),
                'info',
                ['dashboard', 'home', 'overview', 'command center']
            ),
            $this->commandItem(
                'leads',
                'Command',
                'Go to Leads',
                'Lead pipeline, first touch, and conversion workbench.',
                route('staff.leads.index'),
                'warning',
                ['lead', 'pipeline', 'conversion', 'first touch']
            ),
            $this->commandItem(
                'cases',
                'Command',
                'Go to Cases',
                'Case workbench, document review, and readiness.',
                route('staff.cases.index'),
                'info',
                ['cases', 'documents', 'readiness', 'review']
            ),
            $this->commandItem(
                'clients',
                'Command',
                'Go to Clients',
                'Client profiles, service relationships, and account control.',
                route('staff.clients.index'),
                'success',
                ['clients', 'accounts', 'portal access', 'profiles']
            ),
            $this->commandItem(
                'bookkeeping',
                'Command',
                'Go to Bookkeeping',
                'Monthly bookkeeping command center and close readiness.',
                route('staff.bookkeeping.index'),
                'review',
                ['bookkeeping', 'monthly close', 'requests', 'uploads']
            ),
            $this->commandItem(
                'communications',
                'Command',
                'Go to Communications',
                'Client replies, response obligations, and message history.',
                route('staff.communications.index'),
                'success',
                ['communications', 'messages', 'replies', 'responses']
            ),
            $this->commandItem(
                'files',
                'Command',
                'Go to File Hub',
                'Client archive, manual uploads, and document intake control.',
                route('staff.files.index'),
                'review',
                ['files', 'documents', 'archive', 'uploads']
            ),
            $this->commandItem(
                'contacts',
                'Command',
                'Go to Contacts',
                'Contact records and relationship context.',
                route('staff.contacts.index'),
                'neutral',
                ['contacts', 'people', 'phone', 'email']
            ),
            $this->commandItem(
                'bookings',
                'Command',
                'Go to Bookings',
                'Upcoming bookings and scheduling queue.',
                route('staff.bookings.index'),
                'neutral',
                ['bookings', 'appointments', 'schedule']
            ),
        ];

        if ($user->hasAnyRole(['Admin', 'Reviewer'])) {
            $items[] = $this->commandItem(
                'reviews',
                'Command',
                'Go to Reviews',
                'Reviewer console and packet queues.',
                route('staff.reviews.index'),
                'review',
                ['reviews', 'review queue', 'review packets']
            );
        }

        if ($user->hasAnyRole(['Admin', 'Staff'])) {
            $items[] = $this->commandItem(
                'reports',
                'Command',
                'Go to Reports',
                'Operational intelligence, KPIs, and exports.',
                route('staff.reports.index'),
                'ai',
                ['reports', 'metrics', 'analytics']
            );
            $items[] = $this->commandItem(
                'ai-operations',
                'Command',
                'Go to AI Operations',
                'Run history, provenance, and AI activity.',
                route('staff.ai-runs.index'),
                'ai',
                ['ai', 'runs', 'operations']
            );
        }

        if ($user->hasRole('Admin')) {
            $items[] = $this->commandItem(
                'legacy-admin',
                'Command',
                'Open Legacy Admin',
                'Restricted utility administration and legacy records.',
                route('dashboard'),
                'neutral',
                ['legacy admin', 'utility admin']
            );
        }

        return $items;
    }

    private function leadResults(string $query): array
    {
        return Lead::query()
            ->with(['serviceType', 'assignee'])
            ->where(function (Builder $builder) use ($query) {
                $this->applyPersonSearch($builder, $query, 'first_name', 'last_name');
                $builder->orWhere('email', 'like', '%' . $query . '%')
                    ->orWhere('phone', 'like', '%' . $query . '%')
                    ->orWhere('uuid', 'like', '%' . $query . '%')
                    ->orWhereHas('serviceType', fn (Builder $related) => $related
                        ->where('name', 'like', '%' . $query . '%')
                        ->orWhere('slug', 'like', '%' . $query . '%'))
                    ->orWhereHas('assignee', fn (Builder $related) => $related
                        ->where('name', 'like', '%' . $query . '%')
                        ->orWhere('email', 'like', '%' . $query . '%'));
            })
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(fn (Lead $lead) => $this->resultItem(
                'lead:' . $lead->id,
                'Lead',
                $lead->full_name,
                collect([
                    $lead->email,
                    $lead->phone,
                    $lead->serviceType?->name,
                ])->filter()->implode(' • '),
                collect([
                    $lead->assignee?->name ? 'Owner: ' . $lead->assignee->name : 'Unassigned owner',
                    $lead->status ? 'Status: ' . str($lead->status)->replace('_', ' ')->headline()->value() : null,
                ])->filter()->implode(' • '),
                route('staff.leads.show', $lead),
                'warning'
            ))
            ->all();
    }

    private function clientResults(string $query): array
    {
        return User::role('Client')
            ->with(['organization'])
            ->withCount('cases')
            ->where(function (Builder $builder) use ($query) {
                $builder->where('name', 'like', '%' . $query . '%')
                    ->orWhere('email', 'like', '%' . $query . '%')
                    ->orWhere('phone', 'like', '%' . $query . '%')
                    ->orWhereHas('organization', fn (Builder $related) => $related->where('name', 'like', '%' . $query . '%'))
                    ->orWhereHas('cases', fn (Builder $related) => $related->where('case_number', 'like', '%' . $query . '%'));
            })
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (User $client) => $this->resultItem(
                'client:' . $client->id,
                'Client',
                $client->name,
                collect([
                    $client->email,
                    $client->organization?->name,
                ])->filter()->implode(' • '),
                collect([
                    $client->cases_count . ' linked case(s)',
                    $client->portal_onboarded ? 'Portal active' : 'Portal pending',
                ])->filter()->implode(' • '),
                route('staff.clients.show', $client),
                'success'
            ))
            ->all();
    }

    private function caseResults(string $query): array
    {
        return TaxCase::query()
            ->with(['client', 'serviceType', 'assignedPreparer', 'assignedReviewer'])
            ->where(function (Builder $builder) use ($query) {
                $builder->where('case_number', 'like', '%' . $query . '%')
                    ->orWhere('status', 'like', '%' . $query . '%')
                    ->orWhereHas('client', fn (Builder $related) => $related
                        ->where('name', 'like', '%' . $query . '%')
                        ->orWhere('email', 'like', '%' . $query . '%')
                        ->orWhere('phone', 'like', '%' . $query . '%'))
                    ->orWhereHas('serviceType', fn (Builder $related) => $related
                        ->where('name', 'like', '%' . $query . '%')
                        ->orWhere('slug', 'like', '%' . $query . '%'))
                    ->orWhereHas('assignedPreparer', fn (Builder $related) => $related->where('name', 'like', '%' . $query . '%'))
                    ->orWhereHas('assignedReviewer', fn (Builder $related) => $related->where('name', 'like', '%' . $query . '%'));
            })
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(fn (TaxCase $case) => $this->resultItem(
                'case:' . $case->id,
                'Case',
                $case->case_number,
                collect([
                    $case->client?->name,
                    $case->serviceType?->name,
                ])->filter()->implode(' • '),
                collect([
                    $case->assignedPreparer?->name ? 'Preparer: ' . $case->assignedPreparer->name : null,
                    $case->assignedReviewer?->name ? 'Reviewer: ' . $case->assignedReviewer->name : null,
                    $case->status ? 'Status: ' . str($case->status)->replace('_', ' ')->headline()->value() : null,
                ])->filter()->implode(' • '),
                route('staff.cases.show', $case),
                'info'
            ))
            ->all();
    }

    private function documentResults(string $query): array
    {
        return Document::query()
            ->with(['taxCase.client', 'taxCase.serviceType'])
            ->where(function (Builder $builder) use ($query) {
                $builder->where('original_filename', 'like', '%' . $query . '%')
                    ->orWhere('status', 'like', '%' . $query . '%')
                    ->orWhere('ai_classification', 'like', '%' . $query . '%')
                    ->orWhereHas('taxCase', fn (Builder $related) => $related
                        ->where('case_number', 'like', '%' . $query . '%')
                        ->orWhereHas('client', fn (Builder $client) => $client
                            ->where('name', 'like', '%' . $query . '%')
                            ->orWhere('email', 'like', '%' . $query . '%')));
            })
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->filter(fn (Document $document) => $document->taxCase)
            ->map(fn (Document $document) => $this->resultItem(
                'document:' . $document->id,
                'Document',
                $document->original_filename,
                collect([
                    $document->taxCase?->case_number,
                    $document->taxCase?->client?->name,
                    $document->taxCase?->serviceType?->name,
                ])->filter()->implode(' • '),
                collect([
                    $document->status ? 'Status: ' . str($document->status)->replace('_', ' ')->headline()->value() : null,
                    $document->created_at?->diffForHumans(),
                ])->filter()->implode(' • '),
                route('staff.cases.show', $document->taxCase) . '#documents',
                'review'
            ))
            ->values()
            ->all();
    }

    private function contactResults(string $query): array
    {
        return Contact::query()
            ->with('assignedUser')
            ->where(function (Builder $builder) use ($query) {
                $builder->where('name', 'like', '%' . $query . '%')
                    ->orWhere('email', 'like', '%' . $query . '%')
                    ->orWhere('phone', 'like', '%' . $query . '%')
                    ->orWhere('message', 'like', '%' . $query . '%')
                    ->orWhereHas('assignedUser', fn (Builder $related) => $related->where('name', 'like', '%' . $query . '%'));
            })
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(fn (Contact $contact) => $this->resultItem(
                'contact:' . $contact->id,
                'Contact',
                $contact->name ?: 'Contact #' . $contact->id,
                collect([
                    $contact->email,
                    $contact->phone,
                ])->filter()->implode(' • '),
                collect([
                    $contact->assignedUser?->name ? 'Assigned: ' . $contact->assignedUser->name : 'Unassigned',
                    $contact->created_at?->diffForHumans(),
                ])->filter()->implode(' • '),
                route('staff.contacts.show', ['id' => $contact->id]),
                'neutral'
            ))
            ->all();
    }

    private function communicationResults(string $query): array
    {
        return Communication::query()
            ->with(['taxCase', 'lead', 'sender', 'recipient'])
            ->where(function (Builder $builder) use ($query) {
                $builder->where('subject', 'like', '%' . $query . '%')
                    ->orWhere('body', 'like', '%' . $query . '%')
                    ->orWhere('channel', 'like', '%' . $query . '%')
                    ->orWhereHas('taxCase', fn (Builder $related) => $related->where('case_number', 'like', '%' . $query . '%'))
                    ->orWhereHas('lead', fn (Builder $related) => $related
                        ->where('email', 'like', '%' . $query . '%')
                        ->orWhere('phone', 'like', '%' . $query . '%')
                        ->orWhere('first_name', 'like', '%' . $query . '%')
                        ->orWhere('last_name', 'like', '%' . $query . '%'))
                    ->orWhereHas('sender', fn (Builder $related) => $related
                        ->where('name', 'like', '%' . $query . '%')
                        ->orWhere('email', 'like', '%' . $query . '%'))
                    ->orWhereHas('recipient', fn (Builder $related) => $related
                        ->where('name', 'like', '%' . $query . '%')
                        ->orWhere('email', 'like', '%' . $query . '%'));
            })
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(function (Communication $communication) {
                $title = $communication->subject ?: ($communication->direction === 'inbound' ? 'Inbound message' : 'Outbound message');

                return $this->resultItem(
                    'communication:' . $communication->id,
                    'Communication',
                    $title,
                    collect([
                        $communication->taxCase?->case_number,
                        $communication->lead?->full_name,
                        $communication->recipient?->name,
                    ])->filter()->implode(' • '),
                    collect([
                        $communication->channel ? str($communication->channel)->headline()->value() : null,
                        $communication->direction ? str($communication->direction)->headline()->value() : null,
                        $communication->sent_at?->diffForHumans() ?? $communication->created_at?->diffForHumans(),
                    ])->filter()->implode(' • '),
                    route('staff.communications.show', ['communication' => $communication->id]),
                    $communication->direction === 'inbound' ? 'success' : 'info'
                );
            })
            ->all();
    }

    private function entitySection(string $key, string $label, array $items): ?array
    {
        if ($items === []) {
            return null;
        }

        return [
            'key' => $key,
            'label' => $label,
            'items' => $items,
        ];
    }

    private function commandItem(
        string $key,
        string $typeLabel,
        string $title,
        string $subtitle,
        string $href,
        string $tone,
        array $keywords = [],
    ): array {
        return [
            'key' => $key,
            'type_label' => $typeLabel,
            'title' => $title,
            'subtitle' => $subtitle,
            'meta' => null,
            'href' => $href,
            'tone' => $tone,
            'keywords' => $keywords,
        ];
    }

    private function resultItem(
        string $key,
        string $typeLabel,
        string $title,
        ?string $subtitle,
        ?string $meta,
        string $href,
        string $tone,
    ): array {
        return [
            'key' => $key,
            'type_label' => $typeLabel,
            'title' => $title,
            'subtitle' => $subtitle,
            'meta' => $meta,
            'href' => $href,
            'tone' => $tone,
        ];
    }

    private function applyPersonSearch(Builder $builder, string $query, string $firstColumn, string $lastColumn): void
    {
        $terms = collect(preg_split('/\s+/', trim($query)) ?: [])
            ->map(fn (?string $term) => trim((string) $term))
            ->filter()
            ->values();

        if ($terms->isEmpty()) {
            return;
        }

        $builder->where(function (Builder $nameBuilder) use ($terms, $firstColumn, $lastColumn) {
            foreach ($terms as $term) {
                $nameBuilder->orWhere($firstColumn, 'like', '%' . $term . '%')
                    ->orWhere($lastColumn, 'like', '%' . $term . '%');
            }
        });
    }
}
