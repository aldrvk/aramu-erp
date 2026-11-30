---
name: simplify
description: Pemeriksaan anti-slop pada kode yang berubah sebelum commit. Hapus komentar narasi, try/catch yang menelan error, helper sekali pakai, duplikasi, dan abstraksi yang tidak perlu, tanpa mengubah perilaku. Pakai saat diminta merapikan, membersihkan, deslop, review sebelum commit, atau sebelum membuka Pull Request.
---

# Pemeriksaan anti-slop ERP ARAMU

Kamu sedang meninjau **kode yang berubah saja**, bukan seluruh repositori. Tugasmu membuang kebiasaan generik AI yang ikut masuk ke perubahan ini. Jangan mendesain ulang fitur. Perilaku harus tetap sama.

Perubahan saat ini:

!`git diff --stat HEAD`

## Cara kerja

1. Baca diff lengkap (`git diff HEAD`) dan file yang tersentuh.
2. Untuk setiap fungsi, kelas, tipe, atau konstanta baru, cari dulu padanannya di repositori (`rg`) sebelum memutuskan untuk mempertahankannya.
3. Periksa daftar di bawah, urut dari atas. **Hapus dulu, baru tambah.**
4. Terapkan perbaikan, lalu jalankan `./vendor/bin/pint`, `./vendor/bin/phpstan analyse`, dan `php artisan test`. Kalau ada perubahan di `resources/js`, jalankan juga `npm run types` dan `npm run lint`.
5. Laporkan dalam tabel pendek: berkas, temuan, tindakan. Kalau tidak ada temuan, katakan begitu. Jangan mengarang temuan.

## Daftar periksa

### A. Hapus
- Komentar yang mengulang kode (`// simpan user`, `// loop setiap item`). Komentar hanya untuk alasan yang tidak terlihat dari kode, misalnya aturan bisnis dengan rujukan ke `docs/business-rules.md`.
- Docblock yang hanya mengulang tipe parameter dan return yang sudah tertulis.
- Konstanta, helper, atau wrapper yang dipakai sekali dan tidak membuat kode lebih jelas.
- Wrapper yang hanya mengganti pesan error tanpa menambah informasi.
- `dd()`, `dump()`, `ray()`, `console.log`, kode yang dikomentari, dan sisa percobaan sebelumnya.
- `TODO` tanpa nomor Issue.
- Emoji di kode, komentar, pesan commit, atau teks UI.

### B. Error harus terlihat
- Dilarang memakai `try/catch` yang menelan error, misalnya `catch (\Throwable $e) { return null; }` atau `catch { return []; }`.
- Kegagalan aturan bisnis dilempar sebagai exception: `ValidationException` atau exception domain di `app/Kernel`. Kegagalan tidak boleh dikembalikan sebagai `null`, `false`, `0`, atau array kosong, karena pemanggil jadi tidak bisa membedakannya dari hasil sah.
- Jangan membungkus `DB::transaction` dengan try/catch hanya untuk logging. Biarkan rollback dan error bekerja.
- Hapus guard defensif pada input yang sudah divalidasi Form Request atau sudah diketik ketat.
- Jangan membungkam PHPStan atau ESLint (`@phpstan-ignore`, `eslint-disable`) tanpa alasan tertulis di baris yang sama.

### C. Satu sumber kebenaran
- Nama peran dan izin hanya diambil dari `config/aramu_permissions.php`. Jangan menulis string peran di controller, Policy, atau React.
- Status dokumen hanya memakai `App\Kernel\Enums\DocStatus`.
- Rumus PPN, FEFO, moving average, dan penomoran seri masing-masing hanya ada di satu tempat di `app/Kernel`.
- Tipe TypeScript yang sudah ada jangan dideklarasikan ulang.
- Aturan yang sama (regex, daftar akun, daftar status) tidak boleh ditulis di dua tempat.

### D. Aturan arsitektur proyek
- Controller hanya memanggil Action, tanpa logika bisnis. React hanya menampilkan data dari props Inertia, tanpa query dan tanpa hitungan bisnis.
- Pembagian tugas:
  - otorisasi di Policy (izin dan status dokumen)
  - validasi di Form Request
  - logika di Action
- `gl_entries` dan `stock_ledger_entries` tidak boleh di-update atau di-delete. Cancel menulis baris pembalik.
- Uang dan kuantitas tidak memakai float. Gunakan kolom DECIMAL, cast `decimal:2` atau `decimal:4`, dan hitung dengan `bcmath` atau string. Jangan pakai `round()` pada float.
- Submit dan cancel berjalan dalam `DB::transaction`, dengan `lockForUpdate` pada saldo stok.
- Ambil relasi dengan eager loading (`with()`) supaya tidak ada N+1 query di halaman daftar.
- `env()` hanya dipakai di folder `config/`.

### E. Jangan berlebihan
- Interface, repository, atau service dengan satu implementasi dan satu pemanggil. Ganti dengan pemanggilan langsung.
- Event dan listener untuk alur yang sinkron dan sederhana.
- Opsi konfigurasi, parameter, atau cabang platform yang tidak diminta tugas.
- Kelas dasar generik yang dibuat untuk satu modul. Kernel yang ada sudah cukup.
- Kalau sepuluh baris cukup, jangan buat lapisan abstraksi.

### F. Perbaiki di sumbernya
- Perbaiki bug di tempat bug itu berasal, bukan di pemanggilnya.
- **Jangan pernah mengubah nilai yang diharapkan di tes** supaya tes lulus. Kalau tes gagal, cari penyebabnya.

### G. Tes yang bermakna
- Tes diturunkan dari aturan di `docs/business-rules.md` dan `docs/rbac.md`, bukan dari isi implementasi.
- Setiap aturan penolakan punya tes negatif. Contohnya:
  - peran tanpa izin mendapat 403
  - aksi pada status yang salah ditolak
  - stok negatif ditolak
  - cancel ditolak jika ada dokumen turunan
- Setiap dokumen yang menulis jurnal diuji: total debit = total kredit, dan cancel menghasilkan baris pembalik.

### H. React dan TypeScript
- Hindari `any`, `as unknown as`, dan non-null assertion `!` yang hanya untuk membungkam tipe.
- Jangan pakai `useEffect` untuk data turunan. Hitung langsung saat render.
- Pakai ulang komponen di `resources/js/components/erp/` (DocStatusBadge, DocActions, LinkedDocs, DataTable) sebelum membuat komponen baru.

### I. Ukuran perubahan
- Satu commit berisi satu perubahan yang bisa di-revert sendiri. Kalau diff mencampur hal yang tidak terkait, usulkan pemisahan.
- Pesan commit memakai Conventional Commits dalam bahasa Inggris, contohnya `feat(sales): submit sales order`, tanpa emoji.

## Batas

Pemeriksaan ini tidak memutuskan arsitektur dan tidak menggantikan tes. Kalau perbaikan yang diperlukan menyentuh sebagian besar diff, laporkan dan sarankan untuk mengulang perubahan dalam ukuran yang lebih kecil. Jangan menulis ulang semuanya sendiri.
