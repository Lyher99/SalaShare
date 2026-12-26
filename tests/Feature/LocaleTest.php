<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_switch_locale_across_requests(): void
    {
        $this->from('/')->post('/locale', ['locale' => 'km'])->assertRedirect('/');
        $this->get('/browse')->assertOk()->assertSee('រកមើលតាមមហាវិទ្យាល័យ');
        $this->from('/')->post('/locale', ['locale' => 'en'])->assertRedirect('/');
        $this->get('/browse')->assertOk()->assertSee('Browse by faculty');
    }
}
