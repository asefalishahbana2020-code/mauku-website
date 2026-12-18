<?php

/*
| Default isi website Mauku. Semua nilai ini bisa diubah dari dashboard admin
| (menu Pengaturan Situs); nilai yang disimpan di database menimpa default ini.
*/

return [
    'sections' => [
        'hero' => 'Bagian pembuka',
        'marquee' => 'Pita nama layanan',
        'perks' => 'Keunggulan',
        'care' => 'Pilihan layanan (Outlet & Home Care)',
        'services' => 'Layanan utama',
        'gallery' => 'Galeri',
        'stats' => 'Angka pencapaian',
        'booking' => 'Ajakan booking',
        'faq' => 'Pertanyaan umum',
        'location' => 'Lokasi & peta',
        'reviews' => 'Ulasan Google',
    ],

    'icons' => [
        'truck' => 'Mobil / transport',
        'heart' => 'Hati',
        'home' => 'Rumah',
        'sparkle' => 'Kilau',
        'leaf' => 'Daun',
        'shield' => 'Perisai (aman)',
        'clock' => 'Jam',
        'star' => 'Bintang',
        'stone' => 'Batu (hot stone)',
        'user' => 'Orang',
        'wallet' => 'Dompet (bayar)',
        'calendar' => 'Kalender (jadwal)',
    ],

    'fonts' => [
        'heading' => ['Cormorant Garamond', 'Playfair Display', 'Fraunces', 'DM Serif Display'],
        'body' => ['Inter', 'Manrope', 'Plus Jakarta Sans', 'Poppins'],
    ],

    'defaults' => [
        // Merek
        'brand_name' => 'Mauku',
        'tagline' => 'Salon & Spa',
        'logo' => null,
        'favicon' => null,
        'city' => 'Bekasi',

        // Bar atas
        'topbar_enabled' => true,
        'topbar_text' => 'Free transport area Bekasi · Home Care khusus wanita & anak',

        // Pembuka
        'hero_badge' => 'Home Care salon & spa di Bekasi',
        'hero_title' => 'Me time, *cara Mauku*.',
        'hero_text' => 'Pijat, bekam dan body treatment untuk wanita dan anak, langsung di rumah Anda. Free transport area Bekasi. Tersedia juga salon & spa di Outlet kami.',
        'hero_image' => null,
        'hero_video' => null,
        'hero_video_url' => null,
        'hero_video_start' => null,
        'hero_video_end' => null,
        'hero_video_shape' => 'h',
        'slots_today' => '3',

        // Tombol WhatsApp
        'wa_number' => '628xxxxxxxxxx',
        'wa_button_text' => 'Minta Price List & Booking',
        'wa_button_subtext' => 'via WhatsApp · Slot hari ini tersisa {slot}',
        'wa_message' => "Halo {brand}, saya ingin minta price list dan booking.\nHome Care / datang ke Outlet: \nLayanan: \nTanggal & jam: \nUntuk (dewasa / anak / bumil): ",

        // Kontak & lokasi
        'phone' => '0812-xxxx-xxxx',
        'address' => 'Alamat lengkap, Bekasi',
        'landmark' => 'Patokan, mis. seberang Taman Kota',
        'hours' => '10.00–22.00',
        'parking' => 'Parkir mobil & motor tersedia',
        'maps_url' => null,
        'maps_embed_url' => null,
        'instagram' => 'akun_instagram',
        'tiktok' => 'akun_tiktok',
        'home_care_area' => 'Bekasi',
        'home_care_hours' => '08.00–21.00',

        // Pilihan layanan
        'care_eyebrow' => 'Pilihan layanan',
        'care_title' => 'Terapis datang ke rumah, atau Anda datang ke Outlet',
        'care_text' => 'Home Care khusus wanita dan anak dengan free transport area Bekasi. Salon dan spa juga tersedia di Outlet kami.',
        'store_image' => null,
        'store_badge' => 'Spa & salon',
        'store_title' => 'Datang ke Outlet kami',
        'store_text' => 'Ruang spa yang tenang, dilengkapi layanan salon.',
        'store_points' => ['Pijat, refleksi, facial, lulur dan rendam bunga', 'Ruang privat yang bersih dan nyaman', 'Pelengkap salon: creambath, hair spa, potong', 'Parkir mobil & motor tersedia'],
        'home_image' => null,
        'home_badge' => 'Home Care',
        'home_title' => 'Home Care, terapis ke rumah Anda',
        'home_text' => 'Pijat, bekam, lulur dan totok wajah langsung di rumah Anda.',
        'home_points' => ['Free transport area Bekasi', 'Khusus wanita dan anak, termasuk ibu hamil', 'Peralatan lengkap: hot stone, infrared dan bekam', 'Layanan salon hanya tersedia di Outlet'],

        // Judul bagian
        'services_eyebrow' => 'Layanan utama',
        'services_title' => 'Pilih layanan Anda',
        'gallery_eyebrow' => 'Galeri',
        'gallery_title' => 'Suasana kami',
        'gallery_text' => 'Ruang yang tenang, bersih dan privat, disiapkan untuk setiap tamu.',
        'booking_eyebrow' => 'Booking via WhatsApp',
        'booking_video_on' => true,
        'booking_video_url' => null,
        'booking_video_shape' => 'h',
        'booking_title' => 'Amankan jadwal Anda hari ini',
        'booking_text' => 'Slot akhir pekan cepat penuh. Cukup chat admin kami, jadwal langsung dikonfirmasi.',
        'booking_points' => [
            ['title' => 'Tanpa biaya booking', 'text' => 'Bayar setelah treatment'],
            ['title' => 'Gratis reschedule', 'text' => 'Hingga H-1'],
        ],
        'faq_eyebrow' => 'FAQ',
        'faq_title' => 'Pertanyaan umum',
        'faq_text' => 'Jawaban singkat untuk hal yang paling sering ditanyakan. Masih ada yang belum terjawab? Tanya admin lewat tombol hijau di bawah layar.',
        'faq_image' => null,
        'location_eyebrow' => 'Lokasi',
        'location_title' => 'Kunjungi kami',
        'reviews_eyebrow' => 'Ulasan Google',
        'reviews_title' => 'Kata pelanggan kami',
        'rating' => '4,9',
        'review_count' => '500+',
        'google_reviews_url' => null,
        'google_review_write_url' => null,
        'review_message' => null,
        'footer_about' => 'Me time, cara Mauku. Home Care pijat, bekam dan body treatment untuk wanita dan anak di Bekasi, plus salon & spa di Outlet.',

        // Tampilan
        'color_primary' => '#535E33',
        'color_accent' => '#A8823F',
        'color_bg' => '#F6F1E7',
        'color_dark' => '#262B1C',
        'color_wa' => '#25D366',
        'font_heading' => 'Cormorant Garamond',
        'font_body' => 'Inter',
        'site_theme' => 'premium',

        // Susunan halaman
        'sections' => [
            ['key' => 'hero', 'visible' => true],
            ['key' => 'marquee', 'visible' => true],
            ['key' => 'perks', 'visible' => true],
            ['key' => 'care', 'visible' => true],
            ['key' => 'services', 'visible' => true],
            ['key' => 'gallery', 'visible' => true],
            ['key' => 'stats', 'visible' => true],
            ['key' => 'booking', 'visible' => true],
            ['key' => 'faq', 'visible' => true],
            ['key' => 'location', 'visible' => true],
            ['key' => 'reviews', 'visible' => true],
        ],

        // SEO
        'seo_title' => 'Mauku Salon & Spa Bekasi · Home Care Pijat, Bekam & Spa',
        'seo_pages' => [],
        'gsc_verification' => null,
        'seo_description' => 'Home Care pijat, bekam, pijat ibu hamil dan kids massage di Bekasi. Free transport area Bekasi, khusus wanita & anak. Booking mudah via WhatsApp.',
        'og_image' => null,

        // Tracking & iklan
        'ga4_id' => null,
        'gads_id' => null,
        'gads_label' => null,
        'gads_offline_name' => null,
        'gads_qualified_name' => null,
        // ERP: jam buka salon (jadwal standar terapis bila belum diatur)
        'erp_open' => '09:00',
        'erp_close' => '21:00',
        // ERP: pilihan shift untuk jadwal bulanan
        'erp_shifts' => [
            ['name' => 'Masuk', 'start' => '09:00', 'end' => '21:00'],
            ['name' => 'Pagi', 'start' => '09:00', 'end' => '17:00'],
            ['name' => 'Siang', 'start' => '13:00', 'end' => '21:00'],
        ],
        'erp_travel_min' => 45, // perjalanan terapis home care, sekali jalan
        // ERP: nota & pajak (pajak default nonaktif)
        'erp_invoice_prefix' => 'INV',
        'erp_receipt_footer' => 'Terima kasih sudah me time di Mauku 🌿',
        'erp_tax_name' => 'PB1',
        'erp_tax_rate' => 0,
        'erp_tax_inclusive' => false,
        'erp_commission_cutoff' => 0, // 0 = akhir bulan
        'erp_cashback_default' => 0, // persen cashback ke saldo untuk pelanggan terdaftar non-member
        'erp_topup_bonus' => [], // [{min, rate}]
        'erp_gift_voucher_days' => 365,
        'erp_fin_open_date' => null, // saldo awal kas & bank dihitung sejak tanggal ini
        'erp_fin_open_kas' => 0,
        'erp_fin_open_bank' => 0,
        // Absen dari HP hanya di lokasi salon (Pengaturan › Toko & kasir › Jam buka, home care & absen)
        'erp_att_geo' => false,
        'erp_att_lat' => null,
        'erp_att_lng' => null,
        'erp_att_radius' => 100,
        // Anti-fraud (Pengaturan › Toko & kasir › Anti-fraud)
        'erp_fraud_disc_pct' => 20,
        'erp_fraud_cash_tol' => 10000,
        'erp_fraud_blind' => true,
        'erp_fraud_daily_wa' => true,
        'erp_owner_template' => null,
        'erp_owner_template_lang' => 'id',
        'erp_receipt_auto' => false,
        'erp_receipt_template' => null,
        'erp_receipt_template_lang' => 'id',
        'erp_fraud_chat_on' => true,
        'erp_fraud_accounts' => null,
        'erp_crm_inactive_days' => 60,
        'erp_crm_cooldown_days' => 30,
        'erp_crm_return_days' => 30,
        'erp_crm_template' => "Halo Kak {nama} 🌿\nSudah {hari} hari sejak me time terakhir di Mauku. Kangen {layanan} bareng {terapis}? Balas pesan ini untuk pilih jadwal ya, Kak.",
        'erp_crm_birthday_template' => "Selamat ulang tahun, Kak {nama}! 🎂🌿\nSemoga sehat & bahagia selalu. Mauku punya hadiah kecil untuk me time Kakak bulan ini — balas pesan ini untuk info lengkapnya ya.",
        // Survei kepuasan WhatsApp (menu Pengaturan › WhatsApp & AI › Pesan otomatis)
        'erp_survey_on' => true,
        'erp_survey_delay_min' => 120,
        'cs_wa_official' => true, // nomor CS WhatsApp resmi (Meta): di luar 24 jam wajib pakai template
        'erp_survey_template' => null,
        'erp_survey_template_lang' => 'id',
        'erp_survey_thanks' => null,
        'erp_survey_sorry' => null,
        'erp_reminder_template' => "Halo Kak {nama} 🌿\nMengingatkan jadwal me time Kakak bersama Mauku {hari}, {tanggal} jam {jam}:\n{layanan}\n{tempat}\n\nBila ingin ganti jadwal, cukup balas pesan ini ya, Kak. Sampai bertemu! 🙏",
        // Aturan baca chat WA (menu Leads WhatsApp › Tempel chat)
        'chat_min_msgs' => 3,
        'chat_qualify_keywords' => "jadwal\njam berapa\nbisa jam\nbesok\nhari ini\nalamat\nlokasi\nhome care\nhomecare\nshare loc\nbooking\nreservasi\nmau pesan",
        'chat_booking_lines' => "Total : Rp %VALUE%\nTotal bayar Rp %VALUE%\nBooking terkonfirmasi",
        'tiktok_pixel_id' => null,
        'tiktok_events_token' => null,
        'tiktok_test_event_code' => null,
        'ai_provider' => null,
        'ai_model' => null,
        'ai_api_key' => null,
        'ai_weekly' => true,
        'target_audience' => 'Wanita 22–45 tahun di Bekasi: ibu muda & ibu rumah tangga, ibu hamil & baru melahirkan, wanita karyawan, serta ibu yang membawa anak.',
        'female_therapists' => false,
        'ai_gemini_key' => null,
        'gtm_id' => null,
        'meta_pixel_id' => null,
        'meta_capi_token' => null,
        'meta_test_event_code' => null,
        'custom_head' => null,
        'backup_r2_every' => 60,
    ],
];
