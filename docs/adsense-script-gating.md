# Pemuatan AdSense berdasarkan kelayakan artikel

## Implementasi lokal

AdSense nonaktif secara default. Hanya InsightController::show memberikan showAds=true setelah InsightAdsEligibility memeriksa status published, tanggal terbit yang sudah lewat, aturan indexability internal, query yang tidak memicu noindex, serta minimal 500 kata pada body. Nilai batas berada di config/adsense.php: minimum_article_words.

Perhitungan membaca kolom content saja dan membuang penanda/catatan kaki, script/style, nav/footer/aside dan bagian endnotes yang ditandai. Relasi footnotes, excerpt, judul, menu, footer situs dan artikel terkait tidak dihitung. Batas block HTML dianggap pemisah kata. Angka ini aturan internal situs, bukan syarat resmi Google.

Layout utama tidak lagi memuat skrip secara langsung. Partial partials/adsense.blade.php hanya disertakan bila showAds persis boolean true dan meta robots akhir tidak menyatakan noindex/none. Partial menggunakan once agar skrip tidak ganda. Penentuan jenis halaman dilakukan controller, bukan pencocokan URL di Blade. Halaman lain, admin dan galat tidak mengaktifkannya.

Meta google-adsense-account tetap di layout publik. ads.txt serta partial Google Ads/consent tidak diubah. Consent default berada sebelum penyertaan partial AdSense. Tidak ada unit iklan baru yang dibuat.

## File perubahan

- config/adsense.php
- app/Support/InsightAdsEligibility.php
- app/Http/Controllers/InsightController.php
- resources/views/layouts/app.blade.php
- resources/views/partials/adsense.blade.php
- tests/Feature/AdsenseEligibilityTest.php
- tests/Feature/HomePageTest.php

## Validasi

55 tes pada AdsenseEligibilityTest, SeoMetadataTest dan InsightPageTest lulus (519 assertion). Tes AdSense beranda terpisah lulus. Mencakup ambang 500/499, konfigurasi batas, noindex/preview/page parameter, draft dan jadwal, pengabaian catatan kaki/excerpt, kanal dan detail publik, serta respons 403/404/419/429/500/503. Meta akun tetap tampil dan consent mendahului skrip saat diaktifkan. Pint dan diff check lulus. Tidak ada perubahan aset JS/CSS sehingga tidak diperlukan build baru.

## Setelah deployment (belum dilakukan)

1. Deploy semua file implementasi, lalu jalankan php artisan config:clear dan php artisan view:clear dari folder Laravel. Jika produksi memakai config cache, bangun ulang dengan php artisan config:cache sesuai alur hosting.
2. Bersihkan page/full-page cache di plugin atau server yang memang digunakan, serta cache CDN Cloudflare melalui mekanisme purge hosting. Jangan hanya membersihkan view cache karena HTML lama mungkin masih disajikan CDN.
3. Periksa HTML respons akhir untuk: satu artikel published/indexable >=500 kata, satu <500 kata, beranda, pencarian kosong dan berisi, URL 404, detail peluang dan multimedia. Hanya artikel yang memenuhi syarat boleh mengandung URL adsbygoogle.js; meta akun tetap ada pada layout publik.
4. Ulangi pada artikel dengan parameter noindex dan halaman galat lain. Pastikan hanya satu skrip di artikel yang memenuhi syarat, client ID benar, dan blok consent muncul lebih dahulu.
5. Pemeriksaan produksi serta purge CDN belum dikerjakan dan tidak diklaim berhasil. Perubahan ini tidak mengonfigurasi CMP atau mengubah keputusan pengunjung pada consent.
