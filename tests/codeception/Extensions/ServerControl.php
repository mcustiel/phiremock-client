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

namespace Mcustiel\Codeception\Extensions;

use Codeception\Event\SuiteEvent;
use Codeception\Events;
use RuntimeException;
use Symfony\Component\Process\Process;

class ServerControl extends \Codeception\Extension
{
    public static $events = [
        Events::SUITE_BEFORE => 'suiteBefore',
        Events::SUITE_AFTER  => 'suiteAfter',
    ];
    protected array $config = [
        'https' => false,
        'host' => 'localhost',
        'port' => 8086,
        'readiness_timeout' => 10,
    ];

    private Process $application;

    public function suiteBefore(SuiteEvent $event)
    {
        $this->writeln('Starting Phiremock server');

        if ($this->isPortOpen()) {
            throw new RuntimeException(
                sprintf(
                    'Port %d is already in use; refusing to run tests against an unknown server.',
                    (int) $this->config['port']
                )
            );
        }

        $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';

        $commandLine = [
            $isWindows ? PHP_BINARY : 'exec',
            './vendor/bin/phiremock',
            '-d',
        ];
        if ($this->config['https']) {
            $commandLine = array_merge(
                $commandLine,
                [
                    '--certificate=' . codecept_data_dir('certificate-cert.pem'),
                    '--certificate-key=' . codecept_data_dir('certificate-key.key'),
                ]
            );
        }

        $commandLine += array_merge(
            $commandLine,
            [
                '>',
                codecept_log_dir('phiremock.log'),
                '2>&1',
            ]
        );

        $this->application = Process::fromShellCommandline(implode(' ', $commandLine));
        $this->writeln($this->application->getCommandLine());
        $this->application->start();
        $this->waitUntilReady();
    }

    public function suiteAfter()
    {
        $this->writeln('Stopping Phiremock server');
        if (!$this->application->isRunning()) {
            return;
        }

        $signal = defined('SIGTERM') ? \SIGTERM : 15;
        $this->application->stop(5, $signal);
        $this->writeln('Phiremock is stopped');
    }

    private function waitUntilReady(): void
    {
        $deadline = microtime(true) + (float) $this->config['readiness_timeout'];

        while (microtime(true) < $deadline) {
            if (!$this->application->isRunning()) {
                throw new RuntimeException(
                    'Phiremock server exited before becoming ready.' . $this->readServerLog()
                );
            }

            if ($this->isPortOpen()) {
                return;
            }

            usleep(100000);
        }

        throw new RuntimeException(
            sprintf(
                'Phiremock server did not become ready on %s:%d within %s seconds.%s',
                (string) $this->config['host'],
                (int) $this->config['port'],
                (string) $this->config['readiness_timeout'],
                $this->readServerLog()
            )
        );
    }

    private function isPortOpen(): bool
    {
        $socket = @fsockopen(
            (string) $this->config['host'],
            (int) $this->config['port'],
            $errorNumber,
            $errorMessage,
            0.2
        );

        if (!is_resource($socket)) {
            return false;
        }

        fclose($socket);

        return true;
    }

    private function readServerLog(): string
    {
        $logFile = codecept_log_dir('phiremock.log');
        if (!is_file($logFile)) {
            return '';
        }

        $log = (string) file_get_contents($logFile);

        return PHP_EOL . '--- phiremock.log (tail) ---' . PHP_EOL . substr($log, -4000);
    }
}
