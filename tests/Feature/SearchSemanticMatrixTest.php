<?php

namespace Tests\Feature;

use App\Services\FusekiClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SearchSemanticMatrixTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        FusekiClient::resetRuntimeStatus();
        Cache::flush();
    }

    public function test_jl_merdeka_cocok_dengan_alamat_jalan_merdeka(): void
    {
        $res = $this->get('/search?q=jl.+merdeka');
        $res->assertStatus(200);
        // Harus menemukan hotel di sekitar Jalan/Jl. Merdeka (tidak kosong)
        $res->assertDontSee('Hotel Tidak Ditemukan');
    }

    public function test_jln_maimun_normalisasi_singkatan_bekerja(): void
    {
        $res = $this->get('/search?q=jln+maimun');
        $res->assertStatus(200);
        $res->assertSee('Terdeteksi: Landmark Istana Maimun');
    }

    public function test_maimun_chip_landmark_dan_hasil_terurut_jarak(): void
    {
        $res = $this->get('/search?q=maimun');
        $res->assertStatus(200);
        $res->assertSee('Terdeteksi: Landmark Istana Maimun');
        $res->assertSee('Menampilkan hotel terdekat dari');
        $res->assertSee('Istana Maimun');
    }

    public function test_dekat_usu_kolam_mendeteksi_landmark_usu_dan_fasilitas_kolam(): void
    {
        $res = $this->get('/search?q=dekat+usu+kolam');
        $res->assertStatus(200);
        $res->assertSee('Terdeteksi: Landmark USU');
        $res->assertSee('Fasilitas:');
        $res->assertDontSee('Hotel Tidak Ditemukan');
    }

    public function test_sakuraa_saran_koreksi_dan_hasil_grand_sakura_hotel(): void
    {
        $this->getJson('/suggest?q=sakuraa')
            ->assertStatus(200)
            ->assertJsonFragment(['label' => 'Grand Sakura Hotel', 'corrected' => true]);

        $res = $this->get('/search?q=sakuraa');
        $res->assertStatus(200);
        $res->assertSee('Grand Sakura Hotel');
    }

    public function test_grand_sakura_hotl_koreksi_ejaan_bekerja(): void
    {
        $res = $this->get('/search?q=grand+sakura+hotl');
        $res->assertStatus(200);
        $res->assertSee('Grand Sakura Hotel');
        $res->assertSee('Menampilkan hasil untuk');
    }

    public function test_wifi_dan_internet_setara_fasilitas_wifi(): void
    {
        $resWifi = $this->get('/search?q=wi-fi');
        $resInternet = $this->get('/search?q=internet');

        $resWifi->assertStatus(200)->assertSee('Fasilitas: WiFi');
        $resInternet->assertStatus(200)->assertSee('Fasilitas: WiFi');
    }

    public function test_xyzabc_menampilkan_empty_state_dan_saran_tanpa_galat(): void
    {
        $res = $this->get('/search?q=xyzabc');
        $res->assertStatus(200);
        $res->assertSee('Hotel Tidak Ditemukan');
        $res->assertSee('Saran pencarian populer');
    }

    public function test_kueri_kosong_dan_satu_huruf_tidak_memicu_kerja_berat(): void
    {
        $this->getJson('/suggest?q=')->assertStatus(200)->assertExactJson([]);
        $this->getJson('/suggest?q=a')->assertStatus(200)->assertExactJson([]);
        $this->get('/search?q=')->assertStatus(200);
        $this->get('/search?q=a')->assertStatus(200);
    }

    public function test_fuseki_dimatikan_memakai_fallback_dan_banner_bukan_500(): void
    {
        Http::fake([
            '*' => Http::response('Service Unavailable', 503),
        ]);
        FusekiClient::resetRuntimeStatus();
        Cache::flush();

        $res = $this->get('/search?q=Grand+Sakura');
        $res->assertStatus(200);
        $res->assertSee('hasil dari data cadangan');
        $res->assertSee('Grand Sakura Hotel');
    }

    public function test_filter_manual_dan_penghapusan_chip_mengembalikan_pencarian_teks(): void
    {
        // Filter manual tetap berfungsi
        $this->get('/search?landmark=Istana+Maimun&star=4&price_max=1000000')
            ->assertStatus(200)
            ->assertSee('Istana Maimun');

        // Penghapusan chip (raw=1) menonaktifkan deteksi entitas landmark
        $resRaw = $this->get('/search?q=maimun&raw=1');
        $resRaw->assertStatus(200);
        $resRaw->assertDontSee('Terdeteksi: Landmark Istana Maimun');
    }

    public function test_mode_penjelasan_explain_1_menampilkan_rincian_skor(): void
    {
        $res = $this->get('/search?q=Grand+Sakura&explain=1');
        $res->assertStatus(200);
        $res->assertSee('Mode Penjelasan Peringkat (?explain=1)');
    }
}
