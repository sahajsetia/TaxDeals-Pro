<?php

namespace App\Support;

use Illuminate\Support\Collection;

class PublicTrustContent
{
    public function software(?string $focus = null): array
    {
        return collect($this->softwareCategories($focus))
            ->flatMap(function (array $category): Collection {
                return collect($category['items'])->map(function (array $item) use ($category): array {
                    return $item + [
                        'category' => $category['title'],
                        'category_mark' => $category['mark'],
                    ];
                });
            })
            ->values()
            ->all();
    }

    public function softwareCategories(?string $focus = null): array
    {
        $categories = [
            [
                'title' => 'Accounting and bookkeeping systems',
                'mark' => '01',
                'copy' => 'The environments most businesses and outsourced teams rely on for recurring bookkeeping, cleanup, reconciliations, and close visibility.',
                'tags' => ['bookkeeping', 'tax_filing', 'representation'],
                'items' => [
                    [
                        'name' => 'QuickBooks Online',
                        'short' => 'QBO',
                        'copy' => 'Recurring bookkeeping, reconciliations, and close support in the most common small-business accounting environment.',
                        'tags' => ['bookkeeping', 'tax_filing', 'representation'],
                    ],
                    [
                        'name' => 'QuickBooks Desktop',
                        'short' => 'QBD',
                        'copy' => 'Legacy-file accounting support for firms and businesses still operating on desktop books.',
                        'tags' => ['bookkeeping', 'tax_filing'],
                    ],
                    [
                        'name' => 'Xero',
                        'short' => 'XRO',
                        'copy' => 'Cloud bookkeeping support for faster collaboration, reconciliations, and reporting workflows.',
                        'tags' => ['bookkeeping'],
                    ],
                    [
                        'name' => 'Zoho Books',
                        'short' => 'ZOH',
                        'copy' => 'Structured bookkeeping support for businesses already running inside the wider Zoho stack.',
                        'tags' => ['bookkeeping'],
                    ],
                    [
                        'name' => 'FreshBooks',
                        'short' => 'FRSH',
                        'copy' => 'Service-business bookkeeping, invoicing, and catch-up support when lighter accounting systems are in place.',
                        'tags' => ['bookkeeping'],
                    ],
                ],
            ],
            [
                'title' => 'Tax preparation and filing suites',
                'mark' => '02',
                'copy' => 'Preparation, review, and delivery environments commonly used by tax teams, outsourced production groups, and filing-heavy practices.',
                'tags' => ['tax_filing', 'representation', 'compliance', 'international'],
                'items' => [
                    [
                        'name' => 'Drake Tax',
                        'short' => 'DRK',
                        'copy' => 'Tax-season preparation, review coordination, and filing support in Drake-based firm environments.',
                        'tags' => ['tax_filing', 'representation', 'compliance', 'international'],
                    ],
                    [
                        'name' => 'Intuit ProConnect',
                        'short' => 'IPC',
                        'copy' => 'Document gathering, return preparation coordination, and cleaner filing workflows inside ProConnect-based teams.',
                        'tags' => ['tax_filing', 'representation', 'compliance'],
                    ],
                    [
                        'name' => 'Lacerte',
                        'short' => 'LAC',
                        'copy' => 'Individual, business, and review-heavy tax workflows when firms already rely on Lacerte.',
                        'tags' => ['tax_filing', 'representation', 'compliance', 'international'],
                    ],
                    [
                        'name' => 'UltraTax CS',
                        'short' => 'UTX',
                        'copy' => 'Entity, individual, and compliance-first delivery where Thomson Reuters tax software is already part of the workflow.',
                        'tags' => ['tax_filing', 'representation', 'compliance'],
                    ],
                    [
                        'name' => 'CCH Axcess Tax',
                        'short' => 'CCH',
                        'copy' => 'Tax and compliance coordination for firms working inside Axcess-style review and delivery environments.',
                        'tags' => ['tax_filing', 'representation', 'compliance', 'international'],
                    ],
                ],
            ],
            [
                'title' => 'Document, portal, and compliance delivery',
                'mark' => '03',
                'copy' => 'The client-facing handoff layer matters just as much as preparation software when documents, signatures, and deadlines need to stay controlled.',
                'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                'items' => [
                    [
                        'name' => 'Secure client portals',
                        'short' => 'PORT',
                        'copy' => 'Portal-backed uploads, missing-item tracking, and client communication instead of fragmented inbox threads.',
                        'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                    ],
                    [
                        'name' => 'Organizer and request workflows',
                        'short' => 'REQ',
                        'copy' => 'Structured request loops and intake organizers that keep required records visible from the beginning.',
                        'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                    ],
                    [
                        'name' => 'E-sign and consent packets',
                        'short' => 'SIGN',
                        'copy' => 'Clear signoff and consent handling where client approvals and filing releases need to stay organized.',
                        'tags' => ['tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                    ],
                    [
                        'name' => 'E-file handoff checklists',
                        'short' => 'FILE',
                        'copy' => 'Review-before-submit delivery paths built to keep eligible filings and releases orderly.',
                        'tags' => ['tax_filing', 'representation', 'compliance', 'international'],
                    ],
                    [
                        'name' => 'Document archive and retrieval queues',
                        'short' => 'DOC',
                        'copy' => 'A real client document archive instead of loose files scattered across downloads, email, and chat.',
                        'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                    ],
                ],
            ],
            [
                'title' => 'Operational control and review layers',
                'mark' => '04',
                'copy' => 'Strong firms do not just prepare work. They manage exceptions, follow-ups, close timing, and reviewer visibility with discipline.',
                'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                'items' => [
                    [
                        'name' => 'Monthly close packs',
                        'short' => 'CLOSE',
                        'copy' => 'Recurring bookkeeping packs, reviewer signoff, and period-close coordination that keep month-end work controlled.',
                        'tags' => ['bookkeeping'],
                    ],
                    [
                        'name' => 'Review and exception queues',
                        'short' => 'REV',
                        'copy' => 'Structured review, upload triage, and exception handling for document-heavy tax and bookkeeping work.',
                        'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'international'],
                    ],
                    [
                        'name' => 'Missing-item trackers',
                        'short' => 'MISS',
                        'copy' => 'Clear visibility into what is still missing, who owes it, and what is blocking the next step.',
                        'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                    ],
                    [
                        'name' => 'Communication response queues',
                        'short' => 'RESP',
                        'copy' => 'Operational follow-through for client replies, staff responses, and accountability across active matters.',
                        'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                    ],
                    [
                        'name' => 'Bookkeeping request cycles',
                        'short' => 'LOOP',
                        'copy' => 'Periodic request, reminder, review, and close workflows that reduce month-end chaos.',
                        'tags' => ['bookkeeping'],
                    ],
                ],
            ],
            [
                'title' => 'Claude-powered intelligence and assistive automation',
                'mark' => '05',
                'copy' => 'AI is part of the operating system, but it stays framed as assistive workflow intelligence with human review still controlling client-facing outcomes.',
                'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                'items' => [
                    [
                        'name' => 'Claude-powered intelligence',
                        'short' => 'AI',
                        'copy' => 'Claude-powered internal workflow intelligence supports routing, document handling, and operational coordination.',
                        'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                    ],
                    [
                        'name' => 'Classification hints',
                        'short' => 'CLS',
                        'copy' => 'Assistive document categorization and labeling suggestions to reduce manual triage overhead.',
                        'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                    ],
                    [
                        'name' => 'Routing and triage support',
                        'short' => 'RTE',
                        'copy' => 'Suggested routing into the right service lane, queue, or reviewer path without auto-moving risky work.',
                        'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                    ],
                    [
                        'name' => 'Account-level summaries',
                        'short' => 'SUM',
                        'copy' => 'Assistive account snapshots covering services, recent documents, missing items, and communication state.',
                        'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                    ],
                    [
                        'name' => 'Exception and timing visibility',
                        'short' => 'OPS',
                        'copy' => 'Operational intelligence on delays, friction, aged items, and stage timing to help the team act sooner.',
                        'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                    ],
                ],
            ],
        ];

        return $this->filterNestedItemsByFocus($categories, $focus);
    }

    public function industries(): array
    {
        return collect($this->industryGroups())
            ->flatMap(fn (array $group) => $group['items'])
            ->all();
    }

    public function industryGroups(?string $focus = null): array
    {
        $groups = [
            [
                'title' => 'CPA firms, finance teams, and advisors',
                'copy' => 'Back-office execution and support for professionals who need reliable production, reporting, and filing follow-through behind the scenes.',
                'mark' => '01',
                'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
                'items' => [
                    'CPA firms and tax practices',
                    'Controller and finance teams',
                    'Fractional CFO and advisory groups',
                    'Legal and professional service firms',
                    'Family office support functions',
                    'Outsourced back-office teams',
                ],
            ],
            [
                'title' => 'Growth businesses and owner-led operators',
                'copy' => 'Businesses that need cleaner books, clearer tax support, and steadier operational follow-through as they grow.',
                'mark' => '02',
                'tags' => ['bookkeeping', 'tax_filing', 'entity_formation'],
                'items' => [
                    'Founder-led small businesses',
                    'Ecommerce and online sellers',
                    'Retail and consumer operators',
                    'Franchise and multi-location businesses',
                    'Restaurants and hospitality groups',
                    'Agencies, consultants, and service businesses',
                ],
            ],
            [
                'title' => 'Property, construction, and field operations',
                'copy' => 'Document-heavy, vendor-heavy, and multi-site businesses where workflow discipline matters as much as technical work.',
                'mark' => '03',
                'tags' => ['bookkeeping', 'tax_filing', 'representation'],
                'items' => [
                    'Real estate investors and operators',
                    'Property management groups',
                    'Construction and trades',
                    'Transportation and logistics companies',
                    'Field service and maintenance teams',
                    'Light manufacturing and distribution businesses',
                ],
            ],
            [
                'title' => 'Regulated, people-heavy, and mission-driven organizations',
                'copy' => 'Organizations where privacy, controls, documentation, and deadline visibility need to stay stronger than average.',
                'mark' => '04',
                'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'international'],
                'items' => [
                    'Healthcare and dental practices',
                    'Nonprofits and associations',
                    'Education and training businesses',
                    'Insurance and licensed service teams',
                    'Staffing and payroll-heavy operations',
                    'Professional practices with sensitive records',
                ],
            ],
            [
                'title' => 'Cross-border, filing-sensitive, and cleanup-heavy cases',
                'copy' => 'Higher-sensitivity work where documentation, foreign reporting, notices, or follow-up complexity require a tighter operating posture.',
                'mark' => '05',
                'tags' => ['tax_filing', 'representation', 'compliance', 'international'],
                'items' => [
                    'Cross-border households and founders',
                    'Foreign-reporting and international-filing profiles',
                    'ITIN and dependent-documentation workflows',
                    'Amended and prior-year cleanup matters',
                    'IRS and state notice response cases',
                    'Households with multi-jurisdiction filing needs',
                ],
            ],
        ];

        return $this->filterByFocus($groups, $focus);
    }

    public function trustSignals(?string $focus = null): array
    {
        $signals = [
            [
                'title' => 'IRS-registered operating posture',
                'copy' => 'Work is routed through an IRS-registered, compliance-first operating model rather than improvised handoffs or ad hoc document chasing.',
                'tone' => 'info',
                'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
            ],
            [
                'title' => 'E-file and signoff readiness',
                'copy' => 'Eligible returns move through a document, review, and signoff path built to stay ready for electronic filing where appropriate.',
                'tone' => 'success',
                'tags' => ['tax_filing', 'representation', 'compliance', 'international'],
            ],
            [
                'title' => 'Written-consent and privacy controls',
                'copy' => 'Tax-return information handling follows written-consent, confidentiality, and review controls before disclosure or downstream processing.',
                'tone' => 'warning',
                'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
            ],
            [
                'title' => 'Portal-backed document control',
                'copy' => 'Clients and staff work through request loops, review queues, missing-item lists, and clear next steps instead of fragmented email trails.',
                'tone' => 'info',
                'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
            ],
            [
                'title' => 'Document archive and audit visibility',
                'copy' => 'Uploaded, imported, and reviewed records keep source, ownership, and history visible instead of turning into undocumented file piles.',
                'tone' => 'neutral',
                'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
            ],
            [
                'title' => 'Missing-item and exception visibility',
                'copy' => 'Important gaps, follow-up requests, and review exceptions stay visible instead of disappearing into inboxes or verbal handoffs.',
                'tone' => 'neutral',
                'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
            ],
            [
                'title' => 'Review-first delivery and close discipline',
                'copy' => 'Returns, bookkeeping periods, and higher-risk matters move through explicit review checkpoints before filing, delivery, or monthly close confirmation.',
                'tone' => 'success',
                'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'international'],
            ],
            [
                'title' => 'Cross-border and foreign-reporting readiness',
                'copy' => 'ITIN, FBAR, FATCA, and cross-border documentation paths are handled with a stronger compliance and record-collection posture.',
                'tone' => 'warning',
                'tags' => ['tax_filing', 'representation', 'compliance', 'international'],
            ],
            [
                'title' => 'Human review on client-facing outcomes',
                'copy' => 'Automation supports the workflow, but client-facing conclusions, filing decisions, and delivery still move through human review.',
                'tone' => 'info',
                'tags' => ['bookkeeping', 'tax_filing', 'representation', 'compliance', 'entity_formation', 'international'],
            ],
        ];

        return $this->filterByFocus($signals, $focus);
    }

    public function processSteps(): array
    {
        return [
            [
                'step' => '01',
                'title' => 'Route the matter correctly',
                'copy' => 'Start with guided intake or a direct consultation so the team can place tax, bookkeeping, compliance, or entity work into the right lane from the beginning.',
            ],
            [
                'step' => '02',
                'title' => 'Define scope and required records',
                'copy' => 'We confirm the scope, identify missing facts early, and organize required records before work advances into preparation or review.',
            ],
            [
                'step' => '03',
                'title' => 'Collect documents with clarity',
                'copy' => 'Required items, missing inputs, uploads, and client questions move through a cleaner request workflow instead of scattered follow-up.',
            ],
            [
                'step' => '04',
                'title' => 'Prepare, classify, and review the work',
                'copy' => 'Returns, bookkeeping periods, and document-heavy matters move through explicit staff review loops with assistive AI helping the workflow stay organized.',
            ],
            [
                'step' => '05',
                'title' => 'File, deliver, or close the period',
                'copy' => 'Once the work is ready, filing, delivery, or monthly close confirmation happens with the supporting context already in place.',
            ],
            [
                'step' => '06',
                'title' => 'Keep follow-through visible',
                'copy' => 'Clients get clear next steps, and recurring work keeps due dates, responses, bookkeeping inputs, and close readiness in view.',
            ],
        ];
    }

    public function aiPositioning(): array
    {
        return [
            'kicker' => 'Powered by Claude',
            'title' => 'Claude-powered workflow intelligence, framed like a serious operating layer instead of vague AI hype.',
            'copy' => 'US Tax Deals uses Claude-powered intelligence inside the workflow to support document intake, classification hints, routing, exception visibility, and operational coordination across tax, bookkeeping, and compliance work. Final judgment, review, and client-facing delivery stay under human control.',
            'highlights' => [
                'Document-heavy tax and bookkeeping workflows',
                'Routing, review support, and operational coordination',
                'Human-reviewed delivery and filing decisions',
            ],
            'stages' => [
                [
                    'mark' => '01',
                    'title' => 'Intake triage',
                    'copy' => 'Guide new matters into the right service lane earlier so the team starts with cleaner scope and clearer expectations.',
                ],
                [
                    'mark' => '02',
                    'title' => 'Document classification',
                    'copy' => 'Surface assistive label and routing hints when records arrive from portals, manual uploads, or external channels.',
                ],
                [
                    'mark' => '03',
                    'title' => 'Exception visibility',
                    'copy' => 'Highlight missing items, aged queues, rejection patterns, and timing problems before they stall client work.',
                ],
                [
                    'mark' => '04',
                    'title' => 'Account intelligence',
                    'copy' => 'Summarize active services, recent files, communications, and blockers so staff can act faster without losing control.',
                ],
            ],
            'guardrails' => [
                'Assistive workflow layer',
                'Human-reviewed output',
                'No implied partnership',
            ],
            'note' => 'Powered by Claude describes technology used in the workflow. It does not imply a formal endorsement, partnership, or delegated filing authority.',
        ];
    }

    public function proofHighlights(): array
    {
        return [
            [
                'title' => 'Clients are routed into the right lane early',
                'copy' => 'The workflow is designed to reduce confusion between tax filing, bookkeeping, entity work, compliance questions, and notice-response matters.',
                'tone' => 'info',
            ],
            [
                'title' => 'Documents do not disappear into random channels',
                'copy' => 'Portal uploads, manual imports, missing-item tracking, and review queues keep records attached to the right client and service context.',
                'tone' => 'success',
            ],
            [
                'title' => 'Review stays visible before delivery',
                'copy' => 'Bookkeeping closes, filing-ready work, and higher-stakes cases all keep human review and clearer next-step visibility in the process.',
                'tone' => 'warning',
            ],
        ];
    }

    public function softwareDisclaimer(): string
    {
        return 'Technology references describe environments our team can work within. They do not imply formal partnerships, endorsements, or exclusive integrations.';
    }

    private function filterByFocus(array $items, ?string $focus): array
    {
        if (! $focus) {
            return $items;
        }

        $filtered = array_values(array_filter($items, function (array $item) use ($focus): bool {
            if (! isset($item['tags']) || ! is_array($item['tags'])) {
                return true;
            }

            return in_array($focus, $item['tags'], true);
        }));

        return $filtered !== [] ? $filtered : $items;
    }

    private function filterNestedItemsByFocus(array $categories, ?string $focus): array
    {
        if (! $focus) {
            return $categories;
        }

        $filtered = collect($categories)
            ->map(function (array $category) use ($focus): ?array {
                $items = array_values(array_filter($category['items'], function (array $item) use ($focus): bool {
                    if (! isset($item['tags']) || ! is_array($item['tags'])) {
                        return true;
                    }

                    return in_array($focus, $item['tags'], true);
                }));

                if ($items === []) {
                    return null;
                }

                $category['items'] = $items;

                return $category;
            })
            ->filter()
            ->values()
            ->all();

        return $filtered !== [] ? $filtered : $categories;
    }
}
