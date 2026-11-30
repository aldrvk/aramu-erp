# Prompt redesign v2 untuk Claude Code

Jalankan berurutan, satu prompt per sesi kecil. Untuk prompt yang mengubah banyak file, aktifkan mode plan (Shift+Tab) dan setujui rencananya dulu. Setelah tiap langkah, buka `php artisan serve` dan cek dengan dua akun: `demo.manajer` dan satu peran terbatas (mis. `demo.pengadaan`).

Kerjakan di branch `feat/ui-redesign-v2`.

## 1. Kenali acuan (tanpa mengubah file)

```
Baca docs/design-system.md, docs/prototype/README.md, dan bagian <helmet> serta fungsi homeV(), listV(), docV(), loginV() di docs/prototype/Main.v2.dc.html. Lalu petakan: komponen dan halaman React mana di resources/js yang harus berubah untuk setiap bagian di design-system.md bagian 5 dan 6. Tulis tabelnya. Jangan ubah file apa pun.
```

## 2. Token, font, mode terang

```
Terapkan token v2:
1) Gabungkan isi resources/css/aramu-theme.css ke resources/css/app.css: blok @theme ditambahkan, nilai :root bawaan diganti, blok .dark dihapus. Setelah itu hapus file aramu-theme.css.
2) Di resources/views/app.blade.php ganti font Instrument Sans dengan:
   <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700|fraunces:600,700|jetbrains-mono:400,500" rel="stylesheet" />
3) Paksa mode terang: initializeTheme dan useAppearance selalu 'light', dan sembunyikan menu Appearance di settings.
Jalankan npm run build dan npm run types. Laporkan hasilnya.
```

## 3. Shell: sidebar dan header

```
Ubah layout aplikasi sesuai design-system.md bagian 5 (AppSidebar, AppHeader):
- Sidebar latar hutan, wordmark "ARAMU" dengan font-display warna pucuk dan label "ERP".
- Menu tetap disaring dari izin .view (shared prop permissions), dikelompokkan per modul, ikon lucide sesuai tabel ikon.
- Item aktif: bg-sidebar-primary text-sidebar-primary-foreground. Hover item: bg-white/5 text-white (jangan memakai sidebar-accent untuk hover).
- Pil hitungan draf yang menunggu user: kirim dari HandleInertiaRequests sebagai shared prop pendingCounts per jenis dokumen, dihitung di server.
- Grup "Tahap lanjut" (MRP, Penelusuran bets, SDM) nonaktif dengan label "Sprint 3".
- Header: breadcrumb, input pencarian dokumen (endpoint GET /cari?q= yang hanya mengembalikan dokumen yang boleh dilihat user, maksimal 6), label "Data simulasi", avatar, nama peran, email, tombol keluar dengan aria-label.
Tulis tes Feature untuk /cari: peran tanpa izin view tidak menerima dokumen itu.
```

## 4. Halaman login

```
Ubah resources/js/pages/auth/login.tsx sesuai design-system.md bagian 6 baris /login dan loginV() di prototipe:
- Dua kolom: panel hutan di kiri (wordmark, judul Fraunces "Dari bahan baku sampai faktur, dalam satu catatan.", tiga angka, catatan prototipe, ornamen daun garis tipis), form di kanan.
- Form tetap memakai alur autentikasi Fortify/starter kit yang ada. Label terlihat untuk setiap input.
- Daftar 8 akun demo di bawah form. Klik mengisi email dan sandi, tombol berubah menjadi "Masuk sebagai {peran}". Daftar ini hanya dikirim dari controller jika app()->environment('local').
- Pesan gagal login: "Email atau kata sandi tidak cocok. Periksa lagi, atau pilih akun demo di bawah."
Hapus tautan register jika masih ada.
```

## 5. Komponen ERP

```
Di resources/js/components/erp/, perbarui atau buat komponen berikut sesuai design-system.md bagian 5: DocStatusBadge, PageHeader, KpiStrip, StatusTabs, DataTable, DocLifecycle, DocActions (tombol terkunci tetap tampil dengan ikon Lock dan alasan), LinkedDocs (garis waktu), LedgerImpact (segmented Jurnal / Mutasi stok), AuditTrail, PermChips, FlowMap. Semua data datang dari props. Tidak ada query atau aturan bisnis di komponen. Gunakan formatter dari resources/js/lib/format.ts. Tambahkan tes Vitest untuk DocActions: tombol tanpa izin dirender disabled dengan teks alasan.
```

## 6. Beranda

```
Bangun ulang halaman dashboard sesuai homeV() di prototipe:
- DashboardController menyiapkan: kpis (maks 4, dipilih per peran), flows (3 jalur, tiap langkah: label, jumlah draf, jumlah final, jumlah tugas user, boleh dilihat atau tidak), tasks, waiting, attentionBatches (karantina atau kedaluwarsa <= 60 hari, maks 5, hanya jika user boleh melihat stok), permissions.
- Semua angka dihitung dari ledger dan tabel dokumen di server.
- Halaman: eyebrow tanggal, "Ruang kerja {peran}", KpiStrip, FlowMap, lalu TaskInbox dan dua kartu di kanan.
Tulis tes Feature: Admin tidak menerima flows dan tasks; Pengadaan hanya menerima jalur Pembelian.
```

## 7. Daftar dan detail dokumen

```
Terapkan pola /{modul}/{dokumen} dan /{modul}/{dokumen}/{id} dari design-system.md bagian 6 ke semua halaman dokumen yang sudah ada. Filter status dan saring teks dijalankan di server lewat query string (?status=draft&q=), bukan di React. Keadaan kosong memakai teks dari listV(). Jangan mengubah Action, Policy, atau aturan bisnis.
```

## 8. Stok, laporan, item, hak akses

```
Terapkan pola /stok, /laporan, /item, dan /akses dari design-system.md bagian 6. Swatch warna rasa untuk item disimpan sebagai kolom flavor_color di seeder item (nilai dari fungsi SW() di prototipe), bukan di React.
```

## 9. Toast dan pemeriksaan akhir

```
Ganti pesan flash menjadi toast sonner di kanan bawah dengan judul dan satu kalimat (lihat bagian Toast). Lalu jalankan /selesai-sesi. Sebelum commit, buka setiap halaman dengan 8 akun demo dan laporkan halaman yang tidak sesuai design-system.md.
```
