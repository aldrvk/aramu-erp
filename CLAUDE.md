@AGENTS.md

# ERP ARAMU

ERP web kustom untuk PT Kebaikan Alam Indonesia (merek ARAMU, minuman botanikal, 35 varian dalam 5 lini). Proyek ini tugas besar mata kuliah Enterprise Software Development, TI USU. Aplikasi berjalan di localhost dengan data simulasi dan tidak untuk Go-Live. Targetnya prototipe yang bisa didemokan ke mitra dan dosen. Pilih solusi paling sederhana yang benar, jangan membangun untuk skala produksi.

## Stack

Laravel, Inertia, React, TypeScript, Tailwind, dan shadcn/ui, dengan MySQL 8. Arsitekturnya modular monolith dalam satu repositori. RBAC memakai `spatie/laravel-permission`. Tes memakai Pest.

## Baca sebelum mengubah kode

- `docs/business-rules.md` berisi alur dokumen, siklus status, stok/FEFO/karantina, jurnal, dan PPN.
- `docs/rbac.md` berisi matriks hak akses.
- `docs/prototype/README.md` menjelaskan prototipe tampilan dan letak logikanya.
- `config/aramu_permissions.php` adalah **satu-satunya sumber kebenaran RBAC**. Jangan menulis nama peran di controller atau React.

## Skill proyek (`.claude/skills/`)

- `/simplify`: pemeriksaan anti-slop pada diff. Berjalan otomatis sebelum setiap commit.
- `/aramu-doc-module <kunci>`: membangun satu jenis dokumen dari ujung ke ujung.
- `aramu-ui`: aturan tampilan. Dimuat otomatis saat mengubah `resources/js/`.
- `/mulai-sesi` dan `/selesai-sesi`: membuka dan menutup sesi kerja harian.

## Gaya

- Tanpa emoji di kode, komentar, commit, atau UI.
- Komentar hanya untuk menjelaskan alasan, bukan mengulang isi kode.
- Lebih baik sedikit kode yang jelas daripada lapisan abstraksi.
- Kegagalan dilempar sebagai exception, bukan dikembalikan sebagai `null`.

## Struktur

```
app/Kernel/          Document, NamingSeries, StockLedger, GeneralLedger, Audit, Enums
app/Modules/<Modul>/ Models, Actions, Http, Policies, Enums
                     (Inventory, Purchasing, Manufacturing, Sales, Accounting, HR)
resources/js/pages/<modul>/        Index.tsx, Form.tsx, Show.tsx
resources/js/components/erp/       DocStatusBadge, DocActions, LinkedDocs, DataTable
```

## Aturan wajib

- **Controller:** hanya memanggil Action, misalnya `SubmitSalesInvoice`. Logika bisnis tidak ditulis di controller atau React.
- **Pembagian tugas kode:** validasi di Form Request, otorisasi di Policy (izin + status dokumen), logika di Action.
- **Submit dan cancel:** lewat Kernel dalam `DB::transaction`, dengan `lockForUpdate` pada saldo stok.
- **Ledger append-only:** `gl_entries` dan `stock_ledger_entries` tidak pernah di-update atau di-delete. Cancel menulis baris pembalik.
- **Angka:** uang `DECIMAL(18,2)`, kuantitas `DECIMAL(18,4)`. Float dilarang.
- **Jurnal:** setiap voucher seimbang.
- **Stok:** stok negatif ditolak, dan pengeluaran bets memakai FEFO.
- **Enum:** status, tipe item, dan tipe voucher memakai PHP Enum. Lihat `app/Kernel/Enums/DocStatus.php`.
- **React:** tidak boleh ada query di komponen React. Data dikirim controller lewat Inertia props. Izin user dikirim sebagai shared prop dan dipakai untuk menyaring menu dan mengunci tombol.
- **Penamaan:** nama tabel dan kode dalam bahasa Inggris snake_case. Label UI dalam bahasa Indonesia.

## Data dan kerahasiaan

- Hanya data simulasi. Jangan menambahkan resep, harga pokok, data pelanggan, atau data pegawai asli mitra.
- Komposisi BoM dan standar QC di seeder adalah contoh.

## Perintah

```bash
composer run dev                       # server + vite
php artisan migrate:fresh --seed       # reset database dengan data demo
php artisan test                       # semua tes
./vendor/bin/pint && ./vendor/bin/phpstan analyse   # format dan analisis statis
```

## Git

- Branch `main` dilindungi.
- Nama branch: `feat/<modul>-<fitur>`, `fix/...`, `docs/...`.
- Pesan commit memakai Conventional Commits, misalnya `feat(sales): submit sales order`.
- Setiap fitur memenuhi Definition of Done:
  - tes lulus
  - CI hijau
  - halaman daftar, form, dan status berjalan
  - seeder diperbarui

## Pengembang

Satu orang: Aldrik (fullstack). Progres dan keputusan dicatat di `docs/progress.md`. Mulai sesi dengan `/mulai-sesi` dan tutup dengan `/selesai-sesi`.

<!-- antislop:start -->
## antislop
For UI, copy, people, mobile layout, code comments, or a pixel clone from a reference, read these installed skill files directly (use these paths even if a same-named global skill exists):
- Core filter, always on: `antislop`: `.claude/skills/antislop/SKILL.md`
- UI / visual: `antislop-ui`: `.claude/skills/antislop-ui/SKILL.md`
- Copy & text: `antislop-copywriting`: `.claude/skills/antislop-copywriting/SKILL.md`
- People: `antislop-human`: `.claude/skills/antislop-human/SKILL.md`
- Mobile / responsive: `antislop-layoutmobile`: `.claude/skills/antislop-layoutmobile/SKILL.md`
- Code comments: `antislop-code`: `.claude/skills/antislop-code/SKILL.md`
- Pixel clone or measured design spec: `antislop-pixel`: `.claude/skills/antislop-pixel/SKILL.md`
Before starting, follow the core's "Two Usage Modes" section in strict order: explicit session instruction first, then global preference, then ask. A session instruction always wins. For a resolved mode, say `antislop active: <mode> (session override).` or `antislop active: <mode> (global preference).` once before presenting findings or making edits, using the actual mode and source. Acknowledging the user's request without naming the source does not replace this notice.
Only an explicit choice of antislop during or after selects a session mode. A request to review, audit, or avoid file edits does not select a mode; read the global preference in that case. Another skill's mode does not select antislop's mode.
If the mode is unresolved, ask during/after and end the response; wait for the answer before any UI review, planning, or concept. For read-only tasks, put the active-mode notice only at the start of the final answer, never in progress messages. For editing tasks, announce before the first edit and omit it from the final answer.
To update antislop later: `npx antislop-ai --update`, or run `npx antislop-ai` and pick Overwrite them.
<!-- antislop:end -->

## Git
Jangan menjalankan perintah git yang mengubah repo atau riwayat (add, commit, push, reset, restore, checkout, stash, merge, rebase, tag, branch, gh). Hanya status, diff, log, show. Akhiri pekerjaan dengan daftar file yang diubah dan usulan pesan commit Conventional Commits tanpa emoji dan tanpa penyebutan AI. Pemilik repo yang melakukan commit.

## Mode hemat token
- Baca hanya bagian docs yang relevan dengan tugas, bukan semua dokumen.
- Jangan jalankan skill antislop, simplify, atau uji Chrome headless kecuali saya minta.
- Di akhir tugas cukup jalankan `php artisan test`. Lint, tsc, dan build hanya kalau saya minta.
- Jangan perbarui docs/progress.md kecuali saya minta.
- Laporan akhir maksimal 10 baris: apa yang selesai, file yang diubah, usulan pesan commit.
- Jangan bertanya soal aturan kecil; putuskan sendiri yang paling sederhana.