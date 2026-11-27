{{-- Filtre de période (du / au) d'un rapport. Paramètres : $route, $du, $au, $inclureResolues (optionnel : case « Inclure les résolues »). --}}
@php
    $raccourcis = [
        '7 jours' => [now()->subDays(6)->toDateString(), now()->toDateString()],
        '30 jours' => [now()->subDays(29)->toDateString(), now()->toDateString()],
        'Ce mois' => [now()->startOfMonth()->toDateString(), now()->toDateString()],
    ];
@endphp
<form method="GET" action="{{ route($route) }}" class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl p-4 shadow-sm mb-6 flex flex-col lg:flex-row lg:items-end gap-4">
    <x-input name="du" type="date" label="Du" :value="$du" :max="now()->toDateString()" class="lg:w-44" />
    <x-input name="au" type="date" label="Au" :value="$au" class="lg:w-44" />
    @isset($inclureResolues)
        <x-checkbox name="inclureResolues" label="Inclure les résolues" :checked="$inclureResolues" class="lg:pb-2.5" />
    @endisset
    <x-button>Afficher</x-button>
    <div class="flex items-center gap-1 lg:ml-auto" role="group" aria-label="Périodes rapides">
        @foreach($raccourcis as $libelle => [$rDu, $rAu])
            <a href="{{ request()->fullUrlWithQuery(['du' => $rDu, 'au' => $rAu]) }}" @if($du === $rDu && $au === $rAu) aria-current="true" @endif
               class="px-3 py-2 rounded-lg text-xs font-medium transition {{ $du === $rDu && $au === $rAu ? 'bg-zinc-900 dark:bg-zinc-100 text-zinc-50 dark:text-zinc-950' : 'text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800' }}">{{ $libelle }}</a>
        @endforeach
    </div>
</form>
