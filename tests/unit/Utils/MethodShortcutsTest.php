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

use Mcustiel\Phiremock\Client\Phiremock;
use Mcustiel\Phiremock\Client\Utils\A;
use Mcustiel\Phiremock\Client\Utils\ConditionsBuilder;
use Mcustiel\Phiremock\Client\Utils\Is;
use Mcustiel\Phiremock\Domain\Condition\Matchers\CaseInsensitiveEquals;
use Mcustiel\Phiremock\Domain\Condition\Matchers\Contains;
use Mcustiel\Phiremock\Domain\Condition\Matchers\Equals;
use Mcustiel\Phiremock\Domain\Condition\Matchers\JsonContains;
use Mcustiel\Phiremock\Domain\Condition\Matchers\JsonEquals;
use Mcustiel\Phiremock\Domain\Condition\Matchers\RegExp;
use Mcustiel\Phiremock\Domain\Http\MethodsEnum;
use PHPUnit\Framework\TestCase;
use function Mcustiel\Phiremock\Client\contains;
use function Mcustiel\Phiremock\Client\deleteRequest;
use function Mcustiel\Phiremock\Client\getRequest;
use function Mcustiel\Phiremock\Client\headRequest;
use function Mcustiel\Phiremock\Client\isEqualTo;
use function Mcustiel\Phiremock\Client\isSameJsonAs;
use function Mcustiel\Phiremock\Client\isSameStringAs;
use function Mcustiel\Phiremock\Client\jsonContains;
use function Mcustiel\Phiremock\Client\linkRequest;
use function Mcustiel\Phiremock\Client\matchesRegex;
use function Mcustiel\Phiremock\Client\onDeleteRequest;
use function Mcustiel\Phiremock\Client\onGetRequest;
use function Mcustiel\Phiremock\Client\optionsRequest;
use function Mcustiel\Phiremock\Client\patchRequest;
use function Mcustiel\Phiremock\Client\postRequest;
use function Mcustiel\Phiremock\Client\putRequest;
use function Mcustiel\Phiremock\Client\queryRequest;
use function Mcustiel\Phiremock\Client\request;

class MethodShortcutsTest extends TestCase
{
    public function testClassShortcutsCreateTheExpectedMethods(): void
    {
        $shortcuts = [
            MethodsEnum::GET => A::getRequest(),
            MethodsEnum::POST => A::postRequest(),
            MethodsEnum::PUT => A::putRequest(),
            MethodsEnum::DELETE => A::deleteRequest(),
            MethodsEnum::PATCH => A::patchRequest(),
            MethodsEnum::HEAD => A::headRequest(),
            MethodsEnum::OPTIONS => A::optionsRequest(),
            MethodsEnum::FETCH => A::fetchRequest(),
            MethodsEnum::LINK => A::linkRequest(),
            MethodsEnum::QUERY => A::queryRequest(),
        ];

        foreach ($shortcuts as $expectedMethod => $shortcut) {
            $conditions = $shortcut->build()->getRequestConditions();

            $this->assertNotNull($conditions->getMethod());
            $this->assertSame($expectedMethod, $conditions->getMethod()->getValue()->asString());
        }
    }

    public function testFunctionShortcutsCreateTheExpectedMethods(): void
    {
        $shortcuts = [
            MethodsEnum::GET => getRequest(),
            MethodsEnum::POST => postRequest(),
            MethodsEnum::PUT => putRequest(),
            MethodsEnum::DELETE => deleteRequest(),
            MethodsEnum::PATCH => patchRequest(),
            MethodsEnum::HEAD => headRequest(),
            MethodsEnum::OPTIONS => optionsRequest(),
            MethodsEnum::FETCH => \Mcustiel\Phiremock\Client\fetchRequest(),
            MethodsEnum::LINK => linkRequest(),
            MethodsEnum::QUERY => queryRequest(),
        ];

        foreach ($shortcuts as $expectedMethod => $shortcut) {
            $conditions = $shortcut->build()->getRequestConditions();

            $this->assertSame($expectedMethod, $conditions->getMethod()->getValue()->asString());
        }
    }

    public function testUrlShortcutsSetTheUrl(): void
    {
        $shortcuts = [
            '/potato' => getRequest('/potato'),
            '/tomato' => deleteRequest('/tomato'),
        ];

        foreach ($shortcuts as $expectedUrl => $shortcut) {
            $conditions = $shortcut->build()->getRequestConditions();

            $this->assertNotNull($conditions->getUrl());
            $this->assertSame($expectedUrl, $conditions->getUrl()->getValue()->asString());
        }
    }

    public function testNoUrlIsSetWhenItIsNotSupplied(): void
    {
        $this->assertNull(getRequest()->build()->getRequestConditions()->getUrl());
        $this->assertNull(deleteRequest()->build()->getRequestConditions()->getUrl());
        $this->assertNull(request()->build()->getRequestConditions()->getMethod());
    }

    public function testExpectationShortcutsKeepMethodAndUrl(): void
    {
        $getExpectation = onGetRequest('/potato')->thenRespond(200, 'ok');
        $deleteExpectation = onDeleteRequest('/tomato')->thenRespond(204, '');
        $onRequestExpectation = Phiremock::onRequest(MethodsEnum::PATCH, '/banana')->thenRespond(200, 'ok');

        $this->assertSame(
            MethodsEnum::GET,
            $getExpectation->getRequest()->getMethod()->getValue()->asString()
        );
        $this->assertSame(
            '/potato',
            $getExpectation->getRequest()->getUrl()->getValue()->asString()
        );
        $this->assertSame(
            MethodsEnum::DELETE,
            $deleteExpectation->getRequest()->getMethod()->getValue()->asString()
        );
        $this->assertSame(
            MethodsEnum::PATCH,
            $onRequestExpectation->getRequest()->getMethod()->getValue()->asString()
        );
        $this->assertSame(
            '/banana',
            $onRequestExpectation->getRequest()->getUrl()->getValue()->asString()
        );
    }

    public function testMatcherShortcutsReturnTheExpectedMatcherTypes(): void
    {
        $this->assertInstanceOf(Equals::class, Is::equalTo('potato'));
        $this->assertInstanceOf(RegExp::class, Is::matching('/potato/'));
        $this->assertInstanceOf(CaseInsensitiveEquals::class, Is::sameStringAs('potato'));
        $this->assertInstanceOf(Contains::class, Is::containing('potato'));
        $this->assertInstanceOf(JsonEquals::class, Is::sameJsonObjectAs(['potato' => true]));
        $this->assertInstanceOf(JsonContains::class, Is::containingJson(['potato' => true]));

        $this->assertInstanceOf(Equals::class, isEqualTo('potato'));
        $this->assertInstanceOf(RegExp::class, matchesRegex('/potato/'));
        $this->assertInstanceOf(CaseInsensitiveEquals::class, isSameStringAs('potato'));
        $this->assertInstanceOf(Contains::class, contains('potato'));
        $this->assertInstanceOf(JsonEquals::class, isSameJsonAs(['potato' => true]));
        $this->assertInstanceOf(JsonContains::class, jsonContains(['potato' => true]));
    }

    public function testJsonContainsMatchersKeepTheConfiguredJson(): void
    {
        $arrayMatcher = Is::containingJson(['potato' => true]);
        $stringMatcher = jsonContains('{"potato":true}');

        $this->assertSame(
            ['potato' => true],
            json_decode($arrayMatcher->getCheckValue()->asString(), true)
        );
        $this->assertSame(
            ['potato' => true],
            json_decode($stringMatcher->getCheckValue()->asString(), true)
        );
    }

    public function testConditionsBuilderCreateKeepsTheSuppliedMethodAndUrl(): void
    {
        $conditions = ConditionsBuilder::create(MethodsEnum::PUT, '/potato')
            ->build()
            ->getRequestConditions();

        $this->assertSame(MethodsEnum::PUT, $conditions->getMethod()->getValue()->asString());
        $this->assertSame('/potato', $conditions->getUrl()->getValue()->asString());
    }
}
