<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\News;
use App\Models\Complaint;
use App\Models\Category;
use Illuminate\Support\Facades\Cache;

class LandingController extends Controller
{
    public function index()
    {
        // 1. Cache galeri & berita selama 10 menit untuk mempercepat response beranda
        $galleries = Cache::remember('landing_galleries', 600, function () {
            return Gallery::select('id', 'title', 'description', 'image_path')
                ->latest()
                ->take(8)
                ->get();
        });

        $news = Cache::remember('landing_news', 600, function () {
            return News::select('id', 'title', 'content', 'image_path', 'created_at')
                ->latest()
                ->take(12)
                ->get();
        });

        // 2. Cache Statistik Publik Agregat Pengaduan (Aman, Tanpa Data Pribadi Pelapor)
        $stats = Cache::remember('landing_public_stats', 300, function () {
            $currentYear = (int) date('Y');
            $currentMonth = (int) date('n');

            $totalComplaints = Complaint::count();
            $totalTerverifikasi = Complaint::where('status', 'terverifikasi')->count();
            $totalDiproses = Complaint::where('status', 'diproses')->count();
            $totalMenunggu = Complaint::where('status', 'menunggu')->count();
            $totalDitolak = Complaint::where('status', 'ditolak')->count();

            // Rincian Berdasarkan Kategori Kasus
            $categories = Category::all(['id', 'name']);
            $categoryCounts = [];
            foreach ($categories as $cat) {
                $count = Complaint::where('category_id', $cat->id)->count();
                $percentage = $totalComplaints > 0 ? round(($count / $totalComplaints) * 100, 1) : 0;
                $categoryCounts[] = [
                    'id'         => $cat->id,
                    'name'       => $cat->name,
                    'count'      => $count,
                    'percentage' => $percentage,
                ];
            }

            // Urutkan dari jumlah terbanyak
            usort($categoryCounts, fn($a, $b) => $b['count'] <=> $a['count']);

            // Kategori dengan frekuensi tertinggi
            $topCategory = !empty($categoryCounts) && $categoryCounts[0]['count'] > 0
                ? $categoryCounts[0]
                : null;

            // Tren Bulanan Tahun Berjalan
            $monthShortNames = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
            ];
            $monthNames = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
            ];

            $monthlyTrend = array_fill(1, 12, 0);
            $yearComplaints = Complaint::whereYear('created_at', $currentYear)->get(['id', 'created_at']);
            foreach ($yearComplaints as $c) {
                $m = (int) $c->created_at->format('n');
                $monthlyTrend[$m]++;
            }

            // Fluktuasi Tren: Bulan Ini vs Bulan Lalu
            $thisMonthCount = $monthlyTrend[$currentMonth] ?? 0;
            $prevMonth = $currentMonth > 1 ? $currentMonth - 1 : 12;
            $prevMonthYear = $currentMonth > 1 ? $currentYear : $currentYear - 1;

            if ($currentMonth > 1) {
                $prevMonthCount = $monthlyTrend[$prevMonth] ?? 0;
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
                $trendDirection = 'up';
                $trendArrow = '▲';
                $trendClass = 'trend-up';
                $trendLabel = 'Naik +' . abs($percentChange) . '%';
                $trendDesc = 'Meningkat ' . abs($diff) . ' aduan dibanding bulan lalu';
            } elseif ($diff < 0) {
                $trendDirection = 'down';
                $trendArrow = '▼';
                $trendClass = 'trend-down';
                $trendLabel = 'Turun -' . abs($percentChange) . '%';
                $trendDesc = 'Menurun ' . abs($diff) . ' aduan dibanding bulan lalu';
            } else {
                $trendDirection = 'stable';
                $trendArrow = '▬';
                $trendClass = 'trend-stable';
                $trendLabel = 'Statis (0%)';
                $trendDesc = 'Stabil sama dengan bulan lalu';
            }

            return [
                'totalComplaints'    => $totalComplaints,
                'totalTerverifikasi' => $totalTerverifikasi,
                'totalDiproses'      => $totalDiproses,
                'totalMenunggu'      => $totalMenunggu,
                'totalDitolak'       => $totalDitolak,
                'categoryCounts'     => $categoryCounts,
                'topCategory'        => $topCategory,
                'currentYear'        => $currentYear,
                'thisMonthName'      => $monthNames[$currentMonth],
                'prevMonthName'      => $monthNames[$prevMonth],
                'thisMonthCount'     => $thisMonthCount,
                'prevMonthCount'     => $prevMonthCount,
                'trendDirection'     => $trendDirection,
                'trendArrow'         => $trendArrow,
                'trendClass'         => $trendClass,
                'trendLabel'         => $trendLabel,
                'trendDesc'          => $trendDesc,
                'monthLabels'        => array_values($monthShortNames),
                'monthlyValues'      => array_values($monthlyTrend),
            ];
        });
        
        return view('welcome', compact('galleries', 'news', 'stats'));
    }
}
