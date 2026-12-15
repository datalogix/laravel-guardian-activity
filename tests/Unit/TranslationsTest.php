<?php

namespace Datalogix\GuardianActivity\Tests\Unit;

use Datalogix\Guardian\Testing\Concerns\ChecksPageTranslations;
use PHPUnit\Framework\TestCase;

class TranslationsTest extends TestCase
{
    use ChecksPageTranslations;

    protected static function packagePath(): string
    {
        return dirname(__DIR__, 2);
    }

    protected static function knownPageLines(): array
    {
        return ['Account activity'];
    }

    protected static function knownViewLines(): array
    {
        return ['Account activity', 'Load more'];
    }

    protected static function knownPhpLines(): array
    {
        return ['new device'];
    }
}
