# Phiremock Client

Phiremock Client provides a fluent API to interact with [Phiremock Server](https://github.com/mcustiel/phiremock-server). It allows developers to set up expectations, clear state, reset scenarios and verify received requests through a fluent interface.

[![Packagist Version](https://img.shields.io/packagist/v/mcustiel/phiremock-client)](https://packagist.org/packages/mcustiel/phiremock-client)
[![CI](https://github.com/mcustiel/phiremock-client/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/mcustiel/phiremock-client/actions/workflows/ci.yml)
[![Packagist Downloads](https://img.shields.io/packagist/dm/mcustiel/phiremock-client)](https://packagist.org/packages/mcustiel/phiremock-client)

## Requirements

- PHP 8.3 or newer.
- `ext-json`.
- Composer.
- A [PSR-18](https://www.php-fig.org/psr/psr-18/)-compatible HTTP client. Guzzle HTTP Client 8 is used by default; it is optional when a custom client is supplied through the factory.

The current development branch targets Phiremock Server 3.x and Phiremock Common 3.x. Use the client release line that matches the major version of Phiremock Server.

## Installation

### Default installation through Composer

This project is published on Packagist. Add it as a development dependency in your `composer.json`:

```json
    "require-dev": {
        "mcustiel/phiremock-client": "^3.0",
        "guzzlehttp/guzzle": "^8.0"
    }
```

Phiremock Client uses Guzzle HTTP Client by default. If you need a different client, provide a PSR-18-compatible implementation through the factory as described below.

**Note:** If version 3.0 is not yet available on Packagist, require the development branch and explicitly allow the alpha Phiremock Common release in your root requirements:

```json
    "require-dev": {
        "mcustiel/phiremock-client": "dev-master",
        "mcustiel/phiremock-common": "^3.0.0-alpha1"
    }
```

### Overwriting the factory class

Phiremock Client uses Guzzle HTTP Client by default, so no extra configuration is needed. You can provide a custom PSR-18-compatible client by extending Phiremock Client's factory class. For example, to keep using Guzzle but verify TLS certificates:

```php
<?php
namespace My\Namespace;

use GuzzleHttp\Client as GuzzleClient;
use Mcustiel\Phiremock\Client\Factory;
use Psr\Http\Client\ClientInterface;

class FactoryWithCustomClient extends Factory
{
    public function createRemoteConnection(): ClientInterface
    {
        return new GuzzleClient([
            'http_errors'     => false,
            'verify'          => true,
            'timeout'         => 30,
            'connect_timeout' => 10,
        ]);
    }
}
```

The `http_errors` option must be `false` so that Phiremock Client can inspect `4xx` and `5xx` responses instead of Guzzle throwing an exception first. A custom PSR-18 client must also return `4xx` and `5xx` responses instead of throwing its own exceptions.

Then use this factory class to create the Phiremock Client facade:

```php
$phiremockClient = FactoryWithCustomClient::createDefault()->createPhiremockClient('my.phiremock.host', 8080);
```

## Usage

### Creating the client facade

Create the client facade by requesting it from the factory object:

```php
<?php
use Mcustiel\Phiremock\Client\Factory;

$phiremockClient = Factory::createDefault()->createPhiremockClient('my.phiremock.host', 8080);
```

Now you can use `$phiremockClient` to access all the configuration options of Phiremock Server. IPv6 literals are supported as hosts and are bracketed automatically in request URIs.

### Secure connections

If Phiremock Server is listening for HTTPS connections, pass the scheme as a third argument:

```php
<?php
use Mcustiel\Phiremock\Client\Factory;

$phiremockClient = Factory::createDefault()->createPhiremockClient('my.phiremock.host', 8443, 'https');
```

For convenience, `createSecurePhiremockClient('my.phiremock.host', 8443)` is equivalent to passing `'https'` as the scheme.

**Note:** The bundled default HTTP client uses `verify => false`, so it does not verify TLS certificates. This is convenient for the self-signed certificates commonly used in tests, but you should supply a custom client with `verify => true` when certificate validation is required. The default client uses a 30-second request timeout and a 10-second connection timeout.

### Creating expectations

```php
<?php
use Mcustiel\Phiremock\Client\Phiremock;
use Mcustiel\Phiremock\Client\Utils\A;
use Mcustiel\Phiremock\Client\Utils\Is;
use Mcustiel\Phiremock\Client\Utils\Respond;
use Mcustiel\Phiremock\Domain\Options\Priority;
// ...
$phiremockClient->createExpectation(
    Phiremock::on(
        A::getRequest()
            ->andUrl(Is::equalTo('/potato/tomato'))
            ->andBody(Is::containing('42'))
            ->andHeader('Accept', Is::equalTo('application/banana'))
            ->andFormField('name', Is::equalTo('potato'))
    )->then(
        Respond::withStatusCode(418)
            ->andBody('Is the answer to the Ultimate Question of Life, The Universe, and Everything')
            ->andHeader('Content-Type', 'application/banana')
    )->setPriority(new Priority(5))
);

```

A cleaner and shorter way to create expectations is also provided through helper functions:

```php
<?php
use function Mcustiel\Phiremock\Client\contains;
use function Mcustiel\Phiremock\Client\getRequest;
use function Mcustiel\Phiremock\Client\isEqualTo;
use function Mcustiel\Phiremock\Client\on;
use function Mcustiel\Phiremock\Client\respond;
use Mcustiel\Phiremock\Domain\Options\Priority;
// ...
$phiremockClient->createExpectation(
    on(
        getRequest('/potato/tomato')
            ->andBody(contains('42'))
            ->andHeader('Accept', isEqualTo('application/banana'))
            ->andFormField('name', isEqualTo('potato'))
    )->then(
        respond(418)
            ->andBody('Is the answer to the Ultimate Question of Life, The Universe, and Everything')
            ->andHeader('Content-Type', 'application/banana')
    )->setPriority(new Priority(5))
);
```

This code is equivalent to the previous example.

The examples in the following sections use the helper functions. Import them from `Mcustiel\Phiremock\Client` with `use function`, as shown above.

### Request conditions

Expectations are built with `Phiremock::on()` or the `on()` helper function and a conditions builder. The following conditions are available:

| Method | Matches |
| --- | --- |
| `andMethod($matcher)` | HTTP method. Use `Is::sameStringAs()` or `Is::matching()`. |
| `andUrl($matcher)` | Request URL. |
| `andBody($matcher)` | Request body. |
| `andBinaryBody($matcher)` | Binary request body. Only `Is::equalTo()` is allowed. |
| `andHeader($name, $matcher)` | Header value. |
| `andFormField($name, $matcher)` | Form field value. |
| `andJsonPath($path, $matcher)` | Value at a JSON path in the request body. |
| `andScenarioState($scenario, $state)` | Current scenario state. |

#### Matchers

| Matcher | Helper function | Matches |
| --- | --- | --- |
| `Is::equalTo($value)` | `isEqualTo($value)` | Strict equality, case-sensitive. |
| `Is::sameStringAs($value)` | `isSameStringAs($value)` | String equality, case-insensitive. |
| `Is::containing($value)` | `contains($value)` | Substring, case-sensitive. |
| `Is::matching($pattern)` | `matchesRegex($pattern)` | PCRE regular expression. |
| `Is::sameJsonObjectAs($value)` | `isSameJsonAs($value)` | Structural JSON equality. |
| `Is::containingJson($value)` | `jsonContains($value)` | Request JSON contains the configured JSON. Extra keys and array elements are allowed. |

`Is::sameJsonObjectAs()`, `isSameJsonAs()`, `Is::containingJson()` and `jsonContains()` accept either a JSON string or a PHP value that is encoded to JSON.

#### Request shortcuts

`A` and the helper functions provide shortcuts for the supported HTTP methods:

| Builder | Helper function |
| --- | --- |
| `A::getRequest()` | `getRequest()` |
| `A::postRequest()` | `postRequest()` |
| `A::putRequest()` | `putRequest()` |
| `A::deleteRequest()` | `deleteRequest()` |
| `A::patchRequest()` | `patchRequest()` |
| `A::headRequest()` | `headRequest()` |
| `A::optionsRequest()` | `optionsRequest()` |
| `A::fetchRequest()` | `fetchRequest()` |
| `A::linkRequest()` | `linkRequest()` |
| `A::queryRequest()` | `queryRequest()` |

`request()` creates an empty conditions builder. `getRequest($url)` and `deleteRequest($url)` also accept an optional URL. `onGetRequest($url)` and `onDeleteRequest($url)` return an `ExpectationBuilder` directly.

`Phiremock::onRequest($method, $url)` is a static shortcut that returns an `ExpectationBuilder` for the given method and URL.

#### JSON path conditions

`andJsonPath()` inspects values inside a JSON request body without requiring the whole body to match:

```php
$phiremockClient->createExpectation(
    Phiremock::on(
        A::postRequest()
            ->andUrl(Is::equalTo('/api/users'))
            ->andJsonPath('user.id', Is::equalTo('123'))
    )->thenRespond(201, 'Created')
);
```

#### JSON containment

Use `andBody(Is::containingJson(...))` or the `jsonContains()` helper to require the request JSON to contain the configured structure. Extra keys and array elements in the request are allowed; configured keys, values and container types must be present:

```php
$phiremockClient->createExpectation(
    Phiremock::on(
        A::postRequest()
            ->andUrl(Is::equalTo('/api/users'))
            ->andBody(jsonContains(['user' => ['roles' => ['admin' => true]]]))
    )->thenRespond(201, 'Created')
);
```

#### Binary request bodies

```php
$phiremockClient->createExpectation(
    Phiremock::on(
        A::postRequest()
            ->andUrl(Is::equalTo('/upload'))
            ->andBinaryBody(Is::equalTo($binaryContents))
    )->thenRespond(204, '')
);
```

### Responses

HTTP responses are built with `Respond::withStatusCode()` or the `respond()` helper:

| Method | Effect |
| --- | --- |
| `andBody($body)` | Sets the response body. |
| `andJsonBody($value)` | Sets a JSON response body. Arrays and objects are encoded to JSON. |
| `andBinaryBody($body)` | Sets a binary response body. |
| `andHeader($name, $value)` | Adds a response header. |
| `andDelayInMillis($milliseconds)` | Delays the response. |
| `andSetScenarioStateTo($state)` | Changes the scenario state after the expectation matches. |

`andSetScenarioStateTo()` requires a scenario name and current state, so combine it with `andScenarioState()` in the request conditions.

`thenRespond($statusCode, $body)` is a shortcut for `then(respond($statusCode)->andBody($body))`.

To proxy the request instead of returning a mocked response, use `Proxy::to()` or the `proxyTo()` helper:

| Builder | Helper function | Effect |
| --- | --- | --- |
| `Proxy::to($url)` | `proxyTo($url)` | Forwards the request to the given URL. |

Both HTTP and proxied responses support `andDelayInMillis()` and `andSetScenarioStateTo()`.

#### JSON responses

```php
$phiremockClient->createExpectation(
    Phiremock::on(getRequest('/api/users/1'))
        ->then(
            respond(200)
                ->andJsonBody(['id' => 1, 'name' => 'potato'])
                ->andHeader('Content-Type', 'application/json')
        )
);
```

Use `andBody()` when the response body is already encoded as a JSON string.

#### Binary responses

```php
$phiremockClient->createExpectation(
    Phiremock::on(getRequest('/image'))
        ->then(
            respond(200)
                ->andBinaryBody($imageContents)
                ->andHeader('Content-Type', 'image/png')
        )
);
```

#### Delayed responses

```php
$phiremockClient->createExpectation(
    Phiremock::on(getRequest('/slow'))
        ->then(
            respond(200)
                ->andBody('slow response')
                ->andDelayInMillis(3000)
        )
);
```

#### Proxied responses

```php
$phiremockClient->createExpectation(
    Phiremock::on(getRequest('/proxy'))
        ->then(proxyTo('https://real.service/some/path'))
);
```

#### Scenario state transitions

```php
$phiremockClient->createExpectation(
    Phiremock::on(
        getRequest('/login')
            ->andScenarioState('login', 'Scenario.START')
    )->then(
        respond(200)
            ->andBody('Welcome')
            ->andSetScenarioStateTo('loggedIn')
    )
);
```

### Listing created expectations

The `listExpectations()` method returns an array of `Expectation` instances containing all the expectations currently configured in Phiremock Server:

```php
<?php
$expectations = $phiremockClient->listExpectations();
```

### Creating expectations from JSON

Use `createExpectationFromJson()` to send an expectation in its JSON form:

```php
<?php
$json = <<<'JSON'
{
    "version": "2",
    "on": {
        "method": { "isSameString": "GET" },
        "url": { "isEqualTo": "/potato" }
    },
    "then": {
        "response": {
            "statusCode": 200,
            "body": "ok"
        }
    }
}
JSON;

$phiremockClient->createExpectationFromJson($json);
```

### Clear all configured expectations

This removes all configured expectations, causing Phiremock Server to return 404 for every request that is not part of the Phiremock API:

```php
<?php
$phiremockClient->clearExpectations();
```

### List requests received by Phiremock

Use `listExecutions()` to get the requests received by Phiremock Server. Each entry is a `stdClass` object with `method`, `url`, `headers`, `cookies` and `body` properties:

```php
<?php
use function Mcustiel\Phiremock\Client\getRequest;
use function Mcustiel\Phiremock\Client\isEqualTo;

$requests = $phiremockClient->listExecutions();
$matchingRequests = $phiremockClient->listExecutions(
    getRequest()->andUrl(isEqualTo('/test'))
);
```

**Note:** Phiremock's API requests are excluded from this list.

### Count requests received by Phiremock

`countExecutions()` returns an integer greater than or equal to `0`:

```php
<?php
use function Mcustiel\Phiremock\Client\getRequest;
use function Mcustiel\Phiremock\Client\isEqualTo;

$count = $phiremockClient->countExecutions();
$matchingCount = $phiremockClient->countExecutions(
    getRequest()->andUrl(isEqualTo('/test'))
);
```

**Note:** Phiremock's API requests are excluded from this count.

### Clear stored requests

`clearRequests()` clears the list of requests stored in Phiremock Server and resets the counter to 0:

```php
<?php
$phiremockClient->clearRequests();
```

`resetRequestsCounter()` is an alias of `clearRequests()`.

### Set scenario state

`setScenarioState()` forces a scenario to have a certain state in Phiremock Server:

```php
<?php
$phiremockClient->setScenarioState('myScenario', 'loginExecuted');
```

### Reset scenario states

`resetScenarios()` resets all scenarios to the initial state (`Scenario.START`):

```php
<?php
$phiremockClient->resetScenarios();
```

### Reset all

`reset()` sets Phiremock Server to its initial state. This causes Phiremock Server to:

1. clear all expectations.
2. clear the stored requests.
3. reset all the scenarios.
4. reload all expectations stored in files.

```php
<?php
$phiremockClient->reset();
```

## Error handling

Methods that change Phiremock state return `void`. `listExpectations()` returns an array of `Expectation` objects, `listExecutions()` returns an array of `stdClass` objects, and `countExecutions()` returns an `int`.

When Phiremock Server returns an unexpected status code or a malformed JSON response, the client throws a `RuntimeException`. Transport failures are reported through the PSR-18 `ClientExceptionInterface`. Invalid domain values, such as an invalid host, an out-of-range port, an invalid scheme or a negative delay, throw `InvalidArgumentException`.

## Appendix

### See also

* Phiremock Server: https://github.com/mcustiel/phiremock-server
* Phiremock Common: https://github.com/mcustiel/phiremock-common
* Phiremock Codeception Module: https://github.com/mcustiel/phiremock-codeception-module
* Examples in tests: https://github.com/mcustiel/phiremock-client/tree/master/tests/acceptance/api

### Contributing

Pull requests are welcome. Please run the tests and the coding standard fixer before submitting a change, and update this documentation when you change the public behavior.

### Development

Clone the repository and install the dependencies:

```bash
composer install
```

Run the unit tests:

```bash
vendor/bin/phpunit
```

Run the acceptance suite:

```bash
vendor/bin/codecept run
```

The complete suite, including the HTTPS acceptance tests, is run by:

```bash
./run-tests.sh
```

`run-tests.sh` generates a self-signed certificate when needed and runs PHPUnit plus the HTTP and HTTPS Codeception suites. CI runs on PHP 8.3 to 8.6 and checks the coding standard with PHP-CS-Fixer.

The project follows the coding standard configured in `.php-cs-fixer.dist.php`. If you have PHP-CS-Fixer installed, run:

```bash
php-cs-fixer fix
```

### Thanks to

* Denis Rudoi ([@drudoi](https://github.com/drudoi))
* Henrik Schmidt ([@mrIncompetent](https://github.com/mrIncompetent))
* Nils Gajsek ([@linslin](https://github.com/linslin))
* Florian Levis ([@Gounlaf](https://github.com/Gounlaf))

And [everyone](https://github.com/mcustiel/phiremock-client/graphs/contributors) who submitted pull requests.

## License

Phiremock Client is released under the GPL-3.0-or-later license. See [LICENSE](LICENSE) for the full text.
