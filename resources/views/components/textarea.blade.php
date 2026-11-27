{{-- Zone de texte avec libellé relié et erreur sous le champ. Props : name, label, value, hint, id, rows. --}}
@props(['name', 'label' => null, 'value' => null, 'hint' => null, 'id' => null, 'rows' => 3, 'inputClass' => ''])
@php
    $lie = $attributes->has('x-model');
    $id ??= 'champ-' . \Illuminate\Support\Str::slug($name) . ($lie ? '-edition' : '');
    $erreur = ! $lie && $errors->has($name) ? $errors->first($name) : null;
@endphp
<div {{ $attributes->only('class') }}>
    @if($label)
        <label for="{{ $id }}" class="block text-xs font-medium text-zinc-600 dark:text-zinc-400 mb-1.5">{{ $label }}</label>
    @endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
              @if($erreur) aria-invalid="true" @endif
              {{ $attributes->except('class')->class([
                  'w-full bg-zinc-50 dark:bg-zinc-950 border rounded-xl px-3.5 py-2.5 text-zinc-900 dark:text-zinc-100 text-sm placeholder:text-zinc-400 dark:placeholder:text-zinc-600 focus:outline-none focus:ring-2 transition',
                  'border-red-400 dark:border-red-500/60 focus:ring-red-500/15' => $erreur,
                  'border-zinc-200 dark:border-zinc-800 focus:border-zinc-500 focus:ring-zinc-500/15' => ! $erreur,
                  $inputClass,
              ]) }}>{{ $lie ? '' : old($name, $value) }}</textarea>
    @if($erreur)
        <p class="mt-1 text-[11px] text-red-600 dark:text-red-400">{{ $erreur }}</p>
    @elseif($hint)
        <p class="mt-1 text-[11px] text-zinc-400 dark:text-zinc-500">{{ $hint }}</p>
    @endif
</div>
