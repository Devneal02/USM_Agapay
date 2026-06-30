<?php

namespace App\Domain\Evaluation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationResponse extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'ticket_evaluation_id',
        'question_id',
        'answer_value',
    ];

    public function ticketEvaluation(): BelongsTo
    {
        return $this->belongsTo(TicketEvaluation::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(EvaluationQuestion::class, 'question_id');
    }
}
