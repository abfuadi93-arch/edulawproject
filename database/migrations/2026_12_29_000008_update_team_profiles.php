<?php

use App\Models\Author;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Profil 21 anggota tim serta empat koreksi data, atas permintaan Abdul Basid Fuadi, 29 Desember 2026.
 */
return new class extends Migration
{
    /** Profil yang sebelumnya kosong. Yang sudah diisi pemiliknya tidak ditimpa. */
    private const NEW_BIOS = [
        'sizil-azzahra-sadillah' => 'Sizil Azzahra Sa\'dillah adalah Program & Finance Manager Edulaw Project. Ia menekuni hukum asuransi dan ketenagakerjaan. Skripsinya di UIN Sunan Kalijaga membahas asas utmost good faith setelah Putusan Mahkamah Konstitusi Nomor 83/PUU-XXII/2024. Di Edulaw, ia menulis tentang status pekerja platform digital dan business judgment rule bagi direksi BUMN.',
        'festy-nur-fajruroh' => 'Festy Nur Fajruroh adalah Communications Manager Edulaw Project. Ia menekuni hubungan kewenangan dan keuangan antara pusat dan daerah. Skripsinya di UIN Sunan Kalijaga membahas penarikan kembali kewenangan pertambangan di Papua ke pemerintah pusat. Ia juga ikut menulis artikel tentang peran DPD dalam desentralisasi fiskal.',
        'amirudin-nur-wahid' => 'Amirudin Nur Wahid adalah Senior Researcher Edulaw Project dan mahasiswa Magister Hukum Bisnis dan Kenegaraan Universitas Gadjah Mada. Ia menekuni hukum pelindungan data pribadi. Skripsinya di Hukum Ekonomi Syariah UIN Sunan Kalijaga mengkaji peran pejabat pelindungan data di sektor perbankan. Tulisannya yang lain membahas monetisasi data pribadi, kebijakan pusat data, dan peretasan aset kripto.',
        'naufal-rizqiyanto' => 'Naufal Rizqiyanto adalah Senior Researcher Edulaw Project dan lulusan Magister Hukum Bisnis dan Kenegaraan Universitas Gadjah Mada. Ia menekuni hukum pajak dan keuangan negara. Artikelnya di Trunojoyo Law Review membahas pengaturan pajak ekonomi digital, dan di Jurnal Interpretasi Hukum ia mengkaji penganggaran berbasis kinerja di Bawaslu. Ia juga menulis tentang penataan Komisi Kebenaran dan Rekonsiliasi serta pemilihan rektor.',
        'rahmatika-monati' => 'Rahmatika Monati adalah Senior Researcher Edulaw Project. Ia menekuni keterwakilan perempuan dalam lembaga perwakilan. Di Jurnal Bina Praja, ia menulis tentang sistem zipper untuk mencapai keterwakilan 30 persen di parlemen dan tentang kuota perempuan bagi calon anggota DPD. Skripsinya di UIN Sunan Kalijaga mengkaji kepastian hukum dalam pembentukan undang-undang.',
        'mely-noviyanti' => 'Mely Noviyanti adalah Senior Researcher Edulaw Project. Ia menekuni putusan pengadilan dan dampaknya. Skripsinya di UIN Sunan Kalijaga membahas dampak Putusan Mahkamah Konstitusi Nomor 12/PUU-XXII/2024 terhadap caleg terpilih yang maju dalam Pilkada 2024. Ia ikut menulis artikel tentang abusive judicial review, dan di Edulaw mengulas dissenting opinion serta pemaafan hakim.',
        'lalu-rizqi-ramdani-alfaen' => 'Lalu Rizqi Ramdani Alfaen adalah Senior Researcher Edulaw Project. Ia menekuni pertimbangan hakim dan praktik peradilan. Skripsinya di Ilmu Hukum UIN Sunan Kalijaga mengkaji pertimbangan hakim dalam perkara dispensasi kawin di Pengadilan Agama Praya. Di Edulaw, ia menulis tentang dissenting opinion dan keterwakilan perempuan di daerah pemilihan.',
        'fadlah-nur' => 'Fadlah Nur adalah Senior Researcher Edulaw Project. Ia menekuni kewenangan lembaga negara. Skripsinya di UIN Sunan Kalijaga membahas kewenangan Presiden menghapus tantiem komisaris BUMN. Ia juga ikut menulis artikel tentang kedudukan TAP MPR setelah amandemen UUD 1945 di Jurnal Restorasi Hukum.',
        'laila-andayani' => 'Laila Andayani adalah Senior Researcher Edulaw Project dengan fokus pada penataan peraturan daerah. Skripsinya di UIN Sunan Kalijaga mengkaji penggunaan metode omnibus dalam penyusunan rancangan peraturan daerah.',
        'siti-iqsobayani-putri-yuliani' => 'Siti Iqsobayani Putri Yuliani adalah Senior Researcher Edulaw Project dengan fokus pada hukum pertanahan. Skripsinya di UIN Sunan Kalijaga mengkaji mediasi sengketa tanah akibat wanprestasi di Kantor Pertanahan Kota Yogyakarta.',
        'anisa-zahra-nur-umar' => 'Anisa Zahra Nur Umar adalah Senior Researcher Edulaw Project dan Analis Perkara Peradilan di lingkungan Mahkamah Agung RI. Ia alumnus Ilmu Hukum UIN Sunan Kalijaga. Pekerjaannya bersentuhan langsung dengan penanganan perkara di peradilan agama.',
        'siti-mahmudha' => 'Siti Mahmuda adalah Senior Researcher Edulaw Project dan alumnus Perbandingan Mazhab UIN Sunan Kalijaga. Ia menekuni sistem pemilu dari sudut hukum tata negara dan hukum Islam. Skripsinya menganalisis sistem pemilu proporsional melalui konsep party representation dan sadd az-zari\'ah. Di Edulaw, ia menulis tentang R.A. Kartini.',
        'fariha-qonita-salma' => 'Fariha Qonita Salma adalah Opportunity Administrator Edulaw Project dan anggota Komunitas Pemerhati Konstitusi UIN Sunan Kalijaga. Ia menaruh perhatian pada hak konstitusional di ruang digital. Di Padjadjaran Law Review, ia ikut menulis artikel yang menempatkan hak konstitusional digital sebagai hak fundamental melalui pendekatan kepentingan Roscoe Pound.',
        'moh-shadam-taqiyyuddin-azka' => 'Moh Shadam Taqiyyuddin Azka adalah Desainer Grafis Edulaw Project. Ia juga layout editor di beberapa jurnal Fakultas Ekonomi dan Bisnis Islam UIN Sunan Kalijaga. Alumnus Manajemen Keuangan Syariah UIN Sunan Kalijaga dan Pondok Pesantren Al-Ghozali ini meneliti keuangan Islam. Skripsinya mengkaji perkembangan pasar sukuk di Indonesia, dan artikelnya membahas literasi keuangan Generasi Z, zakat, serta usaha kecil.',
        'muhammad-zaki-mubarok' => 'Muhammad Zaki Mubarok adalah Writer Edulaw Project. Ia menekuni hukum perjanjian internasional. Skripsinya di UIN Sunan Kalijaga membahas pengujian konstitusionalitas undang-undang ratifikasi. Di Edulaw, ia juga menulis tentang perampasan aset tanpa pemidanaan dan perlindungan pihak ketiga dalam penyitaan.',
        'bhinta-musyarofah' => 'Bhinta Musyarofah adalah Writer Edulaw Project dengan fokus pada kejahatan keuangan digital. Skripsinya di UIN Sunan Kalijaga mengkaji tindak pidana pencucian uang melalui aset kripto dan kedudukan bukti digital.',
    ];

    /** Pengganti profil lama: [awal kalimat lama, profil baru]. Yang sudah diubah orang lain tidak ditimpa. */
    private const REPLACED_BIOS = [
        'azmi-fathu-rohman' => ['Azmi Fathu Rohman adalah peneliti hukum', 'Azmi Fathu Rohman adalah Co-Founder dan Executive Director Edulaw Project serta lawyer di Pillar Law Firm. Ia menekuni pembentukan undang-undang dan hukum pemilu. Skripsinya di UIN Sunan Kalijaga membahas praktik fast-track legislation, dan tesisnya di Magister Hukum Universitas Gadjah Mada mengkaji penyusunan Program Legislasi Nasional prioritas. Di jurnal Lex Renaissance, ia menulis tentang penerapan Prinsip Purcell oleh Mahkamah Konstitusi.'],
        'umi-zakia-azzahro' => ['Umi Zakia Azzahro adalah peneliti hukum', 'Umi Zakia Azzahro adalah Co-Founder Edulaw Project dan peneliti di Hicon. Ia menekuni pembuktian tindak pidana pencucian uang. Skripsinya di Ilmu Hukum UIN Sunan Kalijaga mengkaji laporan hasil analisis PPATK sebagai alat bukti. Di bidang hukum tata negara, ia menulis tentang pemilihan kepala daerah asimetris dan pemakzulan presiden.'],
        'faraz-almira-arelia' => ['Faraz Almira Arelia merupakan Associate', 'Faraz Almira Arelia adalah Co-Founder dan Director of Research Edulaw Project serta Associate di Asentya Legal Advisor. Praktiknya berfokus pada hukum perusahaan, meliputi transaksi korporasi, perjanjian komersial, uji tuntas hukum, dan sengketa perdata. Di Edulaw, ia menulis tentang kewenangan direksi, komisaris, dan RUPS, serta kelangsungan usaha perusahaan pailit. Publikasinya di bidang ketatanegaraan membahas DPD, Ibu Kota Nusantara, dan Perppu Cipta Kerja.'],
        'siti-zahra' => ['Siti Zahra adalah peneliti hukum', 'Siti Zahra adalah Program & Administration Manager Edulaw Project. Ia menekuni kelembagaan negara dan pemilu. Artikelnya di Jurnal Restorasi Hukum membahas kedudukan TAP MPR setelah amandemen UUD 1945, dan ia ikut menulis tentang pemilihan kepala daerah asimetris. Di Edulaw, ia mengulas DPR serta peran KPU, Bawaslu, dan DKPP.'],
        'muhamad-riziq-maulana' => ['Muhamad Riziq Maulana adalah peneliti hukum', 'Muhamad Riziq Maulana adalah Editorial Manager Edulaw Project. Ia menekuni hukum lembaga kepresidenan. Artikelnya membahas pengaturan Presiden yang berhalangan sementara, dan di Edulaw ia menulis tentang pengisian jabatan Wakil Presiden serta tenggat waktu dalam Pasal 8 ayat (2) UUD 1945. Ia juga ikut menulis tentang undang-undang yang berasal dari Perpu dan hak konstitusional digital.'],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::NEW_BIOS as $slug => $bio) {
                DB::table('authors')->where('slug', $slug)
                    ->where(fn ($query) => $query->whereNull('bio')->orWhere('bio', ''))
                    ->update(['bio' => $bio]);
            }

            foreach (self::REPLACED_BIOS as $slug => [$opening, $bio]) {
                DB::table('authors')->where('slug', $slug)->where('bio', 'like', '%'.$opening.'%')->update(['bio' => $bio]);
            }

            $this->correctNames();
            $this->correctPublication();
        });
    }

    private function correctNames(): void
    {
        $mahmuda = DB::table('authors')->where('slug', 'siti-mahmudha')->first();

        if ($mahmuda) {
            DB::table('authors')->where('id', $mahmuda->id)->update([
                'name' => 'Siti Mahmuda',
                'slug' => Author::uniqueSlugFor('Siti Mahmuda', $mahmuda->id),
            ]);
            DB::table('users')->where('id', $mahmuda->user_id)->where('name', 'Siti Mahmudha')->update(['name' => 'Siti Mahmuda']);
        }

        DB::table('authors')->where('slug', 'moh-shadam-taqiyyuddin-azka')->where('position', 'Designer Grafis')
            ->update(['position' => 'Desainer Grafis']);
        DB::table('users')->where('name', 'Moh Shadam Taqiyyuddin Azka')->where('position', 'Designer Grafis')
            ->update(['position' => 'Desainer Grafis']);
    }

    private function correctPublication(): void
    {
        $publication = DB::table('publications')->where('slug', 'like', 'menakar-ulang-kedudukan-tap-mpr%')->first();

        if (! $publication) {
            return;
        }

        $changes = [];
        foreach (['title', 'seo_title', 'seo_description', 'share_title', 'share_description', 'citation_text'] as $field) {
            $changes[$field] = $publication->{$field} === null
                ? null
                : preg_replace('~\bPerudang[- ]Undangan\b|\bPerudang[- ]Udangan\b~iu', 'Perundang-Undangan', $publication->{$field});
        }
        // Jurnal Restorasi Hukum Vol. 8 No. 1 terbit Juni 2025, bukan 2026.
        if (str_starts_with((string) $publication->published_at, '2026-06')) {
            $changes['published_at'] = '2025-06-01';
        }
        if (filled($publication->publication_date_text)) {
            $changes['publication_date_text'] = str_replace('2026', '2025', $publication->publication_date_text);
        }
        DB::table('publications')->where('id', $publication->id)->update($changes);

        $order = 0;
        foreach (['fadlah-nur', 'nabilla-syifa-auliya', 'siti-zahra'] as $slug) {
            $authorId = DB::table('authors')->where('slug', $slug)->value('id');

            // Penulis dari luar tim: tercatat pada publikasinya, tetapi tidak tampil di daftar tim.
            if (! $authorId && $slug === 'nabilla-syifa-auliya') {
                $authorId = DB::table('authors')->insertGetId([
                    'name' => 'Nabilla Syifa Auliya', 'slug' => $slug, 'institution' => 'UIN Sunan Kalijaga',
                    'is_active' => true, 'show_in_organization' => false, 'show_in_contributor_section' => false,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            if ($authorId) {
                DB::table('author_publication')->updateOrInsert(
                    ['author_id' => $authorId, 'publication_id' => $publication->id],
                    ['author_order' => ++$order, 'role' => 'Penulis', 'created_at' => now(), 'updated_at' => now()],
                );
            }
        }
    }

    public function down(): void
    {
        // Koreksi data; profil dapat diubah lagi di admin.
    }
};
