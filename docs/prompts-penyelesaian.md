# Prompt Claude Code: Penyelesaian Modul + Tampilan Dashboard Admin (ERP ARAMU)

Simpan file ini di repo sebagai `docs/prompts-penyelesaian.md`.
Cara pakai: satu prompt untuk satu sesi Claude Code. Tempel ke panel Claude Code dengan kalimat:
"Jalankan Prompt N dari docs/prompts-penyelesaian.md."
Jangan lompat ke prompt berikutnya sebelum tes prompt sebelumnya lulus dan saya sudah meng-commit hasilnya sendiri.

Urutan: P0 audit → P1a akun, tooling, shell → P1b kernel dan master → P2 penjualan → P3 pembelian → P4 produksi & QC → P5 keuangan & laporan → P6 skenario demo & tes → P7 penyeragaman tampilan → P8 QA akhir. P9 (modul tambahan) hanya kalau waktu masih ada.

---

## Skill yang dipakai per prompt

| Prompt | Skill |
| --- | --- |
| Semua | `mulai-sesi` di awal, `selesai-sesi` di akhir, `simplify` sebelum melapor selesai |
| P1a (akun, tooling, shell) | `aramu-ui`, `antislop-ui`, `antislop-copywriting`, `antislop-code` |
| P1b–P6, P9 (backend + modul) | `aramu-doc-module`, `antislop-code` |
| P2–P5 (halaman modul) | tambah `aramu-ui`, `antislop-ui` |
| P7 (penyeragaman tampilan) | `aramu-ui`, `antislop-ui`, `antislop-copywriting`, `antislop-layoutmobile`, `antislop-pixel` (verifikasi screenshot), `antislop-human` (aksesibilitas) |
| P8 (QA & README) | `antislop-pixel`, `antislop-copywriting`, `antislop` |

Kalau ada skill yang isinya bertentangan dengan file ini (misalnya menyuruh commit), file ini yang berlaku. Folder kerja `antislop-pixel` (`.antislop-pixel/`) ditaruh di luar repo atau di scratchpad, bukan di-commit.

## Aturan umum (berlaku untuk SEMUA prompt)

- Awali setiap sesi dengan skill `mulai-sesi` dan akhiri dengan `selesai-sesi`. Baca AGENTS.md, CLAUDE.md, docs/business-rules.md, docs/rbac.md, docs/design-system.md, docs/redesign-plan.md, dan docs/progress.md sebelum mengubah kode.
- Ikuti skill `aramu-doc-module` untuk setiap modul dokumen dan `aramu-ui` untuk semua tampilan. Acuan perilaku dan tampilan prototipe adalah `docs/prototype/Main.v2.dc.html`.
- Sumber kebenaran aturan bisnis adalah docs/business-rules.md dan config/aramu_permissions.php. Jangan mengubah aturan bisnis tanpa bertanya.
- Pertanyaan aturan bisnis kecil: jangan berhenti. Pilih opsi paling sederhana yang konsisten dengan business-rules.md dan cara kerja ERPNext, catat di bagian Keputusan di docs/progress.md dengan tanda "(diputuskan Claude, perlu ditinjau)", lalu lanjut. Berhenti dan tanyakan hanya untuk perubahan skema database yang besar, penambahan paket, atau hal yang bertentangan langsung dengan business-rules.md.
- Stack tetap: Laravel + Inertia + React + TypeScript + Tailwind/shadcn, MySQL lokal (DBngin, 127.0.0.1:3306, database `aramu_erp`). Tes memakai database MySQL `aramu_erp_testing` di DBngin, bukan SQLite. Jalankan lokal dengan `composer run dev`. Jangan pakai Sail/Docker.
- Paket: yang boleh dipasang hanya laravel/fortify, sonner, larastan (dev), dan ESLint (dev). Vitest, barryvdh/laravel-dompdf, dan laravel/boost tidak dipasang. Paket lain harus ditanyakan dulu.
- Aturan data: uang DECIMAL(18,2), qty DECIMAL(18,4), moving average, stok negatif ditolak, FEFO untuk bets, voucher jurnal harus seimbang, ledger append-only (tidak pernah di-update/delete; pembatalan = entri balik).
- PPN: harga sistem belum termasuk PPN; PPN = 12% x DPP nilai lain 11/12 (efektif 11%).
- Siklus dokumen: Draf → Final → Dibatalkan. Amend adalah aksi pada dokumen Dibatalkan yang membuat draf baru bernomor `<nomor>-1` dengan `amended_from_id`, bukan status. Izin per aksi: lihat/buat/finalkan/batalkan. Pembuat ≠ penyetuju untuk PO, BoM, Penyesuaian Stok (difinalkan Manajer). Batal hanya Manajer, dan ditolak kalau ada dokumen turunan yang sudah final. Aksi ditolak kalau status tidak sesuai.
- Validasi aturan di backend (Form Request/Policy/Action), bukan hanya di UI. Setiap aturan punya feature test.
- Tampilan: kelompok menu mengikuti `docs/design-system.md` bagian 5 (Pembelian, Produksi, Penjualan, Gudang, Keuangan, Data Master, Sistem), dengan Beranda paling atas. URL mengikuti design-system bagian 6. Tidak ada tombol Cetak PDF.
- Semua data adalah simulasi. Jangan memasukkan data asli mitra.
- GIT ADALAH WILAYAH SAYA. Jangan pernah menjalankan perintah git yang mengubah repo atau riwayat: add, commit, push, reset, restore, checkout, stash, merge, rebase, tag, branch, termasuk lewat gh. Jangan menawarkan untuk commit. Perintah baca saja (status, diff, log, show) boleh.
- Kode harus bersih dan terlihat ditulis manusia: tanpa komentar yang menjelaskan hal yang sudah jelas, tanpa komentar "AI"/"generated", tanpa kode mati, tanpa file catatan sementara. Jalankan skill `simplify` sebelum melapor selesai.
- Di akhir setiap prompt: jalankan `./vendor/bin/pint`, `./vendor/bin/phpstan analyse`, `php artisan test`, `npx tsc --noEmit`, `npm run lint`, dan `npm run build`; semuanya harus lulus (pint, phpstan, dan lint berlaku mulai P1a setelah alatnya terpasang). Perbarui docs/progress.md. Laporkan ringkas: apa yang selesai, daftar file yang diubah, apa yang belum, dan satu usulan pesan commit pendek format Conventional Commits (bahasa Inggris, tanpa emoji, tanpa trailer Co-Authored-By atau penyebutan AI). Saya yang memutuskan dan menjalankan commit.

---

## P0. Audit kondisi dan rencana (tanpa mengubah kode)

Selesai 2026-11-30. Hasil audit dan rencana ada di docs/progress.md, keputusan pemilik di bagian Keputusan berkas itu dan di docs/redesign-plan.md bagian 6.9.

---

## P1a. Akun, tooling, dan shell tampilan

Kerjakan checklist Fase 1 di docs/redesign-plan.md bagian 7, dengan penyesuaian berikut:

- Pasang laravel/fortify, sonner, larastan (dengan `phpstan.neon`), dan ESLint (dengan script `npm run lint`).
- Ubah `phpunit.xml` agar tes memakai MySQL `aramu_erp_testing` di 127.0.0.1. Buat databasenya kalau belum ada.
- `DatabaseSeeder` memanggil `RolePermissionSeeder` dan `DemoUserSeeder`. "Test User" dihapus.
- Login Fortify: email dan sandi dengan throttle, logout, profil (nama, email), ganti sandi, kolom `users.is_active` (akun nonaktif ditolak).
- Halaman login v2 dua kolom. Pemilih akun demo tetap ada, hanya dirender jika `app()->environment('local')`, dan klik hanya mengisi form.
- Shared props dari user login: profil, izin, navigasi. Layar `app/Prototype` yang belum diganti tetap jalan dengan izin dari user login.
- Token v2 dari `aramu-theme.css` digabung ke `app.css`, font Plus Jakarta Sans, JetBrains Mono, dan Fraunces dipasang lokal lewat npm.
- `AppSidebar` (latar hutan #173F26, bisa diciutkan, Beranda paling atas lalu grup design-system bagian 5, hanya menu yang boleh dilihat peran) dan `AppHeader` (breadcrumb, menu pengguna dengan nama + peran, tanpa badge prototipe).
- Sonner menggantikan `Notice` untuk flash, toast di kanan bawah.
- Profil tampilan per peran pindah dari `SimulationData::ROLES` ke `lang/id/roles.php`. Deskripsi PO, BoM, dan Penyesuaian Stok di config dijadikan satu kalimat tanpa kata "prototipe" (hanya string `description`).
- Setelah tes login hijau: hapus `DemoLoginController`, `EnsureDemoRole`, `ChooseRoleRequest`, `DemoSession`, `ChooseRole.tsx`, dan tes pilih peran.

Tes wajib: login, login gagal, throttle, logout, akses tanpa login dialihkan ke `/login`, profil, ganti sandi, akun nonaktif ditolak, daftar akun demo tidak tampil di luar local, setiap akun demo hanya menerima izin miliknya.

---

## P1b. Kernel dan data master

Bangun atau lengkapi fondasi yang dipakai semua modul (lewati bagian yang sudah ada dan teruji):

- Mesin siklus dokumen: status Draf/Final/Dibatalkan dengan `DocStatus`, transisi yang sah, aksi Amend (draf baru `<nomor>-1`, `amended_from_id`), siapa yang boleh, pencatatan pengguna dan waktu tiap transisi.
- Penomoran seri atomik per jenis dokumen (aman dari nomor ganda saat bersamaan, pakai transaksi + lock).
- Tabel master: item (bahan, kemasan, dan 35 varian katalog), gudang/lokasi, pemasok, pelanggan, bagan akun (COA sederhana), satuan, bets dengan status tersedia/karantina/ditolak.
- Ledger: `stock_ledger_entries` (append-only, per item-gudang-bets, qty dan nilai, moving average), `stock_balances` (turunan), `gl_entries` (append-only, debit = kredit per voucher). Service `StockLedger` dan `GeneralLedger` yang menjadi satu-satunya pintu tulis.
- PPN di satu tempat, dihitung dengan bcmath.
- Document flow: relasi dokumen asal → turunan, untuk aturan "batal ditolak jika ada turunan final" dan untuk menampilkan alur di halaman detail.
- Policy izin per aksi dari config/aramu_permissions.php, dipakai di controller dan dikirim ke frontend lewat Inertia agar tombol terkunci disertai alasan.
- Saldo awal stok dan kas di-seed lewat ledger dari `SimulationData`. Halaman Stok & Bets dan Buku Besar langsung membaca ledger sungguhan.

Tes wajib: penomoran tidak ganda, transisi status ilegal ditolak, voucher tidak seimbang ditolak, stok negatif ditolak, pembatalan membuat entri balik, amend membuat draf `<nomor>-1`, ekspektasi `tests/Unit/SimulationTest.php` diuji ulang pada Kernel.

---

## P2. Modul Penjualan (M3)

Alur: Sales Order → Surat Jalan → Faktur → Penerimaan Kas.

- Sales Order: pelanggan, item, qty, harga (belum PPN), total DPP, PPN, total. Tanpa diskon.
- Surat Jalan dari SO: memilih bets otomatis FEFO (yang paling dekat kedaluwarsa dulu, hanya bets berstatus tersedia), boleh kirim sebagian, final → stock ledger keluar (nilai moving average) + GL HPP/Persediaan.
- Faktur hanya dari Surat Jalan: final → GL Piutang / Pendapatan / PPN Keluaran.
- Penerimaan Kas: satu Penerimaan Kas untuk satu Faktur, boleh sebagian, nilai tidak melebihi sisa; final → GL Kas-Bank / Piutang. Status pelunasan faktur Belum dibayar/Sebagian/Lunas dihitung dari penerimaan final.
- Aturan sisa (business-rules bagian 2, "Pasangan bersisa"): SO → Surat Jalan memakai sisa qty per baris, Faktur → Penerimaan Kas memakai sisa nilai. Sisa = asal dikurangi turunan final dan draf; yang dibatalkan tidak dihitung. Turunan baru ditolak kalau sisa 0. SO ditandai Selesai saat Surat Jalan final menutup semua qty, Faktur ditandai Lunas saat Penerimaan Kas final menutup total. Surat Jalan → Faktur tetap satu-satu.
- Tampilkan sisa qty yang belum dikirim dan sisa piutang.

Tes: FEFO memilih bets yang benar, bets karantina dan ditolak tidak bisa dikirim, stok negatif ditolak, jurnal tiap dokumen seimbang dan akunnya benar, batal SO ditolak kalau Surat Jalan sudah final, dua Surat Jalan sebagian menutup SO lalu SO Selesai, Surat Jalan draf ikut mengurangi sisa, Surat Jalan atau Penerimaan Kas melebihi sisa ditolak, Faktur kedua dari Surat Jalan yang sama ditolak, status pelunasan benar setelah dua penerimaan sebagian.

---

## P3. Modul Pembelian (M4)

Alur: PO → Penerimaan Barang → Tagihan Pemasok → Pembayaran.

- PO dibuat Pengadaan, difinalkan Manajer (pembuat ≠ penyetuju).
- Penerimaan Barang dari PO: boleh sebagian, input bets dan tanggal kedaluwarsa untuk bahan, final → stock ledger masuk (moving average diperbarui) + GL Persediaan / Barang Diterima Belum Ditagih.
- Tagihan Pemasok: final → GL Barang Diterima Belum Ditagih + PPN Masukan / Utang.
- Pembayaran: satu Pembayaran untuk satu Tagihan, boleh sebagian, nilai tidak melebihi sisa; final → GL Utang / Kas-Bank. Status pelunasan tagihan Belum dibayar/Sebagian/Lunas.

- Aturan sisa sama dengan P2: PO → Penerimaan Barang memakai sisa qty per baris, Tagihan → Pembayaran memakai sisa nilai. PO ditandai Selesai, Tagihan ditandai Lunas. Penerimaan Barang → Tagihan tetap satu-satu.

Tes: pembuat PO tidak bisa memfinalkan PO-nya sendiri, moving average dihitung benar setelah dua penerimaan dengan harga berbeda, dua Penerimaan Barang sebagian menutup PO lalu PO Selesai, penerimaan atau pembayaran melebihi sisa ditolak, Tagihan kedua dari Penerimaan Barang yang sama ditolak, jurnal seimbang, batal ditolak kalau ada turunan final.

---

## P4. Modul Produksi dan QC (M5) + Penyesuaian Stok

- BoM: produk jadi, komponen bahan + qty per batch; difinalkan Manajer; hanya BoM final yang bisa dipakai.
- BoM → Perintah Produksi adalah pasangan pakai ulang (business-rules bagian 2): BoM final boleh dipakai untuk Perintah Produksi sebanyak apa pun, tanpa sisa. BoM tidak bisa dibatalkan selama ada Perintah Produksi final yang memakainya. Resep diubah dengan membuat BoM baru untuk produk yang sama; BoM lama tetap Final dan tetap dirujuk Perintah Produksi lamanya, dan Perintah Produksi baru otomatis memakai BoM final terbaru untuk produk itu. Perintah Produksi draf yang BoM-nya sudah dibatalkan ditolak saat difinalkan, dengan tombol Finalkan terkunci dan alasan yang jelas.
- Perintah Produksi dari BoM: qty rencana, kebutuhan bahan dihitung, cek ketersediaan stok. Perintah Produksi → Hasil Produksi → Pemeriksaan QC tetap satu-satu.
- Hasil Produksi: final → bahan keluar dari stok (FEFO), produk jadi masuk sebagai bets baru berstatus KARANTINA, nilai = total biaya bahan; GL Persediaan Barang Jadi / Persediaan Bahan.
- Pemeriksaan QC atas bets karantina: Lolos → bets tersedia; Gagal → bets ditolak (tetap di stok, tidak bisa dikirim, dikeluarkan lewat Penyesuaian Stok). Batal QC mengembalikan bets ke karantina.
- Penyesuaian Stok: dibuat Gudang, difinalkan Manajer. Kurang: Dr 5201 Selisih Persediaan, Cr 1302/1301. Lebih: Dr 1302/1301, Cr 5201.

Tes: dua Perintah Produksi final dari BoM yang sama diterima, BoM draf atau dibatalkan tidak bisa dipilih, batal BoM ditolak kalau ada Perintah Produksi final, Perintah Produksi baru memakai BoM final terbaru untuk produknya sementara Perintah Produksi lama tetap merujuk BoM lama, Perintah Produksi draf dengan BoM dibatalkan ditolak saat difinalkan beserta alasannya, Hasil Produksi kedua dari Perintah Produksi yang sama ditolak, bets hasil produksi tidak bisa dijual sebelum QC final lolos, bets QC gagal tidak bisa dijual, bahan tidak cukup ditolak, nilai bets produk = biaya bahan, penyesuaian butuh Manajer, jurnal penyesuaian lebih dan kurang benar.

---

## P5. Keuangan dan Laporan (M6)

Semua angka dihitung dari ledger, bukan disimpan terpisah.

- Buku Besar per akun dengan saldo berjalan dan tautan ke dokumen sumber.
- Neraca Saldo, Laba Rugi sederhana, Neraca sederhana untuk periode yang dipilih.
- Umur piutang dan utang.
- Stok & Bets: saldo per item-gudang-bets, status (tersedia/karantina/ditolak), tanggal kedaluwarsa dengan penanda segera kedaluwarsa, kartu stok per item.
- Data untuk Beranda: angka ringkas (penjualan periode ini, piutang, utang, nilai persediaan, bets karantina, bets segera kedaluwarsa, dokumen draf menunggu persetujuan) per peran.
- `HomeController`, `PageController`, `Screens`, dan `SimulationData` prototipe dihapus setelah penggantinya hijau.

Tes: neraca saldo seimbang setelah skenario lengkap, saldo stok di laporan = jumlah ledger.

---

## P6. Skenario demo dan tes end-to-end

- Seeder `DemoScenarioSeeder` yang menjalankan satu siklus utuh lewat Action (bukan insert langsung): beli bahan → terima → tagih → bayar → BoM → produksi → QC → SO → kirim → faktur → terima kas, plus beberapa dokumen dibiarkan Draf, satu dibatalkan, satu faktur dibayar sebagian, agar setiap halaman punya isi yang realistis.
- `php artisan migrate:fresh --seed` harus menghasilkan data demo siap presentasi.
- Feature test per peran (8 akun demo.<peran>): halaman dan aksi yang boleh/tidak boleh sesuai matriks hak akses.
- Catat di docs/progress.md: skenario demo langkah demi langkah untuk presentasi ke mitra.

---

## P7. Penyeragaman tampilan dashboard admin

Shell, token, dan font sudah dikerjakan di P1a. P7 merapikan dan menyeragamkan pola halaman. Sumber kebenaran tampilan: docs/design-system.md, skill aramu-ui, dan docs/prototype/Main.v2.dc.html. Jangan membuat gaya baru.

- Periksa ulang app shell dari P1a: sidebar, header dengan pencarian dokumen dari server (disaring izin view), breadcrumb, menu pengguna.
- Beranda: kartu KPI dari P5, peta alur bisnis 3 jalur dengan jumlah draf/final, daftar tugas yang menunggu peran tersebut.
- Satu pola halaman daftar untuk semua dokumen: tab status dengan hitungan, saring teks, tabel dengan kolom yang konsisten, pagination, empty state dengan tombol aksi.
- Satu pola halaman detail: kepala dokumen dengan siklus Draf-Final-Dibatalkan, tombol aksi yang terkunci disertai alasan, panel alur dokumen (asal/turunan), panel dampak jurnal dan stok bertab.
- Satu pola form: label terlihat, validasi dari backend tampil per field, baris item yang bisa ditambah/dihapus, total dihitung langsung.
- Data master (item, pemasok, pelanggan, gudang, akun) dan pengguna: Admin menambah, mengubah, menonaktifkan; peran lain hanya melihat.
- Toast di kanan bawah, nomor dokumen dan bets memakai JetBrains Mono, angka uang rata kanan dengan format Rupiah.
- Responsif minimal 1280px dan 768px, fokus keyboard terlihat.

Verifikasi dengan screenshot (Chrome headless) halaman utama untuk minimal peran manajer, penjualan, gudang, dan keuangan. Tidak ada error console. Laporkan halaman mana yang belum mengikuti pola.

---

## P8. QA akhir dan bukti

- Jalankan skenario demo dari P6 lewat UI untuk setiap peran dan perbaiki yang gagal.
- Pastikan semua perintah akhir prompt lulus dan tidak ada error di storage/logs/laravel.log.
- Ambil screenshot bukti per modul (jendela penuh, URL dan nama/peran pengguna terlihat) ke folder docs/bukti/.
- Perbarui README.md: cara menjalankan lokal (DBngin + composer run dev), akun demo, dan alur demo.
- Ringkas sisa pekerjaan dan risiko di docs/progress.md.

---

## P9. Modul tambahan (opsional, hanya kalau waktu cukup)

Kerjakan satu per satu, masing-masing dengan tes: MRP sederhana (kebutuhan bahan dari SO terbuka dan BoM vs stok), penelusuran bets dan keluhan pelanggan (dari bets ke pemasok bahan dan ke pelanggan penerima), SDM minimal (data pegawai), dashboard tambahan.
