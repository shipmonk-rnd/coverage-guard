<?php declare(strict_types = 1);

namespace ShipMonk\CoverageGuard\Cli;

use LogicException;
use ReflectionException;
use ReflectionMethod;
use ShipMonk\CoverageGuard\Command\Command;
use ShipMonk\CoverageGuard\Printer;
use function implode;
use function str_pad;
use function str_repeat;

final class HelpRenderer
{

    private const INDENT = '  ';
    private const OPTION_PADDING = 25;

    public function __construct(
        private readonly ParameterResolver $parameterResolver,
    )
    {
    }

    public function renderCommandHelp(
        Command $command,
        Printer $printer,
    ): void
    {
        $invokeMethod = $this->getInvokeMethod($command);
        $arguments = $this->parameterResolver->getArgumentDefinitions($invokeMethod);
        $options = $this->parameterResolver->getOptionDefinitions($invokeMethod);

        $printer->printLine("<bold>{$command->getDescription()}</bold>");
        $printer->printLine('');
        $printer->printLine('<bold>Usage:</bold>');

        $usageParts = ['vendor/bin/coverage-guard', $command->getName()];

        foreach ($arguments as $arg) {
            if ($arg->variadic) {
                $usageParts[] = "<{$arg->name}1>";
                $usageParts[] = "[<{$arg->name}2> ...]";
            } else {
                $usageParts[] = "<{$arg->name}>";
            }
        }

        if ($options !== []) {
            $usageParts[] = '[options]';
        }

        $printer->printLine(self::INDENT . implode(' ', $usageParts));
        $printer->printLine('');

        if ($arguments !== []) {
            $printer->printLine('<bold>Arguments:</bold>');
            foreach ($arguments as $argument) {
                $argName = $argument->name;
                $printer->printLine(self::INDENT . "<green>{$argName}</green>");
                $printer->printLine(str_repeat(self::INDENT, 2) . $argument->description);
            }
            $printer->printLine('');
        }

        if ($options !== []) {
            $printer->printLine('<bold>Options:</bold>');
            foreach ($options as $opt) {
                $optStr = $opt->acceptsValue ? "--{$opt->name} <value>" : "--{$opt->name}";
                $optStrPadded = str_pad($optStr, self::OPTION_PADDING);
                $description = $opt->isRequired ? "{$opt->description} <bold>(required)</bold>" : $opt->description;
                $printer->printLine(self::INDENT . "<green>{$optStrPadded}</green>{$description}");
            }
            $printer->printLine('');
        }

        $printer->printLine('<bold>Global options:</bold>');
        foreach (CommandRunner::GLOBAL_OPTIONS as $name => $description) {
            $optStr = "--{$name}";
            $optStrPadded = str_pad($optStr, 19);
            $printer->printLine(self::INDENT . "<green>{$optStrPadded}</green>{$description}");
        }
    }

    public function renderGeneralHelp(
        CommandRegistry $registry,
        Printer $printer,
    ): void
    {
        $printer->printLine('<bold>PHP Code Coverage Guard</bold>');
        $printer->printLine('');
        $printer->printLine('<bold>Usage:</bold>');
        $printer->printLine(self::INDENT . 'vendor/bin/coverage-guard <command> [arguments] [options]');
        $printer->printLine('');
        $printer->printLine('<bold>Available commands:</bold>');

        foreach ($registry->getAllCommands() as $command) {
            $namePadded = str_pad($command->getName(), 20);
            $printer->printLine(self::INDENT . "<green>{$namePadded}</green>{$command->getDescription()}");
        }

        $printer->printLine('');
        $printer->printLine('<bold>Global options:</bold>');
        foreach (CommandRunner::GLOBAL_OPTIONS as $name => $description) {
            $optStr = "--{$name}";
            $optStrPadded = str_pad($optStr, 19);
            $printer->printLine(self::INDENT . "<green>{$optStrPadded}</green>{$description}");
        }
        $printer->printLine('');
        $printer->printLine('Run "vendor/bin/coverage-guard <command> --help" for more information on a specific command.');
    }

    private function getInvokeMethod(Command $command): ReflectionMethod
    {
        try {
            return new ReflectionMethod($command, '__invoke');
        } catch (ReflectionException $e) {
            throw new LogicException('Could not get reflection for __invoke() method', 0, $e);
        }
    }

}
