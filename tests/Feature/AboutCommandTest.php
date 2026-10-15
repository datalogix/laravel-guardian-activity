<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;

class AboutCommandTest extends TestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic()->default(),
            Fortress::make()->admin()->plugin(ActivityPlugin::make()),
        ];
    }

    public function test_about_lists_the_plugin_and_its_page(): void
    {
        Artisan::call('about', ['--only' => 'guardian', '--json' => true]);
        $about = json_decode(Artisan::output(), true)['guardian'];

        $this->assertSame('activity', $about['fortress_admin_plugins']);
        $this->assertStringContainsString('account-events', $about['fortress_admin_features']);
        $this->assertStringNotContainsString('account-events', $about['fortress_default_features']);
        $this->assertSame('scheduled daily', $about['pruning']);
    }
}
