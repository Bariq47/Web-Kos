# TubesFramework2

Aplikasi web kost (boarding house) berbasis Laravel 10 + PostgreSQL, dapat dijalankan penuh dengan Docker.

Dokumentasi lengkap ada di folder [`docs/`](docs/):

- [`docs/01-README.md`](docs/01-README.md) — README project dan cara menjalankan dengan Docker.
- [`docs/03-DOCKER-SEEDER-ALUR-APLIKASI.md`](docs/03-DOCKER-SEEDER-ALUR-APLIKASI.md) — Docker, seeder, dan alur aplikasi.
- [`docs/02-AGENTS.md`](docs/02-AGENTS.md) — panduan untuk agen pengembang.

## Quickstart

```bash
docker compose up --build -d
```

Lalu buka http://localhost:8060. Akun demo (dari seeder):

| Role | Email | Password |
|---|---|---|
| admin | `admin@tubesframework.test` | `password` |
| penyewa | `penyewa@tubesframework.test` | `password` |
