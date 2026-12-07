# Flowchart Sistem

Diagram ditulis dengan Mermaid (tampil di GitHub, atau di VS Code dengan ekstensi
*Markdown Preview Mermaid Support*).

## 1. Alur Umum Aplikasi

```mermaid
flowchart TD
    A([Mulai]) --> B[Buka aplikasi]
    B --> C{Sudah login?}
    C -- Belum --> D[Halaman Login]
    D --> E{Email & password benar?}
    E -- Tidak --> F{Gagal 5 kali?}
    F -- Ya --> G[Dikunci sementara 1 menit] --> D
    F -- Tidak --> D
    E -- Ya --> H[Dashboard]
    C -- Sudah --> H
    H --> I{Pilih menu}
    I --> J[Data Barang]
    I --> K[Stok Barang]
    I --> L[Transaksi Baru]
    I --> M[Riwayat Transaksi]
    I --> N[Laporan Penjualan]
    I --> O[Logout] --> P([Selesai])
```

## 2. Alur Transaksi Penjualan

```mermaid
flowchart TD
    A([Mulai]) --> B[Buka Transaksi Baru]
    B --> C[Isi nama & telepon pelanggan]
    C --> D[Pilih laptop & jumlah]
    D --> E[Total dihitung otomatis]
    E --> F[Pilih metode: Bayar nanti / Cash / VA / QRIS]
    F --> G[Klik Simpan Transaksi]
    G --> H[Server: mulai database transaction<br/>kunci baris produk]
    H --> I{Stok cukup &<br/>barang aktif?}
    I -- Tidak --> J[Rollback: tidak ada data berubah<br/>tampilkan pesan stok tidak mencukupi] --> D
    I -- Ya --> K[Buat nomor TRX-YYYYMMDD-XXXX]
    K --> L[Simpan transaksi + item<br/>harga disimpan sebagai snapshot]
    L --> M[Kurangi stok]
    M --> N{Ada pembayaran awal?}
    N -- Tidak --> O[Status: Belum Lunas]
    N -- Cash --> P[Simpan pembayaran CONFIRMED]
    N -- VA/QRIS --> Q[Simpan pembayaran PENDING]
    P --> R[Hitung ulang status pembayaran]
    Q --> R
    O --> S[Commit]
    R --> S
    S --> T{Ada pembayaran PENDING?}
    T -- Ya --> U[Halaman simulasi VA/QRIS]
    T -- Tidak --> V[Halaman detail transaksi]
    U --> W([Selesai])
    V --> W
```

## 3. Alur Pembayaran (Cash, VA, QRIS)

```mermaid
flowchart TD
    A([Mulai]) --> B[Buka detail transaksi]
    B --> C[Pilih metode & isi nominal]
    C --> D{Transaksi dibatalkan<br/>atau sudah lunas?}
    D -- Ya --> E[Tolak pembayaran] --> Z([Selesai])
    D -- Tidak --> F{Nominal > 0 dan<br/>nominal ≤ sisa - pending?}
    F -- Tidak --> G[Tolak: nominal melebihi sisa<br/>database tidak berubah] --> C
    F -- Ya --> H{Metode?}
    H -- Cash --> I[Simpan CONFIRMED]
    H -- VA --> J[Buat nomor VA dummy<br/>simpan PENDING]
    H -- QRIS --> K[Buat QR dummy + watermark SIMULASI<br/>simpan PENDING]
    J --> L[Halaman simulasi + label SIMULASI]
    K --> L
    L --> M[Admin klik Simulasi Konfirmasi Pembayaran]
    M --> N{Admin setuju di jendela konfirmasi?}
    N -- Tidak --> L
    N -- Ya --> O{Masih PENDING dan<br/>total dibayar ≤ total transaksi?}
    O -- Tidak --> P[Tolak: sudah dikonfirmasi / melebihi total] --> Z
    O -- Ya --> Q[Ubah jadi CONFIRMED]
    I --> R[Hitung ulang status]
    Q --> R
    R --> S{Total dibayar}
    S -- "= 0" --> T[Belum Lunas]
    S -- "< total" --> U[DP]
    S -- "= total" --> V[Lunas]
    T --> Z
    U --> Z
    V --> Z
```

## 4. Alur Pembatalan Transaksi

```mermaid
flowchart TD
    A([Mulai]) --> B[Buka detail transaksi]
    B --> C[Klik Batalkan Transaksi]
    C --> D[Isi alasan, lalu konfirmasi]
    D --> E[Server: mulai database transaction<br/>kunci transaksi]
    E --> F{Sudah dibatalkan?}
    F -- Ya --> G[Tolak] --> Z([Selesai])
    F -- Tidak --> H{Ada pembayaran CONFIRMED?}
    H -- Ya --> I[Tolak: pengembalian dana<br/>di luar sistem] --> Z
    H -- Tidak --> J[Kembalikan stok setiap item]
    J --> K[Hapus pembayaran PENDING]
    K --> L[Status: Dibatalkan]
    L --> M[Commit: tidak dihitung di laporan] --> Z
```

## 5. Alur Hapus Barang

```mermaid
flowchart TD
    A([Mulai]) --> B[Klik Hapus barang]
    B --> C[Konfirmasi]
    C --> D{Barang pernah dijual?}
    D -- Ya --> E[Nonaktifkan barang<br/>riwayat transaksi tetap utuh]
    D -- Tidak --> F[Hapus permanen]
    E --> G([Selesai])
    F --> G
```
