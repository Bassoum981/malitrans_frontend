@extends('admin.layouts.app')

@section('title', 'Service indisponible')

@section('content')
    <x-card class="max-w-lg mx-auto mt-16 text-center p-8!">
        <div class="w-12 h-12 mx-auto mb-4 rounded-xl bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 flex items-center justify-center">
            <svg class="w-6 h-6 text-zinc-600 dark:text-zinc-300" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636a9 9 0 010 12.728M5.636 18.364a9 9 0 010-12.728M12 9v4m0 4h.01"></path></svg>
        </div>
        <h1 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Service indisponible</h1>
        <p class="text-zinc-500 dark:text-zinc-400 text-sm mt-2">{{ $message }}</p>
        <div class="flex justify-center gap-3 mt-6">
            <x-button variant="secondary" :href="route('admin.dashboard')">Tableau de bord</x-button>
            <x-button :href="url()->current()">Réessayer</x-button>
        </div>
    </x-card>
@endsection
