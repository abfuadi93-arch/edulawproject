<?php

use App\Models\Insight;
use App\Services\InsightRevisionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Baris tebal yang berfungsi sebagai subjudul dijadikan h2/h3 agar dikenali mesin pencari dan pembaca layar.
 * Disetujui 29 Desember 2026. Kata-katanya tidak berubah; baris yang sudah tidak cocok dilewati.
 */
return new class extends Migration
{
    /** @return array<string, array<int, list<string>>> */
    public static function headings(): array
    {
        return [
            'mengurai-hak-serta-alasan-penamaan-subjek-data-pribadi' => [2 => [
                'Dasar Konstitusional dan Penolakan atas Konsep Kepemilikan Data',
                'Landasan Teoritis dan Perbandingan Istilah di Berbagai Negara',
                'Mengurai Hak Informasi, Akses, Perbaikan, dan Penghapusan Data',
                'Hak Menarik Persetujuan, Keberatan Pemrofilan, Penundaan, dan Portabilitas',
                'Hak Gugat, Mekanisme Pelaksanaan, dan Pengecualian Hukum',
            ]],
            'memaknai-kata-hari-dalam-pasal-8-ayat-2-uud-nri-tahun-1945-hari-kalender-atau-hari-kerja' => [2 => [
                '1. Tidak Ada Kualifikasi Hari Kerja dalam Konstitusi',
                '2. Penelusuran Risalah Perubahan UUD 1945',
                '3. Konsistensi Praktik Ketatanegaraan dan Asas Hukum',
                '4. Kekosongan Jabatan sebagai Kerentanan Ketatanegaraan',
                'Konstitusi Tidak Boleh Memperpanjang Keadaan yang Hendak Diatasinya',
            ]],
            'right-of-reversion-dalam-ruu-hak-cipta-antara-kepastian-kontrak-dan-pelindungan-hak-ekonomi-pencipta' => [
                2 => [
                    '1. Memahami Konsep Right of Reversion dalam Hukum Hak Cipta',
                    '2. Landasan Normatif Right of Reversion dalam UU No. 28 Tahun 2014',
                    '3. Urgensi Pengaturan Right of Reversion dalam RUU Hak Cipta',
                    '4. Analisis Hukum: Right of Reversion dan Asas Kebebasan Berkontrak',
                    '5. Persoalan Hukum Peralihan: Apakah Right of Reversion Melanggar Asas Non-Retroaktif?',
                    '6. Lima Aspek Penting yang Perlu Diatur dalam RUU Hak Cipta',
                ],
                3 => [
                    'Pertama, Pasal 16 UU Hak Cipta.',
                    'Kedua, Pasal 17 UU Hak Cipta.',
                    'Ketiga, Pasal 18 UU Hak Cipta.',
                    'Keempat, Pasal 122 UU Hak Cipta.',
                    'a. Mengoreksi ketimpangan posisi tawar',
                    'b. Memberikan kesempatan kepada pencipta menikmati nilai ekonomi karya',
                    'c. Mendorong kepastian hukum dalam transaksi kekayaan intelektual',
                    'Pertama, kepastian kontraktual bagi penerima pengalihan hak.',
                    'Kedua, perlindungan kepentingan ekonomi pencipta.',
                    '1. Kepastian jangka waktu dan titik awal penghitungan',
                    '2. Mekanisme pemberitahuan atau notice',
                    '3. Kesempatan negosiasi ulang',
                    '4. Perlindungan terhadap produk turunan',
                    '5. Kedudukan ahli waris',
                ],
            ],
            'pertanggungjawaban-hukum-manajemen-pt-danantara-investment-management-atas-rendahnya-laba-investasi' => [
                2 => [
                    'Status Badan Hukum PT DIM',
                    'Tanggung Jawab Direksi jika Tidak Ada Fraud',
                    'Tanggung Jawab Pidana jika Ditemukan Fraud',
                ],
                3 => [
                    'Tindak Pidana Umum dan Tindak Pidana Sektoral',
                    'Tindak Pidana Korupsi',
                ],
            ],
            'perubahan-kualifikasi-hukum-aset-kripto-dan-konsekuensinya-terhadap-kebijakan-pajak-di-indonesia' => [2 => [
                'Kepatuhan Wajib Pajak dan Keterbatasan Pengawasan',
                'Evaluasi Implementasi PMK Nomor 50 Tahun 2025',
            ]],
            'memahami-kewenangan-rapat-umum-pemegang-saham-dalam-perseroan-terbatas' => [2 => [
                'Apa Itu RUPS?',
                'Apa Saja Kewenangan RUPS?',
                'Siapa yang Dapat Menghadiri dan Mengambil Keputusan dalam RUPS?',
                'Apa Saja Persyaratan Kuorum dalam RUPS?',
                'Bagaimana Keputusan RUPS Diambil?',
            ]],
            'memahami-kewenangan-dewan-komisaris-dalam-perseroan-terbatas' => [2 => [
                'Apa Itu Dewan Komisaris?',
                'Siapa yang Dapat Diangkat Menjadi Anggota Dewan Komisaris?',
                'Bagaimana Proses Pengangkatan Anggota Dewan Komisaris?',
            ]],
            'beda-konsep-afiliasi-dalam-hukum-persaingan-usaha-dengan-hukum-pasar-modal' => [2 => [
                'Perusahaan Terafiliasi',
                'Benturan Transaksi Afiliasi: Kasus PT FKS Multi Agro, Tbk,',
            ]],
            'kapan-merger-akuisisi-wajib-lapor-ke-komisi-pengawas-persaingan-usaha' => [2 => [
                'Nilai Aset Badan Usaha',
                'Penghitungan Nilai Aset Badan Usaha',
                'Penghitungan Nilai Penjualan Badan Usaha',
            ]],
            'pendekatan-per-se-illegal-dan-rule-of-reason-dalam-hukum-persaingan-usaha' => [2 => [
                'Konsep dan Penerapan Per Se Illegal',
                'Konsep dan Penerapan Rule of Reason',
            ]],
            'dpr-dari-masa-ke-masa-perjalanan-lembaga-perwakilan-dalam-dinamika-ketatanegaraan' => [2 => [
                'Masa Awal Kemerdekaan',
                'Masa Konstitusi Republik Indonesia Serikat (RIS)',
                'Masa UUDS 1950',
                'Masa Demokrasi Terpimpin',
                'Masa Orde Baru',
                'Masa Reformasi',
            ]],
            'apa-siapa-dan-bagaimana-kewajiban-pengendali-data-pribadi' => [2 => [
                'Apa Itu Kewajiban Pengendali Data Pribadi: Konsep, Asas, dan Landasan Teoretis',
                'Siapa Pengendali Data Pribadi: Kriteria Fungsional, Pengendali Bersama, dan Batas dengan Prosesor',
                'Bagaimana Pengendali Menjalankan Kewajiban Dasar Pemrosesan, Persetujuan, dan Akurasi Data',
                'Bagaimana Pengendali Memenuhi Hak Subjek Data, Keamanan Sistem, dan Penunjukan PPDP?',
                'Bagaimana Pengendali Menangani Kegagalan Data, Transfer Lintas Batas, dan Pertanggungjawaban Hukum?',
                'Penutup',
            ]],
            'mengenal-apa-itu-perseroan-terbatas' => [2 => [
                'Pengertian Perusahaan',
                'Perseroan Terbatas sebagai Badan Hukum',
                'Makna “Perseroan” dan “Terbatas”',
                'Pendirian dan Status Badan Hukum Perseroan',
                'Perkembangan Perseroan Terbatas dan Perseroan Perorangan',
                'Penutup',
            ]],
            'judicial-review-wujud-checks-and-balances-dalam-negara-hukum' => [2 => [
                'Apa Itu Judicial Review?',
                'Apa Saja yang Bisa Diuji?',
                'Siapa yang bisa mengajukan judicial review?',
                'Tahapan Judicial Review di Mahkamah Konstitusi',
                'Lalu, Apa Hasil Judicial Review?',
                'Judicial Review sebagai Wujud Checks and Balances dalam Negara Hukum',
            ]],
            'setelah-bertahun-tahun-berstatus-hubungan-kemitraan-akankah-ruu-pelindungan-ketenagakerjaan-mengubah-nasib-pekerja-platform-digital' => [2 => [
                'Pasal 51 dan Janji yang Ditunda Dua Tahun',
                'Optimisme dari Sebagian Legislator',
                'Kritik dari Koalisi Buruh',
                'Nasib yang Masih Digantung',
            ]],
            'negara-sebagai-aktor-utama-dalam-tata-kelola-ekspor-sda-strategis-membaca-pp-no-24-tahun-2026' => [2 => [
                'Negara Menentukan Komoditas yang Dianggap Strategis',
                'Negara Tidak Lagi Hanya Menjadi Regulator',
                'Catatan Kritis',
                'Penutup',
            ]],
            'ketika-media-sosial-menghakimi-di-mana-letak-asas-praduga-tak-bersalah' => [2 => [
                'Asas Praduga Tak Bersalah sebagai Pilar Negara Hukum',
                'Fenomena Trial by Social Media',
                'Tantangan terhadap Asas Praduga Tak Bersalah',
                'Menjaga Keseimbangan antara Kebebasan Berekspresi dan Proses Hukum',
            ]],
            'asas-utmost-good-faith-dalam-perjanjian-asuransi-apa-yang-berubah-setelah-putusan-mk-no-83puu-xxii2024' => [2 => [
                'Konstruksi Hukum yang Berat Sebelah',
                'Perluasan Asas Timbal Balik Pasca Putusan MK',
                'Belum Sepenuhnya Berimbang',
                'Tiga Jalur Pembatalan yang Kini Tersedia',
            ]],
            'berbekallah-makna-takwa-di-balik-haji-dan-kurban' => [2 => [
                'Takwa dan Perintah untuk Berbekal',
                'Refleksi Idul Adha',
            ]],
            'pembakaran-buku-tidak-selalu-menggunakan-api' => [2 => [
                'Api Yang Membakar Gagasan',
                'Ketika Buku Diseragamkan',
                'Membaca Secara Merdeka',
            ]],
            'hukum-di-era-validasi-digital-masih-relevan-atau-kalah-cepat-2' => [2 => [
                'Masalah Utama',
                'Analisis Hukum dan Sosial',
            ]],
            'dwaling-dwang-bedrog-saat-sepakat-ternyata-tidak-pernah-benar-benar-sepakat' => [2 => [
                'Dwaling: kekeliruan yang meruntuhkan fondasi kesepakatan',
                'Dwang: kesepakatan yang lahir dari rasa takut',
                'Bedrog: penipuan yang menyusup ke dalam janji',
                'Satu benang merah: keadilan tidak boleh kalah oleh formalitas',
                'Penutup: jangan hanya sah, pastikan juga patut',
            ]],
            'mpr-dpr-dan-dpd-tiga-wajah-perwakilan-dalam-demokrasi-konstitusional' => [
                2 => [
                    'Setelah amandemen: berakhirnya “lembaga tertinggi”, lahirnya tata kuasa yang setara',
                    'Membaca perbedaan: bukan “siapa lebih penting”, tetapi “representasi apa yang sedang bekerja”',
                    'Catatan kritis: penguatan DPD dan kualitas deliberasi',
                    'Penutup',
                ],
                3 => [
                    'MPR: forum gabungan untuk urusan konstitusi dan suksesi',
                    'DPR: wajah paling kuat dari perwakilan politik',
                    'DPD: representasi daerah dalam sistem yang “setengah bikameral”',
                ],
            ],
        ];
    }

    public function up(): void
    {
        foreach (self::headings() as $slug => $levels) {
            $insight = Insight::query()->where('slug', $slug)->first();

            if (! $insight) {
                continue;
            }

            $content = self::promote((string) $insight->content, $levels);

            if ($content === $insight->content) {
                continue;
            }

            DB::transaction(function () use ($insight, $content): void {
                app(InsightRevisionService::class)->capture($insight);
                DB::table('insights')->where('id', $insight->id)->update(['content' => $content]);
            });
        }
    }

    /** @param array<int, list<string>> $levels */
    private static function promote(string $html, array $levels): string
    {
        $pending = [];

        foreach ($levels as $level => $texts) {
            foreach ($texts as $text) {
                $pending[$text] = $level;
            }
        }

        return preg_replace_callback('~<p\b[^>]*>((?:(?!</?p\b).)*)</p>~su', function (array $match) use (&$pending): string {
            $text = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

            if (! isset($pending[$text]) || preg_match('~<(?:strong|b)\b~i', $match[1]) !== 1) {
                return $match[0];
            }

            $level = $pending[$text];
            unset($pending[$text]);
            $inner = trim(preg_replace('~</?(?:strong|b)\b[^>]*>|<br\s*/?>\s*$~i', '', $match[1]) ?? $match[1]);

            return "<h{$level}>{$inner}</h{$level}>";
        }, $html) ?? $html;
    }

    public function down(): void
    {
        // Versi lama dapat dipulihkan dari riwayat artikel di admin.
    }
};
