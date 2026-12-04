---
name: "ATMOSFERA LAMPUNG"
description: "Atlas lingkungan kontemporer dengan sentuhan editorial untuk eksplorasi spasial-temporal kolom NO₂ troposferik di Kota Bandar Lampung dan Kabupaten Lampung Selatan."
---

## Overview

**ATMOSFERA LAMPUNG** adalah portal penelitian lingkungan dan WebGIS publik berbasis editorial untuk menelusuri dinamika spasial-temporal kolom NO₂ troposferik (2021–2025) di 37 kecamatan Kota Bandar Lampung dan Kabupaten Lampung Selatan.

Antarmuka ini memadukan **karakter editorial kontemporer** dengan **ketajaman alat eksplorasi data spasial**: latar halaman `#FAF7F9`, permukaan utama `#FFFFFF`, dan permukaan alternatif `#F5EDF1` menjaga agar peta Leaflet, grafik Chart.js, dan angka `IBM Plex Mono` tampil jernih. **Back in Black** (`#16131F`) menjadi jangkar identitas, aksi utama, sidebar admin, dan footer; **Funkie Friday** (`#4A3F4B`) untuk teks utama dan hover; **Moonscape** (`#806C79`) untuk teks pendukung pada permukaan putih; **Mountain Heather** (`#F0D9E4`) untuk aksen lembut dan sorotan aktif; serta **Decanting** (`#C1A0AC`) untuk border penekanan.

**Do's and Don'ts:**
- **Do:** Gunakan komposisi editorial yang sedikit asimetris, peta dominan sebagai antarmuka Leaflet/OpenStreetMap, hierarki tipografi yang kuat, dan pembedaan tingkatan permukaan yang halus.
- **Do:** Pisahkan warna brand dari warna data peta (sequential kuning–oranye–merah untuk NO₂, diverging biru–netral–merah untuk perubahan, abu-abu untuk tidak ada data).
- **Don't:** Jangan gunakan hero raksasa, gradient blobs, glow dekoratif, glassmorphism di seluruh halaman, emoji, atau teks putih di atas `#F0D9E4` atau `#C1A0AC`.
- **Don't:** Jangan gunakan istilah "konsentrasi NO₂ permukaan", "indeks kualitas udara", "tingkat bahaya kesehatan", "Aman", "Berbahaya", atau "Risiko tinggi".

## Colors

Permukaan terang netral (`#FAF7F9`, `#FFFFFF`, `#F5EDF1`) mendominasi bidang halaman agar data spasial dan statistik mudah dibaca. `#16131F` menjadi warna identitas, tombol utama, sidebar admin, dan footer; `#4A3F4B` menjadi warna teks utama; dan `#F0D9E4` digunakan untuk hover lembut serta penekanan aktif.

```yaml
colors:
  # Brand & Palette Tokens
  bordeaux: "#16131F"
  bordeaux-hover: "#4A3F4B"
  bordeaux-soft: "#F0D9E4"
  decanting: "#C1A0AC"
  vert-pastel: "#BAD797"
  vert-dark: "#203607"
  jaune-creme: "#FFEDAC"
  rose-poudre: "#F0D9E4"
  marron-fonce: "#4A3F4B"
  midnight-indigo: "#16131F"

  # Neutral Surfaces & Borders
  page-bg: "#FAF7F9"
  surface: "#FFFFFF"
  surface-alt: "#F5EDF1"
  border-neutral: "#E5D9E0"
  text-secondary: "#806C79"

  # Semantic Roles (WCAG AA >= 4.5:1)
  primary: "#16131F"
  on-primary: "#FFFFFF"
  primary-container: "#F0D9E4"
  on-primary-container: "#16131F"
  secondary: "#16131F"
  on-secondary: "#FFFFFF"
  surface-container: "#F5EDF1"
  surface-container-low: "#FAF7F9"
  on-surface: "#16131F"
  on-surface-variant: "#4A3F4B"
  outline: "#806C79"
  outline-variant: "#E5D9E0"

  # Status, SIMULASI & Destructive Tokens (Soft Mauve-Harmonized)
  status-published-bg: "#E8EDE7"
  status-published-border: "#C7D3C5"
  status-published-text: "#465947"
  status-review-bg: "#F3EBDD"
  status-review-border: "#DDCCAE"
  status-review-text: "#715936"
  status-error-bg: "#F3E1E7"
  status-error-border: "#DDB6C3"
  status-error-text: "#853F56"
  status-info-bg: "#F0D9E4"
  status-info-border: "#C1A0AC"
  status-info-text: "#4A3F4B"
  status-draft-bg: "#F5EDF1"
  status-draft-border: "#E5D9E0"
  status-draft-text: "#4A3F4B"
  simulasi-bg: "#F0D9E4"
  simulasi-text: "#16131F"
  simulasi-border: "#806C79"
  destructive: "#853F56"
  destructive-hover: "#713448"
  on-destructive: "#FFFFFF"

  no2-low: "#FEF08A"
  no2-mid: "#FB923C"
  no2-high: "#DC2626"
  no2-max: "#7F1D1D"
  diff-down: "#2563EB"
  diff-neutral: "#E5E7EB"
  diff-up: "#DC2626"
  no-data: "#9CA3AF"
```

## Typography

Sistem tipografi memadukan tiga peran dengan proporsi jelas: **Source Serif 4** terbatas untuk aksen judul editorial, **Manrope** untuk antarmuka, label, dan body (`16px`), serta **IBM Plex Mono** untuk nilai NO₂ (`µmol/m²`), periode, statistik, dan koordinat.

Icons: Lucide

```yaml
typography:
  display-lg:
    fontFamily: "Source Serif 4"
    fontSize: 44px
    fontWeight: 600
    lineHeight: 50px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Source Serif 4"
    fontSize: 30px
    fontWeight: 600
    lineHeight: 36px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Source Serif 4"
    fontSize: 34px
    fontWeight: 600
    lineHeight: 42px
    letterSpacing: -0.25px
  headline-lg-mobile:
    fontFamily: "Source Serif 4"
    fontSize: 24px
    fontWeight: 600
    lineHeight: 30px
    letterSpacing: -0.2px
  headline-md:
    fontFamily: "Manrope"
    fontSize: 24px
    fontWeight: 700
    lineHeight: 32px
    letterSpacing: -0.2px
  title-lg:
    fontFamily: "Manrope"
    fontSize: 18px
    fontWeight: 700
    lineHeight: 26px
    letterSpacing: 0px
  title-md:
    fontFamily: "Manrope"
    fontSize: 16px
    fontWeight: 700
    lineHeight: 24px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Manrope"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 26px
    letterSpacing: 0px
  body-md:
    fontFamily: "Manrope"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 22px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Manrope"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0px
  label-sm:
    fontFamily: "Manrope"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.2px
  mono-lg:
    fontFamily: "IBM Plex Mono"
    fontSize: 28px
    fontWeight: 600
    lineHeight: 34px
    letterSpacing: -0.25px
  mono-md:
    fontFamily: "IBM Plex Mono"
    fontSize: 14px
    fontWeight: 500
    lineHeight: 20px
    letterSpacing: 0px
  mono-sm:
    fontFamily: "IBM Plex Mono"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0px
```

## Layout & Spacing

Menggunakan **Grid Responsif** pada desktop 1440 px (`max-w-[1360px]` untuk halaman editorial, dan full-bleed viewport untuk Eksplorasi Peta) serta tata letak adaptif pada mobile 390 px. Skala spasi berbasis kelipatan `4px` / `8px`.

```yaml
spacing:
  xs: 4px
  sm: 8px
  md: 12px
  lg: 16px
  xl: 24px
  2xl: 32px
  3xl: 48px
  4xl: 64px
```

## Elevation & Depth

Hierarki permukaan dibangun melalui perbedaan nada netral (`#FAF8F4` → `#FFFFFF` / `#F2EEE8`), border tipis `#E5DDD5`, dan bayangan lembut yang terukur pada panel peta mengambang serta kartu interaktif. Tidak ada bayangan berat atau glassmorphism di seluruh halaman.

## Shapes

Radius sudut konsisten antara `8px` untuk kontrol dan input, serta `12px`–`16px` untuk kartu dan panel peta. Tombol tidak semuanya berbentuk pill; tombol utama dan sekunder memakai radius `8px` agar terasa presisi dan editorial.

```yaml
rounded:
  sm: 4px
  DEFAULT: 8px
  md: 12px
  lg: 16px
  full: 9999px
```

## Motion & Micro-interaction

Transisi cepat dan fungsional: perubahan state tombol berlangsung 150 ms, sedangkan drawer/panel masuk pada 250 ms dengan kurva perlambatan alami. Seluruh animasi menghormati `prefers-reduced-motion`, dan peta tidak pernah menggerakkan kamera secara otomatis mengikuti waktu.

```yaml
motion:
  state-change:
    duration: 150ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 250ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 200ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Bahasa & Nada:** Bahasa Indonesia baku yang ilmiah-populer, jernih, lugas, dan ramah bagi mahasiswa, peneliti, instansi daerah (DLH, Dishub, Bappeda), maupun masyarakat umum.
- **Terminologi Wajib:** Selalu gunakan *"Kolom NO₂ troposferik"* atau *"Rata-rata kolom NO₂"* dengan satuan `µmol/m²`. Jangan menggantinya dengan *"konsentrasi NO₂ permukaan"*, *"indeks kualitas udara"*, atau label kesehatan seperti *"Aman"* / *"Berbahaya"*.
- **Kejujuran Metodologis:** Jelaskan batasan korelasi (Spearman tidak signifikan setelah koreksi Holm pada α = 0,05), bedakan *"bersinggungan dengan buffer 5 km"* (20 kecamatan) dan *"centroid di dalam buffer"* (12 kecamatan), serta cantumkan sumber data secara eksplisit.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
