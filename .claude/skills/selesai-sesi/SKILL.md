---
name: selesai-sesi
description: Menutup sesi kerja harian ERP ARAMU. Menjalankan pemeriksaan, merapikan diff, memperbarui docs/progress.md, lalu membuat commit yang bersih.
disable-model-invocation: true
---

# Selesai sesi

Perubahan yang akan ditutup:

!`git status --short`

!`git diff --stat HEAD`

## Langkah

1. Jalankan `./vendor/bin/pint`, `./vendor/bin/phpstan analyse`, dan `php artisan test`. Kalau ada perubahan di `resources/js`, jalankan juga `npm run types` dan `npm run lint`. Kalau ada yang gagal, **berhenti**, laporkan penyebabnya, dan jangan commit.
2. Jalankan skill `simplify` pada diff ini. Terapkan temuannya, lalu jalankan tes sekali lagi.
3. Perbarui `docs/progress.md`:
   - centang tugas yang selesai
   - tulis satu baris di bagian **Log**, dengan format: tanggal, apa yang selesai, apa yang tertunda
   - catat keputusan baru di bagian **Keputusan**, beserta alasan singkat
   - tulis satu tugas berikutnya di bagian **Berikutnya**
4. Buat commit. Kalau isinya campuran, pisahkan menjadi beberapa commit:
   - Pesan dalam bahasa Inggris, format Conventional Commits, misalnya `feat(sales): submit sales order with journal posting`.
   - Baris pertama paling panjang 72 karakter. Badan pesan menjelaskan **alasan**, bukan mengulang diff.
   - Tanpa emoji, tanpa "Generated with", dan tanpa trailer Co-Authored-By.
   - Jangan push dan jangan merge ke `main` kecuali diminta.
5. Laporkan dalam 4 baris:
   - yang selesai
   - hasil tes
   - hash commit
   - tugas pertama untuk sesi berikutnya

Jawab dalam bahasa Indonesia, tanpa emoji.
