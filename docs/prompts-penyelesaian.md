# Prompt Claude Code: Penyelesaian Modul + Tampilan Dashboard Admin (ERP ARAMU)

Simpan file ini di repo sebagai `docs/prompts-penyelesaian.md`.
Cara pakai: satu prompt untuk satu sesi Claude Code. Tempel ke panel Claude Code dengan kalimat:
"Jalankan Prompt N dari docs/prompts-penyelesaian.md."
Jangan lompat ke prompt berikutnya sebelum tes prompt sebelumnya lulus dan sudah di-commit.

Urutan: P0 audit → P1 fondasi → P2 penjualan → P3 pembelian → P4 produksi & QC → P5 keuangan & laporan → P6 skenario demo & tes → P7 tampilan dashboard admin → P8 QA akhir. P9 (modul tambahan) hanya kalau waktu masih ada.

---

## Aturan umum (berlaku untuk SEMUA prompt)

- Awali setiap sesi dengan skill `mulai-sesi` dan akhiri dengan `selesai-sesi`. Baca AGENTS.md, CLAUDE.md, docs/business-rules, docs/rbac, docs/design-system.md, dan docs/progress.md sebelum mengubah kode.
- Ikuti skill `aramu-doc-module` untuk setiap modul dokumen dan `aramu-ui` untuk semua tampilan.
- Sumber kebenaran aturan bisnis adalah docs/business-rules dan config/aramu_permissions.php. Jangan mengubah aturan bisnis tanpa bertanya. Kalau dokumen saling bertentangan, berhenti dan tanyakan.
- Stack tetap: Laravel + Inertia + React + TypeScript + Tailwind/shadcn, MySQL lokal (DBngin, 127.0.0.1:3306). Jalankan lokal dengan `composer run dev`. Jangan pakai Sail/Docker, jangan menambah paket baru tanpa bertanya.
- Aturan data: uang DECIMAL(18,2), qty DECIMAL(18,4), moving average, stok negatif ditolak, FEFO untuk bets, voucher jurnal harus seimbang, ledger append-only (tidak pernah di-update/delete; pembatalan = entri balik).
- PPN: harga sistem belum termasuk PPN; PPN = 12% x DPP nilai lain 11/12 (efektif 11%).
- Siklus dokumen: Draf → Final → Dibatalkan (+Amend). Izin per aksi: lihat/buat/finalkan/batalkan. Pembuat ≠ penyetuju untuk PO, BoM, Penyesuaian Stok (difinalkan Manajer). Batal hanya Manajer, dan ditolak kalau ada dokumen turunan yang sudah final. Aksi ditolak kalau status tidak sesuai.
- Validasi aturan di backend (Form Request/Policy/service), bukan hanya di UI. Setiap aturan punya feature test.
- Semua data adalah simulasi. Jangan memasukkan data asli mitra.
- Di akhir setiap prompt: jalankan `php artisan test`, `npx tsc --noEmit`, dan `npm run build`; semuanya harus lulus. Perbarui docs/progress.md. Laporkan ringkas: apa yang selesai, file yang diubah, apa yang belum. Minta izin sebelum commit; commit per modul dengan pesan Conventional Commits.

---

## P0. Audit kondisi dan rencana (tanpa mengubah kode)

Saya ingin menyelesaikan semua modul inti ERP ARAMU lalu merapikan tampilannya menjadi dashboard admin. Sebelum menulis kode, audit kondisi repo:

1. Untuk masing-masing 13 jenis dokumen (PO, Penerimaan Barang, Tagihan Pemasok, Pembayaran, BoM, Perintah Produksi, Hasil Produksi, Pemeriksaan QC, Sales Order, Surat Jalan, Faktur, Penerimaan Kas, Penyesuaian Stok) dan halaman (Beranda, Stok & Bets, Buku Besar & Laporan, Item & Produk, Pengguna & Hak Akses), laporkan dalam tabel: ada migrasi/model? data tersimpan di MySQL atau masih data statis/array prototipe? bisa dibuat/difinalkan/dibatalkan? menulis stock ledger / GL? ada tes?
2. Jelaskan secara khusus apakah controller di app/Http/Controllers/Prototype masih memakai data simulasi statis. Kalau ya, usulkan cara migrasi bertahap ke data nyata di MySQL tanpa merusak demo yang sudah jalan.
3. Cocokkan kondisi repo dengan tonggak M1–M6 di docs/progress.md dan prompt lama di docs/prompts-claude-code dan docs/prompts-redesign.md. Tandai mana yang sudah selesai.
4. Buat rencana kerja untuk P1–P8 di file ini, sesuaikan kalau ada yang sudah selesai atau urutannya perlu diubah. Tulis hasilnya ke docs/progress.md.

Jangan mengubah kode di sesi ini. Akhiri dengan daftar pertanyaan yang perlu saya jawab.

---

## P1. Fondasi bersama (kernel)

Bangun atau lengkapi fondasi yang dipakai semua modul (lewati bagian yang menurut P0 sudah ada dan teruji):

- Mesin siklus dokumen: status Draf/Final/Dibatalkan/Amend, transisi yang sah, siapa yang boleh, pencatatan pengguna dan waktu tiap transisi.
- Penomoran seri atomik per jenis dokumen (aman dari nomor ganda saat bersamaan, pakai transaksi + lock).
- Tabel master: item (35 varian katalog dari seeder), gudang/lokasi, pemasok, pelanggan, bagan akun (COA sederhana), satuan.
- Ledger: `stock_ledger_entries` (append-only, per item-gudang-bets, qty dan nilai, moving average), `stock_balances` (turunan), `gl_entries` (append-only, debit = kredit per voucher). Service `StockLedger` dan `GeneralLedger` yang menjadi satu-satunya pintu tulis.
- Document flow: relasi dokumen asal → turunan, untuk aturan "batal ditolak jika ada turunan final" dan untuk menampilkan alur di halaman detail.
- Policy izin per aksi dari config/aramu_permissions.php, dipakai di controller dan dikirim ke frontend lewat Inertia agar tombol terkunci disertai alasan.

Tes wajib: penomoran tidak ganda, transisi status ilegal ditolak, voucher tidak seimbang ditolak, stok negatif ditolak, pembatalan membuat entri balik.

---

## P2. Modul Penjualan (M3)

Alur: Sales Order → Surat Jalan → Faktur → Penerimaan Kas.

- Sales Order: pelanggan, item, qty, harga (belum PPN), diskon opsional, total DPP, PPN, total.
- Surat Jalan dari SO: memilih bets otomatis FEFO (yang paling dekat kedaluwarsa dulu, hanya bets yang sudah lolos QC), boleh kirim sebagian, final → stock ledger keluar (nilai moving average) + GL HPP/Persediaan.
- Faktur dari Surat Jalan/SO: final → GL Piutang / Pendapatan / PPN Keluaran.
- Penerimaan Kas: melunasi satu atau beberapa faktur, final → GL Kas-Bank / Piutang; status faktur Lunas/Sebagian.
- Tampilkan sisa qty yang belum dikirim/difakturkan dan sisa piutang.

Tes: FEFO memilih bets yang benar, bets karantina tidak bisa dikirim, stok negatif ditolak, jurnal tiap dokumen seimbang dan akunnya benar, batal SO ditolak kalau Surat Jalan sudah final.

---

## P3. Modul Pembelian (M4)

Alur: PO → Penerimaan Barang → Tagihan Pemasok → Pembayaran.

- PO dibuat Pengadaan, difinalkan Manajer (pembuat ≠ penyetuju).
- Penerimaan Barang dari PO: boleh sebagian, input bets dan tanggal kedaluwarsa untuk bahan, final → stock ledger masuk (moving average diperbarui) + GL Persediaan / Barang Diterima Belum Ditagih.
- Tagihan Pemasok: final → GL Barang Diterima Belum Ditagih + PPN Masukan / Utang.
- Pembayaran: melunasi tagihan, final → GL Utang / Kas-Bank.

Tes: pembuat PO tidak bisa memfinalkan PO-nya sendiri, moving average dihitung benar setelah dua penerimaan dengan harga berbeda, jurnal seimbang, batal ditolak kalau ada turunan final.

---

## P4. Modul Produksi dan QC (M5) + Penyesuaian Stok

- BoM: produk jadi, komponen bahan + qty per batch; difinalkan Manajer; hanya BoM final yang bisa dipakai.
- Perintah Produksi dari BoM: qty rencana, kebutuhan bahan dihitung, cek ketersediaan stok.
- Hasil Produksi: final → bahan keluar dari stok (FEFO), produk jadi masuk sebagai bets baru berstatus KARANTINA, nilai = total biaya bahan; GL Persediaan Barang Jadi / Persediaan Bahan.
- Pemeriksaan QC atas bets karantina: Lolos → bets tersedia; Gagal → bets ditolak/tidak bisa dijual.
- Penyesuaian Stok: dibuat Gudang, difinalkan Manajer, selisih masuk ke GL Selisih Persediaan.

Tes: bets hasil produksi tidak bisa dijual sebelum QC final lolos, bahan tidak cukup ditolak, nilai bets produk = biaya bahan, penyesuaian butuh Manajer.

---

## P5. Keuangan dan Laporan (M6)

Semua angka dihitung dari ledger, bukan disimpan terpisah.

- Buku Besar per akun dengan saldo berjalan dan tautan ke dokumen sumber.
- Neraca Saldo, Laba Rugi sederhana, Neraca sederhana untuk periode yang dipilih.
- Umur piutang dan utang.
- Stok & Bets: saldo per item-gudang-bets, status (tersedia/karantina/ditolak), tanggal kedaluwarsa dengan penanda segera kedaluwarsa, kartu stok per item.
- Data untuk Beranda: angka ringkas (penjualan periode ini, piutang, utang, nilai persediaan, bets karantina, bets segera kedaluwarsa, dokumen draf menunggu persetujuan) per peran.

Tes: neraca saldo seimbang setelah skenario lengkap, saldo stok di laporan = jumlah ledger.

---

## P6. Skenario demo dan tes end-to-end

- Seeder `DemoScenarioSeeder` yang menjalankan satu siklus utuh lewat service (bukan insert langsung): beli bahan → terima → tagih → bayar → BoM → produksi → QC → SO → kirim → faktur → terima kas, plus beberapa dokumen dibiarkan Draf dan satu dibatalkan, agar setiap halaman punya isi yang realistis.
- `php artisan migrate:fresh --seed` harus menghasilkan data demo siap presentasi.
- Feature test per peran (8 akun demo.<peran>): halaman dan aksi yang boleh/tidak boleh sesuai matriks hak akses.
- Catat di docs/progress.md: skenario demo langkah demi langkah untuk presentasi ke mitra.

---

## P7. Tampilan dashboard admin

Rapikan seluruh aplikasi menjadi dashboard admin yang konsisten. Sumber kebenaran tampilan: docs/design-system.md, resources/css/aramu-theme.css, skill aramu-ui, dan docs/prototype/Main.v2.dc.html. Lanjutkan pekerjaan redesign v2 (docs/prompts-redesign.md) yang belum selesai, jangan membuat gaya baru.

- App shell: sidebar hijau hutan (#173F26) yang bisa diciutkan, menu dikelompokkan per modul (Beranda, Penjualan, Pembelian, Produksi & QC, Gudang, Keuangan, Master Data, Pengaturan), hanya menampilkan menu yang boleh dilihat peran; header berisi pencarian dokumen, breadcrumb, dan menu pengguna yang menampilkan nama + peran.
- Beranda: kartu KPI dari P5, peta alur bisnis 3 jalur dengan jumlah draf/final, daftar tugas yang menunggu peran tersebut.
- Satu pola halaman daftar untuk semua dokumen: tab status dengan hitungan, saring teks, tabel dengan kolom yang konsisten, pagination, empty state dengan tombol aksi.
- Satu pola halaman detail: kepala dokumen dengan siklus Draf-Final-Dibatalkan, tombol aksi yang terkunci disertai alasan, panel alur dokumen (asal/turunan), panel dampak jurnal dan stok bertab.
- Satu pola form: label terlihat, validasi dari backend tampil per field, baris item yang bisa ditambah/dihapus, total dihitung langsung.
- Toast di kanan bawah, nomor dokumen dan bets memakai JetBrains Mono, angka uang rata kanan dengan format Rupiah.
- Responsif minimal 1280px dan 768px, fokus keyboard terlihat.

Verifikasi dengan screenshot (Chrome headless) halaman utama untuk minimal peran manajer, penjualan, gudang, dan keuangan. Tidak ada error console. Laporkan halaman mana yang belum mengikuti pola.

---

## P8. QA akhir dan bukti

- Jalankan skenario demo dari P6 lewat UI untuk setiap peran dan perbaiki yang gagal.
- Pastikan `php artisan test`, `npx tsc --noEmit`, `npm run build` lulus dan tidak ada error di storage/logs/laravel.log.
- Ambil screenshot bukti per modul (jendela penuh, URL dan nama/peran pengguna terlihat) ke folder docs/bukti/.
- Perbarui README.md: cara menjalankan lokal (DBngin + composer run dev), akun demo, dan alur demo.
- Ringkas sisa pekerjaan dan risiko di docs/progress.md.

---

## P9. Modul tambahan (opsional, hanya kalau waktu cukup)

Kerjakan satu per satu, masing-masing dengan tes: MRP sederhana (kebutuhan bahan dari SO terbuka dan BoM vs stok), penelusuran bets dan keluhan pelanggan (dari bets ke pemasok bahan dan ke pelanggan penerima), SDM minimal (data pegawai), dashboard tambahan.
