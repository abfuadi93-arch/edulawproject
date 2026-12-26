# Catatan kaki Insight

Implementasi lokal, tanpa deployment atau perubahan massal catatan lama.

## Editor

Tambah melalui toolbar atau Ctrl+Alt+F. Klik nomor untuk menyunting/hapus. Daftar bawah mengikuti urutan naskah, dan klik baris membawa fokus ke penanda. Hapus eksplisit memerlukan konfirmasi. Menghapus penanda saja dengan Backspace ditolak jika catatan tersimpan masih ada. Catatan lama tanpa penanda tampil di daftar dengan pilihan pulihkan penanda atau hapus eksplisit.

Tempelan HTML Word dengan pasangan `#_ftnN` / `_ftnN` dikonversi sebelum pembersihan format. Pasangan yang tidak lengkap/ganda diblokir dengan pesan; clipboard tidak diubah. Teks biasa tanpa identitas Word tidak ditebak menjadi catatan kaki.

`data-footnote-content` dibawa di state editor; setelah sinkronisasi isi disimpan dalam relasi footnotes. UUID stabil, nomor mengikuti urutan naskah. Sanitasi server membatasi isi baru atau suntingan pada cetak miring dan tautan HTTP/HTTPS. Rendering publik juga disanitasi dan mengubah URL teks biasa menjadi tautan. Penyimpanan ulang tanpa perubahan mempertahankan isi mentah catatan lama.

## Penyimpanan dan revisi

Kedua jalur edit Filament serta pembuatan Insight menggunakan transaksi. Validasi menolak UUID tidak valid/ganda, ID artikel lain, penanda kosong atau isi tanpa penanda. Penghapusan hanya dilakukan bila ada niat hapus eksplisit yang cocok dengan catatan artikel tersebut.

Slug dikunci di form dan model untuk record yang memiliki riwayat publikasi. Perubahan judul tidak mengubah URL. Operasi SQL langsung yang melewati event model tetap perlu menghindari perubahan slug.

Migration baru menambah insight_content_revisions. Sebelum penyimpanan pada kedua form artikel yang sudah memiliki tanggal terbit/status published, snapshot menyimpan judul, isi, excerpt, format/pokok gagasan, gambar/meta serta seluruh catatan kaki. Aksi Pulihkan Revisi memakai izin update, pilihan versi dan konfirmasi. Versi yang ditinggalkan juga disimpan. Slug, status workflow dan relasi penulis tidak diubah oleh restore.

Riwayat lama tidak direkonstruksi; snapshot pertama berasal dari data saat pertama disimpan melalui form baru. Perubahan formulir yang belum disimpan tidak masuk snapshot. Operasi SQL langsung/layanan lain yang melewati form tidak otomatis disnapshot.

Saat kelak diterapkan: backup, jalankan migration sebelum membuka editor baru, deploy aset public/build dan bersihkan cache view. Database produksi belum disentuh.

## Tes

Tes PHP: InsightFootnoteTest, InsightFootnoteIntegrityTest, TinyMceEditorTest. Mencakup integritas, rollback form, sanitasi, link publik, UUID lintas artikel, kompatibilitas lama, slug dan restore.

Fixture browser: jalankan server HTTP lokal dari root repository lalu buka `/tests/Browser/footnotes.html`. Jangan publikasikan fixture ini sebagai halaman situs. Fixture menggunakan TinyMCE asli untuk menguji impor Word, sanitasi, popover, daftar, delete, undo/redo dan isi marker. Pintasan juga diuji melalui keyboard browser.

### Hasil verifikasi pekerjaan ini

- 17 tes khusus lulus (88 assertion), mencakup penyimpanan ulang tanpa mengubah tanggal revisi isi.
- 11 pemeriksaan fixture browser TinyMCE lulus; Ctrl+Alt+F juga membuka panel tambah melalui interaksi keyboard.
- Build Vite, pemeriksaan sintaks kedua modul JS, Pint dan git diff --check lulus.
- 84 tes regresi editorial/metadata dijalankan: 83 lulus, satu gagal pada StructuredDataTest tentang tautan tiket acara berbayar. Kegagalan dengan nama yang sama sudah tercatat pada audit sebelumnya dan tidak terkait catatan kaki.
- Suite seluruh repository dicoba, lalu dihentikan setelah lebih dari empat menit karena berkali-kali menunggu renderer QuickLook pada PDF fixture. Tidak diklaim seluruh suite lulus.
