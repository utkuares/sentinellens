<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Response;

final class StoreEventBatchRequest extends FormRequest
{
    private const NAME_MAX_LENGTH = 100;

    private const DISTINCT_ID_MAX_LENGTH = 255;

    private const SESSION_ID_MAX_LENGTH = 64;

    private const URL_MAX_LENGTH = 2048;

    private const PROPERTIES_MAX_COUNT = 50;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $maxEvents = Config::integer('sentinellens.ingest.max_events_per_batch');

        return [
            'events' => ['required', 'array', 'list', 'min:1', 'max:'.$maxEvents],
            'events.*.name' => ['required', 'string', 'max:'.self::NAME_MAX_LENGTH],
            'events.*.distinct_id' => ['required', 'string', 'max:'.self::DISTINCT_ID_MAX_LENGTH],
            'events.*.session_id' => ['required', 'string', 'max:'.self::SESSION_ID_MAX_LENGTH],
            'events.*.path' => ['nullable', 'string', 'max:'.self::URL_MAX_LENGTH],
            'events.*.referrer' => ['nullable', 'string', 'max:'.self::URL_MAX_LENGTH],
            'events.*.properties' => ['nullable', 'array', 'max:'.self::PROPERTIES_MAX_COUNT],
            'events.*.occurred_at' => ['required', 'date'],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(ApiResponse::error(
            'Gönderilen olaylar geçersiz.',
            $validator->errors()->toArray(),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        ));
    }
}
