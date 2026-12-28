<?php

use App\Models\Insight;
use App\Services\InsightRevisionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan pendek yang disetujui pada 28 Desember 2026.
 *
 * Hanya kolom ringkasan yang berubah: isi, status, dan tanggal pembaruan artikel tetap.
 * Versi lama tersimpan di riwayat artikel. Ringkasan yang sudah dipendekkan editor dilewati.
 */
return new class extends Migration
{
    private const LONG = 320;

    private const EXCERPTS = [
        'kelemahan-perlindungan-pihak-ketiga-dalam-penyitaan-denda-kuhp-baru' => 'Penyitaan harta untuk melunasi denda dalam KUHP baru bisa ikut merugikan keluarga terpidana dan pihak ketiga. Di mana batasnya, dan bagaimana mereka dapat membela haknya?',
        'memaknai-kata-hari-dalam-pasal-8-ayat-2-uud-nri-tahun-1945-hari-kalender-atau-hari-kerja' => 'UUD 1945 memberi MPR waktu 60 hari untuk mengisi kekosongan jabatan Wakil Presiden. Tulisan ini berargumen bahwa yang dimaksud adalah hari kalender, bukan hari kerja.',
        'menakar-monopoli-bumn-ketenagalistrikan-terhadap-transisi-energi-nasional' => 'Penguasaan negara atas listrik tidak harus berarti monopoli PLN. Akses terbuka ke jaringan transmisi dapat mendorong energi terbarukan tanpa menghilangkan kendali negara.',
        'dekolonisasi-ilmu-hukum-menakar-ilmu-hukum-profetik-sebagai-paradigma-pembebasan' => 'Paradigma hukum warisan kolonial dinilai belum menjawab persoalan keadilan. Ilmu hukum profetik menawarkan jalan lain melalui nilai humanisasi, liberasi, dan transendensi.',
        'perubahan-kualifikasi-hukum-aset-kripto-dan-konsekuensinya-terhadap-kebijakan-pajak-di-indonesia' => 'PMK 50/2025 menghapus PPN atas penyerahan aset kripto dan menyesuaikan PPh final. Namun, soal kepatuhan, transaksi lintas batas, dan keadilan pajak belum selesai.',
        'apakah-perusahaan-yang-telah-dinyatakan-pailit-tetap-dapat-melanjutkan-usahanya-going-concern' => 'Putusan pailit tidak selalu menghentikan kegiatan usaha. Dalam kondisi tertentu, kurator dapat melanjutkannya. Siapa yang berwenang, dan apa syaratnya?',
        'mengenal-kpu-bawaslu-dan-dkpp-tiga-lembaga-dalam-penyelenggaraan-pemilu' => 'Pemilu tidak selesai di bilik suara. Kenali peran KPU, Bawaslu, dan DKPP dalam menyelenggarakan, mengawasi, dan menjaga etik pemilu.',
        'dari-demokrasi-parlementer-hingga-pemilu-serentak-sudah-berapa-kali-indonesia-menyelenggarakan-pemilu' => 'Dari 1955 hingga 2024, Indonesia telah menyelenggarakan 13 pemilu nasional. Apa saja yang berubah dari masa ke masa, dan apa artinya bagi kedaulatan rakyat?',
        'kapan-merger-akuisisi-wajib-lapor-ke-komisi-pengawas-persaingan-usaha' => 'Tidak semua merger dan akuisisi wajib dilaporkan ke KPPU. Kewajiban itu antara lain bergantung pada nilai aset dan penjualan. Begini cara menghitungnya.',
        'sekuritisasi-aset-menjadikan-aset-menjadi-efek' => 'Sekuritisasi mengubah piutang KPR menjadi efek yang dapat diperdagangkan di pasar modal. Bagaimana mekanismenya, dan siapa saja yang terlibat?',
        'restorative-justice-di-sektor-keuangan-antara-pemulihan-korban-dan-batas-kepentingan-publik' => 'UU 4/2026 membuka jalan keadilan restoratif untuk tindak pidana sektor jasa keuangan. Pemulihan korban penting, tetapi perkara tidak selesai hanya dengan mengganti kerugian.',
        'tiga-fungsi-dpr-legislasi-anggaran-dan-pengawasan' => 'Apa sebenarnya tugas wakil rakyat? Pasal 20A UUD 1945 memberi DPR tiga fungsi: membentuk undang-undang, membahas anggaran, dan mengawasi pemerintahan.',
        'memahami-kewenangan-direksi-dalam-perseroan-terbatas' => 'Direksi mengurus dan mewakili perseroan, tetapi kewenangannya tidak tanpa batas. Kesalahan atau kelalaian yang merugikan perseroan dapat berujung pada tanggung jawab pribadi.',
        'e-voting-dan-problem-kepercayaan-dari-trust-menuju-verifiability-dalam-desain-pemilu' => 'Persoalan utama e-voting bukan kecepatan, melainkan apakah hasilnya dapat diperiksa. Pemilu elektronik harus dapat dibuktikan kebenarannya, bukan sekadar dipercaya.',
        'menanti-uu-perampasan-aset-belajar-dari-penerapan-non-conviction-based-asset-forfeiture' => 'RUU Perampasan Aset telah berproses hampir dua dekade. Apa yang dapat dipelajari dari perampasan aset tanpa pemidanaan, dan apa yang perlu dibenahi sebelum disahkan?',
        'setelah-bertahun-tahun-berstatus-hubungan-kemitraan-akankah-ruu-pelindungan-ketenagakerjaan-mengubah-nasib-pekerja-platform-digital' => 'RUU Pelindungan Ketenagakerjaan mulai mengakui pekerja platform digital, tetapi status hukum mereka belum tuntas. Akankah hubungan “mitra” benar-benar berubah?',
        'pp-no-33-tahun-2026-dan-penguatan-rezim-pelindungan-data-pribadi-di-indonesia-dari-persetujuan-formal-menuju-tata-kelola-data-yang-akuntabel' => 'PP 33/2026 menggeser pelindungan data pribadi dari sekadar persetujuan formal menuju tata kelola yang akuntabel, termasuk untuk kebocoran data, AI, dan transfer lintas negara.',
        'pemangkasan-dana-desa-untuk-kopdes-membaca-pergeseran-prioritas-pembangunan-desa' => 'Koperasi Desa Merah Putih dibentuk untuk memperkuat ekonomi desa. Namun, pemangkasan Dana Desa berisiko menggeser kebutuhan dasar dan prioritas pembangunan desa.',
        'asas-legalitas-membatasi-kekuasaan-negara-dalam-hukum-pidana' => 'Seseorang hanya dapat dipidana berdasarkan aturan yang sudah ada sebelum perbuatannya. Asas legalitas melindungi warga dengan membatasi kekuasaan negara untuk menghukum.',
        'dissenting-dan-concurring-opinion-jejak-perbedaan-dalam-putusan-hakim' => 'Dissenting opinion menolak pendapat mayoritas; concurring opinion menyetujui amar dengan alasan berbeda. Keduanya merekam perdebatan hakim di balik sebuah putusan.',
        'dari-pedoman-kabinet-merah-putih-menuju-ruu-lembaga-kepresidenan' => 'Pedoman pemerintahan boleh berganti mengikuti mandat setiap Presiden, tetapi aturan main kekuasaan kepresidenan harus tetap. Di sinilah RUU Lembaga Kepresidenan menjadi relevan.',
        'dissenting-opinion-dalam-sistem-peradilan-di-indonesia' => 'Putusan hakim tidak selalu lahir dari suara bulat. Dissenting opinion membuka perbedaan itu kepada publik dan dapat memengaruhi perkembangan hukum di kemudian hari.',
        'kenapa-direksi-bumn-butuh-payung-hukum-bernama-business-judgment-rule' => 'UU 1/2025 melindungi keputusan bisnis direksi BUMN yang diambil dengan iktikad baik dan hati-hati. Namun, perlindungan ini bukan kekebalan dari jerat korupsi.',
        'permen-komdigi-92026-batasi-penggunaan-media-sosial-bagi-anak' => 'Permen Komdigi 9/2026 membatasi penggunaan media sosial bagi anak di bawah 16 tahun. Apa kewajiban platform, dan seberapa siap aturan ini dijalankan?',
        'negara-sebagai-aktor-utama-dalam-tata-kelola-ekspor-sda-strategis-membaca-pp-no-24-tahun-2026' => 'PP 24/2026 menempatkan BUMN Ekspor sebagai pelaku utama ekspor SDA strategis. Peran negara menguat, tetapi hasilnya bergantung pada pelaksanaan yang transparan dan akuntabel.',
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::EXCERPTS as $slug => $excerpt) {
                $insight = Insight::query()->where('slug', $slug)->first();

                if (! $insight || mb_strlen((string) $insight->excerpt) <= self::LONG) {
                    continue;
                }

                app(InsightRevisionService::class)->capture($insight);
                DB::table('insights')->where('id', $insight->id)->update(['excerpt' => $excerpt]);
            }
        });
    }

    public function down(): void
    {
        // Versi lama dapat dipulihkan dari riwayat artikel di admin.
    }
};
