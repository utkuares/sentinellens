# SentinelLens

Laravel ile geliştirilen, KVKK uyumlu ürün analitiği ve tehdit tespiti platformu. Siteye eklenen bir takip kodu olayları toplar; aynı olaylar hem analitik paneline hem de tehdit kurallarına (kaba kuvvet, bot, kart deneme) girer.

> "SentinelLens" çalışma adıdır.

## Durum

Proje planlama aşamasında. Uygulama planı: [docs/IMPLEMENTATION_PLAN.md](docs/IMPLEMENTATION_PLAN.md)

## Teknolojiler

PHP / Laravel, MySQL, Redis, Queue, REST API, Docker (Sail), GitHub Actions

## Kurulum

Laravel iskeleti kurulduğunda bu bölüm `docker compose` / Sail adımlarıyla doldurulacak.

## Çalışma kuralları

- `main` korunur, her iş `feature/...` branch'inde yapılır ve PR ile birleştirilir.
- Commit mesajları [Conventional Commits](https://www.conventionalcommits.org/) biçimindedir (`feat`, `fix`, `docs`, `test`, `refactor`, `chore`, `ci`).
- `.env` ve gizli anahtarlar repoya girmez; örnek değerler `.env.example` içinde tutulur.
