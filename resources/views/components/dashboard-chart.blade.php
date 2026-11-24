@props(['chartData'])

<div x-data="dashboardChartComponent({{ json_encode($chartData) }})" class="space-y-6">

    {{-- 1. EXECUTIVE KPI & TREND METRIC CARDS --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

        {{-- KPI 1: INDIKATOR TREN BULANAN --}}
        <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Tren Bulan Berjalan</span>
                @if($chartData['trend']['direction'] === 'up')
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-black bg-rose-50 text-rose-700 border border-rose-200">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                        {{ $chartData['trend']['label'] }}
                    </span>
                @elseif($chartData['trend']['direction'] === 'down')
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-black bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 17h8m0 0v-8m0 8l-8-8-4 4-6-6"></path></svg>
                        {{ $chartData['trend']['label'] }}
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-black bg-blue-50 text-blue-700 border border-blue-200">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 12h14"></path></svg>
                        {{ $chartData['trend']['label'] }}
                    </span>
                @endif
            </div>

            <div class="mt-3 flex items-baseline gap-2">
                <h3 class="text-3xl font-black text-slate-900">{{ $chartData['trend']['thisMonthCount'] }}</h3>
                <span class="text-xs text-slate-500">laporan masuk</span>
            </div>

            <p class="mt-2 text-xs text-slate-500 leading-relaxed">
                {{ $chartData['trend']['thisMonthName'] }} vs {{ $chartData['trend']['prevMonthName'] }} ({{ $chartData['trend']['prevMonthCount'] }} lap).
                <span class="block text-[11px] font-medium text-slate-600 mt-0.5">{{ $chartData['trend']['desc'] }}</span>
            </p>
        </div>

        {{-- KPI 2: TOTAL REKAP TAHUNAN --}}
        <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Aduan {{ $chartData['selectedYear'] }}</span>
                <span class="p-2 bg-blue-50 text-blue-700 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                </span>
            </div>

            <div class="mt-3 flex items-baseline gap-2">
                <h3 class="text-3xl font-black text-slate-900">{{ $chartData['trend']['totalYear'] }}</h3>
                <span class="text-xs text-slate-500">sepanjang tahun</span>
            </div>

            <div class="mt-2 text-xs text-slate-500 flex items-center justify-between border-t border-slate-100 pt-2">
                <span>Rata-rata bulanan:</span>
                <span class="font-bold text-slate-800">{{ $chartData['trend']['avgPerMonth'] }} lap/bln</span>
            </div>
        </div>

        {{-- KPI 3: TINGKAT EFISIENSI VERIFIKASI (LOLOS APIP) --}}
        <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Tingkat Verifikasi</span>
                <span class="p-2 bg-emerald-50 text-emerald-700 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </span>
            </div>

            <div class="mt-3 flex items-baseline gap-2">
                <h3 class="text-3xl font-black text-emerald-700">{{ $chartData['trend']['completionRate'] }}%</h3>
                <span class="text-xs text-slate-500">efektivitas</span>
            </div>

            <div class="mt-2 text-xs text-slate-500 flex items-center justify-between border-t border-slate-100 pt-2">
                <span>Lolos verifikasi:</span>
                <span class="font-bold text-emerald-800">{{ $chartData['trend']['totalVerified'] }} dari {{ $chartData['trend']['totalYear'] }} lap</span>
            </div>
        </div>

        {{-- KPI 4: KATEGORI PALING SERING DILAPORKAN --}}
        <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Kasus Terbanyak</span>
                <span class="p-2 bg-amber-50 text-amber-700 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </span>
            </div>

            <div class="mt-3">
                <h3 class="text-base font-bold text-slate-900 truncate" title="{{ $chartData['trend']['topCategory'] }}">
                    {{ $chartData['trend']['topCategory'] }}
                </h3>
                <span class="text-xs text-slate-500">fokus telaah & audit utama</span>
            </div>

            <div class="mt-2 text-xs text-slate-500 flex items-center justify-between border-t border-slate-100 pt-2">
                <span>Status ditolak:</span>
                <span class="font-bold text-rose-700">{{ $chartData['trend']['totalDitolak'] }} laporan</span>
            </div>
        </div>

    </div>

    {{-- 2. PANEL VISUALISASI UTAMA & FILTER RENTANG WAKTU --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">

        {{-- HEADER FILTER & TAB KONTROL --}}
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            
            {{-- Kiri: Judul & Keterangan Rapat --}}
            <div>
                <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                    </svg>
                    Visualisasi & Rekapitulasi Data Pengaduan
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Grafik pemantauan berkala bulanan dan tahunan untuk kebutuhan rapat evaluasi dan laporan akuntabilitas APIP.
                </p>
            </div>

            {{-- Kanan: Filter Rentang Waktu & Mode Tampilan --}}
            <div class="flex flex-wrap items-center gap-2.5">

                {{-- Dropdown Filter Tahun --}}
                <div class="flex items-center gap-1.5 bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 shadow-sm">
                    <span class="text-xs text-slate-500 font-semibold">Tahun:</span>
                    <select x-model="selectedYear"
                            @change="changeYear($event.target.value)"
                            class="text-xs font-bold text-slate-800 bg-transparent border-0 p-0 focus:ring-0 cursor-pointer">
                        @foreach($chartData['distinctYears'] as $yr)
                            <option value="{{ $yr }}" {{ $chartData['selectedYear'] == $yr ? 'selected' : '' }}>
                                {{ $yr }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Tab Pilihan Grafik --}}
                <div class="inline-flex rounded-lg bg-slate-200/70 p-0.5 text-xs font-bold text-slate-600">
                    <button type="button"
                            @click="setTab('monthly')"
                            :class="activeTab === 'monthly' ? 'bg-white text-blue-700 shadow-sm' : 'hover:text-slate-900'"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Tren Bulanan</span>
                    </button>
                    <button type="button"
                            @click="setTab('yearly')"
                            :class="activeTab === 'yearly' ? 'bg-white text-blue-700 shadow-sm' : 'hover:text-slate-900'"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Tren Tahunan</span>
                    </button>
                    <button type="button"
                            @click="setTab('composition')"
                            :class="activeTab === 'composition' ? 'bg-white text-blue-700 shadow-sm' : 'hover:text-slate-900'"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                        <span>Komposisi Kasus</span>
                    </button>
                </div>

                {{-- Tombol Toggle Tabel Rekapitulasi Rapat --}}
                <button type="button"
                        @click="showTable = !showTable"
                        :class="showTable ? 'bg-blue-50 text-blue-700 border-blue-300' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 border rounded-lg text-xs font-bold transition shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    <span x-text="showTable ? 'Tutup Tabel' : 'Tabel Rekap Rapat'"></span>
                </button>

                {{-- Tombol Cetak / Simpan Rekap --}}
                <button type="button"
                        @click="window.print()"
                        title="Cetak atau simpan grafik untuk bahan rapat"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-bold transition shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    <span>Cetak Rekap</span>
                </button>

            </div>

        </div>

        {{-- AREA CANVAS GRAFIK --}}
        <div class="p-6">

            {{-- TAB 1: GRAFIK TREN BULANAN --}}
            <div x-show="activeTab === 'monthly'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 gap-2">
                    <div>
                        <h4 class="font-bold text-slate-800 text-sm">Fluktuasi Laporan Pengaduan Tahun {{ $chartData['selectedYear'] }} (Per Bulan)</h4>
                        <p class="text-xs text-slate-500">Garis biru menunjukkan total aduan masuk, diagram batang menunjukkan status telaah APIP.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        <span class="flex items-center gap-1.5 text-slate-600 font-medium">
                            <span class="w-3 h-3 rounded-full bg-blue-600 inline-block"></span> Total Masuk
                        </span>
                        <span class="flex items-center gap-1.5 text-slate-600 font-medium">
                            <span class="w-3 h-3 rounded-full bg-amber-400 inline-block"></span> Menunggu
                        </span>
                        <span class="flex items-center gap-1.5 text-slate-600 font-medium">
                            <span class="w-3 h-3 rounded-full bg-sky-500 inline-block"></span> Diproses
                        </span>
                        <span class="flex items-center gap-1.5 text-slate-600 font-medium">
                            <span class="w-3 h-3 rounded-full bg-emerald-500 inline-block"></span> Terverifikasi
                        </span>
                        <span class="flex items-center gap-1.5 text-slate-600 font-medium">
                            <span class="w-3 h-3 rounded-full bg-rose-500 inline-block"></span> Ditolak
                        </span>
                    </div>
                </div>

                <div class="relative w-full" style="height: 350px;">
                    <canvas id="monthlyChartCanvas"></canvas>
                </div>
            </div>

            {{-- TAB 2: GRAFIK TREN TAHUNAN --}}
            <div x-show="activeTab === 'yearly'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" style="display: none;">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 gap-2">
                    <div>
                        <h4 class="font-bold text-slate-800 text-sm">Tren Komparasi Multi-Tahun (5 Tahun Terakhir)</h4>
                        <p class="text-xs text-slate-500">Membandingkan total volume laporan masuk terhadap efektivitas verifikasi tahunan.</p>
                    </div>
                    <div class="flex items-center gap-3 text-xs">
                        <span class="flex items-center gap-1.5 text-slate-600 font-medium">
                            <span class="w-3 h-3 rounded bg-blue-600 inline-block"></span> Total Laporan Masuk
                        </span>
                        <span class="flex items-center gap-1.5 text-slate-600 font-medium">
                            <span class="w-3 h-3 rounded bg-emerald-500 inline-block"></span> Terverifikasi Lolos
                        </span>
                        <span class="flex items-center gap-1.5 text-slate-600 font-medium">
                            <span class="w-3 h-3 rounded bg-rose-500 inline-block"></span> Laporan Ditolak
                        </span>
                    </div>
                </div>

                <div class="relative w-full" style="height: 350px;">
                    <canvas id="yearlyChartCanvas"></canvas>
                </div>
            </div>

            {{-- TAB 3: KOMPOSISI KASUS & KATEGORI --}}
            <div x-show="activeTab === 'composition'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" style="display: none;">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                    {{-- Proporsi Status --}}
                    <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200">
                        <h4 class="font-bold text-slate-800 text-sm mb-1">Proporsi Status Penanganan (Tahun {{ $chartData['selectedYear'] }})</h4>
                        <p class="text-xs text-slate-500 mb-4">Persentase pembagian status laporan pada tahun terpilih.</p>
                        <div class="relative flex items-center justify-center" style="height: 280px;">
                            <canvas id="statusDoughnutCanvas"></canvas>
                        </div>
                    </div>

                    {{-- Distribusi Berdasarkan Kategori Kasus --}}
                    <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200">
                        <h4 class="font-bold text-slate-800 text-sm mb-1">Klasifikasi Kategori Pengaduan Terbanyak</h4>
                        <p class="text-xs text-slate-500 mb-4">Sebaran kasus korupsi dan pelanggaran yang dilaporkan masyarakat.</p>
                        <div class="relative flex items-center justify-center" style="height: 280px;">
                            <canvas id="categoryBarCanvas"></canvas>
                        </div>
                    </div>

                </div>
            </div>

            {{-- 3. TABEL REKAPITULASI SIAP RAPAT (TOGGLE) --}}
            <div x-show="showTable" x-transition:enter="transition ease-out duration-300" class="mt-6 pt-6 border-t border-slate-200">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h4 class="font-bold text-slate-900 text-sm flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            Tabel Rekapitulasi Rapat APIP (Tahun {{ $chartData['selectedYear'] }})
                        </h4>
                        <p class="text-xs text-slate-500">Data matrikulasi bulanan lengkap siap pakai tanpa rekapitulasi manual.</p>
                    </div>
                    <span class="text-[11px] font-mono text-slate-500">Unit: Laporan Kasus</span>
                </div>

                <div class="overflow-x-auto rounded-lg border border-slate-200 shadow-sm">
                    <table class="w-full text-xs text-left text-slate-700">
                        <thead class="text-[11px] text-slate-800 uppercase bg-slate-100/80 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-2.5 font-bold">Bulan</th>
                                <th class="px-4 py-2.5 font-bold text-center">Total Masuk</th>
                                <th class="px-3 py-2.5 font-bold text-center text-amber-800">Menunggu</th>
                                <th class="px-3 py-2.5 font-bold text-center text-blue-800">Diproses</th>
                                <th class="px-3 py-2.5 font-bold text-center text-emerald-800">Terverifikasi</th>
                                <th class="px-3 py-2.5 font-bold text-center text-rose-800">Ditolak</th>
                                <th class="px-4 py-2.5 font-bold text-center">% Lolos Verifikasi</th>
                                <th class="px-4 py-2.5 font-bold text-center">Fluktuasi Bulanan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach($chartData['recapTable'] as $row)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-2 font-bold text-slate-900">{{ $row['month_name'] }}</td>
                                    <td class="px-4 py-2 text-center font-black text-slate-900 bg-slate-50/50">{{ $row['total'] }}</td>
                                    <td class="px-3 py-2 text-center text-amber-700">{{ $row['menunggu'] }}</td>
                                    <td class="px-3 py-2 text-center text-blue-700">{{ $row['diproses'] }}</td>
                                    <td class="px-3 py-2 text-center font-bold text-emerald-700">{{ $row['terverifikasi'] }}</td>
                                    <td class="px-3 py-2 text-center text-rose-700">{{ $row['ditolak'] }}</td>
                                    <td class="px-4 py-2 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold {{ $row['completion_rate'] > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'text-slate-400' }}">
                                            {{ $row['completion_rate'] }}%
                                        </span>
                                    </td>
                                    <td class="px-4 py-2 text-center font-mono text-[11px]">
                                        @if($row['trend_diff'] > 0)
                                            <span class="text-rose-600 font-bold">{{ $row['trend'] }}</span>
                                        @elseif($row['trend_diff'] < 0)
                                            <span class="text-emerald-600 font-bold">{{ $row['trend'] }}</span>
                                        @else
                                            <span class="text-slate-400">{{ $row['trend'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-100 font-black text-slate-900 border-t-2 border-slate-300">
                            <tr>
                                <td class="px-4 py-2.5 uppercase">TOTAL {{ $chartData['selectedYear'] }}</td>
                                <td class="px-4 py-2.5 text-center text-blue-800 text-sm font-black">{{ $chartData['trend']['totalYear'] }}</td>
                                <td class="px-3 py-2.5 text-center">{{ array_sum($chartData['monthlyMenunggu']) }}</td>
                                <td class="px-3 py-2.5 text-center">{{ array_sum($chartData['monthlyDiproses']) }}</td>
                                <td class="px-3 py-2.5 text-center text-emerald-800">{{ $chartData['trend']['totalVerified'] }}</td>
                                <td class="px-3 py-2.5 text-center text-rose-800">{{ $chartData['trend']['totalDitolak'] }}</td>
                                <td class="px-4 py-2.5 text-center text-emerald-800 text-sm">{{ $chartData['trend']['completionRate'] }}%</td>
                                <td class="px-4 py-2.5 text-center text-slate-500 font-normal">Rata-rata: {{ $chartData['trend']['avgPerMonth'] }}/bln</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

        </div>

    </div>

</div>

{{-- SCRIPT INISIALISASI CHART.JS --}}
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
<script>
function dashboardChartComponent(chartData) {
    return {
        activeTab: 'monthly',
        showTable: false,
        selectedYear: chartData.selectedYear,
        monthlyChartInstance: null,
        yearlyChartInstance: null,
        statusChartInstance: null,
        categoryChartInstance: null,

        init() {
            this.$nextTick(() => {
                this.renderMonthlyChart();
            });
        },

        changeYear(year) {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('year', year);
            window.location.href = currentUrl.toString();
        },

        setTab(tab) {
            this.activeTab = tab;
            this.$nextTick(() => {
                if (tab === 'monthly' && !this.monthlyChartInstance) {
                    this.renderMonthlyChart();
                } else if (tab === 'yearly' && !this.yearlyChartInstance) {
                    this.renderYearlyChart();
                } else if (tab === 'composition' && !this.statusChartInstance) {
                    this.renderCompositionCharts();
                }
            });
        },

        renderMonthlyChart() {
            const ctx = document.getElementById('monthlyChartCanvas');
            if (!ctx) return;

            if (this.monthlyChartInstance) {
                this.monthlyChartInstance.destroy();
            }

            this.monthlyChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: chartData.monthLabels,
                    datasets: [
                        {
                            type: 'line',
                            label: 'Tren Total Aduan',
                            data: chartData.monthlyTotals,
                            borderColor: '#2563eb', // Blue 600
                            backgroundColor: 'rgba(37, 99, 235, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.35,
                            pointBackgroundColor: '#1d4ed8',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: 4.5,
                            pointHoverRadius: 6.5,
                            order: 1
                        },
                        {
                            label: 'Terverifikasi (Lolos)',
                            data: chartData.monthlyTerverifikasi,
                            backgroundColor: '#10b981', // Emerald 500
                            borderRadius: 4,
                            order: 2
                        },
                        {
                            label: 'Diproses',
                            data: chartData.monthlyDiproses,
                            backgroundColor: '#0ea5e9', // Sky 500
                            borderRadius: 4,
                            order: 3
                        },
                        {
                            label: 'Menunggu',
                            data: chartData.monthlyMenunggu,
                            backgroundColor: '#f59e0b', // Amber 500
                            borderRadius: 4,
                            order: 4
                        },
                        {
                            label: 'Ditolak',
                            data: chartData.monthlyDitolak,
                            backgroundColor: '#f43f5e', // Rose 500
                            borderRadius: 4,
                            order: 5
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleFont: { size: 12, weight: 'bold' },
                            bodyFont: { size: 11 },
                            padding: 10,
                            cornerRadius: 8,
                            mode: 'index',
                            intersect: false
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 11, weight: '600' }, color: '#64748b' }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1,
                                font: { size: 11 },
                                color: '#64748b'
                            },
                            grid: { color: '#f1f5f9' }
                        }
                    }
                }
            });
        },

        renderYearlyChart() {
            const ctx = document.getElementById('yearlyChartCanvas');
            if (!ctx) return;

            if (this.yearlyChartInstance) {
                this.yearlyChartInstance.destroy();
            }

            this.yearlyChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: chartData.yearlyData.labels,
                    datasets: [
                        {
                            label: 'Total Aduan Masuk',
                            data: chartData.yearlyData.totals,
                            backgroundColor: '#3b82f6',
                            borderRadius: 6
                        },
                        {
                            label: 'Terverifikasi (Lolos)',
                            data: chartData.yearlyData.terverifikasi,
                            backgroundColor: '#10b981',
                            borderRadius: 6
                        },
                        {
                            label: 'Ditolak',
                            data: chartData.yearlyData.ditolak,
                            backgroundColor: '#f43f5e',
                            borderRadius: 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 8
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 12, weight: 'bold' }, color: '#334155' }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, color: '#64748b' },
                            grid: { color: '#f1f5f9' }
                        }
                    }
                }
            });
        },

        renderCompositionCharts() {
            // 1. Doughnut Status
            const ctxStatus = document.getElementById('statusDoughnutCanvas');
            if (ctxStatus) {
                if (this.statusChartInstance) this.statusChartInstance.destroy();

                const totalMenunggu = chartData.monthlyMenunggu.reduce((a, b) => a + b, 0);
                const totalDiproses = chartData.monthlyDiproses.reduce((a, b) => a + b, 0);
                const totalTerverifikasi = chartData.monthlyTerverifikasi.reduce((a, b) => a + b, 0);
                const totalDitolak = chartData.monthlyDitolak.reduce((a, b) => a + b, 0);

                this.statusChartInstance = new Chart(ctxStatus, {
                    type: 'doughnut',
                    data: {
                        labels: ['Terverifikasi', 'Diproses', 'Menunggu', 'Ditolak'],
                        datasets: [{
                            data: [totalTerverifikasi, totalDiproses, totalMenunggu, totalDitolak],
                            backgroundColor: ['#10b981', '#0ea5e9', '#f59e0b', '#f43f5e'],
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { font: { size: 11, weight: '600' }, padding: 12 }
                            }
                        },
                        cutout: '65%'
                    }
                });
            }

            // 2. Horizontal Bar Category
            const ctxCat = document.getElementById('categoryBarCanvas');
            if (ctxCat) {
                if (this.categoryChartInstance) this.categoryChartInstance.destroy();

                const catLabels = chartData.categoryDistribution.labels;
                const catData = chartData.categoryDistribution.data;

                this.categoryChartInstance = new Chart(ctxCat, {
                    type: 'bar',
                    data: {
                        labels: catLabels.length > 0 ? catLabels : ['Belum Ada Data'],
                        datasets: [{
                            label: 'Jumlah Pengaduan',
                            data: catData.length > 0 ? catData : [0],
                            backgroundColor: '#6366f1', // Indigo 500
                            borderRadius: 6
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: { stepSize: 1, color: '#64748b' },
                                grid: { color: '#f1f5f9' }
                            },
                            y: {
                                ticks: { font: { size: 11, weight: 'bold' }, color: '#334155' }
                            }
                        }
                    }
                });
            }
        }
    };
}
</script>

