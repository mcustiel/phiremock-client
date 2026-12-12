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
use RuntimeException;

class PhiremockResponseValidationTest extends TestCase
{
    public function testListExpectationsFailsOnInvalidJson(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('not json', 200));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid JSON response while trying to list expectations');

        $phiremock->listExpectations();
    }

    public function testCountExecutionsFailsOnInvalidJson(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('not json', 200));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid JSON response while trying to count executions');

        $phiremock->countExecutions();
    }

    public function testListExecutionsFailsOnInvalidJson(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('not json', 200));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid JSON response while trying to list executions');

        $phiremock->listExecutions();
    }

    public function testListExpectationsRejectsANonArrayPayload(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('{"unexpected":"shape"}', 200));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('expected a JSON array');

        $phiremock->listExpectations();
    }

    public function testListExpectationsRejectsAnEmptyObjectPayload(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('{}', 200));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('expected a JSON array');

        $phiremock->listExpectations();
    }

    public function testCountExecutionsRejectsANonIntegerCount(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('{"count":"3"}', 200));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('expected an integer "count" value');

        $phiremock->countExecutions();
    }

    public function testListExecutionsRejectsANonArrayPayload(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('{"unexpected":"shape"}', 200));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('expected a JSON array');

        $phiremock->listExecutions();
    }

    public function testCountExecutionsReturnsTheDecodedCount(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('{"count":3}', 200));

        $this->assertSame(3, $phiremock->countExecutions());
    }

    public function testListExecutionsReturnsTheDecodedExecutions(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('[{"method":"GET"}]', 200));

        $executions = $phiremock->listExecutions();

        $this->assertCount(1, $executions);
        $this->assertSame('GET', $executions[0]->method);
    }

    private function createPhiremock(ResponseInterface $response): Phiremock
    {
        $stubClient = new ResponseValidationStubClient($response);
        $utils = (new CommonFactory())->createV2UtilsFactory();

        return new Phiremock(
            new Host('localhost'),
            new Port(8086),
            $stubClient,
            $utils->createExpectationToArrayConverter(),
            $utils->createArrayToExpectationConverter(),
            $utils->createScenarioStateInfoToArrayConverter(),
            Scheme::createHttp()
        );
    }
}

class ResponseValidationStubClient implements ClientInterface
{
    /** @var RequestInterface[] */
    public array $requests = [];

    private ResponseInterface $response;

    public function __construct(ResponseInterface $response)
    {
        $this->response = $response;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        return $this->response;
    }
}
