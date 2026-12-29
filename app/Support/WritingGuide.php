<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Patokan penulisan artikel, dipakai bersama oleh dasbor dan formulir artikel. Semuanya saran, bukan batas penyimpanan. */
final class WritingGuide
{
    public const TITLE_IDEAL = 80;

    public const SEO_TITLE_IDEAL = 60;

    public const EXCERPT_IDEAL = 200;

    public const SEO_DESCRIPTION_IDEAL = 160;

    /** @return list<array{part: string, target: string, tips: list<string>}> */
    public static function items(): array
    {
        return [
            ['part' => 'Judul', 'target' => 'Paling banyak '.self::TITLE_IDEAL.' karakter', 'tips' => [
                'Sebut pokok hukumnya: lembaga, undang-undang, atau putusan yang dibahas.',
                'Awali kata dengan huruf kapital, kecuali kata tugas seperti dan, di, dalam, untuk. Jangan memakai huruf kapital semua.',
                'Tanpa titik di akhir. Contoh: Kapan Merger Wajib Dilaporkan ke KPPU?',
            ]],
            ['part' => 'Panjang naskah', 'target' => 'Ringkas 500–600 kata, Analisis 800–1.500 kata', 'tips' => [
                'Hitungan tidak termasuk catatan kaki.',
                'Jawab pertanyaan pokok di paragraf pertama, lalu jelaskan alasannya.',
            ]],
            ['part' => 'Subjudul', 'target' => 'Satu setiap 200–300 kata', 'tips' => [
                'Pakai gaya Heading 2 di editor, dan Heading 3 untuk subbagian. Teks tebal tidak dikenali sebagai subjudul.',
            ]],
            ['part' => 'Ringkasan', 'target' => 'Paling banyak '.self::EXCERPT_IDEAL.' karakter', 'tips' => [
                'Satu atau dua kalimat utuh berisi persoalan dan gagasan utama.',
                'Jangan menyalin paragraf pertama.',
            ]],
            ['part' => 'Sumber dan tautan', 'target' => 'Setiap klaim hukum punya rujukan', 'tips' => [
                'Utamakan peraturan, putusan, dan dokumen resmi. Tulis nomor pasal dan nomor putusan secara lengkap.',
                'Tanda kutip hanya untuk ucapan atau teks yang sama persis dengan sumbernya.',
                'Tautkan 2–4 artikel Edulaw yang berkaitan.',
            ]],
            ['part' => 'Tampilan di Google', 'target' => 'SEO Title '.self::SEO_TITLE_IDEAL.', Deskripsi SEO '.self::SEO_DESCRIPTION_IDEAL.' karakter', 'tips' => [
                'Isi SEO Title bila judul artikelnya panjang.',
                'Deskripsi ditulis sebagai kalimat utuh, jangan terpotong.',
            ]],
            ['part' => 'Tag dan sampul', 'target' => '3–6 tag, satu gambar mendatar', 'tips' => [
                'Pilih tag yang sudah ada sebelum membuat yang baru.',
                'Sampul berformat JPG, PNG, atau WebP, paling besar 4 MB, dan boleh dipakai secara hukum.',
            ]],
        ];
    }

    /** Penghitung karakter yang berjalan saat penulis mengetik. */
    public static function characterCounter(string $field, int $ideal): HtmlString
    {
        $length = "(\$wire.\$get('data.{$field}') ?? '').length";

        return new HtmlString('<span x-data x-text="'.e("{$length} + ' / {$ideal} karakter'").'" x-bind:style="'.e("{$length} > {$ideal} ? 'color:#b45309;font-weight:700' : ''").'"></span>');
    }

    /** Jumlah kata tanpa catatan kaki, subjudul, dan tautan pada isi artikel. */
    public static function contentCounter(): HtmlString
    {
        $script = <<<'JS'
            {
                summary(html) {
                    const page = new DOMParser().parseFromString(html ?? '', 'text/html')
                    page.querySelectorAll('sup[data-footnote-id]').forEach((note) => note.remove())
                    page.querySelectorAll('p, li, h2, h3, h4, br, td, blockquote').forEach((block) => block.append(' '))
                    const words = (page.body.textContent.match(/[\p{L}\p{N}]+(?:[-'’.][\p{L}\p{N}]+)*/gu) ?? []).length
                    return `${words.toLocaleString('id-ID')} kata · ${page.querySelectorAll('h2, h3').length} subjudul · ${page.querySelectorAll('a[href]').length} tautan`
                }
            }
            JS;

        return new HtmlString('<span x-data="'.e($script).'" x-text="'.e("summary(\$wire.\$get('data.content'))").'"></span>');
    }
}
