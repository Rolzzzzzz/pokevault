<?php

namespace App\Models;

use App\Support\Grading;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sale extends Model
{
    protected $fillable = ['card_id', 'grade_key', 'price', 'source', 'sold_at', 'buyer_id', 'seller_id'];

    protected function casts(): array
    {
        return ['price' => 'float', 'sold_at' => 'datetime'];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function getGraderAttribute(): ?string
    {
        return Grading::split($this->grade_key)[0];
    }

    public function getGradeAttribute(): ?float
    {
        return Grading::split($this->grade_key)[1];
    }
}
