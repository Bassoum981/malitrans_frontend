{{--
    Indicateur d'étapes d'un formulaire. Parent : x-data="formulaireEtapes(n)". <x-stepper :etapes="['Identité', 'Permis']" />
--}}
@props(['etapes'])
<ol class="mb-8 flex items-center gap-4 border-b border-zinc-200 dark:border-zinc-800 pb-4">
    @foreach($etapes as $i => $libelle)
        @if($i > 0)<li class="w-8 h-px bg-zinc-200 dark:bg-zinc-800" aria-hidden="true"></li>@endif
        <li class="flex items-center gap-2.5" :aria-current="etape === {{ $i + 1 }} ? 'step' : null">
            <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-mono font-semibold transition"
                  :class="etape === {{ $i + 1 }} ? 'bg-zinc-900 dark:bg-zinc-100 text-zinc-50 dark:text-zinc-950' : (etape > {{ $i + 1 }} ? 'bg-emerald-100 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-400' : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400')">
                <span x-show="etape <= {{ $i + 1 }}">{{ $i + 1 }}</span>
                <svg x-show="etape > {{ $i + 1 }}" x-cloak class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
            </span>
            <span class="text-sm font-medium transition" :class="etape === {{ $i + 1 }} ? 'text-zinc-900 dark:text-zinc-100' : 'text-zinc-500 dark:text-zinc-400'">{{ $libelle }}</span>
        </li>
    @endforeach
</ol>
