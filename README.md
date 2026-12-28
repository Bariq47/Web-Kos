# TubesFramework2

Aplikasi web kost (boarding house) berbasis Laravel 10 + PostgreSQL, dapat dijalankan penuh dengan Docker.

Dokumentasi lengkap ada di folder [`docs/`](docs/):

- [`docs/README.md`](docs/README.md) — README project dan cara menjalankan dengan Docker.
- [`docs/DOCKER-SEEDER-ALUR-APLIKASI.md`](docs/DOCKER-SEEDER-ALUR-APLIKASI.md) — Docker, seeder, dan alur aplikasi.
- [`docs/AGENTS.md`](docs/AGENTS.md) — panduan untuk agen pengembang.

## Quickstart

```bash
docker compose up --build -d
```

Lalu buka http://localhost:8060. Akun demo (dari seeder):

| Role | Email | Password |
|---|---|---|
| admin | `admin@tubesframework.test` | `password` |
| penyewa | `penyewa@tubesframework.test` | `password` |
