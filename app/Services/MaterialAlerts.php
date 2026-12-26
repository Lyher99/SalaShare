<?php

namespace App\Services;

use App\Jobs\SendTelegramAlert;
use App\Models\Material;
use App\Models\Setting;
use App\Models\TelegramTarget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Throwable;

class MaterialAlerts
{
    public function published(Material $material): void
    {
        try {
            if (Setting::find('telegram_enabled')?->value !== '1') {
                return;
            }

            $majorIds = $material->subject->majors()->pluck('majors.id');
            TelegramTarget::query()->where(function (Builder $query) use ($material, $majorIds): void {
                $query->where(fn (Builder $subject) => $subject->where('scope_type', 'subject')->where('scope_id', $material->subject_id))
                    ->orWhere(fn (Builder $major) => $major->where('scope_type', 'major')->whereIn('scope_id', $majorIds));
            })->get()->unique('chat_id')->each(function (TelegramTarget $target) use ($material): void {
                SendTelegramAlert::dispatch($target->id, $material->id);
            });
        } catch (Throwable) {
            Log::warning('A SalaShare material alert could not be queued.', ['material_id' => $material->id]);
        }
    }
}
