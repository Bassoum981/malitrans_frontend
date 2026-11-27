{{--
    Badge de statut d'un compte (ACTIF / INACTIF / SUSPENDU) et action Suspendre / Réactiver.
    Paramètres : $compte (avec 'id', 'statut' et si possible 'prenom'/'nom'), $actions (défaut : true).
--}}
@php
    $statut = $compte['statut'] ?? 'ACTIF';
    $nom = trim(($compte['prenom'] ?? '') . ' ' . ($compte['nom'] ?? '')) ?: 'ce compte';
@endphp
<div class="flex items-center gap-2">
    <x-badge :enum="\App\Support\Statuts::UTILISATEUR" :value="$statut" />
    @if($actions ?? true)
        @if($statut === 'SUSPENDU')
            <form action="{{ route('admin.utilisateurs.reactiver', $compte['id']) }}" method="POST">
                @csrf
                <x-action type="submit" class="text-[11px] hover:underline">Réactiver</x-action>
            </form>
        @else
            <form action="{{ route('admin.utilisateurs.suspendre', $compte['id']) }}" method="POST"
                  data-confirm="La connexion de {{ $nom }} et ses sessions en cours seront refusées immédiatement. Vous pourrez réactiver le compte à tout moment."
                  data-confirm-title="Suspendre le compte" data-confirm-label="Suspendre">
                @csrf
                <x-action type="submit" class="text-[11px] text-zinc-500! hover:text-red-600! dark:hover:text-red-400! hover:underline">Suspendre</x-action>
            </form>
        @endif
    @endif
</div>
