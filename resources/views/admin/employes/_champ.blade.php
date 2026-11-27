{{--
    Champ spécifique d'un type d'employé (config App\Support\TypesEmployes).
    Paramètres : $nom, $champ, $edition (bool : lié à editData via Alpine), $valeur (création : valeur proposée).
--}}
@php
    $type = $champ['type'] ?? 'text';
    $commun = [
        'name' => $nom,
        'label' => $champ['label'],
        'hint' => $champ['hint'] ?? null,
        'required' => $champ['required'] ?? false,
    ];
@endphp
@if($type === 'select')
    @if($edition)
        <x-select :name="$nom" :label="$champ['label']" :options="$champ['options']" :required="$champ['required'] ?? false" x-model="editData.{{ $nom }}" />
    @else
        <x-select :name="$nom" :label="$champ['label']" :options="$champ['options']" :selected="$valeur ?? ($champ['defaut'] ?? null)" :required="$champ['required'] ?? false" />
    @endif
@else
    @if($edition)
        <x-input :name="$nom" :type="$type" :label="$champ['label']" :mono="$champ['mono'] ?? false"
                 :required="$champ['required'] ?? false" :step="$champ['step'] ?? null" :min="$champ['min'] ?? null" :placeholder="$champ['placeholder'] ?? null"
                 x-model="editData.{{ $nom }}" />
    @else
        <x-input :name="$nom" :type="$type" :label="$champ['label']" :value="$valeur" :hint="$champ['hint'] ?? null" :mono="$champ['mono'] ?? false"
                 :required="$champ['required'] ?? false" :step="$champ['step'] ?? null" :min="$champ['min'] ?? null" :placeholder="$champ['placeholder'] ?? null" />
    @endif
@endif
