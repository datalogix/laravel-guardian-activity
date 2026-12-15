<?php

namespace Datalogix\GuardianActivity\Enums;

/**
 * How much of the IP address of an event is kept: all of it, or only its network (a /24 for IPv4, a /48
 * for IPv6), enough to tell where it came from without telling who.
 */
enum IpAddressMode: string
{
    case Full = 'full';
    case Masked = 'masked';

    public function apply(?string $ip): ?string
    {
        if ($ip === null || $this === self::Full) {
            return $ip;
        }

        $packed = @inet_pton($ip);

        if ($packed === false) {
            return null;
        }

        $network = strlen($packed) === 4 ? 3 : 6;

        return inet_ntop(substr($packed, 0, $network).str_repeat("\0", strlen($packed) - $network));
    }
}
