---
name: selesai-sesi
description: Menutup sesi kerja harian ERP ARAMU. Menjalankan pemeriksaan, merapikan diff, memperbarui docs/progress.md, lalu melaporkan file yang diubah dan usulan pesan commit.
disable-model-invocation: true
---

# Selesai sesi

Perubahan yang akan ditutup:

!`git status --short`

!`git diff --stat HEAD`

Git adalah wilayah pemilik repo. Jangan menjalankan perintah git yang mengubah repo atau riwayat. Perintah baca (status, diff, log, show) boleh.

## Langkah

1. Jalankan `./vendor/bin/pint`, `./vendor/bin/phpstan analyse`, `php artisan test`, `npx tsc --noEmit`, dan `npm run build`. Kalau ada perubahan di `resources/js`, jalankan juga `npm run lint`. Kalau ada yang gagal, **berhenti**, laporkan penyebabnya, dan jangan lanjut ke langkah berikutnya.
2. Jalankan skill `simplify` pada diff ini. Terapkan temuannya, lalu jalankan tes sekali lagi.
3. Perbarui `docs/progress.md`:
   - centang tugas yang selesai
   - tulis satu baris di bagian **Log**, dengan format: tanggal, apa yang selesai, apa yang tertunda
   - catat keputusan baru di bagian **Keputusan**, beserta alasan singkat
   - tulis satu tugas berikutnya di bagian **Berikutnya**
4. Laporkan daftar file yang diubah dan usulan pesan commit:
   - Pesan dalam bahasa Inggris, format Conventional Commits, misalnya `feat(sales): submit sales order with journal posting`.
   - Baris pertama paling panjang 72 karakter.
   - Tanpa emoji, tanpa "Generated with", tanpa trailer Co-Authored-By, dan tanpa penyebutan AI.
   - Kalau isinya campuran, usulkan pemisahan menjadi beberapa commit beserta file per commit.
5. Laporkan dalam 4 baris:
   - yang selesai
   - hasil tes
   - usulan pesan commit
   - tugas pertama untuk sesi berikutnya

Jawab dalam bahasa Indonesia, tanpa emoji.
