<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SavedReport extends Model
{
    public const SCHEDULES = ['daily' => 'Every day at 9 PM', 'weekly' => 'Every Saturday at 10 AM', 'monthly' => 'On the 1st of every month', 'month_end' => 'At month end', 'none' => 'No schedule, just save'];

    public const RECIPIENTS = ['owners' => 'Owners', 'accountant' => 'Accountant', 'both' => 'Owners + Accountant', 'me' => 'Only me'];

    public const CHANNELS = ['archive' => 'Keep in PDF archive', 'email' => 'Email', 'whatsapp' => 'WhatsApp (PDF)', 'sms' => 'Short SMS summary'];

    protected $fillable = ['name', 'report_key', 'filters', 'schedule', 'recipients', 'channels', 'last_run_at', 'created_by'];

    protected function casts(): array
    {
        return ['filters' => 'array', 'channels' => 'array', 'last_run_at' => 'datetime'];
    }

    public function archives(): HasMany
    {
        return $this->hasMany(ReportArchive::class);
    }
}
