<?php

namespace App\Models;

use App\Enums\CandidateModule;
use App\Support\AvatarGenerator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Candidate extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'election_schedule_id',
        'module_type',
        'faculty_id',
        'name',
        'nim',
        'photo_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'module_type' => CandidateModule::class,
        ];
    }

    /**
     * @return BelongsTo<ElectionSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(ElectionSchedule::class, 'election_schedule_id');
    }

    /**
     * @return BelongsTo<Faculty, $this>
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * @return HasMany<Vote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function photoUrl(): string
    {
        if ($this->photo_path) {
            if (str_starts_with($this->photo_path, 'http://') || str_starts_with($this->photo_path, 'https://')) {
                return $this->photo_path;
            }

            return asset('storage/'.$this->photo_path);
        }

        return $this->fallbackAvatarUrl();
    }

    public function fallbackAvatarUrl(): string
    {
        return AvatarGenerator::dataUri($this->name, $this->id);
    }
}
