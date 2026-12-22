{{-- resources/views/oppkpke/dashboard.blade.php --}}
@extends('layouts.oppkpke')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard OPPKPKE')
@section('page-subtitle', 'Laporan Optimalisasi Pelaksanaan Pengentasan Kemiskinan')

@section('content')
<div class="space-y-4 md:space-y-6">

    {{-- ── SUMMARY CARDS ──────────────────────────────────── --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-5">

        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl p-4 md:p-6 text-white shadow-lg">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-blue-100 text-xs md:text-sm">Total Alokasi</p>
                    <p class="text-xl md:text-3xl font-bold mt-1">
                        Rp {{ number_format(($stats['total_anggaran'] ?? 0) / 1000000000, 2, ',', '.') }} M
                    </p>
                </div>
                <div class="w-10 h-10 md:w-14 md:h-14 bg-white/20 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-wallet text-lg md:text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-4 md:p-6 text-white shadow-lg">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-green-100 text-xs md:text-sm">Total Realisasi</p>
                    <p class="text-xl md:text-3xl font-bold mt-1">
                        Rp {{ number_format(($stats['total_realisasi'] ?? 0) / 1000000000, 2, ',', '.') }} M
                    </p>
                </div>
                <div class="w-10 h-10 md:w-14 md:h-14 bg-white/20 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-chart-line text-lg md:text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl p-4 md:p-6 text-white shadow-lg">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-purple-100 text-xs md:text-sm">% Realisasi</p>
                    <p class="text-xl md:text-3xl font-bold mt-1">{{ $stats['persentase_realisasi'] ?? 0 }}%</p>
                    <div class="w-full bg-white/30 rounded-full h-1.5 mt-2">
                        <div class="bg-white h-1.5 rounded-full" style="width: {{ min($stats['persentase_realisasi'] ?? 0, 100) }}%"></div>
                    </div>
                </div>
                <div class="w-10 h-10 md:w-14 md:h-14 bg-white/20 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-percent text-lg md:text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl p-4 md:p-6 text-white shadow-lg">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-orange-100 text-xs md:text-sm">Sub Kegiatan</p>
                    <p class="text-xl md:text-3xl font-bold mt-1">{{ number_format($stats['total_sub_kegiatan'] ?? 0) }}</p>
                </div>
                <div class="w-10 h-10 md:w-14 md:h-14 bg-white/20 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-list-check text-lg md:text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- ── RINGKASAN OTOMATIS (Top Management & Tim IT) ─────────
         Narasi ringan dihitung server (tanpa AI/LLM) — cepat & akurat. --}}
    @if(auth()->user()->isMaster() || auth()->user()->isItTeam())
    <div class="bg-gradient-to-br from-indigo-600 to-violet-700 rounded-xl shadow-lg overflow-hidden">
        <div class="p-4 md:p-6 text-white">
            <div class="flex items-center justify-between gap-3 mb-4">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-9 h-9 bg-white/20 rounded-lg flex items-center justify-center flex-shrink-0"><i class="fas fa-wand-magic-sparkles"></i></div>
                    <div class="min-w-0">
                        <h4 class="font-semibold text-sm md:text-base">Ringkasan Otomatis</h4>
                        <p class="text-indigo-100 text-[11px] truncate">Rangkuman capaian anggaran tahun {{ $tahun }}</p>
                    </div>
                </div>
                <button onclick="rkLoad(true)" id="rk-btn"
                        class="bg-white/20 hover:bg-white/30 border border-white/30 text-xs md:text-sm font-medium px-3 py-2 rounded-lg transition flex items-center gap-1.5 flex-shrink-0">
                    <i class="fas fa-rotate"></i> <span class="hidden sm:inline">Segarkan</span>
                </button>
            </div>

            <div id="rk-body" class="bg-white/10 rounded-lg p-4 space-y-3">
                <p class="text-sm text-indigo-100"><i class="fas fa-spinner fa-spin mr-1"></i> Menyiapkan ringkasan...</p>
            </div>
        </div>
    </div>
    @endif

    {{-- ── CHARTS ──────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-6">
        <div class="bg-white rounded-xl shadow-sm border p-4 md:p-6">
            <h4 class="font-semibold text-gray-800 mb-3 text-sm md:text-base">
                <i class="fas fa-chart-bar mr-2 text-blue-500"></i>Alokasi vs Realisasi per Strategi
            </h4>
            <div class="h-56 md:h-72 relative"><div class="chart-skeleton skeleton absolute inset-0"></div>
                <canvas id="chartStrategiComparison"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border p-4 md:p-6">
            <h4 class="font-semibold text-gray-800 mb-3 text-sm md:text-base">
                <i class="fas fa-chart-pie mr-2 text-green-500"></i>Distribusi Alokasi Anggaran
            </h4>
            <div class="h-56 md:h-72 relative"><div class="chart-skeleton skeleton absolute inset-0"></div>
                <canvas id="chartAlokasiPie"></canvas>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border p-4 md:p-6">
        <h4 class="font-semibold text-gray-800 mb-3 text-sm md:text-base">
            <i class="fas fa-building mr-2 text-purple-500"></i>10 Perangkat Daerah dengan Realisasi Tertinggi
        </h4>
        <p class="text-xs text-gray-500 -mt-2 mb-3">Grafik ini hanya 10 teratas. Daftar <b>semua</b> perangkat daerah ada di tabel <i>Rekap Anggaran per Perangkat Daerah</i> di bawah.</p>
        <div class="h-64 md:h-80 relative"><div class="chart-skeleton skeleton absolute inset-0"></div>
            <canvas id="chartPerangkatDaerah"></canvas>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-6">
        <div class="bg-white rounded-xl shadow-sm border p-4 md:p-6">
            <h4 class="font-semibold text-gray-800 mb-3 text-sm md:text-base">
                <i class="fas fa-calendar mr-2 text-orange-500"></i>Realisasi Semester 1 vs Semester 2
            </h4>
            <div class="h-56 md:h-72 relative"><div class="chart-skeleton skeleton absolute inset-0"></div>
                <canvas id="chartSemester"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border p-4 md:p-6">
            <h4 class="font-semibold text-gray-800 mb-3 text-sm md:text-base">
                <i class="fas fa-tasks mr-2 text-teal-500"></i>Progress Realisasi per Strategi
            </h4>
            <div class="space-y-4 mt-4">
                @foreach($stats['per_strategi'] ?? [] as $strategi)
                @php
                    $persen     = $strategi['persentase'] ?? 0;
                    $colorClass = $persen >= 80 ? 'bg-green-500' : ($persen >= 50 ? 'bg-yellow-500' : 'bg-red-500');
                    $textClass  = $persen >= 80 ? 'text-green-600' : ($persen >= 50 ? 'text-yellow-600' : 'text-red-600');
                @endphp
                <div>
                    <div class="flex justify-between mb-1 gap-2">
                        <span class="text-xs md:text-sm font-medium text-gray-700 truncate">{{ Str::limit($strategi['nama'], 35) }}</span>
                        <span class="text-xs md:text-sm font-bold {{ $textClass }} flex-shrink-0">{{ $persen }}%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2.5">
                        <div class="{{ $colorClass }} h-2.5 rounded-full transition-all" style="width: {{ min($persen, 100) }}%"></div>
                    </div>
                    <div class="flex justify-between mt-0.5 text-xs text-gray-500 gap-2">
                        <span class="truncate">Alokasi: Rp {{ number_format($strategi['alokasi'] / 1000000000, 2) }} M</span>
                        <span class="flex-shrink-0">{{ number_format($strategi['realisasi'] / 1000000000, 2) }} M</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ── STRATEGI CARDS ──────────────────────────────────── --}}
    <h3 class="text-base md:text-lg font-semibold text-gray-800 flex items-center gap-2">
        <i class="fas fa-layer-group text-blue-500"></i> Program per Strategi
    </h3>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
        @foreach($stats['per_strategi'] ?? [] as $strategi)
        @php
            // Kelas Tailwind harus literal (bukan dibentuk dari variabel) supaya
            // ke-scan compiler saat build produksi — lihat @source di resources/css/app.css.
            $colorClasses = [
                'blue'   => ['icon_bg' => 'bg-blue-100',   'icon_text' => 'text-blue-600',   'badge_bg' => 'bg-blue-100',   'badge_text' => 'text-blue-700',   'bar' => 'bg-blue-500'],
                'green'  => ['icon_bg' => 'bg-green-100',  'icon_text' => 'text-green-600',  'badge_bg' => 'bg-green-100',  'badge_text' => 'text-green-700',  'bar' => 'bg-green-500'],
                'orange' => ['icon_bg' => 'bg-orange-100', 'icon_text' => 'text-orange-600', 'badge_bg' => 'bg-orange-100', 'badge_text' => 'text-orange-700', 'bar' => 'bg-orange-500'],
            ];
            $bgColor = ['1' => 'blue', '2' => 'green', '3' => 'orange'][$strategi['kode']] ?? 'blue';
            $cc = $colorClasses[$bgColor];
        @endphp
        <a href="{{ route('oppkpke.explorer', ['strategi_id' => $strategi['id'], 'tahun' => $tahun]) }}"
           class="bg-white rounded-xl shadow-sm border p-5 hover:shadow-lg transition group block">
            <div class="flex items-start justify-between mb-3">
                <div class="w-12 h-12 {{ $cc['icon_bg'] }} rounded-xl flex items-center justify-center">
                    <i class="fas fa-{{ $strategi['icon'] ?? 'folder' }} {{ $cc['icon_text'] }} text-xl"></i>
                </div>
                <span class="text-xs {{ $cc['badge_bg'] }} {{ $cc['badge_text'] }} px-2.5 py-1 rounded-full">
                    {{ $strategi['total_program'] }} Program
                </span>
            </div>
            <h3 class="font-semibold text-gray-800 group-hover:text-blue-600 transition text-sm md:text-base">
                {{ $strategi['nama'] }}
            </h3>
            <div class="mt-3 space-y-1.5">
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">Alokasi</span>
                    <span class="font-medium">Rp {{ number_format($strategi['alokasi'] / 1000000000, 2) }} M</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-500">Realisasi</span>
                    <span class="font-medium text-green-600">Rp {{ number_format($strategi['realisasi'] / 1000000000, 2) }} M</span>
                </div>
                <div class="mt-2">
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-gray-500">Progress</span>
                        <span>{{ $strategi['persentase'] }}%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="{{ $cc['bar'] }} h-2 rounded-full" style="width: {{ min($strategi['persentase'], 100) }}%"></div>
                    </div>
                </div>
            </div>
        </a>
        @endforeach
    </div>

    {{-- ── TABLE REKAP ─────────────────────────────────────── --}}
    <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
        <div class="px-4 md:px-6 py-4 border-b bg-gray-50 flex flex-wrap items-center justify-between gap-2">
            <h4 class="font-semibold text-gray-800 text-sm md:text-base">
                <i class="fas fa-table mr-2 text-blue-500"></i>Rekap Anggaran per Perangkat Daerah
                <span class="text-xs font-normal text-gray-400">(semua {{ count($rekapPerangkat ?? []) }} perangkat daerah · TA {{ $tahun }})</span>
            </h4>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <div class="relative flex-1 sm:flex-none">
                    <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="search" id="rekapCari" oninput="rekapApply()" autocomplete="off"
                           placeholder="Cari nama perangkat daerah…" aria-label="Cari nama perangkat daerah"
                           class="w-full sm:w-60 border border-gray-300 rounded-lg text-sm pl-8 pr-2 py-1.5 focus:ring-2 focus:ring-blue-500">
                </div>
                <label for="rekapUrut" class="text-xs text-gray-500">Urutkan</label>
                <select id="rekapUrut" onchange="rekapApply()"
                        class="border border-gray-300 rounded-lg text-sm px-2 py-1.5 focus:ring-2 focus:ring-blue-500">
                    <option value="realisasi" selected>Realisasi tertinggi</option>
                    <option value="nama">Nama (A–Z)</option>
                    <option value="persen">Persentase terendah</option>
                    <option value="terakhir">Paling lama tidak diperbarui</option>
                </select>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[820px]">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="px-3 md:px-4 py-3 text-left font-medium text-gray-700 text-xs">No</th>
                        <th class="px-3 md:px-4 py-3 text-left font-medium text-gray-700 text-xs">Perangkat Daerah</th>
                        <th class="px-3 md:px-4 py-3 text-right font-medium text-gray-700 text-xs">Alokasi</th>
                        <th class="px-3 md:px-4 py-3 text-right font-medium text-gray-700 text-xs">Realisasi</th>
                        <th class="px-3 md:px-4 py-3 text-center font-medium text-gray-700 text-xs">Progress</th>
                        <th class="px-3 md:px-4 py-3 text-center font-medium text-gray-700 text-xs" title="Sub kegiatan yang sudah diisi realisasinya / seluruh sub kegiatan perangkat daerah">Sub Kegiatan Terisi Realisasi</th>
                        <th class="px-3 md:px-4 py-3 text-left font-medium text-gray-700 text-xs">Terakhir Diperbarui</th>
                    </tr>
                </thead>
                <tbody class="divide-y" id="rekapBody">
                    @foreach($rekapPerangkat ?? [] as $index => $item)
                    @php
                        $persen     = $item['persen'] ?? 0;
                        $colorClass = $persen >= 80 ? 'bg-green-500' : ($persen >= 50 ? 'bg-yellow-500' : 'bg-red-500');
                    @endphp
                    <tr class="hover:bg-gray-50 rekap-row"
                        data-nama="{{ mb_strtolower($item['nama']) }}"
                        data-realisasi="{{ $item['realisasi'] }}"
                        data-alokasi="{{ $item['alokasi'] }}"
                        data-persen="{{ $persen }}"
                        data-terakhir="{{ $item['terakhir_unix'] ?? 0 }}">
                        <td class="px-3 md:px-4 py-2.5 text-gray-500 text-xs rekap-no">{{ $index + 1 }}</td>
                        <td class="px-3 md:px-4 py-2.5 text-xs md:text-sm">
                            <a href="{{ route('oppkpke.matrix', ['tahun' => $tahun, 'perangkat_daerah_id' => $item['id']]) }}"
                               class="font-medium text-gray-800 hover:text-blue-600 hover:underline"
                               title="Lihat rincian {{ $item['nama'] }} di Matriks">{{ $item['nama'] }}</a>
                            @if(! $item['ada_data'])
                                <span class="ml-1 inline-block text-[11px] bg-gray-100 text-gray-500 px-1.5 py-0.5 rounded">Belum ada data</span>
                            @elseif($item['realisasi'] <= 0)
                                <span class="ml-1 inline-block text-[11px] bg-amber-100 text-amber-700 px-1.5 py-0.5 rounded">Belum ada realisasi</span>
                            @endif
                        </td>
                        <td class="px-3 md:px-4 py-2.5 text-right font-mono text-xs">Rp {{ number_format($item['alokasi'], 0, ',', '.') }}</td>
                        <td class="px-3 md:px-4 py-2.5 text-right font-mono text-green-600 text-xs">Rp {{ number_format($item['realisasi'], 0, ',', '.') }}</td>
                        <td class="px-3 md:px-4 py-2.5">
                            <div class="flex items-center justify-center gap-1.5">
                                <div class="w-16 bg-gray-200 rounded-full h-1.5">
                                    <div class="{{ $colorClass }} h-1.5 rounded-full" style="width: {{ min($persen, 100) }}%"></div>
                                </div>
                                <span class="text-xs font-medium w-10">{{ $persen }}%</span>
                            </div>
                        </td>
                        <td class="px-3 md:px-4 py-2.5 text-center text-xs text-gray-700 whitespace-nowrap">
                            {{ $item['sub_realisasi'] }} <span class="text-gray-400">dari</span> {{ $item['sub_total'] }}
                        </td>
                        <td class="px-3 md:px-4 py-2.5 text-xs text-gray-600 whitespace-nowrap">
                            {{ $item['terakhir_label'] ? $item['terakhir_label'] . ' WITA' : '—' }}
                        </td>
                    </tr>
                    @endforeach
                    <tr id="rekapKosong" class="hidden">
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500 text-sm">
                            <i class="fas fa-magnifying-glass mr-1 text-gray-400"></i>
                            Tidak ada perangkat daerah dengan nama "<span id="rekapKosongQ"></span>".
                        </td>
                    </tr>
                    @if(empty($rekapPerangkat))
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400 text-sm">Belum ada data anggaran.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
        <div id="rekapMoreInfo" class="px-4 md:px-6 py-2.5 border-t bg-gray-50 text-xs text-gray-500">
            Menampilkan semua perangkat daerah. Klik nama perangkat daerah untuk melihat rinciannya di Matriks.
        </div>
    </div>

    {{-- ── QUICK ACCESS ────────────────────────────────────── --}}
    <div class="bg-white rounded-xl shadow-sm border p-4 md:p-6">
        <h3 class="font-semibold text-gray-800 mb-3 text-sm md:text-base">
            <i class="fas fa-rocket mr-2 text-blue-500"></i>Akses Cepat
        </h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <a href="{{ route('oppkpke.explorer', ['tahun' => $tahun]) }}"
               class="flex flex-col items-center p-3 md:p-4 bg-gray-50 rounded-lg hover:bg-blue-50 transition">
                <i class="fas fa-search text-xl md:text-2xl text-blue-500 mb-1.5"></i>
                <span class="text-xs md:text-sm text-gray-700">Cari Data</span>
            </a>
            <a href="{{ route('oppkpke.laporan.index') }}"
               class="flex flex-col items-center p-3 md:p-4 bg-gray-50 rounded-lg hover:bg-green-50 transition">
                <i class="fas fa-edit text-xl md:text-2xl text-green-500 mb-1.5"></i>
                <span class="text-xs md:text-sm text-gray-700">Input Realisasi</span>
            </a>
            <a href="{{ route('oppkpke.export.excel', ['tahun' => $tahun]) }}"
               class="flex flex-col items-center p-3 md:p-4 bg-gray-50 rounded-lg hover:bg-emerald-50 transition">
                <i class="fas fa-file-excel text-xl md:text-2xl text-emerald-500 mb-1.5"></i>
                <span class="text-xs md:text-sm text-gray-700">Export Excel</span>
            </a>
            <a href="{{ route('oppkpke.export.pdf', ['tahun' => $tahun]) }}"
               class="flex flex-col items-center p-3 md:p-4 bg-gray-50 rounded-lg hover:bg-red-50 transition">
                <i class="fas fa-file-pdf text-xl md:text-2xl text-red-500 mb-1.5"></i>
                <span class="text-xs md:text-sm text-gray-700">Export PDF</span>
            </a>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
var statsPerStrategi = @json($stats['per_strategi'] ?? []);
var rekapPerangkat   = @json($rekapPerangkat ?? []);

// ── Rekap Anggaran per Perangkat Daerah — SEMUA PD, bisa dicari & diurutkan ──
function rekapApply() {
    var body = document.getElementById('rekapBody');
    if (!body) return;
    var q    = (document.getElementById('rekapCari').value || '').trim().toLowerCase();
    var urut = document.getElementById('rekapUrut').value;
    var rows = Array.prototype.slice.call(body.querySelectorAll('.rekap-row'));
    var n    = function (tr, k) { return parseFloat(tr.getAttribute('data-' + k)) || 0; };
    var nama = function (a, b) { return a.getAttribute('data-nama').localeCompare(b.getAttribute('data-nama'), 'id'); };

    rows.sort(function (a, b) {
        if (urut === 'nama')     return nama(a, b);
        if (urut === 'persen')   return (n(a, 'persen') - n(b, 'persen')) || (n(b, 'alokasi') - n(a, 'alokasi')) || nama(a, b);
        if (urut === 'terakhir') return (n(a, 'terakhir') - n(b, 'terakhir')) || nama(a, b);
        return (n(b, 'realisasi') - n(a, 'realisasi')) || nama(a, b);
    });

    var kosong = document.getElementById('rekapKosong');
    var shown  = 0;
    rows.forEach(function (tr) {
        body.insertBefore(tr, kosong);
        var cocok = !q || tr.getAttribute('data-nama').indexOf(q) !== -1;
        tr.style.display = cocok ? '' : 'none';
        if (cocok) { shown++; tr.querySelector('.rekap-no').textContent = shown; }
    });

    kosong.classList.toggle('hidden', !(rows.length && shown === 0));
    document.getElementById('rekapKosongQ').textContent = q;
    document.getElementById('rekapMoreInfo').textContent = q
        ? 'Ditemukan ' + shown + ' dari ' + rows.length + ' perangkat daerah. Klik nama perangkat daerah untuk melihat rinciannya di Matriks.'
        : 'Menampilkan semua ' + rows.length + ' perangkat daerah. Klik nama perangkat daerah untuk melihat rinciannya di Matriks.';
}
document.addEventListener('DOMContentLoaded', rekapApply);

var strategiLabels    = statsPerStrategi.map(function(s) { return s.nama.length > 22 ? s.nama.substring(0, 22) + '…' : s.nama; });
var strategiAlokasi   = statsPerStrategi.map(function(s) { return +(s.alokasi)   || 0; });
var strategiRealisasi = statsPerStrategi.map(function(s) { return +(s.realisasi) || 0; });
var strategiSem1      = statsPerStrategi.map(function(s) { return +(s.sem1)      || 0; });
var strategiSem2      = statsPerStrategi.map(function(s) { return +(s.sem2)      || 0; });

// Palet natural (redup, kontras cukup) — nyaman untuk pengguna lanjut usia.
var c = {
    blue:   'rgba(71,85,105,0.85)',    /* slate  */
    green:  'rgba(15,118,110,0.85)',   /* teal   */
    orange: 'rgba(180,83,9,0.85)',     /* amber tua */
    purple: 'rgba(79,70,229,0.85)',    /* indigo */
};
if (window.Chart) { Chart.defaults.color = '#475569'; }
function hideChartSkeletons() { document.querySelectorAll('.chart-skeleton').forEach(function (el) { el.remove(); }); }

function fmtM(v) {
    var n = parseFloat(v);
    if (isNaN(n)) return '0.0 M';
    return (n / 1000000000).toFixed(1) + ' M';
}

function fmtRpM(v) {
    return 'Rp ' + fmtM(v);
}

var chartDefaults = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { labels: { boxWidth: 10, font: { size: 11 } } } },
};

// ── Alokasi vs Realisasi per Strategi ──────────────────────────────────
new Chart(document.getElementById('chartStrategiComparison'), {
    type: 'bar',
    data: {
        labels: strategiLabels,
        datasets: [
            { label: 'Alokasi',   data: strategiAlokasi,   backgroundColor: c.blue,  borderRadius: 4 },
            { label: 'Realisasi', data: strategiRealisasi, backgroundColor: c.green, borderRadius: 4 },
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { labels: { boxWidth: 10, font: { size: 11 } } },
            tooltip: { callbacks: { label: function(ctx) {
                return ctx.dataset.label + ': ' + fmtRpM(ctx.parsed.y);
            }}}
        },
        scales: { y: { beginAtZero: true, ticks: { callback: function(v) { return fmtM(v); }, font: { size: 10 } } } }
    }
});

// ── Distribusi Alokasi Anggaran (Doughnut) ─────────────────────────────
new Chart(document.getElementById('chartAlokasiPie'), {
    type: 'doughnut',
    data: {
        labels: strategiLabels,
        datasets: [{
            data: strategiAlokasi,
            backgroundColor: [c.blue, c.green, c.orange],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 10, padding: 10, font: { size: 10 } } },
            tooltip: { callbacks: { label: function(ctx) {
                var val   = parseFloat(ctx.parsed) || 0;
                var total = ctx.dataset.data.reduce(function(a, b) { return (parseFloat(a) || 0) + (parseFloat(b) || 0); }, 0);
                var pct   = total > 0 ? ((val / total) * 100).toFixed(1) : '0.0';
                return ctx.label + ': ' + fmtRpM(val) + ' (' + pct + '%)';
            }}}
        }
    }
});

// ── Top 10 Realisasi per Perangkat Daerah ─────────────────────────────
var pdSlice     = rekapPerangkat.slice(0, 10);
var pdLabels    = pdSlice.map(function(p) { return p.nama.length > 25 ? p.nama.substring(0, 25) + '…' : p.nama; });
var pdRealisasi = pdSlice.map(function(p) { return +(p.realisasi) || 0; });

new Chart(document.getElementById('chartPerangkatDaerah'), {
    type: 'bar',
    data: {
        labels: pdLabels,
        datasets: [{ label: 'Realisasi', data: pdRealisasi, backgroundColor: c.green, borderRadius: 4 }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: function(ctx) {
                return 'Realisasi: ' + fmtRpM(ctx.parsed.x);
            }}}
        },
        scales: { x: { beginAtZero: true, ticks: { callback: function(v) { return fmtM(v); }, font: { size: 10 } } } }
    }
});

// ── Realisasi Semester 1 vs Semester 2 ────────────────────────────────
new Chart(document.getElementById('chartSemester'), {
    type: 'bar',
    data: {
        labels: strategiLabels,
        datasets: [
            { label: 'Semester 1', data: strategiSem1, backgroundColor: c.blue,   borderRadius: 4 },
            { label: 'Semester 2', data: strategiSem2, backgroundColor: c.orange, borderRadius: 4 },
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { labels: { boxWidth: 10, font: { size: 11 } } },
            tooltip: { callbacks: { label: function(ctx) {
                return ctx.dataset.label + ': ' + fmtRpM(ctx.parsed.y);
            }}}
        },
        scales: { y: { beginAtZero: true, ticks: { callback: function(v) { return fmtM(v); }, font: { size: 10 } } } }
    }
});

// Semua grafik selesai digambar → lepas skeleton.
hideChartSkeletons();
</script>

{{-- ── RINGKASAN OTOMATIS (tanpa AI/LLM) ─────────────────────── --}}
<script>
(function(){
    var body = document.getElementById('rk-body');
    if (!body) return; // hanya untuk master/it_team

    var rkTahun = {{ (int) $tahun }};
    var rkUrl   = '{{ route('oppkpke.ringkasan') }}';
    function esc(s){ return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];}); }

    window.rkLoad = function(fromBtn){
        var btn = document.getElementById('rk-btn');
        if (fromBtn && btn){ btn.disabled = true; }
        body.innerHTML = '<p class="text-sm text-indigo-100"><i class="fas fa-spinner fa-spin mr-1"></i> Menyiapkan ringkasan...</p>';
        $.get(rkUrl, { tahun: rkTahun })
            .done(function(res){
                var html = '<p class="text-sm leading-relaxed">' + esc(res.ringkasan || '') + '</p>';
                if (res.sorotan && res.sorotan.length){
                    html += '<div><p class="text-[11px] uppercase tracking-wide text-indigo-200 mb-1 mt-1">Sorotan</p>'
                          + '<ul class="text-sm space-y-1 list-disc ml-4">'
                          + res.sorotan.map(function(x){ return '<li>' + esc(x) + '</li>'; }).join('')
                          + '</ul></div>';
                }
                if (res.rekomendasi && res.rekomendasi.length){
                    html += '<div><p class="text-[11px] uppercase tracking-wide text-indigo-200 mb-1">Rekomendasi</p>'
                          + '<ul class="text-sm space-y-1 list-disc ml-4">'
                          + res.rekomendasi.map(function(x){ return '<li>' + esc(x) + '</li>'; }).join('')
                          + '</ul></div>';
                }
                html += '<p class="text-[10px] text-indigo-200/70"><i class="fas fa-circle-info mr-1"></i>Ringkasan dihitung otomatis dari data laporan; angka selengkapnya pada kartu & tabel di dashboard.</p>';
                body.innerHTML = html;
            })
            .fail(function(){ body.innerHTML = '<p class="text-sm text-amber-200"><i class="fas fa-triangle-exclamation mr-1"></i>Gagal memuat ringkasan.</p>'; })
            .always(function(){ if (btn) btn.disabled = false; });
    };

    rkLoad(false); // muat otomatis saat halaman dibuka
})();
</script>
@endpush
