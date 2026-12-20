@props(['name'])
<svg {{ $attributes }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.55"
    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('search')
            <circle cx="10" cy="10" r="6.5" />
            <path d="m15 15 5.5 5.5" />
        @break

        @case('trash')
            <path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7" />
        @break

        @case('dashboard')
            <rect x="3" y="3" width="7" height="7" rx="1.5" />
            <rect x="14" y="3" width="7" height="7" rx="1.5" />
            <rect x="3" y="14" width="7" height="7" rx="1.5" />
            <rect x="14" y="14" width="7" height="7" rx="1.5" />
        @break

        @case('bank')
            <path d="m3 10 9-6 9 6M5 9v11m14-11v11M3 20h18m-12 0v-6h6v6" />
        @break

        @case('people')
            <circle cx="9" cy="8" r="3" />
            <path d="M3 20v-2a3 3 0 0 1 3-3h6a3 3 0 0 1 3 3v2m2-15a3 3 0 0 1 0 6m4 9v-2a3 3 0 0 0-3-3" />
        @break

        @case('box')
            <path d="M4 7h16v13H4zm-1-4h18v4H3zm6 8h6" />
        @break

        @case('report')
            <path d="M4 4v16h16M9 15v-4m5 4V7m5 8V5" />
        @break

        @case('book')
            <path d="M12 6c-3-2-6-2-9-1v14c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1zm0 0v14" />
        @break

        @case('wallet')
            <path d="M19 8V5H5a2 2 0 0 0 0 4h15v11H5a2 2 0 0 1-2-2V7m17 6h-5v3h5" />
        @break

        @case('truck')
            <path d="M3 5h12v12H3zm12 5h4l3 4v3h-7" />
            <circle cx="7" cy="18" r="2" />
            <circle cx="18" cy="18" r="2" />
        @break

        @case('leaf')
            <path d="M20 3c-2 0-3 2-7 2a7 7 0 1 0 7 7V3ZM4 20l10-10" />
        @break

        @case('tag')
            <path d="M3 4h8l10 10-7 7L3 10V4Z" />
            <circle cx="7.5" cy="8" r="1" />
        @break

        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M7 3v4m10-4v4M3 10h18" />
        @break

        @case('plus')
            <path d="M12 5v14M5 12h14" />
        @break

        @case('download')
            <path d="M12 3v12m-5-5 5 5 5-5M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4" />
        @break

        @case('arrow')
            <path d="M4 12h15m-6-6 6 6-6 6" />
        @break

        @case('previous')
            <path d="m14 6-6 6 6 6" />
        @break

        @case('next')
            <path d="m10 6 6 6-6 6" />
        @break

        @case('sidebar')
            <rect x="2.5" y="4" width="19" height="16" rx="3" />
            <path d="M9 4v16m7.5-11-3 3 3 3" />
        @break

        @case('manager')
            <circle cx="9" cy="8" r="3.5" />
            <path d="M2 20v-1a6 6 0 0 1 6-6h2a6 6 0 0 1 4 1.5m1 3 2.5 2.5 5-6" />
        @break

        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16" />
        @break

        @case('logout')
            <path d="M11 5H5v14h6m2-13 6 6-6 6m-4-6h10" />
        @break
    @endswitch
</svg>
