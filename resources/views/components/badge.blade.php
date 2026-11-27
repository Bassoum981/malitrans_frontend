{{-- Badge d'une énumération de l'API. <x-badge :enum="\App\Support\Statuts::TRAJET" :value="$statut" /> (le slot remplace le libellé) --}}
@props(['enum', 'value' => null])
<span {{ $attributes->class(\App\Support\Statuts::badge($enum, $value)) }}>{{ $slot->isEmpty() ? \App\Support\Statuts::libelle($enum, $value) : $slot }}</span>
