<?php

namespace App\Models;

use App\Models\Traits\BelongsToFactory;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Report extends Model
{
    use BelongsToFactory, SoftDeletes;

    protected $fillable = [
        'report_no',
        'factory_id',
        'kp',
        'buyer',
        'style',
        'item',
        'color',
        'pno',
        'grouping',
        'pro',
        'spreading_date',
        'cutwork_date',
        'panel_date',
        'created_by',
        'spreading_inspector_nik',
        'spreading_inspector_name',
        'current_stage',
        'revision',
        'locked_by',
        'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'spreading_date' => 'date',
            'cutwork_date' => 'date',
            'panel_date' => 'date',
            'locked_at' => 'datetime',
            'current_stage' => 'integer',
            'revision' => 'integer',
        ];
    }

    public function stages(): HasMany
    {
        return $this->hasMany(ReportStage::class);
    }

    public function cuts(): HasMany
    {
        return $this->hasMany(Cut::class);
    }

    public function artworkPanels(): HasMany
    {
        return $this->hasMany(ReportArtworkPanel::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ReportActivity::class)->orderBy('id', 'desc');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lockedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function getStage(int $stageNumber): ?ReportStage
    {
        return $this->stages->firstWhere('stage', $stageNumber);
    }

    public function getActiveRoute(): string
    {
        if ($this->current_stage === 2) {
            return route('report.cutwork', $this);
        }
        if ($this->current_stage === 3) {
            return route('report.panel', $this);
        }

        return route('report.edit', $this);
    }

    public function isLocked(): bool
    {
        if (! $this->locked_by || ! $this->locked_at) {
            return false;
        }

        // Lock expires after 15 minutes of inactivity (BR-09)
        return Carbon::parse($this->locked_at)->diffInMinutes(now()) < 15;
    }

    public function isLockedByOther(?User $user): bool
    {
        if (! $user || ! $this->isLocked()) {
            return false;
        }

        return (int) $this->locked_by !== (int) $user->id;
    }

    public function lock(User $user): void
    {
        $this->updateQuietly([
            'locked_by' => $user->id,
            'locked_at' => now(),
        ]);
    }

    public function unlock(): void
    {
        $this->updateQuietly([
            'locked_by' => null,
            'locked_at' => null,
        ]);
    }

    public function getSupervisorDisplay(): string
    {
        // BR-02: SPV yang meng-approve tahap terakhir yang disetujui; jika belum ada, tampilkan spv factory itu
        $approvedStage = $this->stages()
            ->where('status', 'approved')
            ->orderBy('stage', 'desc')
            ->first();

        if ($approvedStage && $approvedStage->approved_by) {
            $user = User::find($approvedStage->approved_by);
            if ($user) {
                return $user->name;
            }
        }

        $factorySpv = User::where('factory_id', $this->factory_id)
            ->where('role', 'spv')
            ->first();

        return $factorySpv?->name ?? '-';
    }
}
