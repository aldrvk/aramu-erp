# Sistem visual ERP ARAMU (v2)

Acuan tampilan untuk semua halaman React. Sumber visualnya prototipe `docs/prototype/Main.v2.dc.html` (canvas: https://claude.ai/artifact/4XwTaEEoPwyxnXkyjZ9M5L). Kalau dokumen ini dan prototipe berbeda, ikuti dokumen ini.

## 0. Aturan yang mengalahkan prototipe

Aplikasi ini didemokan sebagai sistem yang berjalan, bukan sebagai prototipe. Lima aturan berikut berlaku di atas semua bagian lain dokumen ini dan di atas `Main.v2.dc.html`.

1. **Tanpa penanda prototipe.** Jangan tampilkan:
   - badge "Data simulasi" di header
   - teks kaki halaman
   - catatan "Prototipe tugas besar" dan "Nama jabatan masih rancangan" di login
   - label versi "v0.2"
   - teks "Sandi semua akun"
   - kata "(contoh)" di judul kolom
   - toast "Catatan prototipe"
2. **Menu yang belum dibangun tidak ditampilkan.** MRP, Penelusuran bets, dan SDM tidak muncul sama sekali, termasuk dalam keadaan nonaktif. Menu baru tampil setelah fiturnya berjalan.
3. **Bahasa bisnis, bukan istilah teknis.** Di UI tidak boleh muncul `gl_entries`, `stock_ledger_entries`, kode HTTP seperti 403, nama tabel, atau nama class. Pakai "jurnal", "mutasi stok", dan "Anda tidak memiliki akses untuk ...".
4. **Teks di bawah judul halaman paling banyak satu kalimat.** Tidak boleh ada paragraf yang menerangkan cara kerja sistem.
5. **Daftar akun demo di login hanya di lingkungan lokal.** Daftar itu tetap ada, tetapi hanya dirender jika `app()->environment('local')`. Mengklik sebuah akun hanya mengisi form email dan sandi, tidak langsung masuk.

## 1. Arah

ERP ini alat kerja harian staf gudang, produksi, dan keuangan. Tampilannya tenang, padat, dan mudah dipindai. Identitas ARAMU muncul lewat warna dan wordmark, tidak lewat hiasan.

Warna diambil dari katalog produk ARAMU: hijau hutan tua sebagai warna merek, hijau pucuk muda sebagai aksen, dan warna bahan (kunyit, rosela, bata) hanya untuk status.

Pembagian 60-30-10:
- **60%** kanvas netral hangat dan permukaan putih.
- **30%** hijau hutan: sidebar, tombol utama, teks tautan.
- **10%** hijau pucuk: menu aktif, hitungan, sorotan terpilih.

## 2. Warna

| Token | Hex | Dipakai untuk |
|---|---|---|
| `hutan` | `#173F26` | sidebar, tombol utama, panel login, teks status Final |
| `hutan-600` | `#1F5133` | hover tombol utama |
| `hutan-500` | `#2A6B43` | tautan, ring fokus, angka positif |
| `pucuk` | `#D7E7A9` | menu aktif di sidebar, chip izin aktif, wordmark |
| `pucuk-50` | `#EEF4DC` | latar badge Final, ikon tugas |
| `pucuk-25` | `#F6F9EC` | hover baris tabel, item terpilih |
| `kanvas` | `#F5F6F0` | latar halaman |
| `muka` | `#FFFFFF` | kartu, tabel, topbar |
| `garis` | `#E2E5DA` | border kartu dan tabel |
| `garis-2` | `#CBD1C2` | border input dan tombol sekunder |
| `tinta` | `#16211A` | teks utama |
| `tinta-2` | `#3C473F` | teks sekunder tebal |
| `redup` | `#5E6A60` | teks bantu, label kolom (kontras 5,2:1 di kanvas) |
| `kunyit` / `kunyit-bg` | `#8A5A12` / `#FBF0D9` | Karantina QC, tugas menunggu |
| `rosela` / `rosela-bg` | `#A3243B` / `#FBE9EC` | Dibatalkan, error, tombol Batalkan, angka negatif |
| `bata` / `bata-bg` | `#A8461B` / `#FCEBE1` | Segera kedaluwarsa |
| `biru` / `biru-bg` | `#2F5D8A` / `#E9F0F7` | toast info, catatan |
| `abu-bg` | `#ECEEE8` | badge Draf, segmented control |

Teks sidebar: `#C3D3BC` (7,5:1 di atas hutan), label grup `#9DB394` (5,2:1). Semua pasangan teks di tabel ini lolos 4,5:1.

Aturan:
- Warna status hanya untuk status. Jangan memakai rosela atau kunyit sebagai hiasan.
- Badge status selalu punya titik dan teks, jadi tidak bergantung pada warna saja.
- Mode gelap tidak dipakai di prototipe. Paksa mode terang.

## 3. Huruf

| Peran | Font | Ukuran / berat |
|---|---|---|
| UI dan teks | Plus Jakarta Sans | dasar 14px/1.5, 400 dan 600 |
| Judul halaman | Plus Jakarta Sans | 24px, 700, letter-spacing -0.015em |
| Judul kartu | Plus Jakarta Sans | 15px, 600 |
| Eyebrow (modul, tanggal) | Plus Jakarta Sans | 12px, 600, huruf besar, spasi 0.06em, warna `redup` |
| Label kolom tabel | Plus Jakarta Sans | 11.5px, 600, huruf besar |
| Angka KPI | Plus Jakarta Sans | 26px, 700, `tabular-nums` |
| Nomor dokumen, bets, kode | JetBrains Mono | 12.5px, 400/500 |
| Wordmark dan judul login | Fraunces | 600/700, hanya di dua tempat itu |

Plus Jakarta Sans dirancang Tokotype di Jakarta. Fraunces menggantikan huruf display katalog ARAMU yang tidak tersedia bebas.

## 4. Ruang, sudut, bayangan

- Skala jarak 4/8: 4, 8, 12, 16, 20, 24, 28. Jarak antarbagian halaman 22px, padding konten 28px.
- Radius: 8px untuk tombol dan input, 10px untuk kartu.
- Kartu tidak memakai bayangan, cukup border `garis`. Bayangan hanya untuk elemen melayang: dropdown pencarian dan toast.
- Lebar konten maksimum 1320px.

## 5. Komponen

| Komponen | Letak | Perilaku |
|---|---|---|
| `AppSidebar` | kiri, latar hutan | Grup modul (Pembelian, Produksi, Penjualan, Gudang, Keuangan, Data Master, Sistem). Ikon lucide 18px per item. Item aktif: latar pucuk, teks hutan. Hitungan draf yang menunggu user tampil sebagai pil kecil. Hanya menu yang sudah berjalan yang tampil (aturan 0.2). |
| `AppHeader` | atas, putih | Breadcrumb modul / halaman / nomor dokumen, pencarian dokumen, lalu avatar, nama peran, email akun, tautan profil, dan tombol keluar. Akun dan peran wajib terlihat untuk bukti screenshot. |
| `PageHeader` | atas konten | Eyebrow nama modul, judul, paling banyak satu kalimat fungsi (aturan 0.4), aksi utama di kanan. |
| `KpiStrip` | beranda, stok | Satu kartu dibagi garis vertikal, maksimal 4 angka. Bukan empat kartu terpisah. |
| `FlowMap` | beranda | Tiga jalur: Pembelian (PO, Penerimaan, Tagihan, Pembayaran), Produksi (BoM, Perintah, Hasil, QC), Penjualan (SO, Surat Jalan, Faktur, Kas). Tiap langkah menampilkan jumlah draf dan final. Langkah yang punya tugas untuk user diberi border kunyit dan teks "n menunggu Anda". Langkah di luar izin tampil terkunci dengan ikon gembok. |
| `TaskInbox` | beranda | Daftar "Perlu tindakan Anda" dan "Draf Anda, menunggu persetujuan". Tiap baris berupa tombol penuh. |
| `DocStatusBadge` | di mana saja | Draf (abu), Final (pucuk/hutan), Dibatalkan (rosela), Karantina QC (kunyit), Segera kedaluwarsa (bata). Pil 22px dengan titik. |
| `StatusTabs` | daftar dokumen | Tab bergaris bawah: Semua, Draf, Final, Dibatalkan, masing-masing dengan angka. Di kanan ada input saring nomor atau pihak. |
| `DataTable` | semua tabel | Header 11.5px huruf besar di latar `#FAFBF7`, baris 13.5px, hover `pucuk-25`, angka rata kanan dengan `tabular-nums`, dibungkus `overflow-x-auto`. Keadaan kosong menjelaskan sebabnya dan memberi tombol reset filter. |
| `DocLifecycle` | kepala dokumen | Draf, Final, lalu Dibatalkan bila ada. Langkah selesai diberi centang, langkah aktif diberi cincin. |
| `DocActions` | bar aksi | Tombol yang tidak diizinkan tetap tampil, nonaktif, dengan ikon gembok dan teks kecil "Butuh peran Manajer". Tombol utama hijau hutan, Batalkan bergaris rosela. |
| `LinkedDocs` | panel kanan | Alur dokumen sebagai garis waktu bertingkat. Dokumen aktif disorot, dokumen tanpa akses tampil "Tidak ada akses", langkah berikutnya tampil "Belum dibuat". |
| `LedgerImpact` | panel kanan | Segmented control "Jurnal (n)" dan "Mutasi stok (n)". Baris pembalik tampil redup. Baris total menyebut seimbang atau tidak. |
| `AuditTrail` | panel kanan | Titik, kejadian, dan akun pelaku dalam huruf mono. |
| `Toast` | kanan bawah | Pakai `sonner`. Judul tebal ("Berhasil" atau "Tidak bisa dilanjutkan") dan satu kalimat penjelasan. Toast melaporkan hasil aksi yang benar-benar terjadi, tidak menggantikan fitur. |
| `PermChips` | beranda, hak akses | Empat kotak kecil L B F C. Aktif: latar pucuk, teks hutan. Tidak aktif: garis tipis. |

Ikon (lucide-react): Beranda `House`, PO `FileText`, Penerimaan `PackageCheck`, Tagihan `ReceiptText`, Pembayaran `CreditCard`, BoM `FlaskConical`, Perintah Produksi `ClipboardList`, Hasil Produksi `Factory`, QC `ShieldCheck`, Sales Order `ShoppingBag`, Surat Jalan `Truck`, Faktur `FileSpreadsheet`, Penerimaan Kas `Wallet`, Penyesuaian Stok `SlidersHorizontal`, Stok & Bets `Layers`, Buku Besar `BookOpen`, Item `LayoutGrid`, Hak Akses `UserCog`, gembok `Lock`.

## 6. Halaman

| Rute | Pola |
|---|---|
| `/login` | Dua kolom. Kiri panel hutan: wordmark, judul Fraunces, tiga angka (35 varian, 13 dokumen, 8 peran). Kanan: form email dan sandi, lalu daftar akun demo yang mengisi form saat diklik. Daftar akun demo hanya tampil jika `app()->environment('local')`. |
| `/dashboard` | Eyebrow tanggal, judul "Ruang kerja {peran}", KpiStrip, FlowMap, lalu dua kolom: TaskInbox dan (Bets perlu perhatian, Hak akses Anda). |
| `/{modul}/{dokumen}` | PageHeader, baris "Dibuat oleh, Difinalkan oleh, Dibatalkan oleh", catatan jika dokumen dibuat dari dokumen sumber, kartu berisi StatusTabs dan DataTable. |
| `/{modul}/{dokumen}/{id}` | Tautan kembali, kepala (eyebrow, nomor mono, badge, DocLifecycle), bar DocActions, kolom kiri (Rincian, Baris dan total), kolom kanan (LinkedDocs, LedgerImpact, AuditTrail). |
| `/stok` | PageHeader, KpiStrip, segmented Semua / Bahan / Barang jadi, legenda status, tabel dengan kolom FEFO. |
| `/laporan` | PageHeader dengan badge "Debit = Kredit", Neraca saldo di kiri, Laba rugi dan Neraca ringkas di kanan. |
| `/item` | Segmented per lini, tabel dengan swatch warna rasa di samping nama varian. |
| `/akses` | Matriks izin dengan PermChips per peran, aturan pemisahan tugas, daftar akun demo. |

## 7. Teks

- Label tombol diawali kata kerja: Finalkan, Simpan draf, Buat Surat Jalan, Batalkan, Buat revisi, Cetak PDF, Masuk. Tidak memakai OK, Submit, atau Proses.
- Pesan error menyebut apa yang terjadi dan cara melanjutkan, tanpa menyalahkan user.
- Penolakan izin ditulis "Anda tidak memiliki akses untuk ...", lalu sebutkan peran yang berwenang. Jangan menyebut kode HTTP.
- Istilah teknis diganti bahasa bisnis: jurnal, mutasi stok, saldo bets. Lihat aturan 0.3.
- Uang `Rp 1.234.500`, tanggal `23 Nov 2026`, kuantitas selalu dengan satuan.

## 8. Yang dilarang

- Gradien sebagai latar, glassmorphism, bayangan besar pada kartu.
- Kartu dengan garis aksen di sisi kiri.
- Emoji sebagai ikon.
- Empat kartu KPI terpisah dengan ikon besar berwarna.
- Ilustrasi pada keadaan kosong.
- Animasi dekoratif. Transisi hanya untuk hover dan fokus, paling lama 150 ms, dan dimatikan saat `prefers-reduced-motion`.
- Warna baru di luar tabel token.
