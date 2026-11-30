---
name: mulai-sesi
description: Membuka sesi kerja harian ERP ARAMU. Membaca progres, perubahan terakhir, dan keadaan repositori, lalu mengusulkan satu tugas berikutnya.
disable-model-invocation: true
---

# Mulai sesi

Keadaan repositori saat ini:

!`git branch --show-current`

!`git status --short`

!`git log --oneline -8`

## Langkah

1. Baca `docs/progress.md`. Kalau file itu belum ada, buat dari daftar tonggak di `docs/prompts-claude-code.md`, lalu tunjukkan isinya.
2. Ringkas keadaan proyek dalam paling banyak 5 baris:
   - tonggak yang sedang berjalan
   - yang terakhir selesai
   - perubahan yang belum di-commit, kalau ada
3. Kalau ada perubahan yang belum di-commit, tanyakan dulu: lanjutkan pekerjaan itu, atau simpan dan mulai yang baru.
4. Usulkan **satu** tugas berikutnya dari `docs/progress.md`. Tugas itu harus kecil, bisa selesai dalam satu sesi, dan bisa dites. Sebutkan:
   - berkas yang kira-kira tersentuh
   - cara memastikan tugas selesai
   - nama branch, misalnya `feat/sales-order`
5. Tunggu persetujuan sebelum mengubah apa pun. Setelah disetujui, buat branch-nya dari `main` jika belum ada, lalu kerjakan dalam mode rencana dulu.

Jawab dalam bahasa Indonesia, singkat, tanpa emoji.
