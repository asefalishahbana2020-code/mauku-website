<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Perk;
use App\Models\Review;
use App\Models\Service;
use App\Models\Stat;
use Illuminate\Database\Seeder;

/** Isi awal website Mauku. Aman dijalankan ulang: tabel yang sudah berisi dilewati. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->fill(Service::class, [
            ['name' => 'Body Massage', 'duration' => '60–120 menit', 'home_care' => true,
                'description' => 'Pijat seluruh badan dengan tekanan yang bisa diatur, untuk melepas pegal dan capek setelah aktivitas.'],
            ['name' => 'Hot Stone Massage', 'duration' => '90 menit', 'home_care' => true,
                'description' => 'Batu hangat membantu otot lebih rileks dan aliran darah lebih lancar. Cocok untuk badan yang kaku.'],
            ['name' => 'Pijat Ibu Hamil', 'duration' => '60–90 menit', 'home_care' => true,
                'description' => 'Ditangani terapis berpengalaman dengan posisi aman dan nyaman untuk bumil (usia kandungan 4 bulan ke atas).'],
            ['name' => 'Bekam & Body Treatment', 'duration' => '60–90 menit', 'home_care' => true,
                'description' => 'Bekam, lulur, dan perawatan tubuh dengan alat steril sekali pakai.'],
            ['name' => 'Kop Angin', 'duration' => '30–45 menit', 'home_care' => true,
                'description' => 'Membantu meredakan masuk angin dan badan meriang. Bisa dikombinasikan dengan body massage.'],
            ['name' => 'Kids Massage', 'duration' => '30–45 menit', 'home_care' => true,
                'description' => 'Pijat lembut untuk bayi dan anak: membantu tidur lebih nyenyak dan nafsu makan lebih baik.'],
            ['name' => 'Salon', 'duration' => 'Di store', 'home_care' => false,
                'description' => 'Hair cut, creambath, hair spa, dan perawatan rambut lainnya, khusus di store Mauku.'],
        ]);

        $this->fill(Perk::class, [
            ['title' => 'Free transport', 'subtitle' => 'Home care area Bekasi', 'icon' => 'truck'],
            ['title' => 'Khusus wanita & anak', 'subtitle' => 'Terapis wanita terlatih', 'icon' => 'heart'],
            ['title' => 'Peralatan lengkap', 'subtitle' => 'Bersih & higienis', 'icon' => 'shield'],
            ['title' => 'Buka setiap hari', 'subtitle' => 'Booking via WhatsApp', 'icon' => 'clock'],
            ['title' => 'Tanpa biaya booking', 'subtitle' => 'Bayar setelah treatment', 'icon' => 'wallet'],
            ['title' => 'Gratis reschedule', 'subtitle' => 'Hingga H-1', 'icon' => 'calendar'],
        ]);

        $this->fill(Faq::class, [
            ['question' => 'Apakah layanan home care ada biaya transport?', 'answer' => 'Gratis transport untuk area Bekasi. Di luar Bekasi, silakan tanyakan lewat WhatsApp.'],
            ['question' => 'Home care untuk siapa saja?', 'answer' => 'Home care khusus untuk wanita dan anak-anak, ditangani terapis wanita.'],
            ['question' => 'Apakah salon bisa home care?', 'answer' => 'Layanan salon hanya tersedia di store Mauku. Home care khusus layanan spa & pijat.'],
            ['question' => 'Bagaimana cara booking?', 'answer' => 'Tekan tombol WhatsApp di bawah layar, admin kami akan mengirim price list dan membantu memilih jadwal.'],
            ['question' => 'Apakah aman untuk ibu hamil?', 'answer' => 'Aman, untuk usia kandungan 4 bulan ke atas, dengan teknik dan posisi khusus ibu hamil.'],
            ['question' => 'Apakah bisa reschedule?', 'answer' => 'Bisa, gratis. Kabari kami lewat WhatsApp minimal 3 jam sebelum jadwal.'],
        ]);

        $this->fill(Review::class, [
            ['name' => 'Rina', 'time_label' => '2 minggu lalu', 'body' => 'Terapisnya ramah dan pijatannya pas. Home care tepat waktu, rumah tetap rapi.'],
            ['name' => 'Dewi', 'time_label' => '1 bulan lalu', 'body' => 'Pijat ibu hamil di sini bikin badan enteng. Terapisnya sabar dan hati-hati.'],
            ['name' => 'Sarah', 'time_label' => '1 bulan lalu', 'body' => 'Anak saya jadi tidur nyenyak setelah kids massage. Pasti langganan.'],
        ]);

        $this->fill(Stat::class, [
            ['value' => '500+', 'label' => 'Ulasan pelanggan'],
            ['value' => '4,9', 'label' => 'Rating rata-rata'],
            ['value' => '7', 'label' => 'Layanan utama'],
            ['value' => '0', 'label' => 'Biaya transport area Bekasi'],
        ]);
    }

    private function fill(string $model, array $rows): void
    {
        if ($model::query()->exists()) {
            return;
        }
        foreach ($rows as $i => $row) {
            $model::create($row + ['sort' => $i + 1, 'is_active' => true]);
        }
    }
}
