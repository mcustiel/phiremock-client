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

namespace Mcustiel\Phiremock\Client\Tests\Unit\Utils;

use Mcustiel\Phiremock\Client\Utils\Proxy;
use Mcustiel\Phiremock\Client\Utils\ProxyResponseBuilder;
use Mcustiel\Phiremock\Domain\ProxyResponse;
use PHPUnit\Framework\TestCase;
use function Mcustiel\Phiremock\Client\proxyTo;

class ProxyResponseBuilderTest extends TestCase
{
    public function testBuildsAProxyResponseWithDelayAndScenarioState(): void
    {
        $response = Proxy::to('https://example.test/path')
            ->andDelayInMillis(250)
            ->andSetScenarioStateTo('nextState')
            ->build();

        $this->assertInstanceOf(ProxyResponse::class, $response);
        $this->assertTrue($response->isProxyResponse());
        $this->assertSame('https://example.test/path', $response->getUri()->asString());
        $this->assertSame(250, $response->getDelayMillis()->asInt());
        $this->assertSame('nextState', $response->getNewScenarioState()->asString());
    }

    public function testProxyHelperReturnsABuilder(): void
    {
        $this->assertInstanceOf(ProxyResponseBuilder::class, proxyTo('https://example.test'));
    }
}
