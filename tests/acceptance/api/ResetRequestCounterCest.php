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

class ResetRequestCounterCest
{
    use PhiremockApiTestHelper;

    public function countsRequestsBasedInDefinition(ApiTester $I)
    {
        $I->assertSame(0, $this->_getPhiremockClient()->countExecutions(getRequest()));
        $I->sendGet('/tomato');
        $I->assertSame(1, $this->_getPhiremockClient()->countExecutions(getRequest()));
        $I->assertSame(0, $this->_getPhiremockClient()->countExecutions(postRequest()));
        $this->_getPhiremockClient()->resetRequestsCounter();
        $I->assertSame(0, $this->_getPhiremockClient()->countExecutions(getRequest()));
    }

    public function clearRequestsClearsStoredRequestsAndCounter(ApiTester $I)
    {
        $I->sendGet('/tomato');
        $I->assertCount(1, $this->_getPhiremockClient()->listExecutions(getRequest()));

        $this->_getPhiremockClient()->clearRequests();

        $I->assertEmpty($this->_getPhiremockClient()->listExecutions(getRequest()));
        $I->assertSame(0, $this->_getPhiremockClient()->countExecutions());
    }
}
