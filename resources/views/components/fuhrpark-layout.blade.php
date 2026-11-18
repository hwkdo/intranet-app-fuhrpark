@props([
    'heading' => '',
    'subheading' => '',
    'icon' => 'truck',
    'navItems' => [],
])

@php
    $defaultNavItems = [
        ['label' => 'Kalender', 'href' => route('apps.fuhrpark.index'), 'icon' => 'calendar', 'description' => 'Fahrzeuge buchen', 'buttonText' => 'Kalender öffnen'],
        ['label' => 'Meine Buchungen', 'href' => route('apps.fuhrpark.meine'), 'icon' => 'clipboard-document-list', 'description' => 'Eigene Buchungen verwalten', 'buttonText' => 'Buchungen anzeigen'],
        ['label' => 'KI-Chat', 'href' => route('apps.fuhrpark.chat'), 'icon' => 'chat-bubble-left-right', 'description' => 'Fahrzeugbuchungen mit KI und MCP-Server', 'buttonText' => 'Chat öffnen', 'requiresAiUsage' => true],
        ['label' => 'Mein Team', 'href' => route('apps.fuhrpark.team'), 'icon' => 'user-group', 'description' => 'Buchungen der Mitarbeitenden', 'buttonText' => 'Team anzeigen', 'permission' => 'fuhrpark.view-team'],
        ['label' => 'Zentrale', 'href' => route('apps.fuhrpark.zentrale'), 'icon' => 'building-office', 'description' => 'Ausgabe und Rückgabe', 'buttonText' => 'Zentrale öffnen', 'permission' => 'operate-app-fuhrpark-zentrale'],
        ['label' => 'Führerscheine', 'href' => route('apps.fuhrpark.fuehrerscheine'), 'icon' => 'identification', 'description' => 'Führerscheinkontrollen verwalten', 'buttonText' => 'Führerscheine öffnen', 'permission' => 'manage-app-fuhrpark-driver-licenses'],
        ['label' => 'Benachrichtigungen', 'href' => route('apps.fuhrpark.settings.notifications'), 'icon' => 'bell', 'description' => 'Benachrichtigungen dieser App konfigurieren', 'buttonText' => 'Benachrichtigungen öffnen'],
        ['label' => 'App-Info', 'href' => route('apps.fuhrpark.info'), 'icon' => 'information-circle', 'description' => 'Version und Release-Historie', 'buttonText' => 'App-Info anzeigen'],
        ['label' => 'Admin', 'href' => route('apps.fuhrpark.admin.index'), 'icon' => 'shield-check', 'description' => 'Stammdaten und Statistik', 'buttonText' => 'Admin öffnen', 'permission' => 'manage-app-fuhrpark'],
    ];

    $navItems = ! empty($navItems) ? $navItems : $defaultNavItems;
    $customBgUrl = \Hwkdo\IntranetAppBase\Models\AppBackground::getCustomBackgroundUrl('fuhrpark');
    $canUseAi = \Hwkdo\IntranetAppBase\Support\AiUsage::allowed();
    $currentPath = '/'.ltrim(request()->path(), '/');

    $isCurrent = function (string $href) use ($currentPath): bool {
        $path = '/'.ltrim((string) parse_url($href, PHP_URL_PATH), '/');

        if ($path === '/apps/fuhrpark') {
            return $currentPath === '/apps/fuhrpark';
        }

        return $currentPath === $path || str_starts_with($currentPath, $path.'/');
    };
@endphp

@if($customBgUrl)
    @push('app-styles')
    <style data-app-bg data-ts="{{ uniqid() }}">
        :root { --app-bg-image: url('{{ $customBgUrl }}'); }
    </style>
    @endpush
@endif

<div class="space-y-4">
    <section class="hwk-hero relative overflow-hidden rounded-2xl text-white shadow-xl shadow-[#073070]/25 ring-1 ring-white/10 motion-safe:animate-rise-in">
        <div aria-hidden="true" class="pointer-events-none absolute -top-28 -right-20 size-96 rounded-full bg-[#a0c7f2]/40 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-36 -left-20 size-80 rounded-full bg-[#d0e3f9]/30 blur-3xl"></div>
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 opacity-10 [background-image:linear-gradient(to_right,white_1px,transparent_1px),linear-gradient(to_bottom,white_1px,transparent_1px)] [background-size:2rem_2rem] [mask-image:radial-gradient(ellipse_at_top_right,black,transparent_70%)]"
        ></div>

        <div class="relative flex flex-wrap items-center gap-x-8 gap-y-5 p-5 sm:px-7 sm:py-6">
            <div class="flex min-w-0 flex-1 basis-80 items-center gap-4">
                <span class="hidden size-14 shrink-0 place-items-center rounded-2xl bg-white/10 ring-1 ring-white/20 backdrop-blur-sm sm:grid">
                    <flux:icon :icon="$icon" class="size-7" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-semibold tracking-[0.2em] text-[#d0e3f9] uppercase">Fuhrpark</p>
                    <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">{{ $heading }}</h1>
                    @if (filled($subheading))
                        <p class="mt-1 max-w-2xl text-sm text-[#d0e3f9]/90">{{ $subheading }}</p>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="flex items-start gap-6 max-lg:flex-col">
        <nav
            aria-label="Fuhrpark"
            class="glass-card w-full shrink-0 p-2 lg:sticky lg:top-4 lg:w-64"
            style="--glass-opacity: 0.92"
        >
            <ul class="space-y-0.5">
                @foreach ($navItems as $navItem)
                    @if (($navItem['type'] ?? '') === 'separator')
                        @continue
                    @endif
                    @if (isset($navItem['permission']) && ! auth()->user()?->can($navItem['permission']))
                        @continue
                    @endif
                    @php
                        $current = isset($navItem['href']) && $isCurrent($navItem['href']);
                    @endphp
                    <li>
                        @if (! empty($navItem['requiresAiUsage']) && ! $canUseAi)
                            <x-intranet-app-base::ai-usage-locked-nav-item :label="$navItem['label']" />
                        @else
                            <a
                                href="{{ $navItem['href'] }}"
                                wire:navigate
                                @class([
                                    'flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#073070]',
                                    'bg-[#073070] text-white shadow-md shadow-[#073070]/25' => $current,
                                    'text-[#073070] hover:bg-[#d0e3f9]/80 dark:text-white dark:hover:bg-white/10' => ! $current,
                                ])
                                @if ($current) aria-current="page" @endif
                            >
                                <flux:icon :icon="$navItem['icon'] ?? 'document-text'" variant="micro" class="size-4 shrink-0" />
                                <span class="truncate">{{ $navItem['label'] }}</span>
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="min-w-0 flex-1 space-y-4">
            {{ $slot }}
        </div>
    </div>
</div>

@push('nav-items')
    @json($navItems)
@endpush
