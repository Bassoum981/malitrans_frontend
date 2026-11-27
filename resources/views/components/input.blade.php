{{--
    Champ de saisie avec libellé relié, aide et erreur de validation sous le champ.
    <x-input name="nom" label="Nom" required />
    <x-input name="nom" label="Nom" x-model="editData.nom" />   (lié à Alpine : pas de valeur old(), pas d'erreur affichée)
    Props : name, label, type, value, hint, id, mono, inputClass, showError (false : erreur affichée ailleurs). Les autres attributs vont sur l'<input> ; `class` va sur le conteneur.
--}}
@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'id' => null, 'mono' => false, 'inputClass' => '', 'showError' => true])
@php
    $lie = $attributes->has('x-model') || $attributes->has('x-model.number');
    $id ??= 'champ-' . \Illuminate\Support\Str::slug($name) . ($lie ? '-edition' : '');
    $cle = str_replace(['[', ']'], ['.', ''], $name);
    $erreur = $showError && ! $lie && $errors->has($cle) ? $errors->first($cle) : null;
    $valeur = $type === 'password' || $lie ? null : old($cle, $value);
@endphp
<div {{ $attributes->only('class') }}>
    @if($label)
        <label for="{{ $id }}" class="block text-xs font-medium text-zinc-600 dark:text-zinc-400 mb-1.5">
            {{ $label }}@if($attributes->get('required'))<span class="text-zinc-400 dark:text-zinc-500" aria-hidden="true"> *</span>@endif
        </label>
    @endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           @if(! is_null($valeur)) value="{{ $valeur }}" @endif
           @if($erreur) aria-invalid="true" aria-describedby="{{ $id }}-erreur" @elseif($hint) aria-describedby="{{ $id }}-aide" @endif
           {{ $attributes->except('class')->class([
               'w-full bg-zinc-50 dark:bg-zinc-950 border rounded-xl px-3.5 py-2.5 text-zinc-900 dark:text-zinc-100 text-sm placeholder:text-zinc-400 dark:placeholder:text-zinc-600 focus:outline-none focus:ring-2 transition',
               'border-red-400 dark:border-red-500/60 focus:border-red-500 focus:ring-red-500/15' => $erreur,
               'border-zinc-200 dark:border-zinc-800 focus:border-zinc-500 focus:ring-zinc-500/15' => ! $erreur,
               'font-mono' => $mono,
               $inputClass,
           ]) }}>
    @if($erreur)
        <p id="{{ $id }}-erreur" class="mt-1 text-[11px] text-red-600 dark:text-red-400">{{ $erreur }}</p>
    @elseif($hint)
        <p id="{{ $id }}-aide" class="mt-1 text-[11px] text-zinc-400 dark:text-zinc-500">{{ $hint }}</p>
    @endif
</div>
