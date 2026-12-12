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

namespace Mcustiel\Phiremock\Client\Tests\Unit;

use Laminas\Diactoros\Response\TextResponse;
use Mcustiel\Phiremock\Client\Phiremock;
use Mcustiel\Phiremock\Client\Connection\Host;
use Mcustiel\Phiremock\Client\Connection\Port;
use Mcustiel\Phiremock\Client\Connection\Scheme;
use Mcustiel\Phiremock\Factory as CommonFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

class PhiremockRawJsonTest extends TestCase
{
    public function testCreateExpectationFromJsonForwardsTheBodyVerbatim(): void
    {
        $stubClient = new RawJsonStubClient();
        $utils = (new CommonFactory())->createV2UtilsFactory();
        $phiremock = new Phiremock(
            new Host('localhost'),
            new Port(8086),
            $stubClient,
            $utils->createExpectationToArrayConverter(),
            $utils->createArrayToExpectationConverter(),
            $utils->createScenarioStateInfoToArrayConverter(),
            Scheme::createHttp()
        );

        $jsonBody = "{\n  \"version\": \"2\",\n  \"request\": {}\n}";
        $phiremock->createExpectationFromJson($jsonBody);

        $this->assertCount(1, $stubClient->requests);
        $request = $stubClient->requests[0];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('http://localhost:8086/__phiremock/expectations', (string) $request->getUri());
        $this->assertSame(['application/json'], $request->getHeader('Content-Type'));
        $this->assertSame($jsonBody, (string) $request->getBody());
    }
}

class RawJsonStubClient implements ClientInterface
{
    /** @var RequestInterface[] */
    public array $requests = [];

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        return new TextResponse('', 201);
    }
}
