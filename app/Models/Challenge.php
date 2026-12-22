<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Challenge extends Model
{
    public const DIFFICULTIES = [
        'mudah'  => ['label' => 'Mudah', 'icon' => '🟢'],
        'sedang' => ['label' => 'Sedang', 'icon' => '🟡'],
        'sulit'  => ['label' => 'Sulit', 'icon' => '🔴'],
    ];

    /** Batas hadiah supaya bisnis tetap aman. */
    public const MAX_REWARD_PERCENT = 25;
    public const MAX_REWARD_RUPIAH  = 100000;

    /** Masa berlaku voucher hadiah (hari). */
    public const VOUCHER_DAYS = 30;

    protected $fillable = [
        'title',
        'description',
        'difficulty',
        'reward_percent',
        'reward_max',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function submissions(): HasMany
    {
        return $this->hasMany(ChallengeSubmission::class);
    }

    public function difficultyInfo(): array
    {
        return self::DIFFICULTIES[$this->difficulty] ?? self::DIFFICULTIES['mudah'];
    }

    public function rewardLabel(): string
    {
        return 'Voucher ' . $this->reward_percent . '% (maks. Rp' . number_format($this->reward_max, 0, ',', '.') . ')';
    }
}