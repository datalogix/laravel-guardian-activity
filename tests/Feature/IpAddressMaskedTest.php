<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Support\Requests\IpLocation;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\Concerns\RecordsFromAnAddress;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(RecordsFromAnAddress::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make(ipAddress: 'masked'))]);
});

beforeEach(function () {
    Notification::fake();
    IpLocation::using(fn (string $ip) => 'São Paulo, BR');
});

test('a masked ip address keeps only its network', function () {
    $row = $this->recordFrom('203.0.113.45');

    expect($row->ip_address)->toBe('203.0.113.0');
    expect($row->location)->toBe('São Paulo, BR');
});
