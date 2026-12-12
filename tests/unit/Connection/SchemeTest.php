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
use Mcustiel\Phiremock\Client\Connection\Scheme;
use PHPUnit\Framework\TestCase;

class SchemeTest extends TestCase
{
    public function testCreatesHttpAndHttpsSchemes(): void
    {
        $this->assertSame('http', Scheme::createHttp()->asString());
        $this->assertSame('https', Scheme::createHttps()->asString());
        $this->assertSame('http', (new Scheme('http'))->asString());
        $this->assertSame('https', (new Scheme('https'))->asString());
    }

    public function testRejectsUnsupportedSchemes(): void
    {
        foreach (['ftp', 'HTTP', ''] as $scheme) {
            try {
                new Scheme($scheme);
                $this->fail(sprintf('Expected scheme "%s" to be rejected', $scheme));
            } catch (InvalidArgumentException $exception) {
                $this->assertSame(sprintf('Invalid scheme %s', $scheme), $exception->getMessage());
            }
        }
    }
}
