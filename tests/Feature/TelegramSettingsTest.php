<?php

namespace Tests\Feature;

use App\Jobs\SendTelegramAlert;
use App\Models\Material;
use App\Models\Setting;
use App\Models\Subject;
use App\Models\TelegramTarget;
use App\Models\User;
use App\Services\MaterialAlerts;
use Database\Seeders\CatalogDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TelegramSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_token_is_encrypted_and_a_test_alert_uses_the_configured_chat(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $this->seed(CatalogDemoSeeder::class);
        $subject = Subject::whereCode('CS101')->sole();
        $admin = User::factory()->create(['role' => 'admin']);
        $token = '123:fictional_test_token';

        $this->actingAs($admin)->post(route('admin.telegram.save'), [
            'enabled' => 1, 'bot_token' => $token,
        ])->assertRedirect();
        $this->assertNotSame($token, DB::table('settings')->where('key', 'telegram_token')->value('value'));
        $this->assertSame($token, Setting::find('telegram_token')->value);
        $this->get(route('admin.telegram.index'))->assertOk()->assertDontSee($token);

        $this->post(route('admin.telegram.targets.store'), ['scope' => 'subject:'.$subject->id, 'chat_id' => '-123456'])->assertRedirect();
        $target = TelegramTarget::sole();
        $this->post(route('admin.telegram.test', $target))->assertRedirect();
        Http::assertSent(fn ($request) => $request['chat_id'] === '-123456' && $request['text'] === 'SalaShare test notification.');
        $this->assertSame('telegram_test_sent', Cache::get('telegram:test:'.$target->id));
    }

    public function test_alerts_default_to_off_and_shared_chat_targets_are_deduplicated(): void
    {
        Queue::fake();
        $this->seed(CatalogDemoSeeder::class);
        $subject = Subject::whereCode('CS101')->sole();
        $teacher = User::factory()->create();
        $material = Material::create([
            'subject_id' => $subject->id, 'uploaded_by' => $teacher->id, 'title' => 'New PDF',
            'type' => 'pdf', 'week' => 1, 'path' => 'materials/test.pdf', 'original_name' => 'test.pdf',
            'status' => 'published', 'size' => 42,
        ]);

        TelegramTarget::create(['scope_type' => 'subject', 'scope_id' => $subject->id, 'chat_id' => '@fictional']);
        TelegramTarget::create(['scope_type' => 'major', 'scope_id' => $subject->majors()->first()->id, 'chat_id' => '@fictional']);
        app(MaterialAlerts::class)->published($material);
        Queue::assertNothingPushed();

        Setting::create(['key' => 'telegram_enabled', 'value' => '1']);
        app(MaterialAlerts::class)->published($material);
        Queue::assertPushed(SendTelegramAlert::class, 1);
    }
}
