# SentinelLens: Uygulama Planı

> Durum: inceleme için taslak · Hazırlayan: Utku · Aralık 2026
> Bu PR yalnızca planı içerir, uygulama kodu yoktur. Plan onaylandıktan sonra her aşama ayrı `feature/...` branch'lerinde küçük PR'larla ilerleyecek.

## İçindekiler

1. [Özet ve hedefler](#1-özet-ve-hedefler)
2. [Kapsam](#2-kapsam)
3. [Mimari](#3-mimari)
4. [Veri modeli](#4-veri-modeli)
5. [API uçları](#5-api-uçları)
6. [Tehdit kural motoru](#6-tehdit-kural-motoru)
7. [Güvenlik ve KVKK](#7-güvenlik-ve-kvkk)
8. [Test stratejisi ve CI](#8-test-stratejisi-ve-ci)
9. [Zaman planı](#9-zaman-planı)
10. [Aşamalar ve commit adımları](#10-aşamalar-ve-commit-adımları)
11. [Çalışma kuralları ve Definition of Done](#11-çalışma-kuralları-ve-definition-of-done)
12. [Riskler ve kesme planı](#12-riskler-ve-kesme-planı)
13. [Kapsam dışı](#13-kapsam-dışı)
14. [Mentörlere açık sorular](#14-mentörlere-açık-sorular)

---

## 1. Özet ve hedefler

SentinelLens, site sahibinin sitesine eklediği küçük bir JS takip koduyla olay toplayan, bu olayları hem **ürün analitiğine** hem de **tehdit kurallarına** sokan, KVKK uyumlu bir Laravel uygulamasıdır.

Staj sonunda hedeflenen çıktı:

1. Site sahibi tek satırlık takip koduyla sitesini bağlayabilir.
2. Ziyaret, popüler sayfa ve özel olay istatistiklerini grafiklerle izler; kayıt/satış hunisindeki kayıpları görür.
3. Kaba kuvvet giriş, bot trafiği ve kart deneme saldırıları "Güvenlik Olayları" ekranına düşer.
4. Kötü niyetli IP'ler AbuseIPDB ile işaretlenir, ilgili olay "kritik"e yükselir.
5. IP'ler hash'lenir, saklama süresi dolan veri silinir, silme talepleri işlenir, yönetimsel işlemler audit log'a yazılır.
6. `docker compose up` + seeder + saldırı simülatörü ile 5 dakikada demo yapılabilir; CI yeşildir.

**Süre:** 8 hafta, tahmini 240–270 saat (1. ay günde 3 saat ≈ 90 saat, 2. ay günde 5–6 saat ≈ 150–180 saat).
**Çekirdek iş:** 204 saat. 240 saatte bile 36 saat (%15) tampon kalır (Rehber §3, 3 nokta tahmini ve tampon).

## 2. Kapsam

| Modül | Özellik | Aşama |
|---|---|---|
| Üyelik ve projeler | Kayıt, giriş, proje oluşturma, proje anahtarı üretme ve yenileme | MVP · 1. ay |
| Takip kodu | Sayfa görüntüleme ve özel olay gönderen hafif JS | MVP · 1. ay |
| Olay API'si | REST uç noktası, doğrulama, kuyruğa alma (202) | MVP · 1. ay |
| Analitik paneli | Günlük ziyaret, popüler sayfalar, özel olaylar, tarih filtresi, grafikler | MVP · 1. ay |
| Dönüşüm hunisi | Adım tanımlama, adım adım kayıp oranı | 2. ay |
| Olay ucu güvenliği | Domain whitelist, rate limit, payload sınırı, CORS | 2. ay |
| Tehdit tespiti | Kural motoru; BruteForce, Bot, CardTesting kuralları; IP engelleme | 2. ay |
| IP itibarı | AbuseIPDB, 24 saat cache, kritik yükseltme | 2. ay |
| Güvenlik Olayları | Şiddet, kural, durum filtresi; "incelendi" işaretleme | 2. ay |
| Denetim ve KVKK | Audit log, saklama süresi ve otomatik temizlik, silme talebi | 2. ay |
| Demo ve simülatör | Demo seeder, `security:simulate` komutu | 2. ay |
| Esnek hedef | İmkânsız seyahat kuralı, Telegram bildirimi, panel girişinde 2FA | Zaman kalırsa |

## 3. Mimari

### 3.1 Teknoloji yığını

| Katman | Seçim | Not |
|---|---|---|
| Uygulama | PHP 8.3+, Laravel (kurulum günündeki güncel kararlı sürüm, `composer.lock` ile sabitlenir) | |
| Veritabanı | MySQL 8 | JSON kolon, kompozit indeks |
| Kuyruk ve cache | Redis | Olay işleme, kural sayaçları, AbuseIPDB cache |
| Kimlik | Laravel Fortify | Esnek hedefte 2FA da Fortify ile |
| Panel | Blade + Livewire, grafikler Chart.js | Her şey PHP'de kalır |
| Yerel ortam | Laravel Sail (Docker Compose): app, mysql, redis, queue worker, scheduler | |
| Kalite | PHPUnit, Laravel Pint, Larastan (PHPStan) | |
| CI | GitHub Actions | Her PR'da test + stil + statik analiz |
| Konum | MaxMind GeoLite2 (`.mmdb`, repoya girmez) | Ülke ve şehir düzeyi |

### 3.2 Olay akışı

```
Web sitesi (tracker.js)
   │  sendBeacon / fetch, batch halinde
   ▼
POST /api/v1/events
   │  middleware: ResolveProjectFromKey → EnsureAllowedOrigin → throttle → payload sınırı
   │  StoreEventBatchRequest (doğrulama, 422)
   │  EventIngestController → ProcessEventBatchJob kuyruğa (202 Accepted)
   ▼
Queue (Redis)
   │  ProcessEventBatchJob (ShouldBeEncrypted, ham IP yalnızca burada)
   │   1. Engellenen IP kontrolü
   │   2. UA ayrıştırma + GeoLite2 konum
   │   3. IP → HMAC-SHA256 hash, ham IP atılır
   │   4. persons upsert + events toplu insert
   │   5. RunDetectionRulesJob kuyruğa
   ▼
RuleEngine → DetectionRule sınıfları → security_events
   │  gerekiyorsa IpReputationProvider (AbuseIPDB, cache'li) → şiddet yükseltme
   ▼
Panel (Livewire): Analitik, Huni, Güvenlik Olayları, Audit log
```

Olaylar istek sırasında değil kuyrukta işlenir: API hızlı cevap verir, sitenin yükü artmaz, yoğun trafikte veri kaybolmaz.

### 3.3 Katmanlar ve klasör yapısı

Akış `Controller → FormRequest → Action/Service → Interface → Repository/Model` (Rehber §14). Controller yalnızca HTTP'yi yönetir, iş akışı Action sınıflarında, sorgular repository'dedir (SRP).

```
app/
├─ Actions/            # CreateProjectAction, RotateProjectKeyAction, RequestPersonDeletionAction ...
├─ Http/
│  ├─ Controllers/     # İnce controller'lar (Api/ ve Web/)
│  ├─ Middleware/      # ResolveProjectFromKey, EnsureAllowedOrigin
│  └─ Requests/        # StoreEventBatchRequest, StoreFunnelRequest ...
├─ Jobs/               # ProcessEventBatchJob, RunDetectionRulesJob, ProcessDeletionRequestJob
├─ Models/
├─ Policies/           # ProjectPolicy, SecurityEventPolicy (IDOR)
├─ Repositories/       # EventRepository (+ Contracts/EventRepositoryInterface)
├─ Security/
│  ├─ Rules/           # DetectionRule arayüzü, BruteForceRule, BotRule, CardTestingRule
│  ├─ RuleEngine.php
│  └─ Reputation/      # IpReputationProvider arayüzü, AbuseIpDbProvider
├─ Services/           # IpHasher, UserAgentParser, GeoLocator, FunnelCalculator, AuditLogger
└─ Support/            # ApiResponse (JSON zarfı)
public/tracker/        # tracker.js
tools/simulator/       # saldırı simülatörü senaryoları
docs/                  # API ve mimari dokümanları
```

### 3.4 Uygulanan prensipler

| Prensip | Nerede |
|---|---|
| SRP | Controller sadece HTTP; `ProcessEventBatchJob` işleme; `RuleEngine` sadece kuralları sırayla çalıştırır |
| OCP | Yeni tehdit kuralı = `DetectionRule` uygulayan yeni sınıf + config'e kayıt; motor değişmez |
| LSP / ISP | Kural arayüzü küçük tutulur; sayaç ihtiyacı olmayan kural ek metot uygulamak zorunda kalmaz |
| DIP | `IpReputationProvider`, `IpHasher`, `GeoLocator` arayüz arkasında; testte sahte, canlıda gerçek implementasyon container'dan bağlanır |
| Encapsulation | `SecurityEvent::recordOccurrence()`, `markAsReviewed()` gibi metotlar durumu kontrollü günceller |

## 4. Veri modeli

Tüm analitik ve güvenlik tabloları `project_id`, projeler `organization_id` taşır. Her sorgu proje üzerinden kapsamlanır (Rehber §10, tenant disiplini). Organizasyon ilk sürümde kişiseldir (kullanıcı başına bir tane) ama ekip özelliği gelirse veri modeli değişmesin diye baştan kurulur.

| Tablo | Önemli kolonlar | İndeks / kısıt |
|---|---|---|
| `users` | Fortify standart kolonları | `email` unique |
| `organizations` | `id`, `name`, `owner_id` | |
| `projects` | `organization_id`, `name`, `public_key`, `secret_key_hash`, `allowed_domains` (JSON), `retention_days` (vars. 90), `timezone` | `public_key` unique |
| `persons` | `project_id`, `distinct_id`, `first_seen_at`, `last_seen_at` | `(project_id, distinct_id)` unique |
| `events` | `project_id`, `person_id` (null), `session_id`, `name`, `path`, `referrer_host`, `properties` (JSON), `ip_hash`, `browser`, `os`, `device_type`, `country_code`, `city`, `occurred_at`, `received_at` | `(project_id, occurred_at)`, `(project_id, name, occurred_at)`, `(project_id, ip_hash, occurred_at)` |
| `funnels` | `project_id`, `name`, `steps` (JSON: sıralı olay adları), `window_hours` | `project_id` |
| `detection_rule_settings` | `project_id`, `rule_key`, `is_enabled`, `threshold`, `window_seconds` | `(project_id, rule_key)` unique |
| `security_events` | `project_id`, `rule_key`, `severity` (low/medium/high/critical), `status` (open/reviewed), `ip_hash`, `person_id`, `occurrence_count`, `first_seen_at`, `last_seen_at`, `reputation_score`, `metadata` (JSON), `reviewed_by`, `reviewed_at` | `(project_id, status, last_seen_at)`, `(project_id, rule_key, ip_hash, status)` |
| `blocked_ips` | `project_id`, `ip_hash`, `reason`, `expires_at` (null), `created_by` | `(project_id, ip_hash)` unique |
| `deletion_requests` | `project_id`, `distinct_id_hash`, `status` (pending/completed), `requested_by`, `completed_at`, `deleted_event_count` | `project_id` |
| `audit_logs` | `organization_id`, `project_id`, `user_id`, `action`, `subject_type`, `subject_id`, `changes` (JSON), `created_at` | `(organization_id, created_at)` |

Notlar:

- `events` en büyük tablodur. Panel sorguları tarih aralığıyla yapılır; kompozit indeksler `project_id` ile başlar (Rehber §10, indeksleme).
- `events.properties` JSON'dur; rapor ve kural ihtiyacı olan alanlar (`name`, `path`, `ip_hash`) ayrı kolondadır ki indekslenebilsin.
- Ham IP, tam URL query string'i ve form içerikleri hiçbir tabloya yazılmaz. `path` alanına query string olmadan yazılır.
- Panel sorgularında eager loading kullanılır (`with()`), N+1 olmaz (Rehber §10).
- Esnek hedef olan imkânsız seyahat için `events` tablosundaki şehir düzeyi konum yeterlidir; koordinat saklanmaz.

## 5. API uçları

### 5.1 Genel kurallar

- RESTful isimlendirme, sürüm öneki `/api/v1` (Rehber §9).
- Tüm JSON yanıtları aynı zarfla döner (Rehber §9):
  ```json
  { "success": true, "data": {}, "message": "", "errors": [] }
  ```
- Durum kodları: 200, 201, 202, 204, 401, 403, 404, 413, 422, 429, 500. 413 ve 429 rehberdeki tabloda yok ama HTTP standardıdır; yanıt yine aynı zarfla döner.

### 5.2 Herkese açık olay API'si

| Metot ve yol | Kimlik | Açıklama | Yanıtlar |
|---|---|---|---|
| `POST /api/v1/events` | Proje `public_key` | Olay batch'i alır, kuyruğa koyar | 202, 401, 403, 413, 422, 429 |

- `public_key` takip kodunda göründüğü için gizli değildir; yalnızca olay **gönderme** yetkisi verir. Kötüye kullanım; domain whitelist, rate limit ve payload sınırıyla engellenir.
- `navigator.sendBeacon` özel başlık gönderemediği için anahtar gövdede (`"key"`) taşınır; `fetch` ile gönderen geliştiriciler `X-Project-Key` başlığını da kullanabilir.
- Batch sınırı: en fazla 50 olay, toplam 64 KB (sabitler config'te, sihirli sayı yok; Rehber §8).

Örnek istek:

```json
{
  "key": "pk_live_xxx",
  "events": [
    { "name": "$pageview", "distinct_id": "anon_7f3a", "session_id": "s_91c2",
      "path": "/urunler/kulaklik", "occurred_at": "2026-12-07T14:05:11Z" },
    { "name": "login_failed", "distinct_id": "anon_7f3a", "session_id": "s_91c2",
      "properties": { "username_hash": "..." }, "occurred_at": "2026-12-07T14:05:20Z" }
  ]
}
```

Kurallar tarafından tanınan rezerve olay adları: `$pageview`, `login_failed`, `login_succeeded`, `signup`, `payment_failed`, `purchase`. Diğer adlar serbest özel olaydır.

### 5.3 Sunucu tarafı geliştirici API'si

| Metot ve yol | Kimlik | Açıklama | Yanıtlar |
|---|---|---|---|
| `DELETE /api/v1/persons/{distinctId}` | `Authorization: Bearer sk_...` (proje gizli anahtarı) | KVKK silme talebi oluşturur, silme kuyrukta yapılır | 202, 401, 404 |

Gizli anahtar yalnızca oluşturulduğunda bir kez gösterilir, veritabanında hash'i tutulur.

### 5.4 Panel (web, oturum + Policy)

Panel Livewire ile yazılır, rotalar yine kaynak odaklıdır. Tüm proje alt kaynakları scoped binding ile bağlanır ve Policy ile sahiplik kontrol edilir (Rehber §11, IDOR).

| Metot ve yol | İş |
|---|---|
| `GET /projects`, `POST /projects` | Projeleri listele, oluştur |
| `GET /projects/{project}`, `PATCH /projects/{project}`, `DELETE /projects/{project}` | Proje ayarları (domain listesi, saklama süresi) |
| `POST /projects/{project}/key-rotations` | Anahtar yenileme |
| `GET /projects/{project}/dashboard` | Analitik paneli |
| `GET /projects/{project}/funnels`, `POST ...`, `GET .../funnels/{funnel}` | Huni tanımla ve görüntüle |
| `GET /projects/{project}/security-events`, `GET .../{securityEvent}` | Güvenlik Olayları listesi ve detayı |
| `PATCH /projects/{project}/security-events/{securityEvent}` | Durumu "incelendi" yap (audit log'a yazılır) |
| `POST /projects/{project}/blocked-ips`, `DELETE .../blocked-ips/{blockedIp}` | IP engelle / kaldır |
| `GET /projects/{project}/rule-settings`, `PATCH .../rule-settings/{ruleKey}` | Kural eşiklerini ayarla |
| `GET /projects/{project}/deletion-requests`, `POST ...` | Silme talepleri |
| `GET /projects/{project}/audit-logs` | Audit log |

## 6. Tehdit kural motoru

### 6.1 Sözleşme

```php
interface DetectionRule
{
    public function key(): string;                          // 'brute_force'
    public function supports(Event $event): bool;           // hangi olay adlarına bakar
    public function evaluate(Event $event, RuleSettings $settings): ?Detection;
}
```

- `RuleEngine`, config'te kayıtlı kuralları sırayla çalıştırır. Yeni kural için motor değişmez (OCP).
- Kural sayaçları Redis'te kayan pencereyle tutulur (`project:rule:ip_hash` anahtarı, pencere kadar TTL). Her olayda `events` tablosuna COUNT sorgusu atılmaz.
- Eşikler `detection_rule_settings` tablosundan proje bazında okunur, yoksa config varsayılanı kullanılır.

### 6.2 İlk sürüm kuralları

| Kural | Baktığı olay | Varsayılan eşik | Anahtar |
|---|---|---|---|
| `BruteForceRule` | `login_failed` | 5 dakikada 10+ (aynı IP hash veya aynı hesap) | `ip_hash`, `username_hash` |
| `BotRule` | `$pageview` ve tüm olaylar | 1 dakikada 120+ istek, bilinen bot/headless UA imzası, hiç etkileşimsiz oturum | `ip_hash`, `session_id` |
| `CardTestingRule` | `payment_failed` | 10 dakikada 5+ reddedilen ödeme | `ip_hash`, `session_id` |
| `ImpossibleTravelRule` (esnek) | `login_succeeded` | iki giriş arası hız > 900 km/s | `distinct_id` |

Değerler başlangıç önerisidir; demo verisi ve simülatörle kalibre edilir.

### 6.3 Tekilleştirme ve şiddet

- Aynı proje, kural ve IP hash için açık bir `security_event` varsa yeni kayıt açılmaz; `occurrence_count` ve `last_seen_at` güncellenir (tanıtım dokümanındaki senaryo: 47 deneme, tek olay).
- Kural tetiklendiğinde `IpReputationProvider` sorgulanır. AbuseIPDB skoru eşiğin üstündeyse (vars. 75) şiddet bir kademe artar, `critical`e kadar.
- AbuseIPDB yanıtı 24 saat cache'lenir; günlük ücretsiz kota aşılırsa sorgu atlanır, olay yine oluşur (servis dışı kalması tespiti durdurmaz).
- Engellenen IP'den gelen olaylar işleme sırasında düşürülür ve sayılır; API yine 202 döner ki saldırgan engellendiğini öğrenmesin.

## 7. Güvenlik ve KVKK

### 7.1 Platformun kendi güvenliği (Rehber §11)

| Konu | Önlem |
|---|---|
| `.env` gizliliği | `.env` `.gitignore`'da; `APP_KEY`, `IP_HASH_KEY`, `ABUSEIPDB_API_KEY`, DB şifresi yalnızca `.env`'de; repoda `.env.example` |
| SQL Injection | Yalnızca Eloquent / query builder binding; ham sorgu gerekirse parametreli |
| XSS | Blade `{{ }}` escape; olaydan gelen `path`, `referrer`, `properties` panelde asla `{!! !!}` ile basılmaz |
| IDOR | Tüm proje alt kaynakları scoped binding + Policy; API'de proje, anahtardan çözülür, gövdeden gelen `project_id` kullanılmaz |
| Kötüye kullanım | Domain whitelist (403), proje anahtarı ve IP hash başına rate limit (429), payload sınırı (413/422) |
| CORS | Yalnızca `/api/v1/events` için açık; panel rotaları CORS dışı |
| Anahtarlar | Proje anahtarları yenilenebilir; gizli anahtar hash'li saklanır, bir kez gösterilir |
| Audit | Proje, anahtar, ayar, güvenlik olayı durumu, IP engelleme ve silme talepleri `audit_logs`'a yazılır |
| Kuyruk | Ham IP taşıyan job `ShouldBeEncrypted`; `failed_jobs` 24 saatte temizlenir |

### 7.2 Ziyaretçi verisi (KVKK)

| İlke | Uygulama |
|---|---|
| Veri minimizasyonu | Yalnızca gereken alanlar toplanır; query string, form içeriği, tam UA metni saklanmaz (UA ayrıştırılıp tarayıcı/OS/cihaz tutulur) |
| IP anonimleştirme | `HMAC-SHA256(IP_HASH_KEY, project_id + ip)`; ham IP hiçbir tabloya ve log'a yazılmaz. Proje bazlı tuz, projeler arası eşleştirmeyi engeller |
| Kullanıcı adı | Takip kodu `login_failed` için kullanıcı adını istemci tarafında hash'leyerek gönderir; düz metin kabul edilmez |
| Konum | Ülke ve şehir düzeyi; koordinat saklanmaz |
| Saklama süresi | Proje bazında `retention_days`; günlük scheduler komutu süresi dolan `events` ve kapanmış `security_events` kayıtlarını parça parça siler |
| Silme talebi | Panelden veya API'den; `ProcessDeletionRequestJob` kişinin tüm olaylarını siler, `persons` kaydını kaldırır, sonucu audit log'a yazar |
| Log'lar | Uygulama log'larına kişisel veri yazılmaz; exception context'inde istek gövdesi maskelenir |

## 8. Test stratejisi ve CI

### 8.1 Yaklaşım

- Testler her aşamanın içinde, ilgili commit'lerle birlikte yazılır; son hafta yalnızca eksikleri kapatır.
- **Unit:** `IpHasher`, `UserAgentParser`, `FunnelCalculator`, her `DetectionRule`, şiddet yükseltme.
- **Feature:** Olay API'si, middleware'ler, Policy/IDOR, silme talebi, saklama komutu, Güvenlik Olayları ekranı.
- **Araçlar:** `Queue::fake()`, `Http::fake()` (AbuseIPDB), `$this->travel()` (zaman pencereleri), `RefreshDatabase`, factory'ler.
- **Hedef kapsam:** %70 civarı; kural motoru ve olay API'sinde daha yüksek.

### 8.2 Kabul test senaryoları

| ID | Senaryo | Beklenen |
|---|---|---|
| TC-001 | Geçerli anahtarla olay batch'i gönderilir | 202, job kuyruğa alınır |
| TC-002 | Geçersiz proje anahtarı | 401, olay kaydedilmez |
| TC-003 | İzinsiz domainden istek | 403 |
| TC-004 | Rate limit üzerinde istek | 429 |
| TC-005 | 50'den fazla olay veya 64 KB üstü gövde | 422 / 413 |
| TC-006 | İşlenen olayda ham IP | Hiçbir tabloda ham IP yok, `ip_hash` dolu |
| TC-007 | 5 dakikada 10 başarısız giriş | Tek bir `brute_force` güvenlik olayı |
| TC-008 | Saldırı sürerken 37 deneme daha | Aynı olay güncellenir, `occurrence_count` = 47 |
| TC-009 | AbuseIPDB skoru %96 olan IP (Http::fake) | Şiddet `critical`, aynı IP için ikinci çağrı yapılmaz |
| TC-010 | Başka kullanıcının projesindeki güvenlik olayına erişim | 403 (IDOR) |
| TC-011 | Silme talebi | Kişinin tüm olayları silinir, audit log kaydı oluşur |
| TC-012 | Saklama süresi dolmuş olaylar | Günlük komut sonrası silinmiş |
| TC-013 | Engellenen IP'den olay | 202 döner ama olay kaydedilmez |

### 8.3 CI (GitHub Actions)

Her push ve PR'da:

1. `composer install`, MySQL ve Redis servisleri
2. `pint --test` (kod stili)
3. `phpstan analyse` (Larastan, başlangıç seviyesi 5, sonra yükseltilir)
4. `php artisan test` (kapsam raporu 8. haftada eklenir)

`main` branch'i korunur: CI yeşil olmadan ve review onayı olmadan merge edilmez.

## 9. Zaman planı

| Hafta | Tempo | İş | Ara hedef |
|---|---|---|---|
| 1 | ~21 saat | Aşama 0: Sail, CI, JSON zarfı, README | CI yeşil, `sail up` çalışıyor |
| 2 | ~21 saat | Fortify girişi; organizations, projects, persons, events tabloları; olay API'sinin başı | Veri modeli hazır |
| 3 | ~21 saat | Olay API'si, kuyruk, UA ve konum zenginleştirme, IP hash, testler | API 202 dönüyor |
| 4 | ~21 saat | JS takip kodu, günlük ziyaret, popüler sayfalar, özel olaylar, filtre | **MVP demosu** |
| 5 | ~35–42 saat | Huni; domain whitelist, rate limit, payload sınırı, CORS | Olay ucu kötüye kullanıma kapalı |
| 6 | ~35–42 saat | Audit log, saklama süresi, silme talebi; kural motoru ve `security_events` | KVKK maddeleri tamam |
| 7 | ~35–42 saat | BruteForce, Bot, CardTesting, IP engelleme, AbuseIPDB ve cache | Kurallar güvenlik olayı üretiyor |
| 8 | ~35–42 saat | Kritik yükseltme, Güvenlik Olayları sayfası, demo seeder, simülatör, README | **Çekirdek tamam** |
| Kalan saat | | Tampon; sırayla imkânsız seyahat (9 s), Telegram bildirimi (24 s), 2FA (6 s); sunum provası | Final sunumu |

Saat dağılımı (çekirdek 204 saat):

| Parça | Saat | Ay |
|---|---|---|
| Aşama 0: kurulum, CI, JSON zarfı | 18 | 1 |
| Aşama 1: MVP (olay API'si, IP hash, takip kodu, panel) | 64 | 1 |
| Huni | 8 | 2 |
| Aşama 2: olay ucu güvenliği, audit log, saklama, silme talebi | 42 | 2 |
| Aşama 3: kural motoru, üç kural, IP engelleme, AbuseIPDB, Güvenlik Olayları | 57 | 2 |
| Aşama 4: demo seeder, simülatör, README | 15 | 2 |
| **Toplam** | **204** | |

İlk ayın 90 saati kritik: 4. hafta sonunda MVP yoksa 2. ayın ilk günleri MVP'ye verilir ve kesme planı erkenden uygulanır.

## 10. Aşamalar ve commit adımları

Her aşama kendi branch'inde ilerler, her alt grup küçük bir PR olur. 1 commit = 1 iş (Rehber §4, atomic commit). Aşağıdaki mesajlar önerilen commit sırasıdır.

### Aşama 0: Kurulum ve iskelet (Hafta 1) · `feature/kurulum`

```
chore: Laravel projesi Sail ile kuruldu (MySQL, Redis)
chore: .gitignore ve .env.example düzenlendi
ci: GitHub Actions test iş akışı eklendi
ci: Pint ve Larastan kontrolleri eklendi
feat: standart JSON zarfı için ApiResponse yardımcısı eklendi
docs: README'ye yerel kurulum adımları eklendi
```

Bitti sayılır: `sail up` ile proje açılıyor, boş test paketi, Pint ve PHPStan CI'da yeşil.

### Aşama 1: MVP, olay toplama ve panel (Hafta 2–4)

**Veri modeli ve kimlik** · `feature/veri-modeli`

```
feat(auth): Fortify ile giriş ve kayıt eklendi
feat(db): organizations tablosu eklendi, kullanıcıya kişisel organizasyon atanıyor
feat(projects): projects tablosu, proje oluşturma ve anahtar üretme eklendi
feat(projects): proje anahtarı yenileme eklendi
feat(db): persons tablosu eklendi
feat(db): events tablosu ve indeksleri eklendi
```

**Olay API'si** · `feature/olay-api`

```
feat(api): POST /api/v1/events için StoreEventBatchRequest eklendi
feat(api): proje anahtarı çözümleyen middleware eklendi (401)
feat(api): olay batch'i kuyruğa alınıp 202 dönülüyor
feat(events): ProcessEventBatchJob ile olaylar kaydediliyor
feat(events): user-agent ayrıştırması eklendi
feat(events): GeoLite2 ile ülke ve şehir zenginleştirmesi eklendi
feat(privacy): IP adresi HMAC-SHA256 ile hash'leniyor, ham IP saklanmıyor
test: olay API'si Feature testleri eklendi (TC-001, TC-002, TC-006)
```

**Takip kodu** · `feature/takip-kodu`

```
feat(tracker): otomatik pageview ve track() ile özel olay eklendi
feat(tracker): olaylar sendBeacon ile batch halinde gönderiliyor
feat(tracker): session_id ve anonim distinct_id üretiliyor
docs(tracker): takip kodu kurulum ve kullanım dokümanı eklendi
```

**Panel** · `feature/analitik-paneli`

```
feat(dashboard): proje seçimi ve panel iskeleti eklendi
feat(dashboard): günlük ziyaret grafiği eklendi
feat(dashboard): popüler sayfalar ve özel olaylar listesi eklendi
feat(dashboard): tarih aralığı ve olay adı filtresi eklendi
test: panel sorguları ve ProjectPolicy testleri eklendi
```

Bitti sayılır: Demo sitesindeki gezinti panelde 1 dakika içinde görünüyor, panelde N+1 yok, testler yeşil.

### Aşama 2: Huni, olay ucu güvenliği ve KVKK (Hafta 5–6)

**Huni** · `feature/donusum-hunisi`

```
feat(db): funnels tablosu ve huni tanımlama ekranı eklendi
feat(dashboard): FunnelCalculator ile adım adım dönüşüm hesaplanıyor
test: FunnelCalculator Unit testleri eklendi
```

**Olay ucu güvenliği** · `feature/olay-ucu-guvenligi`

```
feat(projects): izinli domain listesi eklendi
feat(api): Origin/Referer domain whitelist middleware'i eklendi (403)
feat(api): proje anahtarı ve IP hash başına rate limit eklendi (429)
feat(api): payload boyutu ve batch adedi sınırı eklendi (413/422)
feat(api): CORS yalnızca olay uç noktası için açıldı
test: whitelist, rate limit ve payload testleri eklendi (TC-003..TC-005)
```

**Audit ve KVKK** · `feature/audit-ve-kvkk`

```
feat(audit): audit_logs tablosu ve AuditLogger servisi eklendi
feat(audit): proje, anahtar ve ayar değişiklikleri loglanıyor
feat(privacy): proje bazlı saklama süresi ve günlük temizlik komutu eklendi
feat(privacy): deletion_requests tablosu ve panelden silme talebi eklendi
feat(privacy): DELETE /api/v1/persons/{distinctId} uç noktası eklendi
test: saklama süresi ve silme talebi testleri eklendi (TC-011, TC-012)
```

Bitti sayılır: İzinsiz domain 403, sınırı aşan istemci 429 alıyor; silme talebi kişinin tüm olaylarını kaldırıyor ve audit log'a düşüyor.

### Aşama 3: Tehdit tespiti ve IP itibarı (Hafta 6–8)

**Kural motoru** · `feature/kural-motoru`

```
feat(security): DetectionRule arayüzü ve RuleEngine eklendi
feat(db): security_events ve detection_rule_settings tabloları eklendi
feat(security): kurallar olay işleme sonrası kuyrukta çalışıyor
feat(security): açık güvenlik olayı tekilleştirmesi eklendi
```

**Kurallar** · `feature/tehdit-kurallari`

```
feat(security): BruteForceRule eklendi
feat(security): BotRule eklendi
feat(security): CardTestingRule eklendi
feat(security): blocked_ips tablosu ve olay işlemede engelleme eklendi
test: kural Unit testleri ve tekilleştirme testi eklendi (TC-007, TC-008, TC-013)
```

**IP itibarı** · `feature/ip-itibari`

```
feat(reputation): IpReputationProvider arayüzü eklendi
feat(reputation): AbuseIpDbProvider eklendi, anahtar .env'den okunuyor
feat(reputation): sorgu sonuçları 24 saat cache'leniyor
feat(security): riskli IP'de şiddet kritik seviyeye yükseltiliyor
test: AbuseIPDB Http::fake ile test edildi (TC-009)
```

**Güvenlik Olayları ekranı** · `feature/guvenlik-olaylari`

```
feat(dashboard): Güvenlik Olayları listesi eklendi (şiddet, kural, durum filtresi)
feat(dashboard): güvenlik olayı detayı ve zaman çizelgesi eklendi
feat(dashboard): olay "incelendi" olarak işaretlenip audit log'a yazılıyor
feat(dashboard): kural eşikleri ayar ekranı eklendi
test: Güvenlik Olayları IDOR testi eklendi (TC-010)
```

Bitti sayılır: Simülasyon her kural için bir güvenlik olayı üretiyor, riskli IP'den gelen olay "kritik", AbuseIPDB aynı IP için 24 saatte bir kez çağrılıyor.

### Aşama 4: Demo, dokümantasyon ve teslim (Hafta 8) · `feature/demo-ve-teslim`

```
chore: Sail yapılandırmasına queue worker ve scheduler eklendi
feat(demo): demo seeder eklendi (örnek proje, 30 günlük olay)
feat(demo): saldırı simülatörü komutu eklendi (security:simulate brute-force|bot|card-testing)
ci: test kapsam raporu eklendi
test: kapsamı %70'e çıkaran eksik testler eklendi
docs: README tamamlandı (mimari, kurulum, KVKK notları, ekran görüntüleri, sonraki adımlar)
```

Bitti sayılır: Temiz makinede `sail up` + `db:seed` + `security:simulate` ile 5 dakikada demo yapılabiliyor, CI yeşil.

### Esnek hedefler (zaman kalırsa, bu sırayla)

```
feat(security): ImpossibleTravelRule eklendi
feat(telegram): tek kullanımlık kodla hesap bağlama eklendi
feat(telegram): webhook secret_token başlığıyla korunuyor
feat(telegram): kritik güvenlik olayında Notification kanalıyla bildirim gönderiliyor
feat(auth): Fortify ile panel girişinde 2FA eklendi
```

## 11. Çalışma kuralları ve Definition of Done

- `main` korunur, doğrudan push yok; her iş `feature/...` branch'inde (Rehber §4).
- PR'lar küçük tutulur (hedef 400 satırın altı), açıklamada ne/neden/nasıl test edildi yazılır (Rehber §5).
- Commit mesajları Conventional Commits; 1 commit = 1 iş.
- 20 dakika kuralı: takılınca hata mesajı, denenen yollar ve ekran görüntüsüyle mentöre sorulur (Rehber §1).
- Her gün staj defteri girdisi ilgili commit/PR bağlantısıyla yazılır.

Bir PR'ın "bitti" sayılması için:

- [ ] CI yeşil (test, Pint, PHPStan)
- [ ] Yeni davranış için test var
- [ ] API yanıtları doğru durum kodu ve JSON zarfıyla dönüyor
- [ ] Sorgular proje ile kapsamlı, N+1 yok, gerekli indeks var
- [ ] Sahiplik (IDOR) kontrolü var, çıktılar escape edilmiş
- [ ] Repoda `.env`, anahtar veya kişisel veri yok
- [ ] Gerekirse README / docs güncellendi

## 12. Riskler ve kesme planı

| Risk | Etki | Önlem |
|---|---|---|
| İlk ayda 90 saatin tutmaması | MVP gecikir | 4. hafta sonu kontrol noktası; gerekirse kesme sırası erken uygulanır |
| Huni sorgularının karmaşıklığı | Hafta 5 kayar | Önce tek oturum içi sıralı adımlar; zaman penceresi ikinci adımda |
| Kural eşiklerinin yanlış pozitif üretmesi | Demo güvenilirliği | Eşikler proje bazında ayarlanabilir; simülatörle kalibrasyon |
| AbuseIPDB kotası / erişilemezlik | Yükseltme çalışmaz | 24 saat cache, hata durumunda sessizce atla, testte `Http::fake` |
| Kuyruk/Docker ortam sorunları | Zaman kaybı | Aşama 0'da worker ve scheduler'ın Sail'de çalıştığı doğrulanır |

**Kesme sırası** (zaman daralırsa önce bunlar çıkar): esnek hedefler → CardTestingRule → huni.

**Hiçbir durumda kesilmeyecekler:** IP hash'leme, domain whitelist ve rate limit, testler ve CI, en az iki tehdit kuralı, demo seeder ve simülatör, README. Projenin güvenlik ve KVKK iddiasını bunlar taşır.

## 13. Kapsam dışı

Staj süresindeki ilk sürüme girmeyecek, README'de "sonraki adımlar" olarak listelenecek:

- **Analitik:** Retention (geri dönüş) tablosu, haftalık rapor e-postası, CSV dışa aktarma, kurulum sihirbazı
- **Hesap ve ekip:** Google/GitHub ile giriş, aktif oturumları görme ve kapatma, yeni cihaz uyarısı, organizasyon daveti ve rol yönetimi, sunucu tarafı API anahtarı yönetim ekranı
- **Telegram:** Bildirim üzerinde aksiyon butonları ("IP'yi engelle"), bot komutları (`/ozet`, `/olaylar`), ekip grubuna bildirim
- **Altyapı:** Canlı ortam deploy'u, yatay ölçekleme, ClickHouse gibi analitik veritabanına geçiş, otomatik API dokümantasyonu (Scribe)

## 14. Mentörlere açık sorular

1. Panel için Blade + Livewire uygun mu, yoksa Inertia/Vue tercih eder misiniz?
2. Proje anahtarının `sendBeacon` yüzünden istek gövdesinde taşınması kabul edilebilir mi?
3. Commit mesajlarını Türkçe mi İngilizce mi yazalım? (Plan Türkçe varsayıyor.)
4. Demo için canlı bir sunucu beklentisi var mı, yoksa yerel Docker demo yeterli mi?
5. İlk ay 3 saat/gün temposuyla 4. hafta sonunda MVP hedefi gerçekçi görünüyor mu?
