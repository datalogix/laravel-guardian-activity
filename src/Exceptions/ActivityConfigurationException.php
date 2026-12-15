<?php

namespace Datalogix\GuardianActivity\Exceptions;

use Datalogix\Guardian\Exceptions\ConfigurationException;
use Datalogix\GuardianActivity\Enums\IpAddressMode;

class ActivityConfigurationException extends ConfigurationException
{
    public static function unknownIpAddressMode(string $fortressId, string $mode): self
    {
        $modes = implode(', ', array_column(IpAddressMode::cases(), 'value'));

        return new self("The fortress [{$fortressId}] keeps the IP addresses of its activity as [{$mode}], which is not one of: {$modes} (or false).");
    }

    public static function newDevicesWithoutTracking(string $fortressId): self
    {
        return new self("The fortress [{$fortressId}] keeps the logins from a new device without tracking the devices: add ->plugin(DevicesPlugin::make()) to it.");
    }
}
