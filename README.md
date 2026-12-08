# SentinelLens

Laravel ile geliştirilen, KVKK uyumlu ürün analitiği ve tehdit tespiti platformu. Siteye eklenen bir takip kodu olayları toplar; aynı olaylar hem analitik paneline hem de tehdit kurallarına (kaba kuvvet, bot, kart deneme) girer.

> "SentinelLens" çalışma adıdır.

## Durum

Aşama 0 (kurulum ve iskelet) devam ediyor. Uygulama planı: [docs/IMPLEMENTATION_PLAN.md](docs/IMPLEMENTATION_PLAN.md)

## Teknolojiler

PHP 8.5 / Laravel 13, MySQL 8.4, Redis, Queue, REST API, Docker (Sail), GitHub Actions

## Kurulum

Gereksinimler: [Docker Desktop](https://www.docker.com/products/docker-desktop/) ve Git. Bilgisayarına PHP veya Composer kurman gerekmez; her şey Docker içinde çalışır.

```bash
git clone https://github.com/utkuares/sentinellens.git
cd sentinellens
cp .env.example .env

# Bağımlılıkları Docker içinde kur
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
  laravelsail/php84-composer:latest composer install --ignore-platform-reqs

./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
```

Uygulama: http://localhost

Durdurmak için `./vendor/bin/sail stop`, tekrar başlatmak için `./vendor/bin/sail up -d`.

### Sorun giderme

- **`port 3306 ... address already in use`**: Bilgisayarında başka bir MySQL çalışıyor. `.env` dosyana `FORWARD_DB_PORT=3307` ekleyip `sail up -d` komutunu tekrar çalıştır.
- **`SQLSTATE[HY000] [2002] Connection refused`**: MySQL ilk açılışta 20–40 saniye hazırlanır. `./vendor/bin/sail ps` çıktısında mysql satırı `(healthy)` olunca tekrar dene.

## Çalışma kuralları

- `main` korunur, her iş `feature/...` branch'inde yapılır ve PR ile birleştirilir.
- Commit mesajları [Conventional Commits](https://www.conventionalcommits.org/) biçimindedir (`feat`, `fix`, `docs`, `test`, `refactor`, `chore`, `ci`).
- `.env` ve gizli anahtarlar repoya girmez; örnek değerler `.env.example` içinde tutulur.
