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
use Mcustiel\Phiremock\Client\Factory as ClientFactory;
use Mcustiel\Phiremock\Factory as CommonFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

class FactorySchemeTest extends TestCase
{
    public function testDefaultFactoryUsesHttpScheme(): void
    {
        $stubClient = new SchemeCapturingStubClient();
        $factory = new SchemeCapturingClientFactory($stubClient);

        $phiremock = $factory->createPhiremockClient('localhost', 8086);
        $phiremock->reset();

        $uri = $stubClient->requests[0]->getUri();
        $this->assertSame('http', $uri->getScheme());
        $this->assertSame('localhost', $uri->getHost());
        $this->assertSame(8086, $uri->getPort());
    }

    public function testExplicitSchemeIsUsed(): void
    {
        $stubClient = new SchemeCapturingStubClient();
        $factory = new SchemeCapturingClientFactory($stubClient);

        $phiremock = $factory->createPhiremockClient('phiremock.test', 8443, 'https');
        $phiremock->reset();

        $uri = $stubClient->requests[0]->getUri();
        $this->assertSame('https', $uri->getScheme());
        $this->assertSame('phiremock.test', $uri->getHost());
        $this->assertSame(8443, $uri->getPort());
    }

    public function testSecureFactoryUsesHttpsScheme(): void
    {
        $stubClient = new SchemeCapturingStubClient();
        $factory = new SchemeCapturingClientFactory($stubClient);

        $phiremock = $factory->createSecurePhiremockClient('localhost', 8443);
        $phiremock->reset();

        $uri = $stubClient->requests[0]->getUri();
        $this->assertSame('https', $uri->getScheme());
        $this->assertSame(8443, $uri->getPort());
    }
}

class SchemeCapturingClientFactory extends ClientFactory
{
    private ClientInterface $connection;

    public function __construct(ClientInterface $connection)
    {
        parent::__construct(new CommonFactory());
        $this->connection = $connection;
    }

    public function createRemoteConnection(): ClientInterface
    {
        return $this->connection;
    }
}

class SchemeCapturingStubClient implements ClientInterface
{
    /** @var RequestInterface[] */
    public array $requests = [];

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        return new TextResponse('', 200);
    }
}
