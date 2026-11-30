# Bekerja dengan Claude Code di VS Code

Semua langkah di bawah memakai panel Claude Code di VS Code, bukan terminal.

## Membuka dan memakai panel

- **Membuka panel:** buka sembarang file proyek, lalu klik ikon Spark di kanan atas editor. Ikon Spark di bilah aktivitas kiri menampilkan daftar sesi.
- **Mode kerja:** klik indikator mode di bawah kotak prompt.
  - **Plan:** Claude menjelaskan rencananya dulu. Kalian bisa memberi komentar sebelum ia mulai.
  - **Normal:** Claude meminta izin setiap kali mengubah file.

  Untuk pekerjaan besar, mulai dengan Plan.
- **Merujuk file:** ketik `@` lalu nama file, misalnya `@docs/business-rules.md`. Bisa juga dengan memblok beberapa baris di editor lalu bertanya di panel.
- **Skill:** ketik `/` di kotak prompt untuk melihat daftar skill. Skill proyek ada di `.claude/skills/`. Pertama kali dibuka, VS Code meminta kalian mempercayai folder proyek. Pilih "Trust", karena tanpa itu skill proyek tidak dimuat.
- **Mereview perubahan:** setiap perubahan tampil sebagai diff. Terima atau tolak per file, dan baca dulu sebelum menerima.

## Sesi harian

- Awal: ketik `/mulai-sesi`. Claude membaca progres dan perubahan terakhir, lalu mengusulkan satu tugas.
- Akhir: ketik `/selesai-sesi`. Claude menjalankan tes, merapikan diff, memperbarui `docs/progress.md`, lalu membuat commit.
- Di antara keduanya, bicara biasa di panel, sama seperti chat.

## Urutan kerja awal

Jalankan satu per satu. Satu tugas = satu sesi = satu branch.

### 1. Kenalan (Plan)

```
Baca @CLAUDE.md, semua file di docs/, @config/aramu_permissions.php, dan skill di .claude/skills/. Ringkas pemahamanmu tentang aplikasi ini dalam 10 poin, lalu sebutkan bagian blueprint yang belum ada di kode. Lalu periksa `git diff CLAUDE.md`: apakah CLAUDE.md versi lama berisi blok <laravel-boost-guidelines>? Kalau ya, bandingkan dengan AGENTS.md yang sudah diimpor lewat @AGENTS.md dan laporkan apakah ada pedoman yang hilang. Jangan ubah file apa pun.
```

### 2. RBAC dan akun demo (S0-04)

```
Pasang RBAC sesuai @docs/rbac.md:
1) pastikan spatie/laravel-permission terpasang dan migrasinya jalan,
2) tambahkan trait HasRoles ke App\Models\User,
3) daftarkan RolePermissionSeeder dan DemoUserSeeder di DatabaseSeeder,
4) jalankan migrate:fresh --seed lalu tes RolePermissionTest.
Kalau ada tes yang gagal, jelaskan sebabnya sebelum mengubah apa pun.
```

Setelah lulus, minta: `Commit perubahan ini.` Skill `/simplify` akan berjalan dulu secara otomatis.

### 3. Izin ke React, sidebar, dan kerangka UI (S0-09)

```
Kirim daftar izin user yang login ke React sebagai shared prop Inertia. Buat layout ERP: sidebar yang menyaring menu berdasarkan izin .view (kelompok modul seperti MENU di @docs/prototype/Main.v2.dc.html), nama akun dan peran di kanan atas, serta komponen DocStatusBadge, DocActions, LinkedDocs, dan DataTable di resources/js/components/erp. Ikuti skill aramu-ui. Tulis tes bahwa setiap akun demo hanya menerima izin miliknya.
```

### 4. Kernel dokumen (S0-05)

```
Buat kernel dokumen di app/Kernel sesuai @docs/business-rules.md bagian 2: kolom wajib dokumen, penomoran seri atomik, aksi submit, cancel, dan amend yang memeriksa izin dan status lewat DocStatus::allowedActions(), serta penolakan cancel jika ada turunan final. Sertakan tes. Belum perlu modul apa pun.
```

### 5. GeneralLedger dan StockLedger (S0-06, S0-07)

```
Buat GeneralLedger (posting seimbang, pembalik saat cancel) dan StockLedger (masuk/keluar, moving average, stock_balances dengan lockForUpdate, tolak stok negatif, FEFO yang melewati bets karantina) sesuai @docs/business-rules.md bagian 3 sampai 5. Fungsi glOf(), sleOf(), dan fefo() di prototipe hanya contoh perilaku, jangan disalin. Tulis tes untuk setiap aturan.
```

### 6. Modul dokumen, satu per satu

```
/aramu-doc-module sales_order
```

Lanjutkan sesuai urutan di `docs/progress.md`.

## Kebiasaan yang membantu

- Pakai satu sesi baru untuk setiap fitur. Klik "New session" atau ketik `/clear`.
- Kalau Claude mulai melenceng, hentikan, lalu jelaskan ulang dengan lebih spesifik. Jangan dibiarkan menebak.
- Baca setiap diff sebelum diterima. Kalian pemilik kodenya dan harus bisa menjelaskannya saat presentasi.
- Kalau masalah yang sama muncul dua kali, tambahkan satu baris aturan di skill `simplify` atau `CLAUDE.md`. Kalau cuma terjadi sekali, jangan dijadikan aturan, karena aturan yang terlalu banyak membuat agen berhenti membaca di tengah jalan.
