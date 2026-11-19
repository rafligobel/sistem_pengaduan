<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Complaint;
use App\Models\User;
use App\Models\Category;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $selectedYear = $request->query('year');
        $chartData = $this->buildChartData($selectedYear);

        // -----------------------------------------------------------
        // 1. DASHBOARD ADMIN (Pusat Kontrol Sistem)
        // -----------------------------------------------------------
        if ($user->hasRole('admin')) {
            $stats = [
                'complaints_total'         => Complaint::count(),
                'complaints_menunggu'      => Complaint::where('status', 'menunggu')->count(),
                'complaints_diproses'      => Complaint::where('status', 'diproses')->count(),
                'complaints_terverifikasi' => Complaint::where('status', 'terverifikasi')->count(),
                'complaints_ditolak'       => Complaint::where('status', 'ditolak')->count(),
                'users_count'              => User::whereDoesntHave('roles', function($q) {
                                                $q->whereIn('name', ['admin', 'verifikator', 'pimpinan']);
                                            })->count(),
                'categories_count'         => Category::count(),
            ];

            $latestComplaints = Complaint::with(['user', 'category'])
                ->latest()
                ->take(6)
                ->get();

            return view('admin.dashboard', compact('stats', 'latestComplaints', 'chartData'));
        }

        // -----------------------------------------------------------
        // 2. DASHBOARD VERIFIKATOR (Verifikasi Laporan Diteruskan)
        // -----------------------------------------------------------
        elseif ($user->hasRole('verifikator')) {
            $stats = [
                'diproses'      => Complaint::where('status', 'diproses')->count(), // Perlu verifikasi
                'terverifikasi' => Complaint::where('status', 'terverifikasi')->count(),
                'ditolak'       => Complaint::where('status', 'ditolak')->count(),
                'menunggu'      => Complaint::where('status', 'menunggu')->count(),
                'total'         => Complaint::count(),
            ];

            // Laporan berstatus 'diproses' yang diteruskan oleh admin untuk diverifikasi
            $needVerification = Complaint::where('status', 'diproses')
                ->with(['user', 'category'])
                ->orderBy('created_at', 'asc') // Prioritaskan yang paling lama menunggu
                ->take(10)
                ->get();

            return view('petugas.dashboard', compact('stats', 'needVerification', 'chartData'));
        }

        // -----------------------------------------------------------
        // 3. DASHBOARD PIMPINAN (Pengawasan Eksekutif - Read Only)
        // -----------------------------------------------------------
        elseif ($user->hasRole('pimpinan')) {
            $stats = [
                'total'         => Complaint::count(),
                'menunggu'      => Complaint::where('status', 'menunggu')->count(),
                'diproses'      => Complaint::where('status', 'diproses')->count(),
                'terverifikasi' => Complaint::where('status', 'terverifikasi')->count(),
                'ditolak'       => Complaint::where('status', 'ditolak')->count(),
            ];

            $recentComplaints = Complaint::with(['user', 'category'])
                ->latest()
                ->take(10)
                ->get();

            return view('pimpinan.dashboard', compact('stats', 'recentComplaints', 'chartData'));
        }

        // -----------------------------------------------------------
        // 4. DASHBOARD MASYARAKAT (Pelapor Pengaduan)
        // -----------------------------------------------------------
        else {
            $complaints = Auth::user()->complaints()->with('category')->latest()->get();

            $stats = [
                'total'         => $complaints->count(),
                'menunggu'      => $complaints->where('status', 'menunggu')->count(),
                'diproses'      => $complaints->where('status', 'diproses')->count(),
                'terverifikasi' => $complaints->where('status', 'terverifikasi')->count(),
                'ditolak'       => $complaints->where('status', 'ditolak')->count(),
            ];

            return view('dashboard', compact('complaints', 'stats'));
        }
    }

    /**
     * Bangun data visualisasi grafik, tren, dan rekapitulasi data pengaduan.
     * Kompatibel dengan MySQL dan SQLite testing.
     */
    protected function buildChartData(?string $selectedYear = null): array
    {
        $currentYear = (int) date('Y');
        $currentMonth = (int) date('n');
        $selectedYear = (int) ($selectedYear ?: $currentYear);

        // Ambil komplain untuk tahun terpilih
        $yearComplaints = Complaint::whereYear('created_at', $selectedYear)->get(['id', 'status', 'category_id', 'created_at']);

        // Ambil seluruh tahun yang ada datanya
        $distinctYears = Complaint::selectRaw('created_at')->get()
            ->map(fn($c) => (int) $c->created_at->format('Y'))
            ->push($currentYear)
            ->unique()
            ->sortDesc()
            ->values()
            ->toArray();

        // 12 Bulan (Label & Data)
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $monthShortNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        $monthlyTotals = array_fill(1, 12, 0);
        $monthlyMenunggu = array_fill(1, 12, 0);
        $monthlyDiproses = array_fill(1, 12, 0);
        $monthlyTerverifikasi = array_fill(1, 12, 0);
        $monthlyDitolak = array_fill(1, 12, 0);

        foreach ($yearComplaints as $c) {
            $m = (int) $c->created_at->format('n');
            $monthlyTotals[$m]++;
            if ($c->status === 'menunggu') $monthlyMenunggu[$m]++;
            elseif ($c->status === 'diproses') $monthlyDiproses[$m]++;
            elseif ($c->status === 'terverifikasi') $monthlyTerverifikasi[$m]++;
            elseif ($c->status === 'ditolak') $monthlyDitolak[$m]++;
        }

        // Kalkulasi Tren (Bulan Berjalan vs Bulan Lalu)
        $thisMonthCount = $monthlyTotals[$currentMonth] ?? 0;
        $prevMonth = $currentMonth > 1 ? $currentMonth - 1 : 12;
        $prevMonthYear = $currentMonth > 1 ? $selectedYear : $selectedYear - 1;

        if ($currentMonth > 1) {
            $prevMonthCount = $monthlyTotals[$prevMonth] ?? 0;
        } else {
            $prevMonthCount = Complaint::whereYear('created_at', $prevMonthYear)
                ->whereMonth('created_at', 12)
                ->count();
        }

        $diff = $thisMonthCount - $prevMonthCount;
        if ($prevMonthCount == 0) {
            $percentChange = $thisMonthCount > 0 ? 100.0 : 0.0;
        } else {
            $percentChange = round((($thisMonthCount - $prevMonthCount) / $prevMonthCount) * 100, 1);
        }

        if ($diff > 0) {
            $direction = 'up';
            $trendLabel = "Naik +" . abs($percentChange) . "%";
            $trendDesc = "Meningkat " . abs($diff) . " laporan dibanding bulan sebelumnya";
        } elseif ($diff < 0) {
            $direction = 'down';
            $trendLabel = "Turun -" . abs($percentChange) . "%";
            $trendDesc = "Menurun " . abs($diff) . " laporan dibanding bulan sebelumnya";
        } else {
            $direction = 'stable';
            $trendLabel = "Statis (0%)";
            $trendDesc = "Stabil (jumlah laporan sama dengan bulan sebelumnya)";
        }

        $totalYear = $yearComplaints->count();
        $totalVerified = $yearComplaints->where('status', 'terverifikasi')->count();
        $totalDitolak = $yearComplaints->where('status', 'ditolak')->count();
        $completionRate = $totalYear > 0 ? round(($totalVerified / $totalYear) * 100, 1) : 0;
        $avgPerMonth = round($totalYear / 12, 1);

        // Kategori Terbanyak
        $categories = Category::all(['id', 'name']);
        $catCounts = [];
        foreach ($categories as $cat) {
            $count = $yearComplaints->where('category_id', $cat->id)->count();
            if ($count > 0) {
                $catCounts[$cat->name] = $count;
            }
        }
        arsort($catCounts);
        $topCategory = !empty($catCounts) ? array_key_first($catCounts) : 'Belum ada data';

        // Data Multi-Year (5 Tahun Terakhir)
        $last5Years = range($currentYear - 4, $currentYear);
        $yearlyData = [
            'labels' => [],
            'totals' => [],
            'terverifikasi' => [],
            'ditolak' => []
        ];
        $allComplaints = Complaint::all(['id', 'status', 'created_at']);
        foreach ($last5Years as $yr) {
            $yrComps = $allComplaints->filter(fn($c) => (int)$c->created_at->format('Y') === $yr);
            $yearlyData['labels'][] = (string) $yr;
            $yearlyData['totals'][] = $yrComps->count();
            $yearlyData['terverifikasi'][] = $yrComps->where('status', 'terverifikasi')->count();
            $yearlyData['ditolak'][] = $yrComps->where('status', 'ditolak')->count();
        }

        // Tabel Rekapitulasi Bulanan Siap Rapat
        $recapTable = [];
        for ($i = 1; $i <= 12; $i++) {
            $totalM = $monthlyTotals[$i];
            $verifM = $monthlyTerverifikasi[$i];
            $rateM = $totalM > 0 ? round(($verifM / $totalM) * 100, 1) : 0;

            $prevM = $i > 1 ? $monthlyTotals[$i - 1] : 0;
            $diffM = $totalM - $prevM;
            if ($i === 1) {
                $trendText = 'Awal Thn';
            } elseif ($diffM > 0) {
                $trendText = '▲ +' . $diffM;
            } elseif ($diffM < 0) {
                $trendText = '▼ ' . $diffM;
            } else {
                $trendText = '▬ 0';
            }

            $recapTable[] = [
                'month_num'      => $i,
                'month_name'     => $monthNames[$i],
                'month_short'    => $monthShortNames[$i],
                'total'          => $totalM,
                'menunggu'       => $monthlyMenunggu[$i],
                'diproses'       => $monthlyDiproses[$i],
                'terverifikasi'  => $verifM,
                'ditolak'        => $monthlyDitolak[$i],
                'completion_rate'=> $rateM,
                'trend'          => $trendText,
                'trend_diff'     => $diffM,
            ];
        }

        return [
            'distinctYears'       => $distinctYears,
            'selectedYear'        => $selectedYear,
            'monthLabels'         => array_values($monthShortNames),
            'monthFullNames'      => $monthNames,
            'monthlyTotals'       => array_values($monthlyTotals),
            'monthlyMenunggu'     => array_values($monthlyMenunggu),
            'monthlyDiproses'     => array_values($monthlyDiproses),
            'monthlyTerverifikasi'=> array_values($monthlyTerverifikasi),
            'monthlyDitolak'      => array_values($monthlyDitolak),
            'yearlyData'          => $yearlyData,
            'categoryDistribution'=> [
                'labels' => array_keys($catCounts),
                'data'   => array_values($catCounts),
            ],
            'recapTable'          => $recapTable,
            'trend' => [
                'direction'       => $direction,
                'label'           => $trendLabel,
                'desc'            => $trendDesc,
                'thisMonthCount'  => $thisMonthCount,
                'prevMonthCount'  => $prevMonthCount,
                'thisMonthName'   => $monthNames[$currentMonth],
                'prevMonthName'   => $monthNames[$prevMonth],
                'totalYear'       => $totalYear,
                'totalVerified'   => $totalVerified,
                'totalDitolak'    => $totalDitolak,
                'completionRate'  => $completionRate,
                'avgPerMonth'     => $avgPerMonth,
                'topCategory'     => $topCategory,
            ]
        ];
    }
}
