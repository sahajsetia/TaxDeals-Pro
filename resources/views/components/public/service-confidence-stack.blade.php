@props([
    'serviceLine' => null,
    'trustTitle' => 'Software coverage, industries served, and filing discipline',
    'trustCopy' => 'Restore the trust layer buyers expect around software familiarity, compliance posture, and review discipline without reverting to clutter.',
    'processTitle' => 'How the engagement stays controlled',
    'processCopy' => 'Clients get clearer routing, document collection, review checkpoints, and next-step visibility throughout the engagement.',
    'testimonialTitle' => 'Client proof',
    'testimonialCopy' => 'Representative confidence from the kinds of engagements this service line supports.',
    'showAi' => false,
    'testimonialLimit' => 3,
])

<x-public.trust-showcase
    compact
    :show-ai="$showAi"
    :service-line="$serviceLine"
    :title="$trustTitle"
    :copy="$trustCopy"
/>

<x-public.testimonials-section
    :title="$testimonialTitle"
    :copy="$testimonialCopy"
    :service-line="$serviceLine"
    :limit="$testimonialLimit"
/>

<x-public.process-section
    compact
    :dark="true"
    :title="$processTitle"
    :copy="$processCopy"
/>
