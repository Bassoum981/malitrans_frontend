<?php

namespace Tests\Unit;

use App\Support\GenerateurIdentifiant;
use PHPUnit\Framework\TestCase;

class GenerateurIdentifiantTest extends TestCase
{
    public function test_premier_identifiant_d_une_serie_vide(): void
    {
        $this->assertSame('CHF-001', GenerateurIdentifiant::suivant([], 'CHF'));
    }

    public function test_prend_le_maximum_et_ignore_les_valeurs_hors_format(): void
    {
        $this->assertSame('CHF-008', GenerateurIdentifiant::suivant(['CHF-001', 'chf-007', 'X-99', null, 'CHF-ABC', ' CHF-003 '], 'CHF'));
    }

    public function test_depasse_le_nombre_de_chiffres(): void
    {
        $this->assertSame('L-1000', GenerateurIdentifiant::suivant(['L-999'], 'L'));
    }

    public function test_sans_separateur(): void
    {
        $this->assertSame('P03', GenerateurIdentifiant::suivant(['P01', 'P02'], 'P', 2, ''));
    }

    public function test_depuis_une_liste_d_objets(): void
    {
        $this->assertSame('CAISSE-003', GenerateurIdentifiant::suivantDepuis(
            [['caisseId' => 'CAISSE-002'], ['caisseId' => null], ['autre' => 1]], 'caisseId', 'CAISSE'
        ));
    }
}
