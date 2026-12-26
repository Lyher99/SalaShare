<?php

namespace App\Jobs;

use App\Models\Material;
use App\Models\Setting;
use App\Models\TelegramTarget;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class SendTelegramAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [15, 60];

    public function __construct(public int $targetId, public ?int $materialId = null) {}

    public function handle(): void
    {
        $target = TelegramTarget::find($this->targetId);
        $token = Setting::find('telegram_token')?->value;
        if (! $target || ! $token || Setting::find('telegram_enabled')?->value !== '1') {
            $this->setTestStatus('telegram_test_failed');

            return;
        }

        $text = 'SalaShare test notification.';
        if ($this->materialId !== null) {
            $material = Material::query()->visible()->with('subject')->find($this->materialId);
            if (! $material) {
                return;
            }
            $text = "SalaShare · {$material->subject->code}\n{$material->title}\n".route('subjects.show', $material->subject);
        }

        try {
            $result = Http::withoutRedirecting()->connectTimeout(4)->timeout(10)
                ->post('https://api.telegram.org/bot'.$token.'/sendMessage', [
                    'chat_id' => $target->chat_id, 'text' => $text,
                ]);
            if (! $result->successful() || $result->json('ok') !== true) {
                throw new RuntimeException('Telegram declined the alert.');
            }
        } catch (Throwable) {
            // Discard the original exception because transport errors can include the token URL.
            throw new RuntimeException('SalaShare could not deliver the Telegram alert.');
        }

        $this->setTestStatus('telegram_test_sent');
    }

    public function failed(?Throwable $error): void
    {
        $this->setTestStatus('telegram_test_failed');
    }

    private function setTestStatus(string $status): void
    {
        if ($this->materialId === null) {
            Cache::put('telegram:test:'.$this->targetId, $status, now()->addDay());
        }
    }
}
