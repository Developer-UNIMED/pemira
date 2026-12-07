<?php

namespace App\Models;

use App\Enums\CandidateModule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vote extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'election_schedule_id',
        'user_id',
        'candidate_id',
        'module_type',
        'voted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'module_type' => CandidateModule::class,
            'voted_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Candidate, $this>
     */
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}
