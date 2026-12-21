<?php

namespace App\Modules\AIResourceManager\Services;

use App\Modules\AIResourceManager\Models\AIUsageLog;
use Illuminate\Support\Facades\DB;

class BudgetAllocator
{
    public const MODE_NORMAL = 'normal';
    public const MODE_WARNING = 'warning';
    public const MODE_RESTRICTED = 'restricted';
    public const MODE_CRITICAL = 'critical';

    /**
     * Hitung total token terpakai hari ini (prioritaskan actual_tokens, fallback ke estimated_tokens).
     */
    public function usedTokensToday(): int
    {
        return (int) AIUsageLog::query()
            ->whereDate('created_at', now()->toDateString())
            ->where('status', 'success')
            ->sum(DB::raw('COALESCE(actual_tokens, estimated_tokens)'));
    }

    /**
     * Ambil batas token harian dari config (default 100.000 token/hari).
     */
    public function dailyBudget(): int
    {
        return (int) config('ai.daily_token_budget', env('AI_DAILY_TOKEN_BUDGET', 100000));
    }

    /**
     * Tentukan mode anggaran adaptif saat ini berdasarkan persentase pemakaian.
     */
    public function currentMode(): string
    {
        $budget = $this->dailyBudget();

        if ($budget <= 0) {
            return self::MODE_NORMAL;
        }

        $ratio = $this->usedTokensToday() / $budget;

        return match (true) {
            $ratio >= 0.95 => self::MODE_CRITICAL,
            $ratio >= 0.80 => self::MODE_RESTRICTED,
            $ratio >= 0.60 => self::MODE_WARNING,
            default => self::MODE_NORMAL,
        };
    }

    /**
     * Evaluasi apakah model berbayar boleh dipakai untuk kombinasi priority & mode saat ini.
     */
    public function allowPaidModels(string $priority = 'normal', ?string $mode = null): bool
    {
        $mode ??= $this->currentMode();

        return match ($mode) {
            self::MODE_NORMAL => true,
            self::MODE_WARNING => in_array($priority, ['normal', 'high'], true),
            self::MODE_RESTRICTED => $priority === 'high',
            self::MODE_CRITICAL => false,
        };
    }

    /**
     * Ringkasan status anggaran untuk monitoring / API.
     */
    public function status(): array
    {
        $used = $this->usedTokensToday();
        $budget = $this->dailyBudget();
        $ratio = $budget > 0 ? round(($used / $budget) * 100, 2) : 0.0;

        return [
            'mode' => $this->currentMode(),
            'used_today' => $used,
            'daily_budget' => $budget,
            'usage_percent' => $ratio,
        ];
    }
}