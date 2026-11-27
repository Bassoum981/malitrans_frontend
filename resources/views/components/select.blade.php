{{--
    Liste déroulante avec libellé relié et erreur sous le champ.
    <x-select name="etat" label="État" :options="['A' => 'Libellé']" :selected="$valeur" placeholder="Choisir…" />
    Ou options personnalisées dans le slot (le placeholder reste géré par le composant).
--}}
@props(['name', 'label' => null, 'options' => [], 'selected' => null, 'placeholder' => null, 'hint' => null, 'id' => null, 'inputClass' => ''])
@php
    $lie = $attributes->has('x-model') || $attributes->has('x-model.number');
    $id ??= 'champ-' . \Illuminate\Support\Str::slug($name) . ($lie ? '-edition' : '');
    $erreur = ! $lie && $errors->has($name) ? $errors->first($name) : null;
    $courant = $lie ? null : (string) old($name, $selected);
@endphp
<div {{ $attributes->only('class') }}>
    @if($label)
        <label for="{{ $id }}" class="block text-xs font-medium text-zinc-600 dark:text-zinc-400 mb-1.5">
            {{ $label }}@if($attributes->get('required'))<span class="text-zinc-400 dark:text-zinc-500" aria-hidden="true"> *</span>@endif
        </label>
    @endif
    <select id="{{ $id }}" name="{{ $name }}"
            @if($erreur) aria-invalid="true" aria-describedby="{{ $id }}-erreur" @endif
            {{ $attributes->except('class')->class([
                'w-full bg-zinc-50 dark:bg-zinc-950 border rounded-xl px-3.5 py-2.5 text-zinc-900 dark:text-zinc-100 text-sm focus:outline-none focus:ring-2 transition',
                'border-red-400 dark:border-red-500/60 focus:ring-red-500/15' => $erreur,
                'border-zinc-200 dark:border-zinc-800 focus:border-zinc-500 focus:ring-zinc-500/15' => ! $erreur,
                $inputClass,
            ]) }}>
        @if($placeholder)<option value="">{{ $placeholder }}</option>@endif
        @foreach($options as $valeur => $libelle)
            <option value="{{ $valeur }}" @selected($courant === (string) $valeur)>{{ $libelle }}</option>
        @endforeach
        {{ $slot }}
    </select>
    @if($erreur)
        <p id="{{ $id }}-erreur" class="mt-1 text-[11px] text-red-600 dark:text-red-400">{{ $erreur }}</p>
    @elseif($hint)
        <p class="mt-1 text-[11px] text-zinc-400 dark:text-zinc-500">{{ $hint }}</p>
    @endif
</div>
