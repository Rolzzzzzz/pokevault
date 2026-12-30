<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Demo copy of a grading registry (PSA / BGS / CGC) used by the cert lookup.
 */
class Certification extends Model
{
    protected $fillable = ['grader', 'cert_number', 'card_id', 'grade', 'grade_label', 'graded_at', 'population', 'population_higher'];

    protected function casts(): array
    {
        return ['grade' => 'float', 'graded_at' => 'date'];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
