<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\Aset;

use App\Models\JadwalPemeliharaan;

use App\Models\JadwalPraktikum;

use App\Models\Laboratorium;

use App\Models\TiketKerusakan;

use Carbon\Carbon;

use Illuminate\Http\JsonResponse;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;

class DashboardMonitoringController extends Controller

{

    private const JAM_OPERASIONAL_HARIAN = 9.0;

    private const JAM_MULAI_OPERASIONAL = 8 * 3600;

    private const JAM_SELESAI_OPERASIONAL = 17 * 3600;

    private const AMBANG_KETERSEDIAAN_LAB = 70.0;

    private const AMBANG_KERUSAKAN_BERULANG = 3;

    public function kategoriMasalah(): JsonResponse
    {
        $kategori = DB::table('kategori_masalah')
            ->select('id', 'nama')
            ->orderBy('nama')
            ->get();

        return response()->json([
            'data' => $kategori,
        ]);
    }

    public function kpi(Request $request): JsonResponse

    {

        $periode = $request->query('periode');

        $labId = $request->query('laboratorium_id');

        $kategoriAsetId = $request->query('kategori_aset_id');
        $kategoriMasalahId = $request->query('kategori_masalah_id');

        [$startDate, $endDate] = $this->parsePeriode($periode);

        // 1. Total aset dan 2. Persentase perangkat berfungsi

        $asetQuery = Aset::query();

        if ($labId) {

            $asetQuery->where('laboratorium_id', $labId);

        }

        if ($kategoriAsetId) {

    $asetQuery->where('kategori_aset_id', $kategoriAsetId);

}

        $totalAset = (clone $asetQuery)->count();

        $perangkatBerfungsi = (clone $asetQuery)

    ->whereIn('status', ['tersedia', 'digunakan'])

    ->count();

$persentaseBerfungsi = $totalAset > 0

    ? round(($perangkatBerfungsi / $totalAset) * 100, 2)

    : 0.0;

        // Jumlah komputer aktif

$komputerQuery = Aset::query()

    ->where('kategori_aset_id', 1);

if ($labId) {

    $komputerQuery->where('laboratorium_id', $labId);

}

$totalKomputer = (clone $komputerQuery)->count();

$komputerAktif = (clone $komputerQuery)

    ->whereIn('status', ['tersedia', 'digunakan'])

    ->count();

// Kebutuhan anggaran perbaikan

// Kebutuhan anggaran perbaikan

$anggaranQuery = TiketKerusakan::query()

    ->whereIn('status', ['baru', 'diproses']);

if ($startDate && $endDate) {

    $anggaranQuery->whereBetween('tanggal_lapor', [

        $startDate->copy()->startOfDay(),

        $endDate->copy()->endOfDay(),

    ]);

}

if ($labId || $kategoriAsetId) {

    $anggaranQuery->whereHas('aset', function ($query) use ($labId, $kategoriAsetId) {

        if ($labId) {

            $query->where('laboratorium_id', $labId);

        }

        if ($kategoriAsetId) {

            $query->where('kategori_aset_id', $kategoriAsetId);

        }

    });

}

if ($kategoriMasalahId) {
            $anggaranQuery->where('kategori_id', $kategoriMasalahId);
        }

        $kebutuhanAnggaran = $anggaranQuery->sum('biaya');

// Jumlah kerusakan

$kerusakanQuery = TiketKerusakan::query();

if ($startDate && $endDate) {

    $kerusakanQuery->whereBetween('tanggal_lapor', [

        $startDate->copy()->startOfDay(),

        $endDate->copy()->endOfDay(),

    ]);

}

if ($labId || $kategoriAsetId) {

    $kerusakanQuery->whereHas('aset', function ($query) use ($labId, $kategoriAsetId) {

        if ($labId) {

            $query->where('laboratorium_id', $labId);

        }

        if ($kategoriAsetId) {

            $query->where('kategori_aset_id', $kategoriAsetId);

        }

    });

}

if ($kategoriMasalahId) {
            $kerusakanQuery->where('kategori_id', $kategoriMasalahId);
        }

        $jumlahKerusakan = $kerusakanQuery->count();

// Rata-rata waktu penyelesaian (jam)

$tiketSelesaiQuery = TiketKerusakan::query()

    ->whereNotNull('tanggal_selesai');

if ($startDate && $endDate) {

    $tiketSelesaiQuery->whereBetween('tanggal_lapor', [

        $startDate->copy()->startOfDay(),

        $endDate->copy()->endOfDay(),

    ]);

}

if ($labId || $kategoriAsetId) {

    $tiketSelesaiQuery->whereHas('aset', function ($query) use ($labId, $kategoriAsetId) {

        if ($labId) {

            $query->where('laboratorium_id', $labId);

        }

        if ($kategoriAsetId) {

            $query->where('kategori_aset_id', $kategoriAsetId);

        }

    });

}

if ($kategoriMasalahId) {
            $tiketSelesaiQuery->where('kategori_id', $kategoriMasalahId);
        }

        $rataJamPenyelesaian = round(

    (float) $tiketSelesaiQuery

        ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, tanggal_lapor, tanggal_selesai) / 3600) as rata_jam')

        ->value('rata_jam'),

    2

);

        // 4. Utilisasi ruangan

        $utilisasiRuangan = $this->hitungPersentaseUtilisasi(

            $labId,

            $startDate,

            $endDate

        );

        // 5. Pemeliharaan tepat waktu

        $pemeliharaanQuery = JadwalPemeliharaan::query();

        if ($labId) {

            $pemeliharaanQuery->whereHas('aset', function ($q) use ($labId) {

                $q->where('laboratorium_id', $labId);

            });

        }

        if ($startDate && $endDate) {

            $pemeliharaanQuery->whereBetween('tanggal_rencana', [

                $startDate->toDateString(),

                $endDate->toDateString(),

            ]);

        }

        $totalTerjadwal = (clone $pemeliharaanQuery)->count();

        $tepatWaktu = (clone $pemeliharaanQuery)

            ->whereNotNull('tanggal_realisasi')

            ->whereColumn('tanggal_realisasi', '<=', 'tanggal_rencana')

            ->count();

        $pemeliharaanTepatWaktu = $totalTerjadwal > 0

            ? round(($tepatWaktu / $totalTerjadwal) * 100, 2)

            : 0.0;

        return response()->json([

            'filters' => [

                'periode' => $periode,

                'laboratorium_id' => $labId ? (int) $labId : null,

                'kategori_aset_id' => $kategoriAsetId ? (int) $kategoriAsetId : null,
                'kategori_masalah_id' => $kategoriMasalahId ? (int) $kategoriMasalahId : null,

            ],

            'data' => [

                'total_aset' => $totalAset,

                'total_komputer' => $totalKomputer,

                'komputer_aktif' => $komputerAktif,

                'kebutuhan_anggaran' => $kebutuhanAnggaran,

                'persentase_perangkat_berfungsi' => $persentaseBerfungsi,

                'jumlah_kerusakan' => $jumlahKerusakan,

                'utilisasi_ruangan' => $utilisasiRuangan,

                'pemeliharaan_tepat_waktu' => $pemeliharaanTepatWaktu,

                'rata_rata_waktu_penyelesaian_jam' => $rataJamPenyelesaian,

            ],

        ]);

    }

    public function kerusakan(Request $request): JsonResponse
    {
        $periode = $request->query('periode');
        $labId = $request->query('laboratorium_id');
        $kategoriAsetId = $request->query('kategori_aset_id');
        $kategoriMasalahId = $request->query('kategori_masalah_id');
        $agregasi = $request->query('agregasi', 'bulanan');

        if (!in_array($agregasi, ['harian', 'bulanan', 'semesteran'], true)) {
            $agregasi = 'bulanan';
        }

        [$startDate, $endDate] = $this->parsePeriode($periode);

        // Harian: tampilkan data dalam bulan yang dipilih.
        // Bulanan: pertahankan pola kumulatif dari awal tahun sampai bulan terpilih.
        // Semesteran: tampilkan seluruh semester yang dipilih.
        if ($startDate && $endDate && $agregasi === 'harian') {
            $filterStart = $startDate->copy()->startOfMonth()->startOfDay();
            $filterEnd = $endDate->copy()->endOfMonth()->endOfDay();
        } elseif ($startDate && $endDate && $agregasi === 'bulanan') {
            $filterStart = $startDate->copy()->startOfYear()->startOfDay();
            $filterEnd = $endDate->copy()->endOfDay();
        } elseif ($startDate && $endDate && $agregasi === 'semesteran') {
            $tahun = $startDate->year;
            if ($startDate->month <= 6) {
                $filterStart = Carbon::create($tahun, 1, 1)->startOfDay();
                $filterEnd = Carbon::create($tahun, 6, 30)->endOfDay();
            } else {
                $filterStart = Carbon::create($tahun, 7, 1)->startOfDay();
                $filterEnd = Carbon::create($tahun, 12, 31)->endOfDay();
            }
        } else {
            $filterStart = $startDate?->copy()->startOfDay();
            $filterEnd = $endDate?->copy()->endOfDay();
        }

        $format = match ($agregasi) {
            'harian' => "DATE_FORMAT(tanggal_lapor, '%Y-%m-%d')",
            'semesteran' => "CONCAT('Semester ', IF(MONTH(tanggal_lapor) <= 6, 1, 2), ' ', YEAR(tanggal_lapor))",
            default => "DATE_FORMAT(tanggal_lapor, '%Y-%m')",
        };

        $query = TiketKerusakan::query()
            ->selectRaw("{$format} as periode, COUNT(*) as total")
            ->whereNotNull('tanggal_lapor');

        if ($labId || $kategoriAsetId) {
            $query->whereHas('aset', function ($q) use ($labId, $kategoriAsetId) {
                if ($labId) {
                    $q->where('laboratorium_id', $labId);
                }
                if ($kategoriAsetId) {
                    $q->where('kategori_aset_id', $kategoriAsetId);
                }
            });
        }

        if ($kategoriMasalahId) {
            $query->where('kategori_id', $kategoriMasalahId);
        }

        if ($filterStart && $filterEnd) {
            $query->whereBetween('tanggal_lapor', [$filterStart, $filterEnd]);
        }

        $rows = $query
            ->groupBy('periode')
            ->orderByRaw('MIN(tanggal_lapor)')
            ->get();

        return response()->json([
            'filters' => [
                'periode' => $periode,
                'laboratorium_id' => $labId ? (int) $labId : null,
                'kategori_aset_id' => $kategoriAsetId ? (int) $kategoriAsetId : null,
                'kategori_masalah_id' => $kategoriMasalahId ? (int) $kategoriMasalahId : null,
                'agregasi' => $agregasi,
            ],
            'labels' => $rows->pluck('periode')->values(),
            'series' => $rows->pluck('total')->map(fn ($v) => (int) $v)->values(),
        ]);
    }

    public function utilisasi(Request $request): JsonResponse

    {

        $periode = $request->query('periode');

        $labId = $request->query('laboratorium_id');

        [$startDate, $endDate] = $this->parsePeriode($periode);

        $labsQuery = Laboratorium::query()->orderBy('nama');

        if ($labId) {

            $labsQuery->where('id', $labId);

        }

        $labs = $labsQuery->get();

        $labels = [];

        $series = [];

        foreach ($labs as $lab) {

            $labels[] = $lab->nama;

            $series[] = $this->hitungPersentaseUtilisasi(

                (string) $lab->id,

                $startDate,

                $endDate

            );

        }

        return response()->json([

            'filters' => [

                'periode' => $periode,

                'laboratorium_id' => $labId ? (int) $labId : null,

            ],

            'labels' => $labels,

            'series' => $series,

        ]);

    }

    public function peringatan(Request $request): JsonResponse

    {

        $periode = $request->query('periode');

        $labId = $request->query('laboratorium_id');
        $kategoriMasalahId = $request->query('kategori_masalah_id');

        [$startDate, $endDate] = $this->parsePeriode($periode);

        $items = [];

        // 1. Aset dengan kerusakan berulang (minimal 3 kali)

        $tiketBerulangQuery = TiketKerusakan::query()

            ->select('aset_id', DB::raw('COUNT(*) as jumlah_rusak'))

            ->whereNotNull('aset_id');

        if ($labId) {

            $tiketBerulangQuery->whereHas('aset', function ($q) use ($labId) {

                $q->where('laboratorium_id', $labId);

            });

        }

        if ($kategoriMasalahId) {
            $tiketBerulangQuery->where('kategori_id', $kategoriMasalahId);
        }

        if ($startDate && $endDate) {

            $tiketBerulangQuery->whereBetween('tanggal_lapor', [

                $startDate->copy()->startOfDay(),

                $endDate->copy()->endOfDay(),

            ]);

        }

        $asetRusakBerulang = $tiketBerulangQuery

            ->groupBy('aset_id')

            ->having('jumlah_rusak', '>=', self::AMBANG_KERUSAKAN_BERULANG)

            ->with('aset.laboratorium')

            ->get();

        foreach ($asetRusakBerulang as $row) {

            $aset = $row->aset;

            $items[] = [

                'tipe' => 'kerusakan_berulang',

                'target' => $aset?->kode_aset ?? ('Aset #' . $row->aset_id),

                'laboratorium' => $aset?->laboratorium?->nama ?? '-',

                'detail' => "Kerusakan berulang sebanyak {$row->jumlah_rusak} kali",

                'nilai' => (int) $row->jumlah_rusak,

            ];

        }

        // 2. Jadwal pemeliharaan terlewat

        $pemeliharaanTerlewatQuery = JadwalPemeliharaan::query()

            ->where(function ($q) {

                $q->where(function ($sub) {

                    $sub->whereNull('tanggal_realisasi')

                        ->whereDate(

                            'tanggal_rencana',

                            '<',

                            Carbon::today()->toDateString()

                        );

                })->orWhere(function ($sub) {

                    $sub->whereNotNull('tanggal_realisasi')

                        ->whereColumn(

                            'tanggal_realisasi',

                            '>',

                            'tanggal_rencana'

                        );

                });

            })

            ->with('aset.laboratorium');

        if ($labId) {

            $pemeliharaanTerlewatQuery->whereHas('aset', function ($q) use ($labId) {

                $q->where('laboratorium_id', $labId);

            });

        }

        if ($startDate && $endDate) {

            $pemeliharaanTerlewatQuery->whereBetween('tanggal_rencana', [

                $startDate->toDateString(),

                $endDate->toDateString(),

            ]);

        }

        foreach ($pemeliharaanTerlewatQuery->get() as $jadwal) {

            $aset = $jadwal->aset;

            $rencana = optional($jadwal->tanggal_rencana)->format('Y-m-d');

            $realisasi = optional($jadwal->tanggal_realisasi)->format('Y-m-d');

            $detail = $realisasi

                ? "Terealisasi {$realisasi} (melewati rencana {$rencana})"

                : "Belum terealisasi sejak rencana {$rencana}";

            $items[] = [

                'tipe' => 'pemeliharaan_terlewat',

                'target' => $aset?->kode_aset ?? ('Aset #' . $jadwal->aset_id),

                'laboratorium' => $aset?->laboratorium?->nama ?? '-',

                'detail' => $detail,

                'nilai' => null,

            ];

        }

        // 3. Laboratorium dengan ketersediaan aset di bawah 70%

        $labsQuery = Laboratorium::query()->withCount([

            'aset as total_aset_count',

            'aset as aset_tersedia_count' => function ($q) {

                $q->where('status', 'tersedia');

            },

        ]);

        if ($labId) {

            $labsQuery->where('id', $labId);

        }

        foreach ($labsQuery->get() as $lab) {

            if ($lab->total_aset_count > 0) {

                $persenTersedia = round(

                    ($lab->aset_tersedia_count / $lab->total_aset_count) * 100,

                    2

                );

                if ($persenTersedia < self::AMBANG_KETERSEDIAAN_LAB) {

                    $items[] = [

                        'tipe' => 'ketersediaan_lab_rendah',

                        'target' => $lab->nama,

                        'laboratorium' => $lab->nama,

                        'detail' => "Ketersediaan aset {$persenTersedia}% (di bawah "

                            . self::AMBANG_KETERSEDIAAN_LAB . "%)",

                        'nilai' => $persenTersedia,

                    ];

                }

            }

        }

        return response()->json([

            'filters' => [

                'periode' => $periode,

                'laboratorium_id' => $labId ? (int) $labId : null,
                'kategori_masalah_id' => $kategoriMasalahId ? (int) $kategoriMasalahId : null,

            ],

            'items' => $items,

        ]);

    }

    private function hitungPersentaseUtilisasi(

        ?string $labId,

        ?Carbon $startDate,

        ?Carbon $endDate

    ): float {

        $jumlahLab = $labId

            ? (Laboratorium::query()->whereKey($labId)->exists() ? 1 : 0)

            : Laboratorium::query()->count();

        if ($jumlahLab < 1) {

            return 0.0;

        }

        // Jika periode tidak dipilih, gunakan rentang seluruh jadwal.

        if (!$startDate || !$endDate) {

            $rentangJadwal = JadwalPraktikum::query()

                ->selectRaw('MIN(tanggal) as tanggal_awal, MAX(tanggal) as tanggal_akhir')

                ->first();

            if (

                !$rentangJadwal?->tanggal_awal ||

                !$rentangJadwal?->tanggal_akhir

            ) {

                return 0.0;

            }

            $startDate = Carbon::parse($rentangJadwal->tanggal_awal);

            $endDate = Carbon::parse($rentangJadwal->tanggal_akhir);

        }

        if ($endDate->lt($startDate)) {

            return 0.0;

        }

        // Jam operasional: Senin-Jumat, pukul 08.00-17.00.

        // Hari libur nasional belum dikecualikan karena belum tersedia di database.

        $jumlahHariOperasional = $this->hitungHariOperasional(

            $startDate,

            $endDate

        );

        $jamOperasional = $jumlahLab

            * $jumlahHariOperasional

            * self::JAM_OPERASIONAL_HARIAN;

        if ($jamOperasional <= 0) {

            return 0.0;

        }

        $jadwalQuery = JadwalPraktikum::query()

            ->whereBetween('tanggal', [

                $startDate->toDateString(),

                $endDate->toDateString(),

            ]);

        if ($labId) {

            $jadwalQuery->where('laboratorium_id', $labId);

        }

        $jadwals = $jadwalQuery->get([

            'laboratorium_id',

            'tanggal',

            'jam_mulai',

            'jam_selesai',

        ]);

        // Kelompokkan jadwal berdasarkan laboratorium dan tanggal.

        $kelompokJadwal = $jadwals->groupBy(function ($item) {

            return $item->laboratorium_id . '|'

                . Carbon::parse($item->tanggal)->toDateString();

        });

        $totalDetikTerpakai = 0;

        foreach ($kelompokJadwal as $jadwalHarian) {

            // Jadwal akhir pekan tidak dihitung.

            $tanggalJadwal = Carbon::parse(

                $jadwalHarian->first()->tanggal

            );

            if (!$tanggalJadwal->isWeekday()) {

                continue;

            }

            $intervals = [];

            foreach ($jadwalHarian as $item) {

                $mulai = Carbon::parse($item->jam_mulai);

                $selesai = Carbon::parse($item->jam_selesai);

                $mulaiDetik = ((int) $mulai->format('H') * 3600)

                    + ((int) $mulai->format('i') * 60)

                    + (int) $mulai->format('s');

                $selesaiDetik = ((int) $selesai->format('H') * 3600)

                    + ((int) $selesai->format('i') * 60)

                    + (int) $selesai->format('s');

                // Batasi jadwal pada jam operasional 08.00-17.00.

                $mulaiDetik = max(

                    $mulaiDetik,

                    self::JAM_MULAI_OPERASIONAL

                );

                $selesaiDetik = min(

                    $selesaiDetik,

                    self::JAM_SELESAI_OPERASIONAL

                );

                // Abaikan jadwal yang tidak memiliki durasi valid.

                if ($selesaiDetik <= $mulaiDetik) {

                    continue;

                }

                $intervals[] = [

                    $mulaiDetik,

                    $selesaiDetik,

                ];

            }

            // Urutkan jadwal berdasarkan waktu mulai.

            usort(

                $intervals,

                fn (array $a, array $b) => $a[0] <=> $b[0]

            );

            $awalInterval = null;

            $akhirInterval = null;

            // Gabungkan jadwal yang bertumpang tindih.

            foreach ($intervals as [$mulaiDetik, $selesaiDetik]) {

                if ($awalInterval === null) {

                    $awalInterval = $mulaiDetik;

                    $akhirInterval = $selesaiDetik;

                    continue;

                }

                if ($mulaiDetik <= $akhirInterval) {

                    $akhirInterval = max(

                        $akhirInterval,

                        $selesaiDetik

                    );

                    continue;

                }

                $totalDetikTerpakai += (

                    $akhirInterval - $awalInterval

                );

                $awalInterval = $mulaiDetik;

                $akhirInterval = $selesaiDetik;

            }

            if (

                $awalInterval !== null &&

                $akhirInterval !== null

            ) {

                $totalDetikTerpakai += (

                    $akhirInterval - $awalInterval

                );

            }

        }

        $jamTerpakai = $totalDetikTerpakai / 3600;

        return round(

            ($jamTerpakai / $jamOperasional) * 100,

            2

        );

    }

    private function hitungHariOperasional(

        Carbon $startDate,

        Carbon $endDate

    ): int {

        $tanggal = $startDate->copy()->startOfDay();

        $batasAkhir = $endDate->copy()->startOfDay();

        $jumlahHari = 0;

        while ($tanggal->lte($batasAkhir)) {

            if ($tanggal->isWeekday()) {

                $jumlahHari++;

            }

            $tanggal->addDay();

        }

        return $jumlahHari;

    }

    private function parsePeriode(?string $periode): array

    {

        if (!$periode) {

            return [null, null];

        }

        if (str_contains($periode, ',')) {

            [$rawStart, $rawEnd] = array_pad(

                explode(',', $periode, 2),

                2,

                null

            );

            try {

                $start = $rawStart

                    ? Carbon::parse(trim($rawStart))

                    : null;

                $end = $rawEnd

                    ? Carbon::parse(trim($rawEnd))

                    : null;

                if ($start && $end) {

                    return [$start, $end];

                }

            } catch (\Throwable) {

                return [null, null];

            }

        }

        if (preg_match('/^\d{4}-\d{2}$/', $periode)) {

            $start = Carbon::createFromFormat('Y-m', $periode)

                ->startOfMonth();

            $end = Carbon::createFromFormat('Y-m', $periode)

                ->endOfMonth();

            return [$start, $end];

        }

        return [null, null];

    }

}
