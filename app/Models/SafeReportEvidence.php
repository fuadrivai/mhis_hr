<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SafeReportEvidence extends Model
{
    use HasFactory;

    protected $table = 'safe_report_evidences';

    protected $guarded = ['id'];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function report()
    {
        return $this->belongsTo(SafeReport::class, 'safe_report_id');
    }
}
