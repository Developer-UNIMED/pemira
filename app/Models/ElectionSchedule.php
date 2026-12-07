<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class ElectionSchedule extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'start_at',
        'end_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Candidate, $this>
     */
    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    /**
     * @return HasMany<Vote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function isOpen(?Carbon $now = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now ??= now();

        return $now->greaterThanOrEqualTo($this->start_at)
            && $now->lessThanOrEqualTo($this->end_at);
    }

    public function status(?Carbon $now = null): string
    {
        if (! $this->is_active) {
            return 'inactive';
        }

        $now ??= now();

        if ($now->lt($this->start_at)) {
            return 'upcoming';
        }

        if ($now->gt($this->end_at)) {
            return 'closed';
        }

        return 'open';
    }
}
