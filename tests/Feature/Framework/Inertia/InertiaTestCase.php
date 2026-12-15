<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Framework\Inertia;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Concerns\MakesInertiaRequests;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\TestCase;

abstract class InertiaTestCase extends TestCase
{
    use MakesInertiaRequests;

    protected function fortresses(): array
    {
        return [Fortress::make()->inertia()->product()->default()->plugin(ActivityPlugin::make())];
    }
}
