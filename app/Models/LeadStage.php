<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\SoftDeletes;

class LeadStage extends Model
{
    use SoftDeletes;

    protected $primaryKey = 'lead_stage_id';

    protected $fillable = [
        'name',
        'color_hex',
        'sequence_order',
        'probability_percent',
        'is_terminal_state',
        'is_won_state',
    ];

    protected $casts = [
        'is_terminal_state' => 'boolean',
        'is_won_state' => 'boolean',
        'sequence_order' => 'integer',
        'probability_percent' => 'integer',
    ];

    public function leads()
    {
        return $this->hasMany(Lead::class, 'lead_stage_id');
    }
}
