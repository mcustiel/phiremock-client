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

use Mcustiel\Phiremock\Client\Utils\Is;
use Mcustiel\Phiremock\Client\Utils\Respond;
use Mcustiel\Phiremock\Domain\BinaryInfo;
use Mcustiel\Phiremock\Domain\Condition\Conditions\BinaryBodyCondition;
use Mcustiel\Phiremock\Domain\Http\BinaryBody;
use Mcustiel\Phiremock\Domain\HttpResponse;
use PHPUnit\Framework\TestCase;
use function Mcustiel\Phiremock\Client\request;

class BinaryBodyBuildersTest extends TestCase
{
    public function testResponseBuilderCreatesABinaryBody(): void
    {
        $response = Respond::withStatusCode(200)
            ->andBinaryBody('potato')
            ->build();

        $this->assertInstanceOf(HttpResponse::class, $response);
        $this->assertInstanceOf(BinaryBody::class, $response->getBody());
        $this->assertFalse($response->getBody()->isTextBody());
        $this->assertSame(
            BinaryInfo::BINARY_BODY_PREFIX . base64_encode('potato'),
            $response->getBody()->asString()
        );
    }

    public function testRequestConditionsBuilderCreatesABinaryBodyCondition(): void
    {
        $conditions = request()
            ->andBinaryBody(Is::equalTo('potato'))
            ->build()
            ->getRequestConditions();

        $this->assertInstanceOf(BinaryBodyCondition::class, $conditions->getBody());
        $this->assertSame('potato', $conditions->getBody()->getValue()->asString());
    }
}
