---
name: aramu-doc-module
description: Membangun satu jenis dokumen ERP ARAMU dari ujung ke ujung (migrasi, model, Policy, Action, controller, halaman Inertia, seeder, tes) sesuai config/aramu_permissions.php dan docs/business-rules.md.
argument-hint: "[kunci dokumen, mis. sales_order]"
disable-model-invocation: true
---

# Modul dokumen: $ARGUMENTS

Kerjakan **satu** jenis dokumen saja: `$ARGUMENTS`. Jangan menyentuh modul lain, kecuali menambah relasi yang memang dibutuhkan.

## 0. Prasyarat

- Pastikan `app/Kernel` sudah punya:
  - siklus dokumen (submit, cancel, amend)
  - penomoran seri
  - GeneralLedger
  - StockLedger

  Kalau salah satunya belum ada, **berhenti** dan laporkan bagian yang kurang. Jangan membuat versi sementara di dalam modul.
- Baca bagian-bagian berikut:
  - `config/aramu_permissions.php` untuk kunci `$ARGUMENTS`: label, prefix, sumber, berikutnya, dan izin
  - `docs/business-rules.md` untuk alur, jurnal, dan aturan stok dokumen ini
  - fungsi `docV()`, `glOf()`, `sleOf()`, dan `makeNext()` di `docs/prototype/Main.v2.dc.html`

## 1. Rencana dulu

Tulis rencana singkat dan tunggu persetujuan:
- daftar berkas yang akan dibuat
- kolom tabel header dan baris
- baris jurnal dan stok saat submit dan cancel
- daftar tes

## 2. Bangun, berurutan

1. **Migrasi:** tabel header dan tabel baris.
   - Kolom wajib dokumen: `number`, `status`, `posting_date`, `source_type`, `source_id`, `amended_from_id`, `created_by`, `submitted_by`, `submitted_at`, `cancelled_by`, `cancelled_at`.
   - Uang `decimal(18,2)`, kuantitas `decimal(18,4)`.
   - Foreign key dan index pada kolom yang dipakai filter.
2. **Model:** cast `status` ke `DocStatus`, dan cast angka ke `decimal`. Isi `$fillable`. Tambahkan relasi `lines()`, `source()`, dan turunan.
3. **Form Request:** validasi untuk buat dan ubah draf.
4. **Policy:** setiap aksi memeriksa izin `"$ARGUMENTS.<aksi>"` dan juga status lewat `DocStatus::allowedActions()`.
5. **Action:** `Create…`, `Update…` (hanya untuk draf), `Submit…`, dan `Cancel…`. Kalau dokumen ini punya dokumen berikutnya, tambahkan juga `Make<Next>From…`. Submit dan cancel lewat Kernel, tidak menulis ledger langsung.
6. **Controller dan route:** controller tipis, hanya memanggil Policy dan Action, lalu mengembalikan `Inertia::render`.
7. **Halaman** `resources/js/pages/<modul>/` (Index, Form, Show) mengikuti skill `aramu-ui`. Gunakan komponen `components/erp/`.
8. **Seeder:** data simulasi dari `DOCS` di prototipe untuk jenis dokumen ini.
9. **Tes Pest:**
   - alur sukses (draf, final, lalu turunan)
   - 403 untuk setiap peran yang tidak punya izin, diambil dari config, bukan ditulis tangan
   - aksi pada status yang salah ditolak
   - jurnal seimbang dan pembalik saat cancel, jika dokumen ini menulis jurnal
   - stok negatif dan bets karantina ditolak, jika dokumen ini mengeluarkan stok
   - cancel ditolak jika ada turunan final

## 3. Selesai jika

- [ ] `php artisan test`, Pint, PHPStan, dan `npm run types` lulus
- [ ] Halaman daftar, form, dan detail berjalan untuk akun demo yang berwenang
- [ ] Akun demo yang tidak berwenang tidak melihat menu, dan request langsung ditolak 403
- [ ] `/simplify` sudah dijalankan pada diff ini
- [ ] Ringkasan akhir berisi daftar berkas, cara mencoba di browser (akun mana, klik apa), dan hal yang belum dikerjakan
