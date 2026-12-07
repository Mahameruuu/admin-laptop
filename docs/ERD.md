# ERD – Database `db_penjualan_laptop`

Diagram ditulis dengan Mermaid. Diagram tampil otomatis di GitHub, dan di VS Code dengan ekstensi
*Markdown Preview Mermaid Support*.

```mermaid
erDiagram
    CUSTOMERS ||--o{ SALES : "melakukan"
    SALES ||--|{ SALE_ITEMS : "berisi"
    PRODUCTS ||--o{ SALE_ITEMS : "dijual pada"
    SALES ||--o{ PAYMENTS : "dibayar dengan"

    PRODUCTS {
        bigint id PK
        varchar product_code UK "kode unik"
        varchar name
        varchar brand
        varchar processor
        varchar ram
        varchar storage
        varchar condition "Like New / Bekas / Minus"
        bigint purchase_price "harga beli (Rp)"
        bigint selling_price "harga jual (Rp)"
        int stock "tidak boleh negatif"
        text description
        boolean is_active "soft delete"
        timestamp created_at
        timestamp updated_at
    }

    CUSTOMERS {
        bigint id PK
        varchar name
        varchar phone "opsional"
        timestamp created_at
        timestamp updated_at
    }

    SALES {
        bigint id PK
        varchar invoice_number UK "TRX-YYYYMMDD-XXXX"
        bigint customer_id FK "nullable"
        datetime transaction_date
        bigint total_amount
        varchar transaction_status "SELESAI / DIBATALKAN"
        varchar payment_status "BELUM_LUNAS / DP / LUNAS"
        timestamp cancelled_at
        varchar cancel_reason
        timestamp created_at
        timestamp updated_at
    }

    SALE_ITEMS {
        bigint id PK
        bigint sale_id FK
        bigint product_id FK
        varchar product_name "snapshot"
        int quantity "lebih dari 0"
        bigint selling_price "snapshot harga"
        bigint subtotal "quantity x harga"
        timestamp created_at
        timestamp updated_at
    }

    PAYMENTS {
        bigint id PK
        bigint sale_id FK
        datetime payment_date
        bigint amount "lebih dari 0"
        varchar payment_method "CASH / VA / QRIS"
        varchar payment_status "PENDING / CONFIRMED"
        varchar reference_number "nomor VA / ref QRIS dummy"
        varchar notes
        timestamp confirmed_at
        timestamp created_at
        timestamp updated_at
    }
```

## Relasi

| Relasi | Jenis | Aturan hapus (foreign key) |
|---|---|---|
| customers → sales | 1 : N | `ON DELETE SET NULL` |
| sales → sale_items | 1 : N (minimal 1) | `RESTRICT` |
| products → sale_items | 1 : N | `RESTRICT` (barang terjual tidak bisa dihapus permanen) |
| sales → payments | 1 : N | `RESTRICT` |

## Pengaman di level database

- Semua tabel memakai engine **InnoDB**, sehingga mendukung foreign key dan transaction.
- Kolom uang dan stok bertipe `UNSIGNED`, sehingga nilai negatif ditolak.
- CHECK constraint:
  - `quantity > 0`
  - `amount > 0`
  - `total_amount > 0`
  - `subtotal = quantity × selling_price`
  - nilai status dan metode pembayaran hanya boleh dari daftar yang ditentukan
- Index UNIQUE pada `product_code` dan `invoice_number`.

Tabel bawaan Laravel (`users`, `sessions`, `cache`, `password_reset_tokens`, `migrations`) tidak
digambar, karena hanya dipakai untuk login dan sistem.
