# PetCare Design System & Direction

## Direction (Unslop 5-Line Spec)
- **Product:** Sistem manajemen klinik dokter hewan, salon grooming, pet hotel, dan kasir POS untuk staf dan pemilik anabul.
- **Character:** Hangat, teliti, dapat diandalkan.
- **World:** Ruang klinik bersih berpadu kertas rekam medis terang dan pencahayaan alami.
- **Moments:** Kartu live tracker grooming di portal pelanggan, foto fasilitas klinik-hotel, serta ilustrasi ras anabul.
- **Signature:** Titik status live khusus pada antrean grooming yang aktif dan auto-refresh.

---

## 1. Color Palette (Neutral Ramp + Single Primary Accent)

| Token | Hex Value | Usage |
|---|---|---|
| `primary` | `#0277A8` | Aksen utama sesuai logo PetCare (CTA primer, tab aktif, tautan) |
| `primary-hover` | `#0369A1` | State hover aksen primer |
| `primary-soft` | `#E0F2FE` | Sorotan lembut item terpilih |
| `canvas` | `#F6F8FC` | Latar kanvas aplikasi POS & portal |
| `surface` | `#FFFFFF` | Permukaan kartu, panel, modal |
| `foreground` | `#0F172A` | Teks utama |
| `muted-foreground` | `#475569` | Teks sekunder |
| `subtle-foreground` | `#64748B` | Metadata & keterangan |
| `border` | `#E2E8F0` | Garis hairline 1px |
| `success` | `#047857` | Status selesai / aktif / tersedia |
| `warning` | `#B45309` | Peringatan stok / pending |
| `destructive` | `#B91C1C` | Aksi hapus & peringatan alergi nyata |

---

## 2. Typography & Scale
- **Display & Headings:** `Jost`, sans-serif (bobot `500` hingga `600`; hierarki lewat ukuran & warna, bukan `700`/`800`).
- **Interface Body:** `Plus Jakarta Sans`, sans-serif (bobot `400` dan `500`, sentence case).
- **Figures & Codes:** `JetBrains Mono` dengan `font-variant-numeric: tabular-nums`.
- **Spacing Grid:** Kelipatan `4px` (`4`, `8`, `12`, `16`, `20`, `24`, `32`).
- **Radii:** Kontrol `8px-10px`, kartu `12px-16px`, panel/modal `16px-20px` (hindari pill `999px` pada semua elemen).

---

## 3. Icons, Copy & Motion
- **Icons:** Satu bahasa ikon garis (`stroke-width: 1.75`), warna mengikuti teks sekunder/muted, tanpa emoji dan tanpa sparkle dekoratif.
- **Copy:** Kalimat deklaratif tanpa tanda seru (`!`), tanpa greeting headline, tanpa italic dekoratif, placeholder ringkas.
- **Motion:** Hanya transisi `color`, `background-color`, `border-color`, `opacity`, dan `transform`; tanpa animasi `width`/`padding`/`margin`, tanpa hover lift/scale pada kartu, dan tanpa pulse loop pada elemen non-live.
