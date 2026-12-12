<?php

/**
 * This file is part of Phiremock.
 *
 * Phiremock is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Phiremock is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Phiremock.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace Mcustiel\Phiremock\Client\Tests\Unit\Utils\Http;

use GuzzleHttp\Client as GuzzleClient;
use Mcustiel\Phiremock\Client\Utils\Http\GuzzlePsr18Client;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class GuzzlePsr18ClientTest extends TestCase
{
    public function testDefaultClientHasBoundedTimeouts(): void
    {
        $config = $this->getClientConfig(new GuzzlePsr18Client());

        $this->assertSame(30, $config['timeout']);
        $this->assertSame(10, $config['connect_timeout']);
    }

    public function testTimeoutsAreConfigurable(): void
    {
        $config = $this->getClientConfig(new GuzzlePsr18Client(null, 5, 2));

        $this->assertSame(5, $config['timeout']);
        $this->assertSame(2, $config['connect_timeout']);
    }

    private function getClientConfig(GuzzlePsr18Client $psrClient): array
    {
        $clientProperty = new ReflectionProperty(GuzzlePsr18Client::class, 'client');
        /** @var GuzzleClient $guzzleClient */
        $guzzleClient = $clientProperty->getValue($psrClient);

        return $guzzleClient->getConfig();
    }
}
