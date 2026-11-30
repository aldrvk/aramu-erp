# Prototipe tampilan per peran

Ada dua versi prototipe. Keduanya file Design Component dari canvas Claude (tag `<sc-if>`, `<sc-for>`, `{{ ... }}`), jadi tidak bisa dibuka langsung di browser. Buka tautan canvas untuk mencobanya.

| File | Canvas | Dipakai untuk |
|---|---|---|
| `Main.v2.dc.html` | https://claude.ai/artifact/4XwTaEEoPwyxnXkyjZ9M5L | **Acuan tampilan** (warna, huruf, tata letak, komponen) dan aturan bisnis |
| `Main.dc.html` | https://claude.ai/artifact/AAan7y9bRvEu51G4PJGobW | Versi lama. Aturan bisnisnya sama dengan v2 |

Aturan tampilan tertulis di `docs/design-system.md`. Jika prototipe dan dokumen itu berbeda, ikuti dokumen.

## Letak logika di `Main.v2.dc.html`

| Yang dicari | Fungsi |
|---|---|
| Peran, dokumen, izin, data simulasi | `D()` (sama dengan v1) |
| Jurnal dan mutasi stok per dokumen | `glOf()`, `sleOf()`, `balances()` |
| FEFO dan karantina | `fefo()`, `quarantine()` |
| Aturan aksi (status, izin, stok negatif, cancel) | `act()` |
| Dokumen turunan otomatis | `makeNext()` |
| Login dan akun demo | `loginV()` |
| Beranda: KPI, peta alur bisnis, tugas, bets perlu perhatian | `homeV()` |
| Daftar dengan tab status dan saring | `listV()` |
| Detail dokumen: siklus, aksi terkunci, alur, dampak, audit | `docV()` |
| Pencarian dokumen di header | `searchV()` |
| Stok, laporan, item, hak akses | `stockV()`, `ledgerV()`, `itemsV()`, `accessV()` |
| Ikon per menu | `IC()` (padanan lucide ada di design-system.md) |
| Warna rasa per varian | `SW()` |

Logikanya jangan disalin ke React. Aturan bisnis ditaruh di Action Laravel, dan React hanya menampilkan props.
