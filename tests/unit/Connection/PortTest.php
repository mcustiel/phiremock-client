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
use Mcustiel\Phiremock\Client\Connection\Port;
use PHPUnit\Framework\TestCase;

class PortTest extends TestCase
{
    public function testAcceptsSupportedBoundaryPorts(): void
    {
        $this->assertSame(1, (new Port(1))->asInt());
        $this->assertSame(65535, (new Port(65535))->asInt());
    }

    public function testRejectsZero(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid port number: 0');

        new Port(0);
    }

    public function testRejectsNegativePorts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid port number: -1');

        new Port(-1);
    }

    public function testRejectsPortsAboveTheMaximum(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid port number: 65536');

        new Port(65536);
    }
}
