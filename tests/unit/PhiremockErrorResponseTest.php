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

class PhiremockErrorResponseTest extends TestCase
{
    public function testServerErrorReportsDetailsAndStatus(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('{"details":["boom"]}', 500));

        try {
            $phiremock->reset();
            $this->fail('Expected a RuntimeException');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('status 500', $exception->getMessage());
            $this->assertStringContainsString('boom', $exception->getMessage());
        }
    }

    public function testServerErrorWithNonJsonBodyDoesNotEmitWarnings(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('not json', 500));
        $warnings = [];
        set_error_handler(static function (int $severity, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        });

        try {
            $phiremock->reset();
            $this->fail('Expected a RuntimeException');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('status 500', $exception->getMessage());
            $this->assertStringContainsString('not json', $exception->getMessage());
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $warnings);
    }

    public function testServerErrorWithoutDetailsDoesNotEmitWarnings(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('{}', 500));
        $warnings = [];
        set_error_handler(static function (int $severity, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        });

        try {
            $phiremock->reset();
            $this->fail('Expected a RuntimeException');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('status 500', $exception->getMessage());
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $warnings);
    }

    public function testServerErrorBoundsRenderedDetails(): void
    {
        $details = str_repeat('x', 10000);
        $phiremock = $this->createPhiremock(
            new TextResponse((string) json_encode(['details' => $details]), 500)
        );

        try {
            $phiremock->reset();
            $this->fail('Expected a RuntimeException');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('status 500', $exception->getMessage());
            $this->assertLessThan(1500, strlen($exception->getMessage()));
        }
    }

    public function testServerErrorWithScalarJsonBodyThrowsRuntimeException(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('"oops"', 500));

        try {
            $phiremock->reset();
            $this->fail('Expected a RuntimeException');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('status 500', $exception->getMessage());
            $this->assertStringContainsString('oops', $exception->getMessage());
        }
    }

    public function testClientErrorReportsStatusAndBody(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('bad request', 400));

        try {
            $phiremock->reset();
            $this->fail('Expected a RuntimeException');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('status 400', $exception->getMessage());
            $this->assertStringContainsString('bad request', $exception->getMessage());
        }
    }

    public function testUnexpectedStatusReportsStatusAndBody(): void
    {
        $phiremock = $this->createPhiremock(new TextResponse('moved', 302));

        try {
            $phiremock->reset();
            $this->fail('Expected a RuntimeException');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('status 302', $exception->getMessage());
            $this->assertStringContainsString('moved', $exception->getMessage());
        }
    }

    private function createPhiremock(ResponseInterface $response): Phiremock
    {
        $stubClient = new ErrorResponseStubClient($response);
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

class ErrorResponseStubClient implements ClientInterface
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
