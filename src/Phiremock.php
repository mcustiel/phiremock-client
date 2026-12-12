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

namespace Mcustiel\Phiremock\Client;

use JsonException;
use Laminas\Diactoros\Request as PsrRequest;
use Laminas\Diactoros\Uri;
use Mcustiel\Phiremock\Client\Connection\Host;
use Mcustiel\Phiremock\Client\Connection\Port;
use Mcustiel\Phiremock\Client\Connection\Scheme;
use Mcustiel\Phiremock\Client\Utils\ConditionsBuilder;
use Mcustiel\Phiremock\Client\Utils\ExpectationBuilder;
use Mcustiel\Phiremock\Common\StringStream;
use Mcustiel\Phiremock\Common\Utils\ArrayToExpectationConverter;
use Mcustiel\Phiremock\Common\Utils\ExpectationToArrayConverter;
use Mcustiel\Phiremock\Common\Utils\ScenarioStateInfoToArrayConverter;
use Mcustiel\Phiremock\Domain\Expectation;
use Mcustiel\Phiremock\Domain\HttpResponse;
use Mcustiel\Phiremock\Domain\Options\ScenarioName;
use Mcustiel\Phiremock\Domain\Options\ScenarioState;
use Mcustiel\Phiremock\Domain\ScenarioStateInfo;
use Mcustiel\Phiremock\Domain\Version;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

class Phiremock
{
    const API_EXPECTATIONS_URL = '/__phiremock/expectations';
    const API_EXECUTIONS_URL = '/__phiremock/executions';
    const API_SCENARIOS_URL = '/__phiremock/scenarios';
    const API_RESET_URL = '/__phiremock/reset';

    private const MAX_RESPONSE_EXCERPT_LENGTH = 500;

    /** @var ClientInterface */
    private $connection;

    /** @var ArrayToExpectationConverter */
    private $arrayToExpectationConverter;

    /** @var ExpectationToArrayConverter */
    private $expectationToArrayConverter;

    /** @var ScenarioStateInfoToArrayConverter */
    private $scenarioStateInfoToArrayConverter;

    /** @var Host */
    private $host;

    /** @var Port */
    private $port;

    /** @var Scheme */
    private $scheme;

    public function __construct(
        Host $host,
        Port $port,
        ClientInterface $remoteConnection,
        ExpectationToArrayConverter $expectationToArrayConverter,
        ArrayToExpectationConverter $arrayToExpectationConverter,
        ScenarioStateInfoToArrayConverter $scenarioStateInfoToArrayConverter,
        ?Scheme $scheme = null
    ) {
        $this->host = $host;
        $this->port = $port;
        $this->connection = $remoteConnection;
        $this->expectationToArrayConverter = $expectationToArrayConverter;
        $this->arrayToExpectationConverter = $arrayToExpectationConverter;
        $this->scenarioStateInfoToArrayConverter = $scenarioStateInfoToArrayConverter;
        $this->scheme = $scheme ?? Scheme::createHttp();
    }

    /**
     * Creates an expectation with a response for a given request.
     * @throws ClientExceptionInterface
     */
    public function createExpectation(Expectation $expectation): void
    {
        $body = $this->encodeJson($this->expectationToArrayConverter->convert($expectation));
        $this->createExpectationFromJson($body);
    }

    /**
     * Creates an expectation from a json configuration
     * @throws ClientExceptionInterface
     */
    public function createExpectationFromJson(string $body): void
    {
        $uri = $this->createBaseUri()->withPath(self::API_EXPECTATIONS_URL);
        $request = (new PsrRequest())
            ->withUri($uri)
            ->withMethod('POST')
            ->withHeader('Content-Type', 'application/json')
            ->withBody(new StringStream($body));
        $this->ensureIsExpectedResponse(201, $this->connection->sendRequest($request));
    }

    /**
     * Restores pre-defined expectations and resets scenarios and requests counter.
     * @throws ClientExceptionInterface
     */
    public function reset(): void
    {
        $uri = $this->createBaseUri()->withPath(self::API_RESET_URL);
        $request = (new PsrRequest())->withUri($uri)->withMethod('POST');

        $this->ensureIsExpectedResponse(200, $this->connection->sendRequest($request));
    }

    /**
     * Clears all the currently configured expectations.
     * @throws ClientExceptionInterface
     */
    public function clearExpectations(): void
    {
        $uri = $this->createBaseUri()->withPath(self::API_EXPECTATIONS_URL);
        $request = (new PsrRequest())->withUri($uri)->withMethod('DELETE');

        $this->ensureIsExpectedResponse(200, $this->connection->sendRequest($request));
    }

    /**
     * @throws ClientExceptionInterface
     * @return Expectation[]
     */
    public function listExpectations(): array
    {
        $uri = $this->createBaseUri()->withPath(self::API_EXPECTATIONS_URL);
        $request = (new PsrRequest())->withUri($uri)->withMethod('GET');
        $response = $this->connection->sendRequest($request);

        $this->ensureIsExpectedResponse(200, $response);

        $arraysList = $this->decodeJsonResponse($response, 'list expectations', true, true);
        if (!is_array($arraysList)) {
            throw new RuntimeException('Unexpected response while listing expectations: expected a JSON array of expectations');
        }
        $expectationsList = [];

        foreach ($arraysList as $expectationArray) {
            if (!is_array($expectationArray)) {
                throw new RuntimeException('Unexpected response while listing expectations: expected a JSON array of expectations');
            }
            $expectationsList[] = $this->arrayToExpectationConverter
                ->convert($expectationArray);
        }
        return $expectationsList;
    }

    /** @throws ClientExceptionInterface */
    public function countExecutions(?ConditionsBuilder $requestBuilder = null): int
    {
        $uri = $this->createBaseUri()->withPath(self::API_EXECUTIONS_URL);

        $request = (new PsrRequest())
            ->withUri($uri)
            ->withMethod('POST')
            ->withHeader('Content-Type', 'application/json');
        if ($requestBuilder !== null) {
            $requestBuilderResult = $requestBuilder->build();
            $expectation = new Expectation(
                $requestBuilderResult->getRequestConditions(),
                HttpResponse::createEmpty(),
                $requestBuilderResult->getScenarioName(),
                null,
                new Version('2')
            );
            $jsonBody = $this->encodeJson($this->expectationToArrayConverter->convert($expectation));
            $request = $request->withBody(
                new StringStream(
                    $jsonBody
                )
            );
        }

        $response = $this->connection->sendRequest($request);

        $this->ensureIsExpectedResponse(200, $response);
        $json = $this->decodeJsonResponse($response, 'count executions', false);

        if (!is_object($json) || !property_exists($json, 'count') || !is_int($json->count)) {
            throw new RuntimeException('Unexpected response while counting executions: expected an integer "count" value');
        }

        return $json->count;
    }

    /** @throws ClientExceptionInterface */
    public function listExecutions(?ConditionsBuilder $requestBuilder = null): array
    {
        $uri = $this->createBaseUri()->withPath(self::API_EXECUTIONS_URL);

        $request = (new PsrRequest())
            ->withUri($uri)
            ->withMethod('PUT')
            ->withHeader('Content-Type', 'application/json');
        if ($requestBuilder !== null) {
            $requestBuilderResult = $requestBuilder->build();
            $expectation = new Expectation(
                $requestBuilderResult->getRequestConditions(),
                HttpResponse::createEmpty(),
                $requestBuilderResult->getScenarioName(),
                null,
                new Version('2')
            );
            $request = $request->withBody(
                new StringStream(
                    $this->encodeJson($this->expectationToArrayConverter->convert($expectation))
                )
            );
        }

        $response = $this->connection->sendRequest($request);
        $this->ensureIsExpectedResponse(200, $response);
        $executions = $this->decodeJsonResponse($response, 'list executions', false);
        if (!is_array($executions)) {
            throw new RuntimeException('Unexpected response while listing executions: expected a JSON array');
        }
        return $executions;
    }

    /**
     * Sets scenario state.
     * @throws ClientExceptionInterface
     */
    public function setScenarioState(string $scenarioName, string $scenarioState): void
    {
        $scenarioStateInfo = new ScenarioStateInfo(
            new ScenarioName($scenarioName),
            new ScenarioState($scenarioState)
        );
        $uri = $this->createBaseUri()->withPath(self::API_SCENARIOS_URL);
        $request = (new PsrRequest())
            ->withUri($uri)
            ->withMethod('PUT')
            ->withHeader('Content-Type', 'application/json')
            ->withBody(
                new StringStream(
                    $this->encodeJson(
                        $this->scenarioStateInfoToArrayConverter->convert($scenarioStateInfo)
                    )
                )
            );

        $response = $this->connection->sendRequest($request);
        $this->ensureIsExpectedResponse(200, $response);
    }

    /**
     * Resets all the scenarios to start state.
     * @throws ClientExceptionInterface
     */
    public function resetScenarios(): void
    {
        $uri = $this->createBaseUri()->withPath(self::API_SCENARIOS_URL);
        $request = (new PsrRequest())->withUri($uri)->withMethod('DELETE');

        $this->ensureIsExpectedResponse(200, $this->connection->sendRequest($request));
    }

    /**
     * Resets all the requests counters to 0.
     * @throws ClientExceptionInterface
     */
    public function resetRequestsCounter(): void
    {
        $uri = $this->createBaseUri()->withPath(self::API_EXECUTIONS_URL);
        $request = (new PsrRequest())->withUri($uri)->withMethod('DELETE');

        $this->ensureIsExpectedResponse(200, $this->connection->sendRequest($request));
    }

    /**
     * Clears the stored requests and resets the requests counter to 0.
     * @throws ClientExceptionInterface
     */
    public function clearRequests(): void
    {
        $this->resetRequestsCounter();
    }

    /**
     * Inits the fluent interface to create an expectation.
     *
     * @return ExpectationBuilder
     */
    public static function on(ConditionsBuilder $requestBuilder): ExpectationBuilder
    {
        return new ExpectationBuilder($requestBuilder);
    }

    /** Shortcut. */
    public static function onRequest(string $method, string $url): ExpectationBuilder
    {
        return new ExpectationBuilder(
            ConditionsBuilder::create($method, $url)
        );
    }

    private function createBaseUri(): Uri
    {
        $host = $this->host->asString();
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            $host = '[' . $host . ']';
        }

        return (new Uri())
            ->withScheme($this->scheme->asString())
            ->withHost($host)
            ->withPort($this->port->asInt());
    }

    /** @throws RuntimeException */
    private function encodeJson(mixed $data): string
    {
        $json = json_encode($data);
        if ($json === false) {
            throw new RuntimeException('Error generating json body for request: ' . json_last_error_msg());
        }

        return $json;
    }

    private function decodeJsonResponse(
        ResponseInterface $response,
        string $operation,
        bool $associative = true,
        bool $requireArrayRoot = false
    ): mixed {
        $body = $response->getBody()->__toString();
        try {
            $decoded = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
            if ($requireArrayRoot && !is_array($decoded)) {
                throw new RuntimeException(
                    sprintf(
                        'Invalid JSON response while trying to %s: expected a JSON array. Body: %s',
                        $operation,
                        substr($body, 0, self::MAX_RESPONSE_EXCERPT_LENGTH)
                    )
                );
            }

            if ($associative) {
                return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
            }

            return $decoded;
        } catch (JsonException $exception) {
            throw new RuntimeException(
                sprintf(
                    'Invalid JSON response while trying to %s: %s. Body: %s',
                    $operation,
                    $exception->getMessage(),
                    substr($body, 0, self::MAX_RESPONSE_EXCERPT_LENGTH)
                ),
                0,
                $exception
            );
        }
    }

    /** @throws RuntimeException */
    private function ensureIsExpectedResponse(int $statusCode, ResponseInterface $response): void
    {
        $responseStatusCode = $response->getStatusCode();
        if ($responseStatusCode === $statusCode) {
            return;
        }

        $body = $response->getBody()->__toString();

        if ($responseStatusCode >= 500) {
            $decodedBody = json_decode($body, true);
            $details = is_array($decodedBody) && array_key_exists('details', $decodedBody)
                ? substr(var_export($decodedBody['details'], true), 0, self::MAX_RESPONSE_EXCERPT_LENGTH)
                : '';

            throw new RuntimeException(
                sprintf(
                    'Phiremock request failed with status %d: %s%s',
                    $responseStatusCode,
                    $details,
                    substr($body, 0, self::MAX_RESPONSE_EXCERPT_LENGTH)
                )
            );
        }

        if ($responseStatusCode >= 400) {
            throw new RuntimeException(
                sprintf(
                    'Phiremock request failed with status %d: %s',
                    $responseStatusCode,
                    substr($body, 0, self::MAX_RESPONSE_EXCERPT_LENGTH)
                )
            );
        }

        throw new RuntimeException(
            sprintf(
                'Unexpected response with status %d while calling Phiremock: %s',
                $responseStatusCode,
                substr($body, 0, self::MAX_RESPONSE_EXCERPT_LENGTH)
            )
        );
    }
}
