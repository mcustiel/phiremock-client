<?php

/**
 * This file is part of phiremock-codeception-extension.
 *
 * phiremock-codeception-extension is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * phiremock-codeception-extension is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with phiremock-codeception-extension.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace Mcustiel\Phiremock\Client\Tests\Acceptance;

use ApiTester;
use function Mcustiel\Phiremock\Client\getRequest;
use function Mcustiel\Phiremock\Client\postRequest;

class ListExecutionsCest
{
    use PhiremockApiTestHelper;

    public function listsRequestsBasedInDefinition(ApiTester $I)
    {
        $I->assertEmpty($this->_getPhiremockClient()->listExecutions(getRequest()));
        $I->sendGet('/tomato');
        $requests = $this->_getPhiremockClient()->listExecutions(getRequest());
        $I->assertCount(1, $requests);
        $I->assertSame('GET', $requests[0]->method);
        $I->assertSame($I->getPhiremockScheme() . '://localhost:8086/tomato', $requests[0]->url);
        $I->assertSame('', $requests[0]->body);
        $I->assertEmpty($this->_getPhiremockClient()->listExecutions(postRequest()));
    }

    public function countsAllRequests(ApiTester $I)
    {
        $I->assertEmpty($this->_getPhiremockClient()->listExecutions());
        $I->sendGet('/tomato');
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/potato', ['banana' => 'coconut']);

        $requests = $this->_getPhiremockClient()->listExecutions(getRequest());
        $I->assertCount(1, $requests);
        $I->assertSame('GET', $requests[0]->method);
        $I->assertSame($I->getPhiremockScheme() . '://localhost:8086/tomato', $requests[0]->url);
        $I->assertSame('', $requests[0]->body);

        $requests = $this->_getPhiremockClient()->listExecutions(postRequest());
        $I->assertCount(1, $requests);
        $I->assertSame('POST', $requests[0]->method);
        $I->assertSame($I->getPhiremockScheme() . '://localhost:8086/potato', $requests[0]->url);
        $I->assertSame('{"banana":"coconut"}', $requests[0]->body);
        $I->assertSame(['application/json'], $requests[0]->headers->{'Content-Type'});

        $requests = $this->_getPhiremockClient()->listExecutions();
        $I->assertCount(2, $requests);
        $I->assertSame(['GET', 'POST'], [$requests[0]->method, $requests[1]->method]);
    }
}
