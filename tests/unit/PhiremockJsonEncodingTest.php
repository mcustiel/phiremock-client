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
use Mcustiel\Phiremock\Client\Utils\Is;
use Mcustiel\Phiremock\Factory as CommonFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use function Mcustiel\Phiremock\Client\request;

class PhiremockJsonEncodingTest extends TestCase
{
    private const INVALID_UTF8 = "\xB1\x31";

    public function testCreateExpectationFailsOnInvalidUtf8(): void
    {
        $phiremock = $this->createPhiremock(201);
        $expectation = Phiremock::on(
            request()->andBody(Is::equalTo(self::INVALID_UTF8))
        )->thenRespond(200, 'ok');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Error generating json body for request');

        $phiremock->createExpectation($expectation);
    }

    public function testCountExecutionsFailsOnInvalidUtf8(): void
    {
        $phiremock = $this->createPhiremock(200);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Error generating json body for request');

        $phiremock->countExecutions(request()->andScenarioState(self::INVALID_UTF8, 'state'));
    }

    public function testListExecutionsFailsOnInvalidUtf8(): void
    {
        $phiremock = $this->createPhiremock(200);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Error generating json body for request');

        $phiremock->listExecutions(request()->andScenarioState(self::INVALID_UTF8, 'state'));
    }

    public function testSetScenarioStateFailsOnInvalidUtf8(): void
    {
        $phiremock = $this->createPhiremock(200);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Error generating json body for request');

        $phiremock->setScenarioState(self::INVALID_UTF8, 'state');
    }

    private function createPhiremock(int $statusCode): Phiremock
    {
        $stubClient = new JsonEncodingStubClient(new TextResponse('', $statusCode));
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

class JsonEncodingStubClient implements ClientInterface
{
    private ResponseInterface $response;

    public function __construct(ResponseInterface $response)
    {
        $this->response = $response;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        return $this->response;
    }
}
