<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Olay API'si sınırları
    |--------------------------------------------------------------------------
    |
    | POST /api/v1/events ucunun kabul ettiği en büyük batch.
    | Takip kodu olayları toplu gönderir; sınırlar kötüye kullanımı engeller.
    |
    */

    'ingest' => [
        'max_events_per_batch' => (int) env('SENTINELLENS_MAX_EVENTS_PER_BATCH', 50),
        'max_payload_kb' => (int) env('SENTINELLENS_MAX_PAYLOAD_KB', 64),
    ],

    /*
    |--------------------------------------------------------------------------
    | Gizlilik
    |--------------------------------------------------------------------------
    |
    | IP adresleri HMAC-SHA256 ile bu anahtarla hash'lenir, ham IP saklanmaz.
    | Anahtar sadece .env'de durur; değişirse eski hash'ler eşleşmez.
    |
    */

    'privacy' => [
        'ip_hash_key' => env('IP_HASH_KEY'),
    ],

];
