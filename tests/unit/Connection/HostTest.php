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

namespace Mcustiel\Phiremock\Client\Tests\Unit\Connection;

use InvalidArgumentException;
use Mcustiel\Phiremock\Client\Connection\Host;
use PHPUnit\Framework\TestCase;

class HostTest extends TestCase
{
    public function testAcceptsHostnamesAndIpAddresses(): void
    {
        $this->assertSame('example.test', (new Host('example.test'))->asString());
        $this->assertSame('127.0.0.1', (new Host('127.0.0.1'))->asString());
        $this->assertSame('localhost', Host::createLocalhost()->asString());
    }

    public function testInvalidHostMessageIncludesTheOffendingValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid host: bad host!!');

        new Host('bad host!!');
    }
}
