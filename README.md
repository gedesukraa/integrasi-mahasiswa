# integrasi-mahasiswa

Backend terpadu **Laravel** untuk praktikum **Job Sheet Integrasi Sistem Informasi (MKB2658302516)** — Politeknik Negeri Bali (Pertemuan 2–5):

- **BAB 1 (Pertemuan 2–3):** REST API `/api/v1/mahasiswa` (CRUD, validasi, filter, search, pagination, `X-Correlation-ID`, dan `EnsureIdempotency` middleware).
- **BAB 2 (Pertemuan 4):** GraphQL API via `nuwave/lighthouse` (`/graphql`) & interactive client `mll-lab/laravel-graphiql` (`/graphiql`).
- **BAB 3 (Pertemuan 5):** Membership domain + Midtrans Sandbox Snap checkout + webhook `/api/webhooks/midtrans` (verifikasi SHA-512 `hash_equals`, `404` unknown `order_id`, aktivasi idempotent dengan `DB::transaction` + `lockForUpdate()`).

## Menjalankan Secara Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

> Catatan: Isi `MIDTRANS_SERVER_KEY` Sandbox secara manual di `.env` (jangan pernah di-commit). Setiap kali mengubah `graphql/schema.graphql`, jalankan `php artisan lighthouse:clear-cache`.

## Daftar Endpoint Utama

| Method | Endpoint | Fungsi |
|---|---|---|
| `GET` | `/` | Editorial API Hub & status ringkas |
| `GET` | `/api/v1/mahasiswa` | Daftar mahasiswa (filter `jurusan`, `angkatan`, `search`, `per_page`, `meta`) |
| `GET` | `/api/v1/mahasiswa/{id}` | Detail mahasiswa (`404` JSON bila tidak ditemukan) |
| `POST` | `/api/v1/mahasiswa` | Tambah mahasiswa (wajib header `Idempotency-Key`) |
| `PATCH` | `/api/v1/mahasiswa/{id}` | Ubah data mahasiswa |
| `DELETE` | `/api/v1/mahasiswa/{id}` | Hapus data mahasiswa |
| `POST` | `/graphql` | Endpoint GraphQL (`Mahasiswa`, `MembershipPlan`, `Membership`) |
| `GET` | `/graphiql` | UI interaktif GraphiQL |
| `GET` | `/api/v1/membership-plans` | Daftar paket membership (`Basic`, `Premium`) |
| `POST` | `/api/v1/memberships` | Buat membership baru (`status = pending`) |
| `GET` | `/api/v1/memberships/{id}` | Detail membership beserta relasi |
| `POST` | `/api/v1/memberships/{id}/checkout` | Buat `order_id` & Snap token Midtrans (harga dari DB) |
| `POST` | `/api/webhooks/midtrans` | Callback notifikasi pembayaran Midtrans |

Alias kompatibilitas tabel BAB 3 jobsheet juga tersedia: `GET /api/mahasiswa`, `GET /api/membership-plans`, `POST /api/memberships`, `GET /api/memberships/{id}`.

## Pengujian Otomatis

Seluruh tes menggunakan SQLite in-memory dan `Http::fake()` (tidak menyentuh database live maupun gateway Midtrans asli):

```bash
php artisan test
php artisan route:list --path=api
php artisan route:list --path=graphql
```

## Deliverable

- Schema GraphQL: [`graphql/schema.graphql`](graphql/schema.graphql)
- Postman Collection: [`docs/postman/Integrasi-Mahasiswa.postman_collection.json`](docs/postman/Integrasi-Mahasiswa.postman_collection.json)
- Milestone Git tag: `bab-1`, `bab-2`, `bab-3`
