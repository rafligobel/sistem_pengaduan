<?php

namespace App\Services;

use App\Models\Complaint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Format nomor HP Indonesia menjadi format internasional tanpa simbol '+' (contoh: 6281234567890).
     */
    public static function formatNumber(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        // Hapus karakter non-digit
        $cleaned = preg_replace('/[^0-9]/', '', $phone);

        if (empty($cleaned)) {
            return null;
        }

        // Jika diawali 08..., ubah menjadi 628...
        if (str_starts_with($cleaned, '0')) {
            $cleaned = '62' . substr($cleaned, 1);
        }
        // Jika diawali 8..., tambahkan 62 di depannya
        elseif (str_starts_with($cleaned, '8')) {
            $cleaned = '62' . $cleaned;
        }

        return $cleaned;
    }

    /**
     * Kirim pesan teks melalui WhatsApp Gateway yang dikonfigurasikan.
     * Menggunakan try-catch agar kegagalan jaringan gateway tidak menggagalkan proses sistem.
     */
    public static function send(?string $targetPhone, string $message): bool
    {
        $enabled = config('services.whatsapp.enabled', true);
        if (!$enabled) {
            return false;
        }

        $formattedTarget = self::formatNumber($targetPhone);
        if (empty($formattedTarget) || strlen($formattedTarget) < 10) {
            Log::info("WhatsAppService: Nomor telepon pelapor tidak valid atau kosong: '{$targetPhone}'");
            return false;
        }

        $driver = config('services.whatsapp.driver', 'fonnte');
        $apiToken = config('services.whatsapp.api_token', '');
        $apiUrl = config('services.whatsapp.api_url', 'https://api.fonnte.com/send');

        // Jika token belum diisi atau driver diset 'log', catat ke file log (Mode Simulasi / Development)
        if (empty($apiToken) || $driver === 'log') {
            Log::info("[WhatsApp Notification - SIMULASI/LOG] Target: {$formattedTarget} | Pesan:\n{$message}");
            return true;
        }

        try {
            if ($driver === 'fonnte') {
                $response = Http::withHeaders([
                    'Authorization' => $apiToken,
                ])->timeout(8)->post($apiUrl, [
                    'target'  => $formattedTarget,
                    'message' => $message,
                ]);

                if ($response->successful()) {
                    Log::info("WhatsAppService: Notifikasi berhasil terkirim via Fonnte ke {$formattedTarget}");
                    return true;
                } else {
                    Log::warning("WhatsAppService: Gagal kirim Fonnte ke {$formattedTarget} [HTTP {$response->status()}]: {$response->body()}");
                    return false;
                }
            } elseif ($driver === 'wablas') {
                $response = Http::withHeaders([
                    'Authorization' => $apiToken,
                ])->timeout(8)->post($apiUrl, [
                    'phone'   => $formattedTarget,
                    'message' => $message,
                ]);

                if ($response->successful()) {
                    Log::info("WhatsAppService: Notifikasi berhasil terkirim via Wablas ke {$formattedTarget}");
                    return true;
                } else {
                    Log::warning("WhatsAppService: Gagal kirim Wablas ke {$formattedTarget} [HTTP {$response->status()}]: {$response->body()}");
                    return false;
                }
            } else {
                // Driver Generic Webhook HTTP Post
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $apiToken,
                ])->timeout(8)->post($apiUrl, [
                    'to'      => $formattedTarget,
                    'message' => $message,
                ]);

                return $response->successful();
            }
        } catch (\Throwable $e) {
            Log::error("WhatsAppService Exception: " . $e->getMessage());
            return false;
        }
    }

    /**
     * 1. Notifikasi Saat Pengaduan Baru Berhasil Dikirim (Penerbitan Nomor Tiket).
     */
    public static function sendComplaintCreatedNotification(Complaint $complaint): bool
    {
        $complaint->loadMissing(['user', 'category']);
        $reporterPhone = $complaint->user?->phone;
        $reporterName = $complaint->user?->name ?? 'Masyarakat Pelapor';
        $categoryName = $complaint->category?->name ?? 'Umum';
        $trackingUrl = url('/status/' . $complaint->token);
        $waktu = $complaint->created_at ? $complaint->created_at->format('d M Y, H:i') . ' WITA' : now()->format('d M Y, H:i') . ' WITA';

        $message = "🏛️ *INSPEKTORAT DAERAH KOTA GORONTALO*\n"
                 . "*Sistem Informasi Pengaduan Korupsi (SI-ADUAN)*\n"
                 . "--------------------------------------------------\n"
                 . "Yth. *{$reporterName}*,\n\n"
                 . "Terima kasih atas kepedulian dan partisipasi Anda dalam pencegahan tindak pidana korupsi. Laporan pengaduan Anda telah *BERHASIL KAMI TERIMA* dengan rincian:\n\n"
                 . "📋 *Nomor Tiket :* `{$complaint->token}`\n"
                 . "📂 *Kategori    :* {$categoryName}\n"
                 . "📅 *Waktu Masuk :* {$waktu}\n"
                 . "⚙️ *Status Awal :* Menunggu Telaah Admin\n\n"
                 . "Simpan *Nomor Tiket* di atas untuk melacak perkembangan tindak lanjut pengaduan Anda secara berkala.\n\n"
                 . "🔗 *Tautan Pelacakan Status Langsung:*\n"
                 . "{$trackingUrl}\n\n"
                 . "_Kerahasiaan identitas dan data pribadi Anda dijamin sepenuhnya sesuai asas Whistleblower Protection._\n\n"
                 . "Salam integritas,\n"
                 . "*Tim APIP Inspektorat Kota Gorontalo*";

        return self::send($reporterPhone, $message);
    }

    /**
     * 2. Notifikasi Saat Status Pengaduan Berubah (Diproses / Terverifikasi / Ditolak).
     */
    public static function sendComplaintStatusUpdatedNotification(Complaint $complaint, ?string $note = null): bool
    {
        $complaint->loadMissing(['user', 'category']);
        $reporterPhone = $complaint->user?->phone;
        $reporterName = $complaint->user?->name ?? 'Masyarakat Pelapor';
        $trackingUrl = url('/status/' . $complaint->token);
        $waktu = now()->format('d M Y, H:i') . ' WITA';

        $statusLabels = [
            'menunggu'      => '⏳ MENUNGGU (Dalam Antrean Telaah)',
            'diproses'      => '⚙️ DIPROSES (Diteruskan ke Tim Verifikator)',
            'terverifikasi' => '✅ TERVERIFIKASI (Lolos Uji Substantif & Selesai)',
            'ditolak'       => '❌ DITOLAK (Tidak Memenuhi Syarat / Bukti Tidak Cukup)',
        ];

        $statusText = $statusLabels[$complaint->status] ?? strtoupper($complaint->status);

        $message = "🏛️ *INSPEKTORAT DAERAH KOTA GORONTALO*\n"
                 . "*Pembaruan Status Laporan Pengaduan (SI-ADUAN)*\n"
                 . "--------------------------------------------------\n"
                 . "Yth. *{$reporterName}*,\n\n"
                 . "Disampaikan bahwa laporan pengaduan Anda telah mengalami pembaruan status penanganan:\n\n"
                 . "📋 *Nomor Tiket   :* `{$complaint->token}`\n"
                 . "🔄 *Status Terkini :* *{$statusText}*\n"
                 . "📅 *Waktu Update   :* {$waktu}\n";

        if (!empty($note)) {
            $message .= "\n📝 *Catatan Resmi Petugas:*\n"
                      . "\"{$note}\"\n";
        }

        if ($complaint->status === 'terverifikasi') {
            $pdfUrl = url('/complaints/' . $complaint->id . '/pdf');
            $message .= "\n📄 Dokumen bukti hasil verifikasi resmi telah diterbitkan dan dapat diunduh melalui tautan sistem.\n";
        }

        $message .= "\n🔗 *Lihat Rincian Status Lengkap:*\n"
                 . "{$trackingUrl}\n\n"
                 . "Terima kasih telah bersama-sama mewujudkan tata kelola pemerintahan yang bersih dan akuntabel.\n\n"
                 . "Salam integritas,\n"
                 . "*Tim APIP Inspektorat Kota Gorontalo*";

        return self::send($reporterPhone, $message);
    }

    /**
     * 3. Notifikasi Saat Admin / Petugas Mengirimkan Tanggapan Resmi.
     */
    public static function sendComplaintResponseNotification(Complaint $complaint, string $responseText): bool
    {
        $complaint->loadMissing(['user']);
        $reporterPhone = $complaint->user?->phone;
        $reporterName = $complaint->user?->name ?? 'Masyarakat Pelapor';
        $trackingUrl = url('/status/' . $complaint->token);
        $waktu = now()->format('d M Y, H:i') . ' WITA';

        $message = "🏛️ *INSPEKTORAT DAERAH KOTA GORONTALO*\n"
                 . "*Tanggapan Resmi Pengaduan (SI-ADUAN)*\n"
                 . "--------------------------------------------------\n"
                 . "Yth. *{$reporterName}*,\n\n"
                 . "Terdapat tanggapan / tindak lanjut resmi terbaru dari petugas Inspektorat untuk pengaduan Anda:\n\n"
                 . "📋 *Nomor Tiket :* `{$complaint->token}`\n"
                 . "📅 *Waktu Masuk :* {$waktu}\n\n"
                 . "💬 *Isi Tanggapan Resmi:*\n"
                 . "\"{$responseText}\"\n\n"
                 . "🔗 *Pantau Perkembangan Selengkapnya:*\n"
                 . "{$trackingUrl}\n\n"
                 . "Salam integritas,\n"
                 . "*Tim APIP Inspektorat Kota Gorontalo*";

        return self::send($reporterPhone, $message);
    }
}
