<?php

namespace Tests\Unit;

use App\Services\NombreEnLettres;
use PHPUnit\Framework\TestCase;

class NombreEnLettresTest extends TestCase
{
    public function test_conversion_montants_courants(): void
    {
        $this->assertEquals('Zéro franc CFA', NombreEnLettres::convertir(0));
        $this->assertEquals('Un franc CFA', NombreEnLettres::convertir(1));
        $this->assertEquals('Vingt-cinq mille francs CFA', NombreEnLettres::convertir(25000));
        $this->assertEquals('Soixante-quinze mille francs CFA', NombreEnLettres::convertir(75000));
        $this->assertEquals('Quatre-vingts francs CFA', NombreEnLettres::convertir(80));
        $this->assertEquals('Quatre-vingt-cinq mille francs CFA', NombreEnLettres::convertir(85000));
        $this->assertEquals('Cent mille francs CFA', NombreEnLettres::convertir(100000));
        $this->assertEquals('Deux cent cinquante mille francs CFA', NombreEnLettres::convertir(250000));
        $this->assertEquals('Un million de francs CFA', NombreEnLettres::convertir(1000000));
        $this->assertEquals('Deux millions de francs CFA', NombreEnLettres::convertir(2000000));
        $this->assertEquals('Un million cinq cent mille francs CFA', NombreEnLettres::convertir(1500000));
    }
}
