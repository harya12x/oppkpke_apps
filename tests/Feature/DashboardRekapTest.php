<?php

namespace Tests\Feature;

use App\Models\Kegiatan;
use App\Models\LaporanOppkpke;
use App\Models\Program;
use App\Models\SubKegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Tabel "Rekap Anggaran per Perangkat Daerah" di Dashboard harus memuat SEMUA
 * perangkat daerah. Dulu hanya 10 teratas (urut realisasi), sehingga PD dengan
 * realisasi kecil dikira "datanya tidak masuk" (kasus Dinas Sosial, Des 2026).
 * Butuh MySQL (lihat ExampleTest).
 */
class DashboardRekapTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_menampilkan_semua_perangkat_daerah_beserta_status(): void
    {
        $strategi = DB::table('strategi_oppkpke')->insertGetId([
            'kode' => 'S1', 'nama' => 'Pengurangan Beban Pengeluaran', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // 12 PD berlaporan: realisasi menurun, PD ke-12 belum ada realisasi.
        $pd = [];
        for ($i = 1; $i <= 12; $i++) {
            $pd[$i] = DB::table('perangkat_daerah')->insertGetId([
                'kode' => "PD-$i", 'nama' => sprintf('Dinas Uji %02d', $i), 'jenis' => 'Dinas', 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $prog = Program::create(['strategi_id' => $strategi, 'perangkat_daerah_id' => $pd[$i], 'kode_program' => "P$i", 'nama_program' => "Program $i", 'is_active' => true]);
            $keg  = Kegiatan::create(['program_id' => $prog->id, 'nama_kegiatan' => "Kegiatan $i", 'is_active' => true]);
            $sub1 = SubKegiatan::create(['kegiatan_id' => $keg->id, 'nama_sub_kegiatan' => "Sub $i A", 'is_active' => true]);
            SubKegiatan::create(['kegiatan_id' => $keg->id, 'nama_sub_kegiatan' => "Sub $i B", 'is_active' => true]);
            $real = $i === 12 ? 0 : (13 - $i) * 1000;
            LaporanOppkpke::create([
                'sub_kegiatan_id' => $sub1->id, 'tahun' => 2026, 'semester' => 2,
                'alokasi_anggaran' => 100000, 'realisasi_sem1' => $real, 'realisasi_total' => $real,
            ]);
        }
        // PD tanpa laporan sama sekali.
        $pdKosong = DB::table('perangkat_daerah')->insertGetId([
            'kode' => 'PD-X', 'nama' => 'Badan Tanpa Data', 'jenis' => 'Badan', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $master = User::factory()->create(['role' => 'master', 'is_active' => true]);
        $res = $this->actingAs($master)->get(route('oppkpke.dashboard', ['tahun' => 2026]));

        $res->assertOk();
        $html = $res->getContent();

        // Semua PD tampil — termasuk yang di luar 10 besar dan yang belum punya data.
        $this->assertSame(13, substr_count($html, 'rekap-row"'));
        $res->assertSee('Dinas Uji 11');
        $res->assertSee('Dinas Uji 12');
        $res->assertSee('Badan Tanpa Data');

        // Status yang menjawab "kenapa PD ini tidak ada / kosong".
        $res->assertSee('Belum ada realisasi');
        $res->assertSee('Belum ada data');
        $res->assertSee('1 <span class="text-gray-400">dari</span> 2', false);   // sub terisi realisasi / sub aktif
        $res->assertSee('WITA');

        // Nama bisa diklik ke Matriks yang sudah tersaring.
        // (escape default: "&" di URL tertulis "&amp;" di HTML)
        $res->assertSee(route('oppkpke.matrix', ['tahun' => 2026, 'perangkat_daerah_id' => $pd[12]]));
        $res->assertSee(route('oppkpke.matrix', ['tahun' => 2026, 'perangkat_daerah_id' => $pdKosong]));

        // Kontrol cari & urut, tanpa pembatas 10 baris.
        $res->assertSee('id="rekapCari"', false);
        $res->assertSee('id="rekapUrut"', false);
        $res->assertDontSee('id="rekapLimit"', false);

        // Urutan awal tetap realisasi tertinggi.
        $this->assertLessThan(strpos($html, 'Dinas Uji 11'), strpos($html, 'Dinas Uji 01'));
    }
}
