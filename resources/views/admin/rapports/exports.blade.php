@extends('admin.layouts.app')

@section('title', 'Exports CSV')

@section('content')
    <div class="max-w-3xl">
        <x-page-header :title="'Exports CSV'" :description="'Fichiers séparés par « ; », en UTF-8 : ils s’ouvrent directement dans Excel. Période de ' . $joursMax . ' jours maximum.'" />

        <div class="space-y-4" x-data="{
            du: @js(old('du', $du)),
            au: @js(old('au', $au)),
            get jours() { return this.du && this.au ? Math.round((new Date(this.au) - new Date(this.du)) / 86400000) + 1 : 0; },
            get valide() { return this.jours >= 1 && this.jours <= {{ $joursMax }}; }
        }">
            <x-card>
                <div class="grid grid-cols-2 gap-4">
                    <x-input name="du" type="date" label="Du" :max="now()->toDateString()" x-model="du" />
                    <x-input name="au" type="date" label="Au" x-model="au" x-bind:min="du" />
                </div>
                <p class="mt-3 text-xs" :class="valide ? 'text-zinc-500 dark:text-zinc-400' : 'text-red-600 dark:text-red-400'"
                   x-text="valide ? jours + ' jour(s) sélectionné(s)' : (jours < 1 ? 'La date de fin doit suivre la date de début.' : 'La période dépasse {{ $joursMax }} jours.')"></p>
            </x-card>

            @foreach($exports as $type => $libelle)
                <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl px-5 py-4 shadow-sm flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 shrink-0 rounded-xl bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 flex items-center justify-center text-[10px] font-mono font-semibold text-zinc-600 dark:text-zinc-300" aria-hidden="true">CSV</div>
                        <div class="min-w-0">
                            <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $libelle }}</div>
                            <div class="text-xs font-mono text-zinc-500 dark:text-zinc-400 truncate" x-text="'malitrans-{{ $type }}-' + du + '-' + au + '.csv'"></div>
                        </div>
                    </div>
                    <a :href="valide ? '{{ route('admin.rapports.exports.telecharger', $type) }}?du=' + du + '&au=' + au : null" download
                       :aria-disabled="!valide" :class="valide ? '' : 'opacity-50 pointer-events-none'"
                       class="inline-flex items-center gap-2 px-4 py-2 bg-zinc-900 dark:bg-zinc-100 hover:bg-zinc-800 dark:hover:bg-white text-zinc-50 dark:text-zinc-950 rounded-xl text-sm font-medium transition shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        Télécharger
                    </a>
                </div>
            @endforeach
        </div>
    </div>
@endsection
