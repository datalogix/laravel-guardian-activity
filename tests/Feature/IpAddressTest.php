<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Support\Requests\IpLocation;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Enums\IpAddressMode;
use Datalogix\GuardianActivity\Exceptions\ActivityConfigurationException;
use Datalogix\GuardianActivity\Tests\Concerns\RecordsFromAnAddress;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(RecordsFromAnAddress::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make())]);
});

beforeEach(function () {
    Notification::fake();
    IpLocation::using(fn (string $ip) => 'São Paulo, BR');
});

test('the full ip address is kept by default', function () {
    $row = $this->recordFrom('203.0.113.45');

    expect($row->ip_address)->toBe('203.0.113.45');
    expect($row->location)->toBe('São Paulo, BR');
});

test('masking', function (string $ip, ?string $masked) {
    expect(IpAddressMode::Masked->apply($ip))->toBe($masked);
    expect(IpAddressMode::Full->apply($ip))->toBe($ip);
})->with([
    'IPv4' => ['192.168.10.200', '192.168.10.0'],
    'IPv6' => ['2001:db8:85a3:8d3:1319:8a2e:370:7348', '2001:db8:85a3::'],
    'not an address' => ['unknown', null],
]);

test('an unknown mode is refused', function () {
    expect(fn () => Fortress::make()->basic('other')->plugin(ActivityPlugin::make(ipAddress: 'partial')))
        ->toThrow(ActivityConfigurationException::class, '[partial], which is not one of: full, masked (or false)');
});

test('configure keeps the mode unless given', function () {
    $plugin = ActivityPlugin::get()->configure(ipAddress: IpAddressMode::Masked);

    expect($plugin->configure(only: [AccountEvent::LoginFailed])->getIpAddress())->toBe(IpAddressMode::Masked);
    expect($plugin->configure(ipAddress: false)->getIpAddress())->toBeFalse();
});
