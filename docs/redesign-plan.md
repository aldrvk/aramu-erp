# Rencana redesign v2 ERP ARAMU

Branch kerja: `feat/ui-redesign-v2`, dibuat dari `feat/rbac-seed`. Dokumen ini dibaca ulang di awal setiap sesi, termasuk setelah `/clear`. Bagian 1 sampai 5 disalin dari instruksi pemilik proyek dan berlaku untuk semua fase.

## 1. Tujuan

ERP ARAMU siap didemokan ke mitra. Tampilan mengikuti redesign v2, setiap menu dan tombol menjalankan fungsi nyata di server (bukan data tiruan di React), dan tidak ada error.

Acuan: `CLAUDE.md`, `docs/business-rules.md`, `docs/rbac.md`, `config/aramu_permissions.php`, `docs/progress.md`, `docs/design-system.md` (acuan tampilan; bagian 0 mengalahkan prototipe), `docs/prototype/Main.v2.dc.html` (acuan perilaku: `act()`, `makeNext()`, `glOf()`, `sleOf()`, `fefo()`, `quarantine()`, `homeV()`, `listV()`, `docV()`, `searchV()`).

## 2. Definisi "berfungsi"

- Tidak ada tombol yang tidak melakukan apa-apa, dan tidak ada toast yang menggantikan fitur. Tombol yang tidak boleh dipakai suatu peran tetap tampil dalam keadaan nonaktif, dengan alasan. Server tetap menolak aksinya walaupun request dikirim langsung.
- 13 jenis dokumen masing-masing punya:
  - daftar dengan filter status dan pencarian di server
  - buat draf dan ubah draf: tambah atau hapus baris, pilih item dari master, qty, harga, dengan validasi Form Request dan pesan error per field
  - simpan, finalkan, batalkan, amend, dan buat dokumen turunan
  - halaman detail berisi alur dokumen, dampak jurnal dan stok, serta jejak audit
  Semua aturan di business-rules.md (FEFO, karantina QC, stok negatif ditolak, jurnal seimbang, cancel ditolak jika ada turunan final, pembuat bukan penyetuju) dijalankan di Action dan diuji.
- ~~Cetak PDF untuk PO, Surat Jalan, dan Faktur dengan kop ARAMU, memakai barryvdh/laravel-dompdf.~~ Dibatalkan pemilik (2026-11-30): dompdf tidak dipasang, tombol Cetak PDF tidak ditampilkan.
- Admin dapat menambah, mengubah, dan menonaktifkan item, pemasok, pelanggan, gudang, dan akun. Admin juga dapat menambah pengguna, mengganti peran, dan menonaktifkan akun. Peran lain hanya bisa melihat.
- Laporan: neraca saldo, laba rugi, neraca, buku besar per akun, dan kartu stok per item dan bets, dengan filter periode.
- Beranda per peran (KPI, peta alur bisnis, tugas, bets perlu perhatian), pencarian dokumen di header, dan notifikasi sukses atau gagal memakai sonner.
- ~~Profil dan ganti sandi dari starter kit tetap berjalan.~~ Dikoreksi pemilik: proyek tidak memakai starter kit. Lihat bagian 5.

## 3. Cara kerja

Fase 0, audit, tanpa mengubah kode:
- Tulis di docs/redesign-plan.md tabel semua halaman, menu, dan tombol.
- Isi status masing-masing: berjalan dengan backend / data tiruan di React / handler kosong / belum ada, beserta file dan baris sebagai bukti.
- Cari secara khusus: array data hardcoded di resources/js, onClick kosong, route yang dipanggil tetapi tidak ada, TODO, console.log.
- Di file yang sama, susun checklist fase berikut (Fase 1 sampai 7).
- Lalu BERHENTI dan tunggu persetujuan.

Setiap fase:
- Ajukan rencana dulu, lalu kerjakan setelah disetujui.
- Di akhir fase jalankan `./vendor/bin/pint`, `./vendor/bin/phpstan analyse`, `php artisan test`, `npm run types`, `npm run lint`, dan `npm run build`.
- Setelah itu jalankan skill anti-slop dan simplify pada diff.
- Centang checklist, catat di docs/progress.md, lalu laporkan daftar file yang diubah dan usulan pesan commit. Pemilik yang meng-commit.

antislop: mode DURING (tersimpan di `%APPDATA%\antislop\settings.json`). Di Fase 7 jalankan juga audit AFTER sebagai pemeriksaan terakhir.

## 4. Larangan

- Melemahkan atau menghapus tes supaya lulus, `@ts-ignore`, `any`, menonaktifkan aturan lint, atau menyembunyikan error dengan try/catch kosong.
- Query di komponen React, logika bisnis di controller, float untuk uang, update atau delete pada ledger, dan nama peran yang ditulis langsung di kode (izin hanya dari config).
- Kalau sebuah perbaikan gagal dua kali, berhenti dan laporkan penyebabnya ke pemilik.

## 5. Pengaman dan koreksi

Pengaman untuk semua fase:
- config/aramu_permissions.php, docs/business-rules.md, dan docs/rbac.md adalah rancangan yang sudah disepakati. Jangan diubah. Kalau menurut Anda ada yang perlu diubah, berhenti dan tanyakan dulu ke saya beserta alasannya.
- Peran, jenis dokumen, izin, alur, dan aturan bisnis harus sama dengan prototipe v1. Redesign hanya mengubah tampilan dan membuat fitur yang sudah dirancang benar-benar berjalan, bukan mengubah perilakunya.
- Layar tiruan di app/Prototype tetap dipakai sampai modul penggantinya lulus tes. Hapus satu per satu setelah penggantinya hijau, jangan sekaligus, supaya aplikasi selalu bisa didemokan di setiap akhir fase.
- Ekspektasi di RolePermissionTest dan tes aturan bisnis yang sudah ada tidak boleh diubah.
- Prioritas modul: Penjualan dulu (Fase 3), karena itu alur demo utama.

Koreksi untuk Fase 0 dan rencana:
- Proyek ini tidak memakai starter kit. Abaikan kalimat "profil dan ganti sandi dari starter kit tetap berjalan".
- Masukkan ke Fase 1: autentikasi sungguhan memakai laravel/fortify (headless), mencakup login email dan sandi dengan throttle, logout, halaman profil (nama, email), dan ganti sandi. Halaman React dibuat sesuai design-system.md.
- Akun demo tetap di-seed dengan sandi "password". Daftar akun demo di login hanya mengisi form, dan hanya tampil di environment local.
- Alur pemilihan peran lama (ChooseRoleRequest, middleware prototipe) baru dihapus setelah login baru lulus tes. Tes lamanya diganti dengan tes login, logout, throttle, dan akses tanpa login yang dialihkan ke /login.
- Di audit Fase 0, tandai semua yang ada di app/Prototype dan app/Http/Controllers/Prototype: mana yang bisa dipakai ulang dan mana yang harus diganti modul sungguhan.

---

## 6. Hasil audit Fase 0 (2026-11-30)

### 6.1 Gambaran umum

- Belum ada satu pun tabel bisnis. Migrasi yang ada hanya `users`, `cache`, `jobs`, dan tabel spatie. Belum ada `app/Modules`, Action, Policy, Form Request dokumen, atau Kernel dokumen dan ledger.
- Semua halaman mendapat data dari server lewat props Inertia. Sumber datanya array PHP di `app/Prototype/SimulationData.php` yang dihitung oleh `app/Prototype/Simulation.php`, tanpa database. React tidak menyimpan data bisnis. Karena itu status "data tiruan" di audit ini berarti **data tiruan di server (app/Prototype)**. Tidak ditemukan data tiruan bisnis di React.
- Semua aksi tulis (buat, simpan, finalkan, batalkan, amend, buat turunan, cetak, tambah item) hanya memeriksa izin dan status, lalu mengirim pesan flash "Simulasi: ...". Data tidak berubah. Statusnya **handler kosong** dan melanggar definisi "toast tidak menggantikan fitur".
- Login masih berupa pemilihan peran yang disimpan di session (`demo_role`). Belum ada autentikasi dengan sandi, profil, atau ganti sandi.
- Tooling yang diwajibkan di akhir fase belum lengkap. `phpstan` belum terpasang, `npm run lint` dan ESLint belum ada, dan `sonner`, `laravel/fortify`, serta `barryvdh/laravel-dompdf` juga belum terpasang.
- Tampilan masih v1: font Inter (`resources/css/app.css:5`), dan token v2 di `resources/css/aramu-theme.css` belum digabung.

Legenda status:
- **B**: berjalan dengan backend sungguhan
- **T**: data tiruan (server, `app/Prototype`)
- **R**: data tiruan atau aturan yang ditulis di React
- **K**: handler kosong (hanya flash atau toast)
- **X**: belum ada
- **H**: harus dihapus karena melanggar design-system bagian 0

### 6.2 Login dan kerangka

| Elemen | Status | Bukti | Catatan |
|---|---|---|---|
| `/login` pilih peran | T | `DemoLoginController.php:15-25`, `ChooseRole.tsx:28-45` | Tanpa sandi. Diganti login Fortify di Fase 1. |
| Teks "prototipe localhost dengan data simulasi" di login | H | `ChooseRole.tsx:16` | Aturan 0.1 |
| Catatan "rancangan awal ... divalidasi bersama mitra" | H | `ChooseRole.tsx:49-52` | Aturan 0.1 |
| Paragraf penjelasan di bawah judul login | H | `ChooseRole.tsx:22-25` | Aturan 0.4 |
| Logout | B | `DemoLoginController.php:27-32`, `AppLayout.tsx:44` | Label "Ganti peran" menjadi "Keluar" di Fase 1 |
| Akses tanpa login dialihkan ke `/login` | B | `EnsureDemoRole.php:12-18` | Berbasis session peran, diganti middleware `auth` |
| Profil (nama, email) | X | - | Fase 1 |
| Ganti sandi | X | - | Fase 1 |
| Throttle login | X | - | Fase 1 (Fortify) |
| Header: logo ke Beranda | B | `AppLayout.tsx:24-27` | |
| Header: breadcrumb | B | `AppLayout.tsx:28` | Hanya satu tingkat. v2 meminta modul / halaman / nomor. |
| Header: badge "Prototipe · data simulasi" | H | `AppLayout.tsx:30` | Aturan 0.1 |
| Header: akun dan peran | T | `AppLayout.tsx:31-39`, `Screens.php:35-42` | Dari session, bukan user login |
| Header: pencarian dokumen | X | - | Fase 6 (`searchV()`) |
| Tombol "Menu" di mobile | B | `AppLayout.tsx:41-43` | State klien, sah |
| Sidebar: menu per izin | T | `Screens.php:55-86`, `AppLayout.tsx:60-74` | Logika penyaringannya dipakai ulang |
| Sidebar: hitungan draf | T | `Screens.php:55-86` | |
| Sidebar: grup "Tahap lanjut" (MRP, Penelusuran bets, SDM) | R, H | `AppLayout.tsx:10`, `AppLayout.tsx:75-81` | Aturan 0.2 |
| Kaki halaman | H | `AppLayout.tsx:89-92` | Aturan 0.1 |
| Notifikasi | K | `Notice.tsx:7-20` | Banner flash, belum sonner. Isinya pesan simulasi. |
| Halaman galat: label "HTTP {status}" | H | `Error.tsx:21` | Aturan 0.3 |
| Halaman galat: "data simulasi", tombol "Pilih peran" | H | `Error.tsx:8`, `Error.tsx:30` | Aturan 0.1. Setelah Fortify jadi "Masuk". |
| Pesan 403 "tidak punya izin {permission}" | H | `DemoSession.php:50-57` | Menampilkan nama izin teknis. Aturan 0.3. |

### 6.3 Beranda

| Elemen | Status | Bukti | Catatan |
|---|---|---|---|
| Judul dan intro per peran | T | `Home.tsx:21-24`, `Screens.php:142` | Intro dari `SimulationData::ROLES` |
| KPI (maksimal 4) | T | `Screens.php:120-132`, `StatTiles.tsx` | Kartu terpisah. v2 meminta `KpiStrip`. |
| Tugas "Menunggu tindakan Anda" | T | `Screens.php:91-114`, `Home.tsx:30-31` | Tautan ke detail berjalan |
| "Draf Anda yang menunggu persetujuan" | T | `Home.tsx:32-37` | |
| Tabel hak akses peran | T | `Screens.php:134-138`, `Home.tsx:40-57` | v2 memakai `PermChips` |
| Paragraf keterangan Buat/Final/Batal | H | `Home.tsx:55-57` | Aturan 0.3 dan 0.4 (menyebut "submit", "cancel") |
| Peta alur bisnis (`FlowMap`) | X | - | Fase 6 |
| Bets perlu perhatian | X | - | Fase 6 |

### 6.4 Dokumen (13 jenis, satu halaman generik)

Semua jenis dokumen memakai `documents/Index.tsx` dan `documents/Show.tsx` melalui `DocumentController`.

| Elemen | Status | Bukti | Catatan |
|---|---|---|---|
| Daftar dokumen | T | `DocumentController.php:19-24`, `Screens.php:153-176` | |
| Filter status | R | `Index.tsx:18-29` | Disaring di React, bukan di server. Label status diulang dari `DocStatus::label()`. |
| Pencarian di daftar | X | - | |
| Tombol "Buat {dokumen}" | K | `Index.tsx:41`, `DocumentController.php:33-39` | Hanya flash "Form ... dibangun bersama modulnya" |
| Form buat dan ubah draf (baris, item, qty, harga, validasi) | X | - | Tidak ada `Form.tsx`, route, atau Form Request |
| Detail: rincian, baris, total | T | `Screens.php:177-200`, `Show.tsx:33-92` | |
| Detail: kolom "Standar (contoh)" di QC | H | `Show.tsx:116` | Aturan 0.1 |
| Detail: deskripsi jenis dokumen dari config | T | `Show.tsx:46`, `Index.tsx:37` | Deskripsi BoM memuat kata "prototipe" dan beberapa deskripsi lebih dari satu kalimat. Lihat pertanyaan Q1. |
| Aksi Simpan draf | K | `DocActions.tsx:18-19`, `DocumentController.php:41-52`, `Screens.php:364-378` | Flash "Simulasi: ..." |
| Aksi Finalkan | K | sama | Tidak menulis jurnal atau stok |
| Aksi Batalkan | K | sama | |
| Aksi Buat revisi (amend) | K | sama | |
| Aksi Buat dokumen turunan | K | sama | |
| Aksi Cetak PDF | K | `Screens.php:226-228` | Fase 6 (DomPDF). Sampai saat itu tombolnya tidak ditampilkan. |
| Tombol terkunci dengan alasan "Butuh peran ..." | B | `DocActions.tsx:24-33`, `PrototypeTest.php:71` | Polanya dipakai ulang |
| Penolakan server 403 dan 409 | B | `DocumentController.php:43-49`, `PrototypeTest.php:55`, `PrototypeTest.php:67` | Logikanya pindah ke Policy |
| Catatan "Mode simulasi ... Data belum berubah" | H | `DocActions.tsx:36-39` | Aturan 0.1 |
| Panel alur dokumen | T | `Screens.php:512-550`, `LinkedDocs.tsx` | Penelusuran rantainya dipakai ulang |
| Panel dampak jurnal dan stok | T | `Screens.php:482-511`, `LedgerImpact.tsx` | Judul tabel `gl_entries` dan `stock_ledger_entries` (`LedgerImpact.tsx:22`, `LedgerImpact.tsx:53`) melanggar aturan 0.3 |
| Jejak audit | T | `Screens.php:195-199` | Dikarang dari peran pertama di config, bukan dari kejadian nyata |

### 6.5 Stok, laporan, data master, pengguna

| Elemen | Status | Bukti | Catatan |
|---|---|---|---|
| Stok & Bets: tabel saldo per bets, FEFO, status | T | `PageController.php:13-18`, `Screens.php:233-275` | |
| Stok & Bets: segmented Semua / Bahan / Barang jadi | R | `Stock.tsx:35-36` | Disaring di React. Bisa tetap di klien karena datanya sudah lengkap, atau dipindah ke query string. |
| Stok & Bets: deskripsi menyebut `stock_ledger_entries` | H | `Stock.tsx:43` | Aturan 0.3 dan 0.4 |
| Kartu stok per item dan bets | X | - | Fase 6 |
| Buku Besar: neraca saldo, laba rugi, neraca ringkas | T | `PageController.php:20-25`, `Screens.php:276-314` | |
| Buku Besar: deskripsi menyebut `gl_entries` dan "M2" | H | `Ledger.tsx:22` | Aturan 0.3 dan 0.4 |
| Judul "Laba rugi (November 2026)" | R | `Ledger.tsx:52` | Periode ditulis mati. Diganti filter periode. |
| Filter periode laporan | X | - | Fase 6 |
| Buku besar per akun | X | - | Fase 6 |
| Item & Produk: daftar 35 varian dan filter lini | T | `PageController.php:27-32`, `Screens.php:315-337`, `Items.tsx:17` | |
| Item & Produk: deskripsi tiga kalimat | H | `Items.tsx:24` | Aturan 0.4 |
| Tombol "Tambah item" | K | `Items.tsx:27`, `PageController.php:34-39` | Flash saja |
| Ubah dan nonaktifkan item | X | - | |
| Pemasok, pelanggan, gudang, akun (CRUD) | X | - | Saat ini hanya string di `SimulationData.php` |
| Pengguna & Hak Akses: matriks izin | T | `PageController.php:41-46`, `Screens.php:338-362` | Diturunkan dari config, benar |
| Pengguna & Hak Akses: aturan pemisahan tugas | R | `Access.tsx:12-18` | Ditulis di React. Butir terakhir menyebut "HTTP 403" (aturan 0.3). |
| Pengguna & Hak Akses: daftar akun demo | T | `Access.tsx:51-69` | Profil peran, bukan tabel `users` |
| Tambah pengguna, ganti peran, nonaktifkan akun | X | - | Fase 6 |

### 6.6 Pencarian khusus

| Yang dicari | Hasil |
|---|---|
| Array data hardcoded di `resources/js` | `AppLayout.tsx:10` (`LATER`, menu yang belum dibangun). `Access.tsx:12-18` (`RULES`, aturan bisnis sebagai teks). `Index.tsx:18-23` (`FILTERS`, label status diulang dari `DocStatus`). `Stock.tsx:28-32` (`STATE`, label status bets). `Error.tsx:6-13` (`COPY`, teks galat, sah sebagai copy UI). `format.ts:6` (`MONTHS`, sah). Tidak ada data bisnis (dokumen, item, angka) di React. |
| `onClick` kosong | Tidak ada. Semua `onClick` memanggil sesuatu, tetapi lima di antaranya berujung di handler server yang hanya flash: `Index.tsx:41`, `DocActions.tsx:28`, `Items.tsx:27`, ditambah aksi cetak dan amend lewat `DocActions`. |
| Route dipanggil tetapi tidak ada | Tidak ada. `/login`, `/logout`, dan `/items` terdaftar di `routes/web.php`. URL lainnya dibuat server dengan `route()`. |
| `TODO` | Tidak ada. |
| `console.log` | Tidak ada. |
| Lain-lain | `database/seeders/DatabaseSeeder.php:16-24` masih membuat "Test User" dan tidak memanggil `RolePermissionSeeder` atau `DemoUserSeeder`. `.env` memakai `DB_HOST=mysql` (nama host Sail), padahal MySQL 8.4 bisa dicapai di `127.0.0.1` dengan akun `sail`. Tes memakai SQLite `:memory:` (`phpunit.xml:26-27`), sehingga `lockForUpdate` dan `DECIMAL` tidak teruji sama seperti di MySQL. |

### 6.7 Lapisan prototipe: dipakai ulang atau diganti

| Berkas | Keputusan | Pengganti dan fase |
|---|---|---|
| `app/Kernel/PermissionMatrix.php` | Dipakai ulang | Tetap sumber izin dari config |
| `app/Kernel/Enums/DocStatus.php` | Dipakai ulang | Dipakai Kernel dokumen dan Policy (Fase 2) |
| `app/Http/Middleware/HandleInertiaRequests.php` | Dipakai ulang, isi `share()` diganti | User login, `getAllPermissions()`, navigasi, dan flash untuk sonner (Fase 1) |
| `app/Http/Middleware/EnsureDemoRole.php` | Diganti | Middleware `auth` (Fase 1), dihapus setelah tes login hijau |
| `app/Http/Requests/ChooseRoleRequest.php` | Diganti | Login Fortify (Fase 1) |
| `app/Http/Controllers/Prototype/DemoLoginController.php` | Diganti | Fortify dan view login React (Fase 1) |
| `app/Prototype/DemoSession.php` | Diganti | `auth()->user()` dan `$user->can()`. `authorize()` pindah ke Policy (Fase 1 dan 2) |
| `Screens::navigation()`, `MENU`, `PAGE_ROUTES` | Dipakai ulang, dipindah | Logika penyaringan menu dipindah ke kelas navigasi di luar `app/Prototype` (Fase 1) |
| `Screens::roleProfile()`, `roleCards()` | Diganti | Profil dari user di database. Kartu peran tidak dipakai lagi (Fase 1). |
| `Screens::actions()`, `action()` | Konsep dipakai ulang | Daftar aksi per status dan izin dipindah ke Kernel atau Policy (Fase 2) |
| `Screens::notice()` | Dihapus | Toast diisi hasil Action yang sungguhan (Fase 3) |
| `Screens::documentList()`, `documentShow()`, `fields()`, `lines()`, `totals()`, `impact()`, `typeMeta()`, `valueOf()` | Diganti per modul | Fase 3 (Penjualan), 4 (Pembelian), 5 (Produksi dan Penyesuaian Stok) |
| `Screens::flow()` | Algoritma dipakai ulang | Penelusuran alur dokumen di Kernel (Fase 2) |
| `Screens::home()` | Diganti | Beranda dari database (Fase 6) |
| `Screens::stock()`, `ledger()`, `items()`, `access()` | Diganti | Stok dan buku besar dari ledger (lihat Q6), data master dan pengguna (Fase 6) |
| `Simulation::ppn()` | Rumus dipakai ulang, dipindah | Satu-satunya rumus PPN di Kernel, dengan bcmath (Fase 2) |
| `Simulation::journal()`, `stockMoves()` | Aturan dipakai ulang | Aturan posting per dokumen di Action (Fase 3 sampai 5) |
| `Simulation::balances()`, `quarantined()`, `accountBalances()` | Diganti | Query `stock_balances`, `stock_ledger_entries`, dan `gl_entries` (Fase 2) |
| `SimulationData` (item, akun, saldo awal, dokumen contoh) | Isi dipakai ulang | Menjadi seeder data demo (Fase 2 sampai 5). Kelasnya dihapus setelah semua modul pindah. |
| `SimulationData::ROLES` (inisial, intro per peran) | Perlu tempat baru | Kuncinya nama peran, jadi tidak boleh tetap di kode. Lihat Q2. |
| `SimulationData::TODAY` (`2026-11-23`) | Diganti | Pakai `now()`. Tanggal seeder tetap di November 2026. |
| `DocumentController`, `HomeController`, `PageController` | Diganti bertahap | Controller per modul yang hanya memanggil Action. Route lama dihapus per jenis dokumen setelah penggantinya hijau. |
| `tests/Feature/PrototypeTest.php` | Diganti bertahap | Tes login, logout, throttle, dan redirect di Fase 1. Tes penolakan 403 dan 409 dipindah ke tes modul dengan ekspektasi yang sama. |
| `tests/Unit/SimulationTest.php` | Ekspektasi dipindah utuh | Jurnal seimbang, neraca saldo seimbang, tidak ada saldo bets negatif, karantina sampai QC final, dan PPN 11% diuji ulang pada Kernel sebelum `Simulation` dihapus |
| Komponen `resources/js/components/erp/*` | Dipakai ulang, diberi gaya v2 | Fase 1 |

### 6.8 Pertanyaan yang perlu diputuskan pemilik

Semua pertanyaan ini menyentuh berkas yang dilindungi atau mengubah arah. Karena itu saya tidak memutuskannya sendiri.

- **Q1. Deskripsi dokumen di config.** `config/aramu_permissions.php` menyimpan deskripsi yang tampil di bawah judul halaman. Deskripsi BoM (baris 76) memuat "Komposisi di prototipe ini contoh", yang melanggar aturan 0.1. Deskripsi PO, BoM, dan Penyesuaian Stok terdiri dari dua kalimat, yang melanggar aturan 0.4.
  - Usul: ubah hanya string `description` di tiga entri itu menjadi satu kalimat tanpa kata "prototipe". Peran, izin, dan alur tidak berubah.
  - Alternatif: deskripsi tidak diambil dari config, tetapi dari berkas teks UI terpisah. Akibatnya ada dua sumber deskripsi.
- **Q2. Profil tampilan per peran** (nama pendek, inisial, kalimat intro beranda). Saat ini ada di `SimulationData::ROLES` dengan nama peran sebagai kunci.
  - Usul: pindahkan ke `lang/id/roles.php` sebagai teks UI, sehingga config tidak berubah.
  - Alternatif: tambahkan kunci ke `roles` di config, tetapi cara ini mengubah struktur config.
- **Q3. Ikon lucide.** Filter antislop menandai "semua ikon dari lucide" sebagai pola generik (R-04). Di sisi lain, `design-system.md` bagian 5 sengaja menetapkan lucide beserta pemetaan ikon per menu.
  - Usul: tetap memakai lucide, karena pemetaannya sudah dipilih per konteks dan tercatat. Keputusan ini dicatat sebagai pengecualian yang disetujui pemilik.
- **Q4. Struktur URL.** Sekarang `/documents/{type}`, sedangkan design-system bagian 6 menulis `/{modul}/{dokumen}`, `/stok`, `/laporan`, `/item`, `/akses`, dan `/dashboard`.
  - Usul: ikuti design-system, misalnya `/penjualan/sales-order/{id}`. Pemindahannya dilakukan per modul bersamaan dengan modulnya.
- **Q5. Database untuk pengembangan dan tes.**
  - Usul: `.env` lokal memakai `DB_HOST=127.0.0.1` dengan MySQL 8.4 Sail yang sudah berjalan. `.env` tidak di-commit.
  - Usul: tes berjalan di database MySQL `testing` yang sudah ada, bukan SQLite, supaya `DECIMAL`, `lockForUpdate`, dan transaksi teruji sama seperti saat demo.
- **Q6. Konsistensi demo selama transisi.** Jika Penjualan sudah menulis ke database (Fase 3) sementara halaman Stok & Bets dan Buku Besar masih membaca simulasi sampai Fase 6, maka angka di dua halaman itu tidak ikut berubah saat Surat Jalan atau Faktur difinalkan.
  - Usul: di Fase 2 halaman Stok & Bets dan Buku Besar sudah membaca ledger sungguhan (saldo awal di-seed dari `SimulationData`). Fase 6 hanya menambah filter periode, buku besar per akun, dan kartu stok.
- **Q7. Commit Fase 0.** Perubahan `docs/design-system.md`, berkas ini, dan `docs/progress.md` belum di-commit.
  - Usul: commit `docs(ui): add redesign plan and v2 overrides` setelah rencana ini disetujui, termasuk revisinya.

### 6.9 Keputusan pemilik (2026-11-30)

- **Q1:** usul diterima. Hanya string `description` untuk PO, BoM, dan Penyesuaian Stok di `config/aramu_permissions.php` yang diubah menjadi satu kalimat tanpa kata "prototipe". Peran, izin, dan alur tidak berubah.
- **Q2:** usul diterima. Profil tampilan per peran pindah ke `lang/id/roles.php`.
- **Q3:** lucide tetap dipakai sesuai pemetaan di `design-system.md` bagian 5.
- **Q4:** usul diterima. URL mengikuti `design-system.md` bagian 6 (`/{modul}/{dokumen}`, `/stok`, `/laporan`, `/item`, `/akses`, `/dashboard`), dipindah per modul.
- **Q5:** pengembangan memakai MySQL DBngin di 127.0.0.1:3306 (database `aramu_erp`). Tes memakai database MySQL `aramu_erp_testing`, bukan SQLite. Sail dihapus.
- **Q6:** usul diterima. Stok & Bets dan Buku Besar membaca ledger sungguhan sejak Kernel selesai, dengan saldo awal di-seed dari `SimulationData`.
- **Q7:** tidak berlaku lagi. Dokumen Fase 0 sudah masuk commit `1f721c6`.

Urutan fase sekarang mengikuti `docs/prompts-penyelesaian.md`: Fase 1 menjadi P1a, Fase 2 menjadi P1b, Fase 3 sampai 5 menjadi P2 sampai P4, Fase 6 dibagi ke P5 dan P7, Fase 7 menjadi P7 dan P8. Paket yang dipasang: laravel/fortify, sonner, larastan, dan ESLint. Vitest, barryvdh/laravel-dompdf, dan Laravel Boost tidak dipasang, sehingga butir PDF di Fase 6 dan tes Vitest di `docs/prompts-redesign.md` langkah 5 tidak dikerjakan. Commit dijalankan pemilik, bukan agen.

---

## 7. Checklist fase

Setiap fase ditutup dengan: pint, phpstan, test, `npm run types`, `npm run lint`, `npm run build`, antislop (Delivery Gate) dan simplify pada diff, centang checklist ini, catat di `docs/progress.md`, lalu laporkan file yang diubah dan usulan pesan commit.

### Fase 1: token, font, layout, login
- [x] Tooling: pasang larastan (`phpstan.neon`), ESLint dengan script `npm run lint`, dan `sonner`
- [x] `DatabaseSeeder` memanggil `RolePermissionSeeder` dan `DemoUserSeeder`. "Test User" dihapus.
- [x] Token v2 dari `aramu-theme.css` digabung ke `app.css`. Token v1 yang tidak dipakai dihapus.
- [x] Font Plus Jakarta Sans, JetBrains Mono, dan Fraunces dipasang lokal lewat npm (tanpa CDN)
- [x] `AppSidebar` (latar hutan, ikon, hitungan draf), tanpa menu yang belum dibangun
- [x] `AppHeader` (breadcrumb bertingkat, akun, peran, profil, keluar), tanpa badge prototipe dan tanpa kaki halaman. Pencarian dokumen menyusul di P7.
- [x] Komponen `erp/*` diberi gaya v2: `PageHeader`, `KpiStrip`, `DocStatusBadge`, `DataTable`, `DocActions`, `LinkedDocs`, `LedgerImpact` dengan label bahasa bisnis, `AuditTrail`
- [x] Sonner menggantikan `Notice` untuk flash sukses dan gagal
- [x] Halaman galat tanpa kode HTTP dan tanpa kata "simulasi"
- [x] laravel/fortify (headless): login email dan sandi dengan throttle, logout, profil (nama, email), dan ganti sandi
- [x] Halaman login v2: dua kolom. Daftar akun demo hanya tampil jika `app()->environment('local')` dan hanya mengisi form.
- [x] Kolom `is_active` di `users`. Akun nonaktif ditolak saat login.
- [x] Shared props dari user login: profil, `getAllPermissions()`, navigasi
- [x] Tes: login, login gagal, throttle, logout, akses tanpa login dialihkan ke `/login`, profil, ganti sandi, akun nonaktif ditolak, daftar akun demo tidak tampil di luar local
- [x] Setelah tes login hijau: hapus `ChooseRoleRequest`, `EnsureDemoRole`, `DemoLoginController`, `ChooseRole.tsx`, dan tes pilih peran
- [x] Teks halaman yang masih memakai `app/Prototype` dirapikan menurut aturan 0.1 sampai 0.4. Sisa: teks toast aksi dokumen simulasi (`Screens::notice()`) diganti bersama modulnya di P2 sampai P4.

### Fase 2: kernel dokumen dan ledger
- [ ] Migrasi master: item (bahan, kemasan, barang jadi, masa simpan), satuan, gudang, bets (kedaluwarsa), akun, pemasok, pelanggan
- [ ] Seeder master dan saldo awal (stok per bets dan jurnal pembuka) dari isi `SimulationData`
- [ ] `NamingSeries`: penomoran atomik `PREFIX-2026-00001` dengan `lockForUpdate`
- [ ] Kernel dokumen:
  - status dengan `DocStatus`
  - simpan, submit, cancel, dan amend (`<nomor>-1`, `amended_from_id`)
  - `source_type` dan `source_id`
  - dibuat, difinalkan, dan dibatalkan oleh
  - semuanya dalam `DB::transaction`
- [ ] Aturan Kernel:
  - cancel ditolak jika ada turunan final
  - cancel ditolak jika stoknya sudah terpakai
  - pembuat bukan penyetuju untuk PO, BoM, dan Penyesuaian Stok
- [ ] `GeneralLedger`: `gl_entries` append-only, voucher wajib seimbang, cancel menulis pembalik
- [ ] `StockLedger`:
  - `stock_ledger_entries` append-only
  - `stock_balances` diperbarui dengan `lockForUpdate`
  - stok negatif ditolak
  - FEFO yang melewati bets karantina
  - karantina
  - moving average per item dan gudang
- [ ] PPN di satu tempat, dihitung dengan bcmath
- [ ] Jejak audit dari kejadian nyata
- [ ] Penelusuran alur dokumen (dipindah dari `Screens::flow()`)
- [ ] Policy dasar: izin dari config ditambah status dokumen
- [ ] Ekspektasi `SimulationTest` diuji ulang pada Kernel
- [ ] (Jika Q6 disetujui) Stok & Bets dan Buku Besar membaca ledger sungguhan, lalu `Screens::stock()` dan `ledger()` dihapus

### Fase 3: Penjualan end-to-end
- [ ] Sales Order: daftar (filter status dan pencarian di server), form draf (baris, item, qty, harga, validasi per field), detail, finalkan, batalkan, amend
- [ ] Surat Jalan dari SO final: bets dipilih FEFO, bets karantina ditolak, stok negatif ditolak, jurnal HPP
- [ ] Faktur Penjualan dari Surat Jalan: harga dari SO, PPN, jurnal piutang, penjualan, dan PPN keluaran
- [ ] Penerimaan Kas dari Faktur: jurnal bank dan piutang
- [ ] Tes per dokumen:
  - izin per peran, termasuk 403 untuk request langsung
  - aksi pada status yang salah ditolak
  - jurnal seimbang
  - cancel menulis pembalik
  - cancel ditolak jika ada turunan final
  - FEFO
  - karantina
- [ ] Seeder dokumen demo Penjualan
- [ ] Route dan layar prototipe keempat dokumen Penjualan dihapus

### Fase 4: Pembelian end-to-end
- [ ] Purchase Order: dibuat Pengadaan, difinalkan Manajer, pembuat bukan penyetuju
- [ ] Penerimaan Barang dari PO: bets dan kedaluwarsa, jurnal persediaan bahan dan barang diterima belum ditagih
- [ ] Tagihan Pemasok dari Penerimaan Barang: PPN masukan dan hutang
- [ ] Pembayaran Pemasok dari Tagihan
- [ ] Tes dan seeder seperti Fase 3. Route dan layar prototipe Pembelian dihapus.

### Fase 5: Produksi, QC, Penyesuaian Stok
- [ ] BoM: dibuat Produksi, difinalkan Manajer
- [ ] Perintah Produksi dari BoM: kebutuhan bahan diskalakan
- [ ] Hasil Produksi dari Perintah Produksi:
  - bahan keluar dengan FEFO
  - barang jadi masuk dengan bets baru dan kedaluwarsa menurut masa simpan lini
  - barang jadi berstatus karantina
  - jurnal barang jadi dan bahan
- [ ] Pemeriksaan QC dari Hasil Produksi: finalisasi melepas bets dari karantina
- [ ] Penyesuaian Stok: dibuat Gudang, difinalkan Manajer, jurnal selisih persediaan
- [ ] Tes dan seeder seperti Fase 3. Route dan layar prototipe dokumen dihapus. `DocumentController` prototipe dihapus.

### Fase 6: data master, pengguna, laporan, PDF, beranda, pencarian
- [ ] Data master untuk item, pemasok, pelanggan, gudang, dan akun:
  - Admin bisa menambah, mengubah, dan menonaktifkan
  - peran lain hanya melihat
  - tombol bagi peran lain terkunci dengan alasan
  - server menolak aksi tanpa izin
- [ ] Pengguna: tambah, ganti peran, dan nonaktifkan (hanya Admin). Matriks izin dan aturan pemisahan tugas dikirim dari server.
- [ ] Laporan dengan filter periode: neraca saldo, laba rugi, neraca, buku besar per akun, dan kartu stok per item dan bets
- ~~PDF dengan kop ARAMU untuk PO, Surat Jalan, dan Faktur (barryvdh/laravel-dompdf).~~ Dibatalkan, lihat 6.9.
- [ ] Beranda per peran: `KpiStrip`, `FlowMap`, kotak tugas, bets perlu perhatian, dan `PermChips`
- [ ] Pencarian dokumen di header, dari server dan disaring izin view
- [ ] `app/Prototype`, `HomeController`, dan `PageController` prototipe dihapus. `PrototypeTest` dan `SimulationTest` tidak tersisa (ekspektasinya sudah dipindah).

### Fase 7: QA
- [ ] `php artisan migrate:fresh --seed` lalu skenario demo per peran: Penjualan, Pembelian, dan Produksi dari awal sampai akhir
- [ ] Click-through setiap menu dan tombol per peran (R-35) di desktop dan mobile, dengan bukti per elemen dan konsol tanpa error
- [ ] Pemeriksaan teks: tidak ada penanda prototipe, istilah teknis, atau paragraf penjelasan (aturan 0.1 sampai 0.4)
- [ ] Kontras, keyboard, fokus, dan keadaan kosong, memuat, dan galat di setiap halaman data
- [ ] antislop Delivery Gate, lalu audit AFTER (`anti-slop/audit-001-YYYY-MM-DD.md`). Perbaiki nomor yang disetujui pemilik.
- [ ] Semua perintah akhir fase hijau. `docs/progress.md` diperbarui.
