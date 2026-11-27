{{--
    Case à cocher envoyant toujours une valeur (0 via un champ caché, 1 si cochée).
    <x-checkbox name="actif" label="Offre active" :checked="true" />  ou  x-model="editData.actif"
--}}
@props(['name', 'label', 'checked' => false, 'id' => null])
@php
    $lie = $attributes->has('x-model');
    $id ??= 'champ-' . \Illuminate\Support\Str::slug($name) . ($lie ? '-edition' : '');
@endphp
<label for="{{ $id }}" {{ $attributes->only('class')->class('flex items-center gap-2.5 text-sm text-zinc-700 dark:text-zinc-300 cursor-pointer select-none') }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="1" @if(! $lie) @checked(old($name, $checked)) @endif
           {{ $attributes->except('class')->class('w-4 h-4 rounded border-zinc-300 dark:border-zinc-700 accent-zinc-900 dark:accent-zinc-100') }}>
    {{ $label }}
</label>
