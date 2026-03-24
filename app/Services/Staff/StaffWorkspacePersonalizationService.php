<?php

namespace App\Services\Staff;

use App\Models\Communication;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\ReviewPacket;
use App\Models\StaffNavigationItem;
use App\Models\StaffSavedView;
use App\Models\TaxCase;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class StaffWorkspacePersonalizationService
{
    private const SAVED_VIEW_SURFACES = [
        'staff.leads.index' => [
            'surface_key' => 'leads',
            'label' => 'Lead Pipeline',
            'allowed_query' => ['filter', 'search', 'sortBy', 'sortDir', 'prioritizeActionable', 'mineOnly'],
        ],
        'staff.cases.index' => [
            'surface_key' => 'cases',
            'label' => 'Case Workbench',
            'allowed_query' => ['filter', 'search', 'prioritizeActionable', 'mineOnly'],
        ],
        'staff.bookkeeping.index' => [
            'surface_key' => 'bookkeeping',
            'label' => 'Bookkeeping Command Center',
            'allowed_query' => ['filter', 'search', 'prioritizeActionable', 'mineOnly'],
        ],
        'staff.files.index' => [
            'surface_key' => 'file_hub',
            'label' => 'Client File Hub',
            'allowed_query' => ['search', 'client_id', 'case_id', 'service_type_id', 'source_type', 'status'],
        ],
        'staff.reviews.index' => [
            'surface_key' => 'reviews',
            'label' => 'Reviewer Console',
            'allowed_query' => ['filter', 'mineOnly'],
        ],
        'staff.reports.index' => [
            'surface_key' => 'reports',
            'label' => 'Reports & Metrics',
            'allowed_query' => ['window', 'service_line', 'module'],
        ],
    ];

    public function shellContext(User $user, Request $request): array
    {
        $current = $this->resolveContextFromRequest($request);

        if ($current && $this->shouldRemember($request, $current)) {
            $this->rememberContext($user, $current);
            $this->touchMatchingSavedView($user, $current);
        }

        $currentFavorite = $current && ($current['supports_favorite'] ?? false)
            ? StaffNavigationItem::query()
                ->where('user_id', $user->id)
                ->where('item_key', $current['item_key'])
                ->where('is_favorite', true)
                ->exists()
            : false;

        return [
            'my_work' => $this->myWork($user),
            'saved_views' => $this->savedViews($user),
            'favorites' => $this->favorites($user),
            'recent_items' => $this->recentItems($user),
            'current_view' => [
                'supported' => (bool) ($current['supports_saved_view'] ?? false),
                'label' => $current['label'] ?? null,
                'suggested_name' => $current['default_name'] ?? null,
            ],
            'current_favorite' => [
                'supported' => (bool) ($current['supports_favorite'] ?? false),
                'is_favorite' => $currentFavorite,
                'label' => $current['title'] ?? null,
            ],
        ];
    }

    public function savedViewSearchSections(User $user, string $query = ''): array
    {
        return array_values(array_filter([
            $this->sectionFromSavedViews($user, $query),
            $this->sectionFromFavorites($user, $query),
            $this->sectionFromRecentItems($user, $query),
            $this->sectionFromMyWork($user, $query),
        ]));
    }

    public function storeSavedViewFromUrl(User $user, string $name, string $url, bool $pinned = false): StaffSavedView
    {
        $context = $this->resolveContextFromUrl($url);

        if (! $context || ! ($context['supports_saved_view'] ?? false)) {
            throw new RuntimeException('This page does not support saved views.');
        }

        $view = $this->findMatchingSavedView($user, $context['route_name'], $context['query_params'])
            ?? new StaffSavedView(['user_id' => $user->id]);

        $view->fill([
            'surface_key' => $context['surface_key'],
            'route_name' => $context['route_name'],
            'name' => trim($name) !== '' ? trim($name) : ($context['default_name'] ?? $context['label']),
            'query_params' => $context['query_params'],
            'is_pinned' => $pinned,
        ]);

        $view->save();

        return $view;
    }

    public function deleteSavedView(User $user, StaffSavedView $savedView): void
    {
        abort_unless($savedView->user_id === $user->id, 403);
        $savedView->delete();
    }

    public function toggleFavoriteFromUrl(User $user, string $url): bool
    {
        $context = $this->resolveContextFromUrl($url);

        if (! $context || ! ($context['supports_favorite'] ?? false)) {
            throw new RuntimeException('This page cannot be pinned.');
        }

        $item = StaffNavigationItem::query()->firstOrNew([
            'user_id' => $user->id,
            'item_key' => $context['item_key'],
        ]);

        $item->fill([
            'item_type' => $context['item_type'],
            'title' => $context['title'],
            'subtitle' => $context['subtitle'],
            'href' => $context['href'],
            'meta' => [
                'tone' => $context['tone'] ?? 'neutral',
                'route_name' => $context['route_name'],
            ],
        ]);

        $nextFavoriteState = ! ($item->exists ? (bool) $item->is_favorite : false);
        $item->is_favorite = $nextFavoriteState;
        $item->favorited_at = $nextFavoriteState ? now() : null;
        $item->last_accessed_at = $item->last_accessed_at ?? now();
        $item->save();

        return $nextFavoriteState;
    }

    private function sectionFromSavedViews(User $user, string $query): ?array
    {
        $items = StaffSavedView::query()
            ->where('user_id', $user->id)
            ->orderByDesc('is_pinned')
            ->orderByDesc('last_opened_at')
            ->latest('updated_at')
            ->get()
            ->map(fn (StaffSavedView $view) => [
                'key' => 'saved-view:' . $view->id,
                'type_label' => 'Saved View',
                'title' => $view->name,
                'subtitle' => $this->savedViewSubtitle($view),
                'meta' => $view->is_pinned ? 'Pinned saved view' : 'Saved queue view',
                'href' => $this->savedViewHref($view),
                'tone' => $view->is_pinned ? 'review' : 'neutral',
            ]);

        return $this->filteredSection('saved_views', 'Saved Views', $items, $query);
    }

    private function sectionFromFavorites(User $user, string $query): ?array
    {
        $items = StaffNavigationItem::query()
            ->where('user_id', $user->id)
            ->where('is_favorite', true)
            ->orderByDesc('favorited_at')
            ->limit(8)
            ->get()
            ->map(fn (StaffNavigationItem $item) => [
                'key' => 'favorite:' . $item->id,
                'type_label' => 'Pinned',
                'title' => $item->title,
                'subtitle' => $item->subtitle,
                'meta' => 'Pinned item',
                'href' => $item->href,
                'tone' => data_get($item->meta, 'tone', 'warning'),
            ]);

        return $this->filteredSection('favorites', 'Pinned', $items, $query);
    }

    private function sectionFromRecentItems(User $user, string $query): ?array
    {
        $items = StaffNavigationItem::query()
            ->where('user_id', $user->id)
            ->whereNotNull('last_accessed_at')
            ->orderByDesc('last_accessed_at')
            ->limit(8)
            ->get()
            ->map(fn (StaffNavigationItem $item) => [
                'key' => 'recent:' . $item->id,
                'type_label' => 'Recent',
                'title' => $item->title,
                'subtitle' => $item->subtitle,
                'meta' => $item->last_accessed_at?->diffForHumans(),
                'href' => $item->href,
                'tone' => data_get($item->meta, 'tone', 'info'),
            ]);

        return $this->filteredSection('recent_items', 'Recent', $items, $query);
    }

    private function sectionFromMyWork(User $user, string $query): ?array
    {
        $items = collect($this->myWork($user))
            ->map(fn (array $item) => [
                'key' => 'my-work:' . $item['key'],
                'type_label' => 'My Work',
                'title' => $item['label'],
                'subtitle' => $item['detail'],
                'meta' => $item['count'] . ' in my queue',
                'href' => $item['href'],
                'tone' => $item['tone'],
            ]);

        return $this->filteredSection('my_work', 'My Work', $items, $query);
    }

    private function filteredSection(string $key, string $label, Collection $items, string $query): ?array
    {
        $filtered = $items
            ->filter(function (array $item) use ($query) {
                if (trim($query) === '') {
                    return true;
                }

                $haystack = mb_strtolower(implode(' ', array_filter([
                    $item['title'],
                    $item['subtitle'] ?? null,
                    $item['meta'] ?? null,
                    $item['type_label'] ?? null,
                ])));

                return str_contains($haystack, mb_strtolower($query));
            })
            ->take(trim($query) === '' ? 6 : 5)
            ->values()
            ->all();

        if ($filtered === []) {
            return null;
        }

        return [
            'key' => $key,
            'label' => $label,
            'items' => $filtered,
        ];
    }

    private function myWork(User $user): array
    {
        $replyQueue = $this->replyQueueCount($user);
        $leadFollowUps = $this->followUpDueCount($user);

        $items = [
            [
                'key' => 'my_leads',
                'label' => 'My Leads',
                'detail' => 'Assigned conversion work and owned lead follow-through.',
                'count' => Lead::query()
                    ->where('assigned_to', $user->id)
                    ->whereIn('status', ['new', 'contacted', 'qualified'])
                    ->count(),
                'href' => route('staff.leads.index', ['mineOnly' => 1]),
                'tone' => 'warning',
            ],
            [
                'key' => 'my_follow_ups',
                'label' => 'My Follow-Ups Due',
                'detail' => 'Owned lead follow-ups due now or within the next 24 hours.',
                'count' => $leadFollowUps,
                'href' => route('staff.leads.index', ['mineOnly' => 1]),
                'tone' => $leadFollowUps > 0 ? 'danger' : 'info',
            ],
            [
                'key' => 'my_cases',
                'label' => 'My Cases',
                'detail' => 'Case assignments across preparation and review ownership.',
                'count' => TaxCase::query()
                    ->where(function ($query) use ($user) {
                        $query->where('assigned_preparer_id', $user->id)
                            ->orWhere('assigned_reviewer_id', $user->id);
                    })
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->count(),
                'href' => route('staff.cases.index', ['mineOnly' => 1]),
                'tone' => 'info',
            ],
            [
                'key' => 'my_bookkeeping',
                'label' => 'My Bookkeeping',
                'detail' => 'Assigned monthly bookkeeping cycles and close work.',
                'count' => TaxCase::query()
                    ->whereHas('serviceType', fn ($query) => $query->where('slug', 'bookkeeping'))
                    ->where(function ($query) use ($user) {
                        $query->where('assigned_preparer_id', $user->id)
                            ->orWhere('assigned_reviewer_id', $user->id);
                    })
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->count(),
                'href' => route('staff.bookkeeping.index', ['mineOnly' => 1]),
                'tone' => 'review',
            ],
            [
                'key' => 'my_replies',
                'label' => 'My Replies Needed',
                'detail' => 'Inbound client messages on my leads and assigned cases.',
                'count' => $replyQueue,
                'href' => route('staff.communications.index'),
                'tone' => $replyQueue > 0 ? 'success' : 'neutral',
            ],
        ];

        if ($user->hasAnyRole(['Admin', 'Reviewer'])) {
            $reviewCount = ReviewPacket::query()
                ->where('assigned_reviewer', $user->id)
                ->whereIn('status', ['pending', 'in_review', 'revisions_requested'])
                ->count();

            $items[] = [
                'key' => 'my_reviews',
                'label' => 'My Reviews',
                'detail' => 'Review packets assigned to me right now.',
                'count' => $reviewCount,
                'href' => route('staff.reviews.index', ['mineOnly' => 1]),
                'tone' => $reviewCount > 0 ? 'review' : 'neutral',
            ];
        }

        return $items;
    }

    private function savedViews(User $user): array
    {
        return StaffSavedView::query()
            ->where('user_id', $user->id)
            ->orderByDesc('is_pinned')
            ->orderByDesc('last_opened_at')
            ->latest('updated_at')
            ->limit(8)
            ->get()
            ->map(fn (StaffSavedView $view) => [
                'id' => $view->id,
                'name' => $view->name,
                'href' => $this->savedViewHref($view),
                'subtitle' => $this->savedViewSubtitle($view),
                'is_pinned' => $view->is_pinned,
            ])
            ->all();
    }

    private function favorites(User $user): array
    {
        return StaffNavigationItem::query()
            ->where('user_id', $user->id)
            ->where('is_favorite', true)
            ->orderByDesc('favorited_at')
            ->limit(6)
            ->get()
            ->map(fn (StaffNavigationItem $item) => [
                'title' => $item->title,
                'subtitle' => $item->subtitle,
                'href' => $item->href,
                'tone' => data_get($item->meta, 'tone', 'neutral'),
            ])
            ->all();
    }

    private function recentItems(User $user): array
    {
        return StaffNavigationItem::query()
            ->where('user_id', $user->id)
            ->whereNotNull('last_accessed_at')
            ->orderByDesc('last_accessed_at')
            ->limit(6)
            ->get()
            ->map(fn (StaffNavigationItem $item) => [
                'title' => $item->title,
                'subtitle' => $item->subtitle,
                'href' => $item->href,
                'tone' => data_get($item->meta, 'tone', 'neutral'),
                'last_accessed_human' => $item->last_accessed_at?->diffForHumans(),
            ])
            ->all();
    }

    private function followUpDueCount(User $user): int
    {
        $deadline = now()->addDay();

        return Lead::query()
            ->where('assigned_to', $user->id)
            ->whereNull('converted_to_client_id')
            ->get()
            ->filter(function (Lead $lead) use ($deadline) {
                $followUp = data_get($lead->metadata, 'conversion_execution.follow_up', []);
                $dueAt = data_get($followUp, 'due_at');
                $state = data_get($followUp, 'state');

                if (! $dueAt || $state === 'cleared') {
                    return false;
                }

                return Carbon::parse($dueAt)->lessThanOrEqualTo($deadline);
            })
            ->count();
    }

    private function replyQueueCount(User $user): int
    {
        return Communication::query()
            ->where('direction', 'inbound')
            ->whereNull('read_at')
            ->where(function ($query) use ($user) {
                $query->whereHas('taxCase', function ($caseQuery) use ($user) {
                    $caseQuery->where('assigned_preparer_id', $user->id)
                        ->orWhere('assigned_reviewer_id', $user->id);
                })->orWhereHas('lead', fn ($leadQuery) => $leadQuery->where('assigned_to', $user->id));
            })
            ->count();
    }

    private function shouldRemember(Request $request, array $context): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        if ($request->ajax() || $request->headers->has('X-Livewire')) {
            return false;
        }

        return (bool) ($context['supports_recent'] ?? false);
    }

    private function rememberContext(User $user, array $context): void
    {
        StaffNavigationItem::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'item_key' => $context['item_key'],
            ],
            [
                'item_type' => $context['item_type'],
                'title' => $context['title'],
                'subtitle' => $context['subtitle'],
                'href' => $context['href'],
                'meta' => [
                    'tone' => $context['tone'] ?? 'neutral',
                    'route_name' => $context['route_name'],
                ],
                'last_accessed_at' => now(),
            ]
        );
    }

    private function touchMatchingSavedView(User $user, array $context): void
    {
        if (! ($context['supports_saved_view'] ?? false)) {
            return;
        }

        $matching = $this->findMatchingSavedView($user, $context['route_name'], $context['query_params']);

        if ($matching) {
            $matching->forceFill(['last_opened_at' => now()])->save();
        }
    }

    private function resolveContextFromRequest(Request $request): ?array
    {
        $route = $request->route();

        if (! $route instanceof Route) {
            return null;
        }

        return $this->buildContext(
            $route->getName(),
            $route->parameters(),
            $request->query()
        );
    }

    private function resolveContextFromUrl(string $url): ?array
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $queryString = parse_url($url, PHP_URL_QUERY) ?: '';
        parse_str($queryString, $query);

        try {
            $route = app('router')->getRoutes()->match(Request::create($path, 'GET', $query));
        } catch (NotFoundHttpException) {
            return null;
        }

        return $this->buildContext(
            $route->getName(),
            $route->parameters(),
            $query
        );
    }

    private function buildContext(?string $routeName, array $parameters = [], array $query = []): ?array
    {
        if (! $routeName) {
            return null;
        }

        $normalizedQuery = $this->normalizeQuery($routeName, $query);

        if (isset(self::SAVED_VIEW_SURFACES[$routeName])) {
            $config = self::SAVED_VIEW_SURFACES[$routeName];
            $href = $this->hrefFromRoute($routeName, [], $normalizedQuery);

            return [
                'route_name' => $routeName,
                'surface_key' => $config['surface_key'],
                'label' => $config['label'],
                'title' => $config['label'],
                'subtitle' => $this->querySummary($routeName, $normalizedQuery),
                'href' => $href,
                'query_params' => $normalizedQuery,
                'supports_saved_view' => true,
                'supports_favorite' => $routeName === 'staff.reports.index',
                'supports_recent' => $routeName === 'staff.reports.index',
                'item_key' => 'report-view:' . sha1($routeName . '|' . http_build_query($normalizedQuery)),
                'item_type' => 'report_view',
                'tone' => $routeName === 'staff.reports.index' ? 'ai' : 'neutral',
                'default_name' => $this->defaultViewName($config['label'], $routeName, $normalizedQuery),
            ];
        }

        return match ($routeName) {
            'staff.leads.show' => $this->leadContext($parameters),
            'staff.cases.show' => $this->caseContext($parameters),
            'staff.clients.show' => $this->clientContext($parameters),
            'staff.contacts.show' => $this->contactContext($parameters),
            'staff.communications.show' => $this->communicationContext($parameters),
            'staff.reviews.show' => $this->reviewContext($parameters),
            default => null,
        };
    }

    private function leadContext(array $parameters): ?array
    {
        $lead = $this->resolveLead($parameters['lead'] ?? null);
        if (! $lead) {
            return null;
        }

        return [
            'route_name' => 'staff.leads.show',
            'label' => 'Lead Detail',
            'title' => 'Lead · ' . $lead->full_name,
            'subtitle' => collect([$lead->email, $lead->serviceType?->name])->filter()->implode(' • '),
            'href' => route('staff.leads.show', $lead),
            'query_params' => [],
            'supports_saved_view' => false,
            'supports_favorite' => true,
            'supports_recent' => true,
            'item_key' => 'lead:' . $lead->id,
            'item_type' => 'lead',
            'tone' => 'warning',
        ];
    }

    private function caseContext(array $parameters): ?array
    {
        $case = $this->resolveCase($parameters['case'] ?? null);
        if (! $case) {
            return null;
        }

        return [
            'route_name' => 'staff.cases.show',
            'label' => 'Case Detail',
            'title' => 'Case · ' . $case->case_number,
            'subtitle' => collect([$case->client?->name, $case->serviceType?->name])->filter()->implode(' • '),
            'href' => route('staff.cases.show', $case),
            'query_params' => [],
            'supports_saved_view' => false,
            'supports_favorite' => true,
            'supports_recent' => true,
            'item_key' => 'case:' . $case->id,
            'item_type' => 'case',
            'tone' => 'info',
        ];
    }

    private function clientContext(array $parameters): ?array
    {
        $client = $this->resolveClient($parameters['client'] ?? null);
        if (! $client) {
            return null;
        }

        return [
            'route_name' => 'staff.clients.show',
            'label' => 'Client Control',
            'title' => 'Client · ' . $client->name,
            'subtitle' => collect([$client->email, $client->organization?->name])->filter()->implode(' • '),
            'href' => route('staff.clients.show', $client),
            'query_params' => [],
            'supports_saved_view' => false,
            'supports_favorite' => true,
            'supports_recent' => true,
            'item_key' => 'client:' . $client->id,
            'item_type' => 'client',
            'tone' => 'success',
        ];
    }

    private function contactContext(array $parameters): ?array
    {
        $contactId = (int) ($parameters['id'] ?? $parameters['contact_id'] ?? 0);
        $contact = $contactId > 0 ? Contact::query()->find($contactId) : null;
        if (! $contact) {
            return null;
        }

        return [
            'route_name' => 'staff.contacts.show',
            'label' => 'Contact Detail',
            'title' => 'Contact · ' . ($contact->name ?: 'Contact #' . $contact->id),
            'subtitle' => collect([$contact->email, $contact->phone])->filter()->implode(' • '),
            'href' => route('staff.contacts.show', ['id' => $contact->id]),
            'query_params' => [],
            'supports_saved_view' => false,
            'supports_favorite' => true,
            'supports_recent' => true,
            'item_key' => 'contact:' . $contact->id,
            'item_type' => 'contact',
            'tone' => 'neutral',
        ];
    }

    private function communicationContext(array $parameters): ?array
    {
        $communicationId = (int) ($parameters['communication'] ?? 0);
        $communication = $communicationId > 0
            ? Communication::query()->with(['taxCase', 'lead'])->find($communicationId)
            : null;

        if (! $communication) {
            return null;
        }

        $title = $communication->subject ?: ($communication->direction === 'inbound' ? 'Inbound message' : 'Outbound message');

        return [
            'route_name' => 'staff.communications.show',
            'label' => 'Communication Detail',
            'title' => 'Communication · ' . $title,
            'subtitle' => collect([
                $communication->taxCase?->case_number,
                $communication->lead?->full_name,
                $communication->channel ? Str::headline($communication->channel) : null,
            ])->filter()->implode(' • '),
            'href' => route('staff.communications.show', ['communication' => $communication->id]),
            'query_params' => [],
            'supports_saved_view' => false,
            'supports_favorite' => true,
            'supports_recent' => true,
            'item_key' => 'communication:' . $communication->id,
            'item_type' => 'communication',
            'tone' => $communication->direction === 'inbound' ? 'success' : 'info',
        ];
    }

    private function reviewContext(array $parameters): ?array
    {
        $packetId = (int) ($parameters['reviewPacket'] ?? 0);
        $packet = $packetId > 0
            ? ReviewPacket::query()->with(['taxCase.client', 'taxCase.serviceType'])->find($packetId)
            : null;

        if (! $packet) {
            return null;
        }

        return [
            'route_name' => 'staff.reviews.show',
            'label' => 'Review Packet',
            'title' => 'Review · ' . ($packet->taxCase?->case_number ?? ('Packet #' . $packet->id)),
            'subtitle' => collect([$packet->taxCase?->client?->name, $packet->taxCase?->serviceType?->name])->filter()->implode(' • '),
            'href' => route('staff.reviews.show', $packet),
            'query_params' => [],
            'supports_saved_view' => false,
            'supports_favorite' => true,
            'supports_recent' => true,
            'item_key' => 'review:' . $packet->id,
            'item_type' => 'review',
            'tone' => 'review',
        ];
    }

    private function resolveLead(mixed $parameter): ?Lead
    {
        if ($parameter instanceof Lead) {
            return $parameter->loadMissing('serviceType');
        }

        $id = (int) $parameter;

        return $id > 0 ? Lead::query()->with('serviceType')->find($id) : null;
    }

    private function resolveCase(mixed $parameter): ?TaxCase
    {
        if ($parameter instanceof TaxCase) {
            return $parameter->loadMissing(['client', 'serviceType']);
        }

        $id = (int) $parameter;

        return $id > 0 ? TaxCase::query()->with(['client', 'serviceType'])->find($id) : null;
    }

    private function resolveClient(mixed $parameter): ?User
    {
        if ($parameter instanceof User) {
            return $parameter->hasRole('Client') ? $parameter->loadMissing('organization') : null;
        }

        $id = (int) $parameter;
        if ($id <= 0) {
            return null;
        }

        $client = User::query()->with('organization')->find($id);

        return $client?->hasRole('Client') ? $client : null;
    }

    private function normalizeQuery(string $routeName, array $query): array
    {
        $allowed = self::SAVED_VIEW_SURFACES[$routeName]['allowed_query'] ?? [];

        if ($allowed === []) {
            return [];
        }

        return collect($query)
            ->only($allowed)
            ->map(function ($value) {
                if (is_string($value)) {
                    return trim($value);
                }

                if (is_bool($value)) {
                    return $value ? '1' : '0';
                }

                return $value;
            })
            ->reject(fn ($value) => $value === null || $value === '' || $value === [])
            ->sortKeys()
            ->all();
    }

    private function savedViewHref(StaffSavedView $view): string
    {
        return $this->hrefFromRoute($view->route_name, [], is_array($view->query_params ?? null) ? $view->query_params : []);
    }

    private function hrefFromRoute(string $routeName, array $parameters = [], array $query = []): string
    {
        return route($routeName, array_merge($parameters, $query));
    }

    private function savedViewSubtitle(StaffSavedView $view): string
    {
        $surfaceLabel = self::SAVED_VIEW_SURFACES[$view->route_name]['label'] ?? Str::headline($view->surface_key);
        $summary = $this->querySummary($view->route_name, is_array($view->query_params ?? null) ? $view->query_params : []);

        return trim($surfaceLabel . ($summary ? ' • ' . $summary : ''));
    }

    private function querySummary(string $routeName, array $query): string
    {
        if ($query === []) {
            return '';
        }

        return collect($query)
            ->map(function ($value, $key) use ($routeName) {
                return match ($routeName . ':' . $key) {
                    'staff.leads.index:filter',
                    'staff.cases.index:filter',
                    'staff.bookkeeping.index:filter',
                    'staff.reviews.index:filter' => Str::headline((string) $value),
                    'staff.reports.index:window' => match ((string) $value) {
                        '7d' => 'Last 7 days',
                        '30d' => 'Last 30 days',
                        '90d' => 'Last 90 days',
                        'all' => 'All time',
                        default => (string) $value,
                    },
                    'staff.reports.index:service_line',
                    'staff.reports.index:module' => Str::headline((string) $value),
                    'staff.files.index:source_type',
                    'staff.files.index:status' => Str::headline(str_replace('_', ' ', (string) $value)),
                    'staff.files.index:search' => 'Search: ' . Str::limit((string) $value, 32),
                    'staff.files.index:client_id' => 'Client filtered',
                    'staff.files.index:case_id' => 'Case filtered',
                    'staff.files.index:service_type_id' => 'Service filtered',
                    'staff.leads.index:mineOnly',
                    'staff.cases.index:mineOnly',
                    'staff.bookkeeping.index:mineOnly',
                    'staff.reviews.index:mineOnly' => in_array((string) $value, ['1', 'true', 'on'], true) ? 'Only mine' : null,
                    'staff.leads.index:prioritizeActionable',
                    'staff.cases.index:prioritizeActionable',
                    'staff.bookkeeping.index:prioritizeActionable' => in_array((string) $value, ['1', 'true', 'on'], true) ? 'Actionable first' : 'Actionable off',
                    default => is_scalar($value) ? Str::headline((string) $value) : null,
                };
            })
            ->filter()
            ->take(3)
            ->implode(' • ');
    }

    private function defaultViewName(string $label, string $routeName, array $query): string
    {
        $summary = $this->querySummary($routeName, $query);

        return $summary ? ($label . ' · ' . $summary) : $label;
    }

    private function findMatchingSavedView(User $user, string $routeName, array $queryParams): ?StaffSavedView
    {
        return StaffSavedView::query()
            ->where('user_id', $user->id)
            ->where('route_name', $routeName)
            ->get()
            ->first(function (StaffSavedView $view) use ($queryParams) {
                return $this->normalizedJson($view->query_params) === $this->normalizedJson($queryParams);
            });
    }

    private function normalizedJson(mixed $value): string
    {
        if (! is_array($value)) {
            $value = [];
        }

        ksort($value);

        return json_encode($value, JSON_UNESCAPED_SLASHES);
    }
}
