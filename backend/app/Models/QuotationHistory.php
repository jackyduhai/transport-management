<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuotationHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'quotation_id',
        'version',
        'operation_type',
        'operation_data',
        'diff_data',
        'operated_by',
        'operated_at',
        'remark',
    ];

    protected $casts = [
        'operation_data' => 'array',
        'diff_data' => 'array',
        'operated_at' => 'datetime',
    ];

    public function quotation()
    {
        return $this->belongsTo(Quotation::class);
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operated_by');
    }
}
