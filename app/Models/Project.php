<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\GeneratedProjectKeys;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'allowed_domains', 'retention_days', 'timezone'])]
#[Hidden(['secret_key_hash'])]
final class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allowed_domains' => 'array',
            'retention_days' => 'integer',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return HasMany<Person, $this> */
    public function persons(): HasMany
    {
        return $this->hasMany(Person::class);
    }

    /** @return HasMany<Event, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function assignKeys(GeneratedProjectKeys $keys): void
    {
        $this->public_key = $keys->publicKey;
        $this->secret_key_hash = $keys->secretKeyHash;
    }
}
