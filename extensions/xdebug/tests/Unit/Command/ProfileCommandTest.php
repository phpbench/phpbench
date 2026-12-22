<?php

/*
 * This file is part of the PHPBench package
 *
 * (c) Daniel Leech <daniel@dantleech.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 */

namespace PhpBench\Extensions\XDebug\Tests\Unit\Command;

use DTL\Invoke\Invoke;
use PhpBench\Benchmark\RunnerConfig;
use PhpBench\Console\Command\Handler\RunnerHandler;
use PhpBench\Executor\ExecutionContext;
use PhpBench\Extensions\XDebug\Command\Handler\OutputDirHandler;
use PhpBench\Extensions\XDebug\Command\ProfileCommand;
use PhpBench\Extensions\XDebug\XDebugUtil;
use PhpBench\Model\Suite;
use PhpBench\Remote\ProcessFactory;
use PhpBench\Remote\ProcessFactoryInterface;
use PhpBench\Tests\IntegrationTestCase;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Process\Process;

class ProfileCommandTest extends IntegrationTestCase
{
    protected function setUp(): void
    {
        $this->workspace()->reset();
    }

    /**
     * The GUI is closed by the user, it should not be killed by a timeout.
     */
    public function testGuiDoesNotTimeout(): void
    {
        $xdebugUtil = new XDebugUtil('3.1.2', false);
        $context = Invoke::new(ExecutionContext::class, [
            'className' => 'FoobarBench',
            'classPath' => '/foobar',
            'methodName' => 'benchFoobar',
        ]);
        $profile = $this->workspace()->path($xdebugUtil->filenameFromContext($context, '.cachegrind'));
        $this->workspace()->put(basename($profile), '');

        $runnerHandler = $this->createMock(RunnerHandler::class);
        $runnerHandler->expects($this->once())->method('runFromInput')->willReturnCallback(
            function (InputInterface $input, OutputInterface $output, RunnerConfig $config) use ($context): Suite {
                $config->getExecutor()['callback']($context);

                return $this->createMock(Suite::class);
            }
        );

        $processFactory = new class () implements ProcessFactoryInterface {
            /** @var list<Process> */
            public array $processes = [];

            public function create(string $commandLine, ?float $timeout = null): Process
            {
                return $this->processes[] = (new ProcessFactory())->create($commandLine, $timeout);
            }
        };

        $tester = new CommandTester(new ProfileCommand(
            $runnerHandler,
            new OutputDirHandler($this->workspace()->path(), $this->workspace()->path()),
            $xdebugUtil,
            $processFactory
        ));
        $tester->execute(['--gui' => true, '--gui-bin' => 'echo']);

        $tester->assertCommandIsSuccessful();
        self::assertCount(1, $processFactory->processes);
        self::assertStringContainsString($profile, $processFactory->processes[0]->getOutput());
        self::assertNull($processFactory->processes[0]->getTimeout());
    }
}
