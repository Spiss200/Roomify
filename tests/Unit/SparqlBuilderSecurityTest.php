<?php

namespace Tests\Unit;

use App\Services\SparqlBuilder;
use Tests\TestCase;

class SparqlBuilderSecurityTest extends TestCase
{
    public function test_escape_literal_menghapus_karakter_kontrol_dan_mengescape_kutip_serta_backslash(): void
    {
        $malicious = "hotel\"') } UNION { ?s ?p ?o }\n\r\t\x00\\test";
        $escaped = SparqlBuilder::escapeLiteral($malicious);

        $this->assertStringNotContainsString("\n", $escaped);
        $this->assertStringNotContainsString("\r", $escaped);
        $this->assertStringNotContainsString("\t", $escaped);
        $this->assertStringNotContainsString("\x00", $escaped);
        $this->assertStringContainsString('\\"', $escaped);
        $this->assertStringContainsString("\\'", $escaped);
        $this->assertStringContainsString('\\\\', $escaped);
    }

    public function test_facility_menolak_karakter_injeksi_sparql(): void
    {
        $b = new SparqlBuilder();
        $b->facility("fac-wifi . } UNION { ?h ?p ?o");
        $sparql = $b->build(10);

        $this->assertStringNotContainsString(' UNION {', $sparql);
        $this->assertStringContainsString('roomify:fac-wifiUNIONhpo .', $sparql);
    }
}
