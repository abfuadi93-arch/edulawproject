<?php

use App\Models\Insight;
use App\Services\InsightRevisionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 72 subjudul untuk 20 artikel, disetujui 29 Desember 2026.
 *
 * Subjudul disisipkan sebelum paragraf yang diawali teks di sebelah kirinya. Isi paragraf tidak berubah.
 * Artikel yang sudah diberi subjudul oleh editor dilewati.
 */
return new class extends Migration
{
    /** @var array<string, array<string, string>> artikel => [awal paragraf => subjudul] */
    private const SUBHEADINGS = [
        'ruu-kuhap-pembaruan-yang-menguatkan-akuntabilitas-atau-memperluas-diskresi' => [
            'KUHAP yang berlaku saat ini mulai efektif pada 31 Desember 1981' => 'Mengapa KUHAP Perlu Diperbarui',
            'Namun demikian, pembaruan melalui RUU KUHAP juga memunculkan sejumlah persoalan' => 'Tiga Persoalan Krusial dalam RUU KUHAP',
            'Dalam bidang pembuktian, RUU KUHAP juga perlu memberikan standar' => 'Pembuktian dan Sidang Elektronik',
            'Pada akhirnya, seluruh pembahasan tersebut bermuara pada satu persoalan utama' => 'Mengukur Arah Pembaruan KUHAP',
        ],
        'where-law-ends-tyranny-begins' => [
            'Kutipan ini berasal dari Two Treatises of Government karya John Locke' => 'Apa yang Dimaksud Locke dengan Tirani?',
            'Dari titik ini, gagasan Locke berkelindan langsung dengan teori negara hukum' => 'Negara Hukum dan Konstitusionalisme',
            'Dalam konteks Indonesia, semangat Locke pada dasarnya tercermin' => 'Peringatan Locke bagi Indonesia',
        ],
        'r-a-kartini-jejak-perempuan-pencerah-bangsa' => [
            'Raden Ajeng Kartini lahir pada 21 April 1879 di Jepara' => 'Masa Kecil dan Pingitan',
            'Meski dipingit dan tidak lagi dapat melanjutkan sekolah, Kartini tidak menyerah' => 'Gagasan Kartini dalam Surat',
            'Kegigihan Kartini tidak berhenti pada gagasan' => 'Mendirikan Sekolah di Rembang',
            'Warisan Kartini tetap menyala sampai hari ini' => 'Warisan Kartini Hari Ini',
        ],
        'ketika-kepastian-hukum-tidak-cukup-membaca-peringatan-radbruch-tentang-keadilan-dan-kemanfaatan' => [
            'Radbruch bukan sekadar akademisi yang memberi petuah' => 'Mengapa Radbruch Mengkritik Kepastian Formal?',
            'Dari pengalaman sejarah itulah Radbruch merumuskan' => 'Formula Radbruch dan Tiga Nilai Hukum',
            'Apa relevansinya bagi kita di Indonesia?' => 'Relevansinya bagi Indonesia',
            'Radbruch menawarkan cara pikir yang lebih disiplin' => 'Tiga Pertanyaan untuk Menguji Hukum',
        ],
        'menjaga-marwah-perguruan-tinggi-dari-kejahatan-seksual' => [
            'Berdasarkan data Kementerian Pemberdayaan Perempuan dan Perlindungan Anak' => 'Gambaran Kasus Kekerasan pada 2025',
            'Terkait dengan permasalah tersebut, pemerintah telah berkomitmen' => 'UU TPKS dan Satuan Tugas di Kampus',
            'Perguruan tinggi yang gagal memberikan rasa aman' => 'Rasa Aman sebagai Tanggung Jawab Kampus',
        ],
        'ujian-berat-reformasi-birokrasi-di-indonesia' => [
            'Dalam pelaksanaanya, terdapat dua tingkat reformasi birokrasi' => 'Dua Tingkat Reformasi Birokrasi',
            'Namun dalam perjalanannya, terjadi fenomena-fenomena yang mencoreng' => 'Korupsi Menguji Reformasi Birokrasi',
            'Salah satu tantangan utama adalah budaya kerja birokrasi' => 'Budaya Kerja dan Kesenjangan Teknologi',
        ],
        'dialektika-asas-nebis-in-idem-dalam-hukum-acara-perdata' => [
            'Landasan normatif utama asas ini dalam ranah keperdataan' => 'Pasal 1917 KUHPerdata sebagai Dasar Hukum',
            'Namun, dalam perkembangannya, Mahkamah Agung' => 'Kelonggaran Syarat Subjektif dalam SEMA 7/2012',
            'Secara doktrinal, M. Yahya Harahap (2007) menekankan' => 'Parameter dalam Doktrin dan Yurisprudensi',
        ],
        'work-life-balance-di-era-hustle-culture-menakar-perlindungan-hukum-terhadap-hak-atas-kesehatan-mental' => [
            'Work-life balance pada dasarnya merujuk pada keseimbangan proporsional' => 'Apa Itu Work-Life Balance?',
            'Secara normatif, Indonesia merupakan negara hukum' => 'Kesehatan Mental sebagai Bagian dari Hak Konstitusional',
            'Namun demikian, terdapat kesenjangan antara norma hukum' => 'Kesenjangan antara Norma dan Kebijakan',
            'Oleh karena itu, diperlukan penguatan kebijakan' => 'Kebijakan Pencegahan yang Diperlukan',
        ],
        'kekosongan-jabatan-direksi-pada-perseroan-siapa-yang-berwenang-menggantikannya' => [
            'Undang-Undang Nomor 40 Tahun 2007 tentang Perseroan Terbatas' => 'Kedudukan Direksi Menurut UU PT',
            'Permasalahan kemudian muncul apabila seluruh jabatan Direksi menjadi kosong' => 'Kapan Jabatan Direksi Dianggap Kosong?',
            'Meskipun demikian, menariknya UU PT tidak memberikan jawaban' => 'Siapa yang Menggantikan Direksi?',
            'Lalu, sampai kapan Dewan Komisaris dapat menjalankan fungsi tersebut?' => 'Berapa Lama Dewan Komisaris Dapat Menggantikan?',
        ],
        'ketika-viralitas-menjadi-jalan-pintas-menuju-keadilan' => [
            'Di tengah perubahan tersebut, muncul sebuah fenomena' => 'Apa Itu No Viral, No Justice?',
            'Gambaran tersebut dapat dilihat dalam kasus penganiayaan' => 'Ketika Media Sosial Membantu Penegakan Hukum',
            'Namun demikian, di balik manfaat tersebut' => 'Ancaman bagi Persamaan di Hadapan Hukum',
            'Selain mengancam prinsip persamaan di hadapan hukum' => 'Risiko terhadap Due Process of Law',
        ],
        'norma-tanpa-sanksi-nestapa-kepastian-hukum-dalam-keterwakilan-perempuan-di-daerah-pemilihan' => [
            'Pada Pasal 173 ayat (2) huruf e, mewajibkan partai politik' => 'Kuota 30 Persen Tanpa Sanksi',
            'Ketidakpastian hukum tersebut akhirnya menemui titik terang' => 'Putusan MK Nomor 128/PUU-XXIV/2026',
            'Dalam putusan tersebut, Mahkamah ingin memastikan' => 'Makna Putusan bagi Partai Politik',
        ],
        'menelusuri-perjalanan-kelembagaan-kpk-dalam-dua-dekade' => [
            'KPK lahir melalui UU Nomor 30 Tahun 2002' => 'Mengapa KPK Dibentuk?',
            'Perjalanan KPK tidak selalu berjalan mulus' => 'KPK dalam Rumpun Kekuasaan Eksekutif',
            'Revisi ini memicu gelombang kritik' => 'Kritik terhadap Revisi UU KPK',
            'Perdebatan mengenai revisi UU KPK tidak cukup dinilai' => 'Penindakan KPK setelah Revisi',
        ],
        'kenapa-direksi-bumn-butuh-payung-hukum-bernama-business-judgment-rule' => [
            'Kasus investasi Pertamina di Blok Basker Manta Gummy' => 'Pelajaran dari Kasus Blok Basker Manta Gummy',
            'Ke sinilah doktrin Business Judgment Rule (BJR) berperan' => 'Apa Itu Business Judgment Rule?',
            'Meski begitu, perlindungan BJR tidak berlaku otomatis' => 'Empat Syarat Perlindungan bagi Direksi',
            'Ada beberapa langkah praktis yang bisa memperkuat' => 'Langkah Praktis bagi Direksi',
        ],
        'dissenting-opinion-dalam-sistem-peradilan-di-indonesia' => [
            'Secara harfiah dissenting opinion harus diuraikan kata demi kata' => 'Pengertian Dissenting Opinion',
            'Dissenting opinion pertama kalinya memperoleh landasan yuridis' => 'Dasar Hukum Dissenting Opinion',
            'Di Indonesia praktik dissenting opinion pertama kali muncul' => 'Awal Praktik Pendapat Berbeda di Pengadilan',
            'Dalam konteks peradilan konstitusional' => 'Dissenting Opinion di Mahkamah Konstitusi',
            'Perkembangan penting mengenai praktik dissenting opinion di MK' => 'Pendapat Berbeda dalam PHPU Presiden 2024',
        ],
        'asas-legalitas-membatasi-kekuasaan-negara-dalam-hukum-pidana' => [
            'Asas legalitas dirumuskan melalui adagium' => 'Arti Nullum Crimen, Nulla Poena Sine Lege',
            'Asas legalitas karena itu mengandung fungsi pelindungan' => 'Fungsi Pelindungan dan Fungsi Instrumental',
            'Namun, fungsi instrumental tidak berarti' => 'Asas Legalitas dan Pengesampingan Perkara',
        ],
        'dissenting-dan-concurring-opinion-jejak-perbedaan-dalam-putusan-hakim' => [
            'Secara sederhana, dissenting opinion adalah pendapat hakim' => 'Apa Itu Dissenting Opinion?',
            'Secara historis, praktik ini mulai dikenal secara terbuka' => 'Dari Pengadilan Niaga ke Mahkamah Konstitusi',
            'Berbeda dengan dissenting opinion, concurring opinion' => 'Apa Itu Concurring Opinion?',
        ],
        'pemangkasan-dana-desa-untuk-kopdes-membaca-pergeseran-prioritas-pembangunan-desa' => [
            'Beragamnya usaha yang dikembangan dalam Kopdes ini' => 'Dana Desa Dipangkas 58,03 Persen',
            'Lantas pemangkasan ini menimbulkan pertanyaan' => 'Dampak Pemangkasan terhadap Otonomi Desa',
            'Untuk menyeimbangkan berdirinya Kopdes' => 'Menyeimbangkan Kopdes dan Otonomi Desa',
        ],
        'permohonan-diajukan-ke-mk-perkara-phpu-presiden-2024-diregistrasi' => [
            'Berbeda dengan dua PHPU Presiden yang diperiksa MK' => 'Diajukan Setelah Tahapan Pemilu Berakhir',
            'Pengajuan permohonan itu kemudian berlanjut ke tahap registrasi' => 'Registrasi Perkara dan PMK Nomor 1 Tahun 2026',
            'Namun, registrasi dan penetapan jadwal pemeriksaan' => 'Persoalan Hukum yang Belum Terjawab',
        ],
        'dekolonisasi-ilmu-hukum-menakar-ilmu-hukum-profetik-sebagai-paradigma-pembebasan' => [
            'Dekolonisasi juga berhubungan erat dengan relasi kuasa' => 'Watak Kolonial dalam Hukum Indonesia',
            'Persoalan baik praktik maupun keilmuan hukum saat ini' => 'Kebutuhan akan Paradigma Baru',
            'Ilmu Sosial Profetik sebagai Basis Ilmu Hukum Profetik' => 'Ilmu Sosial Profetik sebagai Basis Ilmu Hukum Profetik',
            'Sebagaimana disinggung dimuka tentang integralistik ilmu' => 'Demistifikasi: Integrasi Ilmu dan Agama',
            'Dengan demikian, wajah cita hukum profetik' => 'Cita Hukum Profetik sebagai Paradigma Pembebasan',
        ],
        'kelemahan-perlindungan-pihak-ketiga-dalam-penyitaan-denda-kuhp-baru' => [
            'Asas personalitas pidana menegaskan bahwa hukuman' => 'Asas Personalitas Pidana dalam KUHP Baru',
            'Kekhawatiran pada pasal 81 ayat (3) dan 82 ayat (1)' => 'Pengujian di Mahkamah Konstitusi',
            'Alasan pemohon ini memang belum menghasilkan putusan' => 'Pembenahan Norma dan Hak Mengajukan Keberatan',
        ],
    ];

    public function up(): void
    {
        foreach (self::SUBHEADINGS as $slug => $subheadings) {
            $insight = Insight::query()->where('slug', $slug)->first();

            if (! $insight || preg_match('~<h[2-4]\b~i', (string) $insight->content) === 1) {
                continue;
            }

            $content = self::insert((string) $insight->content, $subheadings);

            if ($content === $insight->content) {
                continue;
            }

            DB::transaction(function () use ($insight, $content): void {
                app(InsightRevisionService::class)->capture($insight);
                DB::table('insights')->where('id', $insight->id)->update(['content' => $content]);
            });
        }
    }

    /** @param array<string, string> $subheadings */
    private static function insert(string $html, array $subheadings): string
    {
        return preg_replace_callback('~<p\b[^>]*>((?:(?!</?p\b).)*)</p>~su', function (array $match) use (&$subheadings): string {
            $text = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

            foreach ($subheadings as $opening => $heading) {
                if (! str_starts_with($text, (string) $opening)) {
                    continue;
                }

                unset($subheadings[$opening]);
                $element = '<h2>'.e($heading).'</h2>';

                // Baris tebal yang isinya sudah berupa subjudul diganti, bukan digandakan.
                return $text === $heading ? $element : $element."\n".$match[0];
            }

            return $match[0];
        }, $html) ?? $html;
    }

    public function down(): void
    {
        // Versi lama dapat dipulihkan dari riwayat artikel di admin.
    }
};
