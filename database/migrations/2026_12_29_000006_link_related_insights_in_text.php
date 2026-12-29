<?php

use App\Models\Insight;
use App\Services\InsightRevisionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 103 tautan antarartikel yang disetujui pada 29 Desember 2026.
 *
 * Kata pertama yang cocok di dalam paragraf dijadikan tautan; teksnya tidak berubah.
 * Kutipan, catatan kaki, subjudul, baris pendek, dan tautan yang sudah ada tidak disentuh.
 */
return new class extends Migration
{
    private const MIN_BLOCK_LENGTH = 140;

    /** @var array<string, array<string, string>> artikel asal => [kata => artikel tujuan] */
    private const LINKS = [
        'ruu-kuhap-pembaruan-yang-menguatkan-akuntabilitas-atau-memperluas-diskresi' => [
            'yurisprudensi' => 'bukan-sekadar-putusan-mengapa-yurisprudensi-penting-dalam-praktik-peradilan',
            'restorative justice' => 'restorative-justice-di-sektor-keuangan-antara-pemulihan-korban-dan-batas-kepentingan-publik',
        ],
        'where-law-ends-tyranny-begins' => [
            'negara hukum' => 'gagasan-negara-hukum-dan-demokrasi',
            'konstitusionalisme' => 'konstitusionalisme-membatasi-kekuasaan-menjaga-kebebasan',
        ],
        'mpr-dpr-dan-dpd-tiga-wajah-perwakilan-dalam-demokrasi-konstitusional' => [
            'amandemen UUD 1945' => 'bisakah-presiden-kembali-dipilih-mpr-membaca-batas-perubahan-uud-nri-1945',
            'fungsi legislasi' => 'tiga-fungsi-dpr-legislasi-anggaran-dan-pengawasan',
            'negara hukum' => 'gagasan-negara-hukum-dan-demokrasi',
        ],
        'dialektika-asas-nebis-in-idem-dalam-hukum-acara-perdata' => [
            'yurisprudensi' => 'bukan-sekadar-putusan-mengapa-yurisprudensi-penting-dalam-praktik-peradilan',
        ],
        'diskursus-tap-mpr-hierarki-peraturan-perundang-undangan' => [
            'amandemen UUD 1945' => 'bisakah-presiden-kembali-dipilih-mpr-membaca-batas-perubahan-uud-nri-1945',
        ],
        'mengapa-presiden-dilarang-rangkap-jabatan-sebagai-ketua-umum-partai-politik' => [
            'konstitusionalisme' => 'konstitusionalisme-membatasi-kekuasaan-menjaga-kebebasan',
            'pengujian undang-undang' => 'judicial-review-wujud-checks-and-balances-dalam-negara-hukum',
            'Lembaga Kepresidenan' => 'dari-pedoman-kabinet-merah-putih-menuju-ruu-lembaga-kepresidenan',
        ],
        'kekosongan-jabatan-direksi-pada-perseroan-siapa-yang-berwenang-menggantikannya' => [
            'Direksi' => 'memahami-kewenangan-direksi-dalam-perseroan-terbatas',
            'Perseroan Terbatas' => 'mengenal-apa-itu-perseroan-terbatas',
            'Rapat Umum Pemegang Saham' => 'memahami-kewenangan-rapat-umum-pemegang-saham-dalam-perseroan-terbatas',
            'Dewan Komisaris' => 'memahami-kewenangan-dewan-komisaris-dalam-perseroan-terbatas',
        ],
        'ketika-viralitas-menjadi-jalan-pintas-menuju-keadilan' => [
            'praduga tak bersalah' => 'ketika-media-sosial-menghakimi-di-mana-letak-asas-praduga-tak-bersalah',
            'negara hukum' => 'gagasan-negara-hukum-dan-demokrasi',
        ],
        'asas-utmost-good-faith-dalam-perjanjian-asuransi-apa-yang-berubah-setelah-putusan-mk-no-83puu-xxii2024' => [
            'Gustav Radbruch' => 'ketika-kepastian-hukum-tidak-cukup-membaca-peringatan-radbruch-tentang-keadilan-dan-kemanfaatan',
        ],
        'bisakah-kerugian-konstitusional-diukur' => [
            'pengujian undang-undang' => 'judicial-review-wujud-checks-and-balances-dalam-negara-hukum',
        ],
        'norma-tanpa-sanksi-nestapa-kepastian-hukum-dalam-keterwakilan-perempuan-di-daerah-pemilihan' => [
            'Gustav Radbruch' => 'ketika-kepastian-hukum-tidak-cukup-membaca-peringatan-radbruch-tentang-keadilan-dan-kemanfaatan',
        ],
        'polemik-pemberian-status-hubungan-kemitraan-terhadap-pekerja-platform-digital' => [
            'pengemudi ojek daring' => 'setelah-bertahun-tahun-berstatus-hubungan-kemitraan-akankah-ruu-pelindungan-ketenagakerjaan-mengubah-nasib-pekerja-platform-digital',
        ],
        'ketika-aparat-penegak-hukum-diduga-korupsi-siapa-yang-berwenang' => [
            'KPK' => 'menelusuri-perjalanan-kelembagaan-kpk-dalam-dua-dekade',
        ],
        'ketika-media-sosial-menghakimi-di-mana-letak-asas-praduga-tak-bersalah' => [
            'viral' => 'ketika-viralitas-menjadi-jalan-pintas-menuju-keadilan',
            'negara hukum' => 'gagasan-negara-hukum-dan-demokrasi',
        ],
        'kenapa-direksi-bumn-butuh-payung-hukum-bernama-business-judgment-rule' => [
            'direksi' => 'memahami-kewenangan-direksi-dalam-perseroan-terbatas',
            'perseroan terbatas' => 'mengenal-apa-itu-perseroan-terbatas',
            'RUPS' => 'memahami-kewenangan-rapat-umum-pemegang-saham-dalam-perseroan-terbatas',
            'merger' => 'kapan-merger-akuisisi-wajib-lapor-ke-komisi-pengawas-persaingan-usaha',
        ],
        'ai-dalam-kampanye-pemilu-indonesia-belajar-dari-korea-selatan' => [
            'pengujian Undang-Undang' => 'judicial-review-wujud-checks-and-balances-dalam-negara-hukum',
        ],
        'dissenting-opinion-dalam-sistem-peradilan-di-indonesia' => [
            'dissenting opinion' => 'dissenting-dan-concurring-opinion-jejak-perbedaan-dalam-putusan-hakim',
            'pengujian undang-undang' => 'judicial-review-wujud-checks-and-balances-dalam-negara-hukum',
        ],
        'memahami-hukum-dari-berbagai-sudut-pandang' => [
            'Negara hukum' => 'gagasan-negara-hukum-dan-demokrasi',
        ],
        'dari-pedoman-kabinet-merah-putih-menuju-ruu-lembaga-kepresidenan' => [
            'negara hukum' => 'gagasan-negara-hukum-dan-demokrasi',
        ],
        'asas-legalitas-membatasi-kekuasaan-negara-dalam-hukum-pidana' => [
            'Komisi Pemberantasan Korupsi' => 'menelusuri-perjalanan-kelembagaan-kpk-dalam-dua-dekade',
        ],
        'hak-prerogratif-presiden-seberapa-jauh-kekuasaan-itu-dapat-digunakan' => [
            'negara hukum' => 'gagasan-negara-hukum-dan-demokrasi',
        ],
        'bukan-sekadar-putusan-mengapa-yurisprudensi-penting-dalam-praktik-peradilan' => [
            'pengujian undang-undang' => 'judicial-review-wujud-checks-and-balances-dalam-negara-hukum',
        ],
        'mengenal-apa-itu-pengesahan-perjanjian-internasional-dan-undang-undang-ratifikasi' => [
            'hierarki peraturan perundang-undangan' => 'diskursus-tap-mpr-hierarki-peraturan-perundang-undangan',
            'supremasi Konstitusi' => 'konstitusi-membentuk-dan-membatasi-kekuasaan',
        ],
        'kilas-singkat-seputar-administrative-penal-law' => [
            'Pelindungan Data Pribadi' => 'pp-no-33-tahun-2026-dan-penguatan-rezim-pelindungan-data-pribadi-di-indonesia-dari-persetujuan-formal-menuju-tata-kelola-data-yang-akuntabel',
        ],
        'tatib-mpr-melampaui-uu-md3-menyoal-batas-kewenangan-membentuk-alat-kelengkapan' => [
            'hierarki peraturan perundang-undangan' => 'diskursus-tap-mpr-hierarki-peraturan-perundang-undangan',
            'negara hukum' => 'gagasan-negara-hukum-dan-demokrasi',
        ],
        'judicial-review-wujud-checks-and-balances-dalam-negara-hukum' => [
            'negara hukum' => 'gagasan-negara-hukum-dan-demokrasi',
            'hukum tertinggi' => 'konstitusi-membentuk-dan-membatasi-kekuasaan',
            'kedudukan hukum' => 'bisakah-kerugian-konstitusional-diukur',
        ],
        'pp-no-33-tahun-2026-dan-penguatan-rezim-pelindungan-data-pribadi-di-indonesia-dari-persetujuan-formal-menuju-tata-kelola-data-yang-akuntabel' => [
            'subjek data pribadi' => 'mengurai-hak-serta-alasan-penamaan-subjek-data-pribadi',
            'Pengendali data pribadi' => 'apa-siapa-dan-bagaimana-kewajiban-pengendali-data-pribadi',
        ],
        'setelah-bertahun-tahun-berstatus-hubungan-kemitraan-akankah-ruu-pelindungan-ketenagakerjaan-mengubah-nasib-pekerja-platform-digital' => [
            'hubungan kemitraan' => 'polemik-pemberian-status-hubungan-kemitraan-terhadap-pekerja-platform-digital',
            'judicial review' => 'judicial-review-wujud-checks-and-balances-dalam-negara-hukum',
        ],
        'konstitusionalisme-membatasi-kekuasaan-menjaga-kebebasan' => [
            'negara hukum' => 'gagasan-negara-hukum-dan-demokrasi',
        ],
        'menanti-uu-perampasan-aset-belajar-dari-penerapan-non-conviction-based-asset-forfeiture' => [
            'KPK' => 'menelusuri-perjalanan-kelembagaan-kpk-dalam-dua-dekade',
        ],
        'constitutional-complaint-mekanisme-perlindungan-hak-yang-belum-dimiliki-indonesia' => [
            'judicial review' => 'judicial-review-wujud-checks-and-balances-dalam-negara-hukum',
        ],
        'dpr-dari-masa-ke-masa-perjalanan-lembaga-perwakilan-dalam-dinamika-ketatanegaraan' => [
            'Pemilu 1955' => 'dari-demokrasi-parlementer-hingga-pemilu-serentak-sudah-berapa-kali-indonesia-menyelenggarakan-pemilu',
            'bikameral' => 'mpr-dpr-dan-dpd-tiga-wajah-perwakilan-dalam-demokrasi-konstitusional',
        ],
        'tiga-fungsi-dpr-legislasi-anggaran-dan-pengawasan' => [
            'DPD' => 'mpr-dpr-dan-dpd-tiga-wajah-perwakilan-dalam-demokrasi-konstitusional',
        ],
        'memahami-kewenangan-direksi-dalam-perseroan-terbatas' => [
            'Perseroan Terbatas' => 'mengenal-apa-itu-perseroan-terbatas',
            'Dewan Komisaris' => 'memahami-kewenangan-dewan-komisaris-dalam-perseroan-terbatas',
            'Rapat Umum Pemegang Saham' => 'memahami-kewenangan-rapat-umum-pemegang-saham-dalam-perseroan-terbatas',
        ],
        'bisakah-presiden-kembali-dipilih-mpr-membaca-batas-perubahan-uud-nri-1945' => [
            'mengubah konstitusi' => 'siapa-yang-berwenang-mengubah-konstitusi-mengenal-primary-dan-secondary-constituent-power',
        ],
        'permohonan-diajukan-ke-mk-perkara-phpu-presiden-2024-diregistrasi' => [
            'pendidikan Gibran' => 'hakim-dalami-kedudukan-certificate-of-attendance-dalam-pendidikan-gibran',
        ],
        'sekuritisasi-aset-menjadikan-aset-menjadi-efek' => [
            'perseroan terbatas' => 'mengenal-apa-itu-perseroan-terbatas',
        ],
        'sidang-pertama-phpu-presiden-pemohon-meminta-ruang-pembuktian' => [
            'Perkara Nomor 01/PHPU.PRES-XXIV/2026' => 'permohonan-diajukan-ke-mk-perkara-phpu-presiden-2024-diregistrasi',
            'pendidikan Gibran' => 'hakim-dalami-kedudukan-certificate-of-attendance-dalam-pendidikan-gibran',
            'Bawaslu' => 'mengenal-kpu-bawaslu-dan-dkpp-tiga-lembaga-dalam-penyelenggaraan-pemilu',
        ],
        'kpu-persoalan-syarat-pendidikan-dinilai-bukan-sengketa-hasil' => [
            'Perkara Nomor 01/PHPU.PRES-XXIV/2026' => 'permohonan-diajukan-ke-mk-perkara-phpu-presiden-2024-diregistrasi',
            'pendidikan Gibran' => 'hakim-dalami-kedudukan-certificate-of-attendance-dalam-pendidikan-gibran',
            'Bawaslu' => 'mengenal-kpu-bawaslu-dan-dkpp-tiga-lembaga-dalam-penyelenggaraan-pemilu',
        ],
        'hakim-dalami-kedudukan-certificate-of-attendance-dalam-pendidikan-gibran' => [
            'perkara Nomor 01/PHPU.PRES-XXIV/2026' => 'permohonan-diajukan-ke-mk-perkara-phpu-presiden-2024-diregistrasi',
            'ijazah' => 'mk-tak-temukan-bukti-gibran-memiliki-ijazah-mengapa-tetap-tak-membatalkan-jabatannya',
        ],
        'pendekatan-per-se-illegal-dan-rule-of-reason-dalam-hukum-persaingan-usaha' => [
            'Komisi Pengawas Persaingan Usaha' => 'kapan-merger-akuisisi-wajib-lapor-ke-komisi-pengawas-persaingan-usaha',
        ],
        'inkonstitusionalitas-presiden-memilih-calon-wakil-presiden-dalam-kekosongan-jabatan' => [
            'Tata Tertib MPR' => 'tatib-mpr-melampaui-uu-md3-menyoal-batas-kewenangan-membentuk-alat-kelengkapan',
            'kekosongan jabatan Wakil Presiden' => 'memaknai-kata-hari-dalam-pasal-8-ayat-2-uud-nri-tahun-1945-hari-kalender-atau-hari-kerja',
        ],
        'sejarah-dan-konsep-agreement-on-rules-of-origin-dalam-hukum-perdagangan-internasional' => [
            'perjanjian internasional' => 'mengenal-apa-itu-pengesahan-perjanjian-internasional-dan-undang-undang-ratifikasi',
        ],
        'beda-konsep-afiliasi-dalam-hukum-persaingan-usaha-dengan-hukum-pasar-modal' => [
            'Komisi Pengawas Persaingan Usaha' => 'kapan-merger-akuisisi-wajib-lapor-ke-komisi-pengawas-persaingan-usaha',
        ],
        'mk-tak-temukan-bukti-gibran-memiliki-ijazah-mengapa-tetap-tak-membatalkan-jabatannya' => [
            'PHPU' => 'permohonan-diajukan-ke-mk-perkara-phpu-presiden-2024-diregistrasi',
            'syarat pendidikan' => 'hakim-dalami-kedudukan-certificate-of-attendance-dalam-pendidikan-gibran',
            'Bawaslu' => 'mengenal-kpu-bawaslu-dan-dkpp-tiga-lembaga-dalam-penyelenggaraan-pemilu',
        ],
        'pengangkatan-26-anggota-wantimpres-yang-melampaui-batas-waktu' => [
            'negara hukum' => 'gagasan-negara-hukum-dan-demokrasi',
        ],
        'dari-demokrasi-parlementer-hingga-pemilu-serentak-sudah-berapa-kali-indonesia-menyelenggarakan-pemilu' => [
            'Konstituante' => 'dpr-dari-masa-ke-masa-perjalanan-lembaga-perwakilan-dalam-dinamika-ketatanegaraan',
            'pemilihan presiden secara langsung' => 'bisakah-presiden-kembali-dipilih-mpr-membaca-batas-perubahan-uud-nri-1945',
        ],
        'memahami-kewenangan-dewan-komisaris-dalam-perseroan-terbatas' => [
            'Perseroan Terbatas' => 'mengenal-apa-itu-perseroan-terbatas',
            'direksi' => 'memahami-kewenangan-direksi-dalam-perseroan-terbatas',
            'Rapat Umum Pemegang Saham' => 'memahami-kewenangan-rapat-umum-pemegang-saham-dalam-perseroan-terbatas',
        ],
        'memahami-kewenangan-rapat-umum-pemegang-saham-dalam-perseroan-terbatas' => [
            'Perseroan Terbatas' => 'mengenal-apa-itu-perseroan-terbatas',
            'Direksi' => 'memahami-kewenangan-direksi-dalam-perseroan-terbatas',
            'Dewan Komisaris' => 'memahami-kewenangan-dewan-komisaris-dalam-perseroan-terbatas',
            'pailit' => 'apakah-perusahaan-yang-telah-dinyatakan-pailit-tetap-dapat-melanjutkan-usahanya-going-concern',
        ],
        'gagasan-negara-hukum-dan-demokrasi' => [
            'rule of law' => 'where-law-ends-tyranny-begins',
            'supremasi konstitusi' => 'konstitusi-membentuk-dan-membatasi-kekuasaan',
        ],
        'dekolonisasi-ilmu-hukum-menakar-ilmu-hukum-profetik-sebagai-paradigma-pembebasan' => [
            'positivisme' => 'memahami-hukum-dari-berbagai-sudut-pandang',
        ],
        'memaknai-kata-hari-dalam-pasal-8-ayat-2-uud-nri-tahun-1945-hari-kalender-atau-hari-kerja' => [
            'Kekosongan jabatan Wakil Presiden' => 'inkonstitusionalitas-presiden-memilih-calon-wakil-presiden-dalam-kekosongan-jabatan',
            'UU MD3' => 'tatib-mpr-melampaui-uu-md3-menyoal-batas-kewenangan-membentuk-alat-kelengkapan',
        ],
        'pertanggungjawaban-hukum-manajemen-pt-danantara-investment-management-atas-rendahnya-laba-investasi' => [
            'business judgment rule' => 'kenapa-direksi-bumn-butuh-payung-hukum-bernama-business-judgment-rule',
            'Perseroan Terbatas' => 'mengenal-apa-itu-perseroan-terbatas',
            'Rapat Umum Pemegang Saham' => 'memahami-kewenangan-rapat-umum-pemegang-saham-dalam-perseroan-terbatas',
        ],
        'mengenal-pejabat-atau-petugas-pelindungan-data-pribadi-alias-data-protection-officer' => [
            'pelindungan data pribadi' => 'pp-no-33-tahun-2026-dan-penguatan-rezim-pelindungan-data-pribadi-di-indonesia-dari-persetujuan-formal-menuju-tata-kelola-data-yang-akuntabel',
            'Pengendali Data Pribadi' => 'apa-siapa-dan-bagaimana-kewajiban-pengendali-data-pribadi',
            'subjek data' => 'mengurai-hak-serta-alasan-penamaan-subjek-data-pribadi',
        ],
        'apa-siapa-dan-bagaimana-kewajiban-pengendali-data-pribadi' => [
            'Pelindungan Data Pribadi' => 'pp-no-33-tahun-2026-dan-penguatan-rezim-pelindungan-data-pribadi-di-indonesia-dari-persetujuan-formal-menuju-tata-kelola-data-yang-akuntabel',
            'Subjek Data Pribadi' => 'mengurai-hak-serta-alasan-penamaan-subjek-data-pribadi',
            'Pejabat atau Petugas Pelindungan Data Pribadi' => 'mengenal-pejabat-atau-petugas-pelindungan-data-pribadi-alias-data-protection-officer',
        ],
        'mengurai-hak-serta-alasan-penamaan-subjek-data-pribadi' => [
            'Pelindungan Data Pribadi' => 'pp-no-33-tahun-2026-dan-penguatan-rezim-pelindungan-data-pribadi-di-indonesia-dari-persetujuan-formal-menuju-tata-kelola-data-yang-akuntabel',
            'Pengendali Data Pribadi' => 'apa-siapa-dan-bagaimana-kewajiban-pengendali-data-pribadi',
        ],
    ];

    public function up(): void
    {
        $published = Insight::query()->published()->pluck('slug')->flip();

        foreach (self::LINKS as $slug => $links) {
            $insight = Insight::query()->where('slug', $slug)->first();

            if (! $insight) {
                continue;
            }

            // Huruf miring yang salah letak pada artikel PT DIM; teksnya sama.
            $content = str_replace(
                '<em>prinsip</em> b<em>usiness judgment rule</em>',
                'prinsip <em>business judgment rule</em>',
                (string) $insight->content,
            );

            foreach ($links as $anchor => $target) {
                if ($published->has($target) && ! str_contains($content, "/insight/{$target}\"")) {
                    $content = self::link($content, (string) $anchor, "https://edulawproject.id/insight/{$target}");
                }
            }

            if ($content === $insight->content) {
                continue;
            }

            DB::transaction(function () use ($insight, $content): void {
                app(InsightRevisionService::class)->capture($insight);
                DB::table('insights')->where('id', $insight->id)->update(['content' => $content]);
            });
        }
    }

    private static function link(string $html, string $anchor, string $url): string
    {
        $done = false;
        $sections = preg_split('~(<blockquote\b.*?</blockquote>)~su', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html];

        foreach ($sections as $index => $section) {
            if ($done || str_starts_with($section, '<blockquote')) {
                continue;
            }

            $sections[$index] = preg_replace_callback(
                '~(<(p|li)\b[^>]*>)((?:(?!</?(?:p|li)\b).)*)(</\2>)~su',
                function (array $match) use ($anchor, $url, &$done): string {
                    if ($done || mb_strlen(trim(html_entity_decode(strip_tags($match[3])))) <= self::MIN_BLOCK_LENGTH) {
                        return $match[0];
                    }

                    return $match[1].self::linkInline($match[3], $anchor, $url, $done).$match[4];
                },
                $section,
            ) ?? $section;
        }

        return implode('', $sections);
    }

    private static function linkInline(string $html, string $anchor, string $url, bool &$done): string
    {
        $parts = preg_split('~(<(a|sup)\b.*?</\2>|<[^>]+>)~su', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_OFFSET_CAPTURE) ?: [];
        $result = '';
        $cursor = 0;

        foreach ($parts as [$part, $offset]) {
            if ($offset < $cursor) {
                continue;
            }

            $cursor = $offset + strlen($part);
            $position = $done || str_starts_with($part, '<') ? false : strpos($part, $anchor);

            if ($position !== false) {
                $part = substr($part, 0, $position).'<a href="'.$url.'">'.$anchor.'</a>'.substr($part, $position + strlen($anchor));
                $done = true;
            }

            $result .= $part;
        }

        return $result;
    }

    public function down(): void
    {
        // Versi lama dapat dipulihkan dari riwayat artikel di admin.
    }
};
