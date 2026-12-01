<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $opens_at
 * @property Carbon $closes_at
 * @property list<array{label: string, type: string, choices: list<string>}> $questions
 */
class Poll extends ChurchContent
{
    protected $fillable = ['church_id', 'title', 'description', 'status', 'opens_at', 'closes_at', 'results_published', 'questions'];

    protected $attributes = ['status' => 'DRAFT', 'results_published' => false];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['opens_at' => 'datetime', 'closes_at' => 'datetime', 'results_published' => 'boolean', 'questions' => 'array'];
    }

    /** @return HasMany<PollVote, $this> */
    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    public function questionVersion(): string
    {
        return hash('sha256', json_encode($this->questions, JSON_THROW_ON_ERROR));
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOpenAt(Builder $query, CarbonInterface $time): Builder
    {
        return $query->where('status', 'PUBLISHED')->where('opens_at', '<=', $time)->where('closes_at', '>', $time);
    }

    public function isOpen(): bool
    {
        $now = now();

        return $this->status === 'PUBLISHED' && $this->opens_at <= $now && $this->closes_at > $now;
    }

    public function hasPublicResults(): bool
    {
        return $this->results_published && $this->closes_at <= now();
    }

    /** @return array{total: int, questions: list<array{label: string, choices: list<array{label: string, votes: int, percentage: float}>}>} */
    public function results(): array
    {
        $totals = [];
        $count = 0;
        foreach ($this->votes()->lazyById() as $vote) {
            $count++;
            foreach ($vote->answers as $question => $choices) {
                foreach ($choices as $choice) {
                    $totals[$question][$choice] = ($totals[$question][$choice] ?? 0) + 1;
                }
            }
        }

        $questions = [];
        foreach ($this->questions as $question => $field) {
            $choices = [];
            foreach ($field['choices'] as $index => $label) {
                $votes = $totals[$question][$index] ?? 0;
                $choices[] = ['label' => $label, 'votes' => $votes, 'percentage' => $count > 0 ? round($votes * 100 / $count, 1) : 0.0];
            }
            $questions[] = ['label' => $field['label'], 'choices' => $choices];
        }

        return ['total' => $count, 'questions' => $questions];
    }
}
