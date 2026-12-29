<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tag tambahan hasil penambangan teks atas 95 artikel terbit, 29 Desember 2026.
 *
 * Hanya menambah: tag yang sudah dipasang editor, isi, dan tanggal pembaruan artikel tetap.
 */
return new class extends Migration
{
    /** Alamat tiga tag ini semula mengandung spasi. */
    private const SLUGS = [
        'komisi pemilihan umum' => 'kpu',
        'Badan pengawas pemilu' => 'bawaslu',
        'dewan kehormatan penyelenggara pemilu' => 'dkpp',
    ];

    private const TAGS = [
        'kelemahan-perlindungan-pihak-ketiga-dalam-penyitaan-denda-kuhp-baru' => ['Hukum Pidana'],
        'mengenal-pejabat-atau-petugas-pelindungan-data-pribadi-alias-data-protection-officer' => ['UU PDP'],
        'mengurai-hak-serta-alasan-penamaan-subjek-data-pribadi' => ['UU PDP', 'Hukum Perdata'],
        'apa-siapa-dan-bagaimana-kewajiban-pengendali-data-pribadi' => ['UU PDP'],
        'menakar-monopoli-bumn-ketenagalistrikan-terhadap-transisi-energi-nasional' => ['Monopoli', 'Transisi Energi'],
        'pertanggungjawaban-hukum-manajemen-pt-danantara-investment-management-atas-rendahnya-laba-investasi' => ['Danantara', 'Direksi', 'Business Judgment Rule', 'Konflik Kepentingan', 'Keuangan Negara'],
        'memaknai-kata-hari-dalam-pasal-8-ayat-2-uud-nri-tahun-1945-hari-kalender-atau-hari-kerja' => ['UUD 1945', 'Wakil Presiden', 'Kekosongan Jabatan', 'Penafsiran Hukum'],
        'right-of-reversion-dalam-ruu-hak-cipta-antara-kepastian-kontrak-dan-pelindungan-hak-ekonomi-pencipta' => ['Hak Cipta', 'Hukum Perdata'],
        'apakah-perusahaan-yang-telah-dinyatakan-pailit-tetap-dapat-melanjutkan-usahanya-going-concern' => ['Utang dan Kredit', 'Putusan Hakim'],
        'gagasan-negara-hukum-dan-demokrasi' => ['Pemilu', 'Kedaulatan Rakyat'],
        'perubahan-kualifikasi-hukum-aset-kripto-dan-konsekuensinya-terhadap-kebijakan-pajak-di-indonesia' => ['Pajak', 'Aset Kripto', 'Peraturan Menteri'],
        'memahami-kewenangan-dewan-komisaris-dalam-perseroan-terbatas' => ['Dewan Komisaris', 'Direksi'],
        'memahami-kewenangan-rapat-umum-pemegang-saham-dalam-perseroan-terbatas' => ['Rapat Umum Pemegang Saham', 'Pemegang Saham'],
        'dari-demokrasi-parlementer-hingga-pemilu-serentak-sudah-berapa-kali-indonesia-menyelenggarakan-pemilu' => ['Pemilu', 'Kedaulatan Rakyat', 'Pemilihan Presiden', 'Partai Politik'],
        'mengenal-kpu-bawaslu-dan-dkpp-tiga-lembaga-dalam-penyelenggaraan-pemilu' => ['Pemilu', 'KPU', 'Bawaslu', 'DKPP', 'Kode Etik'],
        'bagaimana-indonesia-membangun-kepercayaan-masyarakat-terhadap-perbankan-pascakrisis-moneter-1998' => ['Perbankan', 'Kepercayaan Publik'],
        'pengangkatan-26-anggota-wantimpres-yang-melampaui-batas-waktu' => ['Administrasi Pemerintahan', 'Asas Hukum'],
        'sejarah-dan-konsep-agreement-on-rules-of-origin-dalam-hukum-perdagangan-internasional' => ['Perjanjian Internasional'],
        'kapan-merger-akuisisi-wajib-lapor-ke-komisi-pengawas-persaingan-usaha' => ['Merger dan Akuisisi', 'KPPU', 'Monopoli'],
        'beda-konsep-afiliasi-dalam-hukum-persaingan-usaha-dengan-hukum-pasar-modal' => ['KPPU', 'Merger dan Akuisisi', 'Pemegang Saham'],
        'mk-tak-temukan-bukti-gibran-memiliki-ijazah-mengapa-tetap-tak-membatalkan-jabatannya' => ['Pemilu', 'Wakil Presiden', 'Pemilihan Presiden', 'Pembuktian'],
        'inkonstitusionalitas-presiden-memilih-calon-wakil-presiden-dalam-kekosongan-jabatan' => ['Wakil Presiden', 'Kekosongan Jabatan', 'UUD 1945'],
        'pendekatan-per-se-illegal-dan-rule-of-reason-dalam-hukum-persaingan-usaha' => ['KPPU', 'Monopoli', 'Perlindungan Konsumen'],
        'sekuritisasi-aset-menjadikan-aset-menjadi-efek' => ['Perbankan', 'Utang dan Kredit', 'Pembiayaan Perumahan'],
        'dpr-dari-masa-ke-masa-perjalanan-lembaga-perwakilan-dalam-dinamika-ketatanegaraan' => ['UUD 1945', 'Pemilu'],
        'kpu-persoalan-syarat-pendidikan-dinilai-bukan-sengketa-hasil' => ['Pemilu', 'KPU', 'Pembuktian'],
        'hakim-dalami-kedudukan-certificate-of-attendance-dalam-pendidikan-gibran' => ['Pendidikan'],
        'bisakah-presiden-kembali-dipilih-mpr-membaca-batas-perubahan-uud-nri-1945' => ['UUD 1945', 'Pemilihan Presiden'],
        'sidang-pertama-phpu-presiden-pemohon-meminta-ruang-pembuktian' => ['Pembuktian', 'Syarat Pencalonan', 'Pemilu'],
        'permohonan-diajukan-ke-mk-perkara-phpu-presiden-2024-diregistrasi' => ['Pemilihan Presiden', 'Pemilu'],
        'restorative-justice-di-sektor-keuangan-antara-pemulihan-korban-dan-batas-kepentingan-publik' => ['Hukum Pidana', 'Penegakan Hukum', 'Perlindungan Korban'],
        'tiga-fungsi-dpr-legislasi-anggaran-dan-pengawasan' => ['Legislasi', 'UUD 1945', 'Checks and Balances', 'Keuangan Negara'],
        'memahami-kewenangan-direksi-dalam-perseroan-terbatas' => ['Direksi', 'Iktikad Baik', 'Rapat Umum Pemegang Saham'],
        'e-voting-dan-problem-kepercayaan-dari-trust-menuju-verifiability-dalam-desain-pemilu' => ['Pemilu', 'Kepercayaan Publik'],
        'menanti-uu-perampasan-aset-belajar-dari-penerapan-non-conviction-based-asset-forfeiture' => ['Hukum Pidana', 'Penegakan Hukum', 'Perbandingan Hukum', 'DPR'],
        'siapa-yang-berwenang-mengubah-konstitusi-mengenal-primary-dan-secondary-constituent-power' => ['UUD 1945'],
        'constitutional-complaint-mekanisme-perlindungan-hak-yang-belum-dimiliki-indonesia' => ['UUD 1945'],
        'mengenal-apa-itu-perseroan-terbatas' => ['Pemegang Saham'],
        'konstitusionalisme-membatasi-kekuasaan-menjaga-kebebasan' => ['UUD 1945'],
        'judicial-review-wujud-checks-and-balances-dalam-negara-hukum' => ['Checks and Balances', 'UUD 1945', 'Hak Konstitusional', 'Legislasi'],
        'setelah-bertahun-tahun-berstatus-hubungan-kemitraan-akankah-ruu-pelindungan-ketenagakerjaan-mengubah-nasib-pekerja-platform-digital' => ['Ketenagakerjaan', 'Ekonomi Digital'],
        'tatib-mpr-melampaui-uu-md3-menyoal-batas-kewenangan-membentuk-alat-kelengkapan' => ['UU MD3'],
        'pp-no-33-tahun-2026-dan-penguatan-rezim-pelindungan-data-pribadi-di-indonesia-dari-persetujuan-formal-menuju-tata-kelola-data-yang-akuntabel' => ['UU PDP', 'Peraturan Pemerintah', 'Kecerdasan Buatan'],
        'mengenal-apa-itu-pengesahan-perjanjian-internasional-dan-undang-undang-ratifikasi' => ['Hierarki Peraturan'],
        'kilas-singkat-seputar-administrative-penal-law' => ['Hukum Pidana', 'Sanksi Administratif', 'Asas Hukum'],
        'pemangkasan-dana-desa-untuk-kopdes-membaca-pergeseran-prioritas-pembangunan-desa' => ['Pembangunan Desa', 'Koperasi'],
        'hak-prerogratif-presiden-seberapa-jauh-kekuasaan-itu-dapat-digunakan' => ['UUD 1945', 'Hak Prerogatif'],
        'bukan-sekadar-putusan-mengapa-yurisprudensi-penting-dalam-praktik-peradilan' => ['Yurisprudensi', 'Kekuasaan Kehakiman'],
        'asas-legalitas-membatasi-kekuasaan-negara-dalam-hukum-pidana' => ['Asas Legalitas', 'Hukum Pidana'],
        'dari-pedoman-kabinet-merah-putih-menuju-ruu-lembaga-kepresidenan' => ['UUD 1945'],
        'konstitusi-membentuk-dan-membatasi-kekuasaan' => ['UUD 1945'],
        'memahami-hukum-dari-berbagai-sudut-pandang' => ['Hukum Adat'],
        'dissenting-opinion-dalam-sistem-peradilan-di-indonesia' => ['Kekuasaan Kehakiman'],
        'ai-dalam-kampanye-pemilu-indonesia-belajar-dari-korea-selatan' => ['Pemilu', 'Perbandingan Hukum'],
        'putusan-mahkamah-konstitusi-mengubah-nasib-kuota-internet-yang-hangus' => ['Perlindungan Konsumen'],
        'kenapa-direksi-bumn-butuh-payung-hukum-bernama-business-judgment-rule' => ['Direksi', 'Business Judgment Rule', 'Iktikad Baik', 'Korupsi'],
        'permen-komdigi-92026-batasi-penggunaan-media-sosial-bagi-anak' => ['Pelindungan Anak', 'Peraturan Menteri'],
        'negara-sebagai-aktor-utama-dalam-tata-kelola-ekspor-sda-strategis-membaca-pp-no-24-tahun-2026' => ['Peraturan Pemerintah'],
        'sah-mahkamah-konstitusi-putuskan-program-mbg-tidak-lagi-dapat-menggunakan-anggaran-pendidikan-dalam-apbn' => ['Pendidikan', 'Makan Bergizi Gratis', 'Pengujian Undang-Undang', 'UUD 1945'],
        'ketika-media-sosial-menghakimi-di-mana-letak-asas-praduga-tak-bersalah' => ['Praduga Tak Bersalah', 'Opini Publik', 'Kebebasan Berekspresi', 'Hak Asasi Manusia', 'Penegakan Hukum'],
        'meneropong-masa-depan-ky-dalam-pengawasan-etik-hakim-konstitusi' => ['Komisi Yudisial', 'Kekuasaan Kehakiman', 'Kepercayaan Publik', 'Kode Etik'],
        'polemik-pemberian-status-hubungan-kemitraan-terhadap-pekerja-platform-digital' => ['Ketenagakerjaan', 'Ekonomi Digital'],
        'ketika-aparat-penegak-hukum-diduga-korupsi-siapa-yang-berwenang' => ['Penegakan Hukum', 'Kejaksaan', 'Hukum Pidana'],
        'bolehkah-rumah-jaksa-dijaga-oleh-tni-menelaah-batas-kewenangan-perpres-nomor-66-tahun-2025' => ['Kejaksaan', 'Peraturan Presiden', 'Penegakan Hukum'],
        'norma-tanpa-sanksi-nestapa-kepastian-hukum-dalam-keterwakilan-perempuan-di-daerah-pemilihan' => ['Pemilu', 'Partai Politik'],
        'fiksi-hukum-dalam-negara-modern-mengapa-semua-orang-dianggap-tahu-hukum' => ['Kepastian Hukum', 'Penegakan Hukum'],
        'ketika-penyebaran-budaya-lgbtq-masuk-dokumen-pertahanan-negara-apa-yang-sebenarnya-diatur' => ['Peraturan Presiden'],
        'ketika-viralitas-menjadi-jalan-pintas-menuju-keadilan' => ['Opini Publik', 'Penegakan Hukum'],
        'kekosongan-jabatan-direksi-pada-perseroan-siapa-yang-berwenang-menggantikannya' => ['Direksi', 'Dewan Komisaris', 'Kekosongan Jabatan', 'Rapat Umum Pemegang Saham'],
        'asas-utmost-good-faith-dalam-perjanjian-asuransi-apa-yang-berubah-setelah-putusan-mk-no-83puu-xxii2024' => ['Asuransi', 'Iktikad Baik', 'Hukum Perdata', 'Pengujian Undang-Undang'],
        'bisakah-kerugian-konstitusional-diukur' => ['UUD 1945'],
        'diskursus-tap-mpr-hierarki-peraturan-perundang-undangan' => ['TAP MPR', 'Perubahan Konstitusi', 'Peraturan Perundang-undangan'],
        'permenaker-baru-permenaker-72026-pangkas-ruang-alih-daya' => ['Alih Daya', 'Ketenagakerjaan', 'Peraturan Menteri'],
        'ketika-tni-polri-turun-ke-sawah-menakar-ulang-batas-peran-tni-dan-polri-dalam-ketahanan-pangan' => ['Ketahanan Pangan', 'Pertahanan Negara'],
        'work-life-balance-di-era-hustle-culture-menakar-perlindungan-hukum-terhadap-hak-atas-kesehatan-mental' => ['Ketenagakerjaan', 'Kesehatan Mental', 'Hak Asasi Manusia'],
        'mengenal-apa-itu-tri-suci-waisak-dalam-ajaran-buddha' => ['Hari Besar Keagamaan'],
        'mengapa-presiden-dilarang-rangkap-jabatan-sebagai-ketua-umum-partai-politik' => ['Partai Politik', 'Konflik Kepentingan'],
        'berbekallah-makna-takwa-di-balik-haji-dan-kurban' => ['Hari Besar Keagamaan'],
        'makna-spiritualitas-kenaikan-yesus-kristus' => ['Hari Besar Keagamaan'],
        'problematika-pengakuan-hak-ulayat-suku-anak-dalam' => ['Hukum Adat'],
        'dialektika-asas-nebis-in-idem-dalam-hukum-acara-perdata' => ['Hukum Perdata', 'Kepastian Hukum'],
        'hukum-di-era-validasi-digital-masih-relevan-atau-kalah-cepat-2' => ['Opini Publik'],
        'ujian-berat-reformasi-birokrasi-di-indonesia' => ['Pelayanan Publik'],
        'menjaga-marwah-perguruan-tinggi-dari-kejahatan-seksual' => ['Pendidikan', 'Perlindungan Korban', 'Hukum Pidana'],
        'dwaling-dwang-bedrog-saat-sepakat-ternyata-tidak-pernah-benar-benar-sepakat' => ['Hukum Perdata'],
        'ketika-kepastian-hukum-tidak-cukup-membaca-peringatan-radbruch-tentang-keadilan-dan-kemanfaatan' => ['Penafsiran Hukum'],
        'judicial-pardon-di-antara-kepastian-proporsionalitas-dan-keadilan-substantif' => ['Hukum Pidana', 'Putusan Hakim', 'Perlindungan Korban'],
        'mpr-dpr-dan-dpd-tiga-wajah-perwakilan-dalam-demokrasi-konstitusional' => ['UUD 1945', 'Legislasi', 'DPD', 'Perubahan Konstitusi', 'Demokrasi'],
        'r-a-kartini-jejak-perempuan-pencerah-bangsa' => ['Pendidikan'],
        'where-law-ends-tyranny-begins' => ['Filsafat Hukum'],
        'ruu-kuhap-pembaruan-yang-menguatkan-akuntabilitas-atau-memperluas-diskresi' => ['Hukum Pidana', 'Pembuktian', 'Hak Asasi Manusia'],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::SLUGS as $old => $new) {
                if (DB::table('tags')->where('slug', $new)->doesntExist()) {
                    DB::table('tags')->where('slug', $old)->update(['slug' => $new]);
                }
            }

            $insights = DB::table('insights')->whereIn('slug', array_keys(self::TAGS))->pluck('id', 'slug');

            foreach (self::TAGS as $slug => $names) {
                if (! $insights->has($slug)) {
                    continue;
                }

                foreach ($names as $name) {
                    $pair = ['insight_id' => $insights[$slug], 'tag_id' => $this->tagId($name)];

                    if (DB::table('insight_tag')->where($pair)->doesntExist()) {
                        DB::table('insight_tag')->insert($pair + ['created_at' => now(), 'updated_at' => now()]);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        // Tag dapat dilepas per artikel di admin.
    }

    /** Penulisan yang sama persis didahulukan, karena ada tag lama yang hanya berbeda huruf besar. */
    private function tagId(string $name): int
    {
        $same = DB::table('tags')->whereRaw('LOWER(name) = ?', [Str::lower($name)])->orderBy('id')->get(['id', 'name']);
        $tag = $same->first(fn (object $tag): bool => $tag->name === $name) ?? $same->first();

        return $tag?->id ?? DB::table('tags')->insertGetId([
            'name' => $name,
            'slug' => Str::slug($name),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
