<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportStage extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_id',
        'stage',
        'status',
        'work_date',
        'operator_nik',
        'operator_name',
        'inspector_user_id',
        'inspector_nik',
        'inspector_name',
        'revision',
        'submitted_revision',
        'approved_revision',
        'submitted_by',
        'submitted_at',
        'approved_by',
        'approved_at',
        'return_note',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'stage' => 'integer',
            'revision' => 'integer',
            'submitted_revision' => 'integer',
            'approved_revision' => 'integer',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function inspectorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_user_id');
    }

    public function submitterUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approverUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isReturned(): bool
    {
        return $this->status === 'returned';
    }

    public function isChangedAfterSubmit(): bool
    {
        return $this->isSubmitted() && $this->submitted_revision !== null && $this->revision > $this->submitted_revision;
    }
}
