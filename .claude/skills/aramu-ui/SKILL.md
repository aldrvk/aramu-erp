---
name: aramu-ui
description: Aturan tampilan ERP ARAMU v2 untuk halaman dan komponen React (Inertia, Tailwind, shadcn/ui). Pakai saat membuat atau mengubah halaman, tabel, form, tombol, badge status, pesan error, sidebar, atau login, supaya tampilan konsisten dengan prototipe v2 dan tidak terlihat seperti template AI.
paths:
  - "resources/js/**"
  - "resources/css/**"
---

# Tampilan ERP ARAMU v2

Sumber kebenaran: `docs/design-system.md`. Acuan visual: `docs/prototype/Main.v2.dc.html` (class CSS di `<helmet>`, fungsi `homeV()`, `listV()`, `docV()`, `loginV()`). Fungsi aturan bisnis (`act()`, `glOf()`, `sleOf()`, `fefo()`, `quarantine()`) juga ada di berkas yang sama.

## Sebelum menulis kode

1. Baca bagian 5 (komponen) dan 6 (halaman) di `docs/design-system.md` untuk halaman yang dikerjakan.
2. Cek apakah komponen di `resources/js/components/erp/` sudah ada. Pakai ulang sebelum membuat yang baru.
3. Warna hanya dari token Tailwind: `bg-hutan`, `text-redup`, `bg-pucuk-50`, `text-rosela`, dan token shadcn (`bg-primary`, `border-border`). Tidak ada hex di file TSX.

## Hal yang wajib

- Akun dan peran user terlihat di kanan atas setiap halaman (kebutuhan bukti screenshot).
- Tombol aksi yang tidak diizinkan tetap tampil, nonaktif, dengan ikon `Lock` dan alasan "Butuh peran ...".
- Badge status memakai `DocStatusBadge`, selalu dengan titik dan teks.
- Nomor dokumen, kode bets, dan kode item memakai `font-mono`.
- Angka uang dan kuantitas rata kanan dengan `tabular-nums`, diformat lewat `resources/js/lib/format.ts`.
- Tabel lebar dibungkus `overflow-x-auto`. Sidebar ditumpuk di layar sempit.
- Semua input punya label terlihat. Elemen yang bisa diklik berupa `<button>` atau `<a>`.

## Hal yang dilarang

- Gradien latar, glassmorphism, bayangan besar pada kartu, kartu bergaris aksen di sisi kiri.
- Emoji sebagai ikon. Ikon dari `lucide-react` sesuai tabel ikon.
- KPI sebagai kartu terpisah dengan ikon besar. Pakai `KpiStrip`.
- Ilustrasi pada keadaan kosong, teks pemasaran, animasi dekoratif.
- Font selain Plus Jakarta Sans, JetBrains Mono, dan Fraunces (Fraunces hanya untuk wordmark dan judul login).
- Data atau aturan bisnis di komponen React.

## Teks

Bahasa Indonesia baku dan singkat. Label tombol diawali kata kerja (Finalkan, Simpan draf, Buat Surat Jalan, Batalkan). Pesan error menyebut apa yang terjadi dan cara melanjutkan, tanpa menyalahkan user.
