# Dokumentasi Backend KPI — Dashboard Monitoring Laboratorium

## Struktur File
- `app/Models/` — 8 Model Eloquent sesuai kontrak database (`Laboratorium`, `KategoriAset`, `Aset`, `KategoriMasalah`, `Teknisi`, `TiketKerusakan`, `JadwalPraktikum`, `JadwalPemeliharaan`)
- `app/Http/Controllers/Api/DashboardMonitoringController.php` — Perhitungan 6 KPI, tren kerusakan, utilisasi ruangan, dan tabel peringatan
- `routes/api.php` — Definisi endpoint API

## Endpoint Tersedia
Semua endpoint mendukung query parameter opsional:
- `periode`: format `YYYY-MM` (contoh: `2026-10`) atau `YYYY-MM-DD,YYYY-MM-DD`
- `laboratorium_id`: ID laboratorium (integer)

1. `GET /api/kpi` — Mengambil 6 KPI utama
2. `GET /api/kerusakan` — Data tren jumlah kerusakan per bulan (`labels` & `series`)
3. `GET /api/utilisasi` — Data persentase utilisasi per laboratorium (`labels` & `series`)
4. `GET /api/peringatan` — Daftar item peringatan (kerusakan berulang >= 3, pemeliharaan terlewat, ketersediaan lab < 70%)

## Contoh Respons `/api/kpi`
```json
{
  "filters": {
    "periode": "2026-10",
    "laboratorium_id": null
  },
  "data": {
    "total_aset": 80,
    "persentase_perangkat_berfungsi": 85.0,
    "jumlah_kerusakan": 24,
    "utilisasi_ruangan": 62.5,
    "pemeliharaan_tepat_waktu": 75.0,
    "rata_rata_waktu_penyelesaian_jam": 14.25
  }
}
```

## Contoh Respons `/api/kerusakan`
```json
{
  "filters": {
    "periode": null,
    "laboratorium_id": null
  },
  "labels": ["2026-08", "2026-09", "2026-10"],
  "series": [12, 18, 24]
}
```

## Contoh Respons `/api/utilisasi`
```json
{
  "filters": {
    "periode": null,
    "laboratorium_id": null
  },
  "labels": ["Lab Jaringan", "Lab Pemrograman", "Lab Multimedia"],
  "series": [68.75, 75.0, 43.75]
}
```

## Contoh Respons `/api/peringatan`
```json
{
  "filters": {
    "periode": null,
    "laboratorium_id": null
  },
  "items": [
    {
      "tipe": "kerusakan_berulang",
      "target": "PC-012",
      "laboratorium": "Lab Pemrograman",
      "detail": "Kerusakan berulang sebanyak 3 kali",
      "nilai": 3
    },
    {
      "tipe": "pemeliharaan_terlewat",
      "target": "SW-004",
      "laboratorium": "Lab Jaringan",
      "detail": "Belum terealisasi sejak rencana 2026-10-05",
      "nilai": null
    },
    {
      "tipe": "ketersediaan_lab_rendah",
      "target": "Lab Multimedia",
      "laboratorium": "Lab Multimedia",
      "detail": "Ketersediaan aset 55% (di bawah 70%)",
      "nilai": 55.0
    }
  ]
}
```
