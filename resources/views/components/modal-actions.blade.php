{{-- Pied de modale : bouton Annuler (ferme la modale `show`) + actions du slot. --}}
@props(['show', 'annuler' => 'Annuler'])
<div {{ $attributes->class('flex justify-end gap-3 pt-4 mt-6 border-t border-zinc-200 dark:border-zinc-800') }}>
    <x-button type="button" variant="secondary" @click="{{ $show }} = false">{{ $annuler }}</x-button>
    {{ $slot }}
</div>
