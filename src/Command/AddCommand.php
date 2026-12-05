<?php

declare(strict_types=1);

namespace DouglasGreen\TaskMaster\Command;

use Closure;
use DateTimeImmutable;
use DouglasGreen\TaskMaster\Persistence\RecurringTaskRepository;
use PDO;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'add', description: 'Add a new task')]
final class AddCommand extends Command
{
    /**
     * @param Closure(): PDO $pdoFactory
     */
    public function __construct(private readonly Closure $pdoFactory)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('name', InputArgument::OPTIONAL, 'Task name')
            ->addOption('name', null, InputOption::VALUE_REQUIRED, 'Task name')
            ->addOption('url', null, InputOption::VALUE_REQUIRED, 'URL for documentation or action')
            ->addOption('start', null, InputOption::VALUE_REQUIRED, 'Recur start date')
            ->addOption('end', null, InputOption::VALUE_REQUIRED, 'Recur end date')
            ->addOption('year', null, InputOption::VALUE_REQUIRED, 'Days of year')
            ->addOption('month', null, InputOption::VALUE_REQUIRED, 'Days of month')
            ->addOption('week', null, InputOption::VALUE_REQUIRED, 'Days of week')
            ->addOption('time', null, InputOption::VALUE_REQUIRED, 'Times of day');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $name = $this->resolveName($input);
        $url = $this->getOptionalString($input, 'url');
        $start = $this->getOptionalDate($input, 'start');
        $end = $this->getOptionalDate($input, 'end');
        $year = $this->getOptionalValue($input, 'year');
        $month = $this->getOptionalValue($input, 'month');
        $week = $this->getOptionalValue($input, 'week');
        $time = $this->getOptionalValue($input, 'time');

        if ($url !== null && filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('Invalid URL: ' . $url);
        }

        $recurringTaskRepo = new RecurringTaskRepository(($this->pdoFactory)());
        $recurringTaskRepo->insert(
            $name,
            $url ?? '',
            $start,
            $end,
            $year,
            $month,
            $week,
            $time,
        );

        $output->writeln('Task added successfully.');

        return Command::SUCCESS;
    }

    private function resolveName(InputInterface $input): string
    {
        $name = $input->getOption('name') ?? $input->getArgument('name');

        if (!is_string($name) || $name === '') {
            throw new InvalidArgumentException(
                'The task name is required. Use --name=<name> or pass it as an argument.',
            );
        }

        return $name;
    }

    private function getOptionalString(InputInterface $input, string $option): ?string
    {
        $value = $input->getOption($option);

        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            throw new InvalidArgumentException(sprintf('The --%s option must be a single value.', $option));
        }

        return $value;
    }

    private function getOptionalValue(InputInterface $input, string $option): ?string
    {
        $value = $this->getOptionalString($input, $option);

        return $value === '' ? null : $value;
    }

    private function getOptionalDate(InputInterface $input, string $option): ?string
    {
        $value = $this->getOptionalString($input, $option);

        if ($value === null) {
            return null;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            throw new InvalidArgumentException('Invalid date format (YYYY-MM-DD): ' . $value);
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Invalid date: ' . $value);
        }

        return $value;
    }
}
