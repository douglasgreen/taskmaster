<?php

declare(strict_types=1);

namespace DouglasGreen\TaskMaster\Command;

use Closure;
use DouglasGreen\TaskMaster\Persistence\RecurringTaskRepository;
use PDO;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'search', description: 'Search for tasks')]
final class SearchCommand extends Command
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
            ->addArgument('term', InputArgument::OPTIONAL, 'Term to search for')
            ->addOption('term', null, InputOption::VALUE_REQUIRED, 'Term to search for');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $term = $input->getOption('term') ?? $input->getArgument('term');

        if (!is_string($term) || $term === '') {
            throw new InvalidArgumentException(
                'The search term is required. Use --term=<term> or pass it as an argument.',
            );
        }

        $recurringTaskRepo = new RecurringTaskRepository(($this->pdoFactory)());
        $rows = $recurringTaskRepo->search($term);

        foreach ($rows as $row) {
            $output->writeln(sprintf('Task Name: %s', (string) $row['title']));

            if (($row['details'] ?? '') !== '') {
                $output->writeln(sprintf('Task URL: %s', (string) $row['details']));
            }

            if ($row['recur_start'] !== null) {
                $output->writeln(sprintf('Recur Start: %s', (string) $row['recur_start']));
            }

            if ($row['recur_end'] !== null) {
                $output->writeln(sprintf('Recur End: %s', (string) $row['recur_end']));
            }

            if ($row['days_of_year'] !== null) {
                $output->writeln('Days of Year: ' . str_replace('|', ', ', (string) $row['days_of_year']));
            }

            if ($row['days_of_month'] !== null) {
                $output->writeln('Days of Month: ' . str_replace('|', ', ', (string) $row['days_of_month']));
            }

            if ($row['days_of_week'] !== null) {
                $output->writeln('Days of Week: ' . str_replace('|', ', ', (string) $row['days_of_week']));
            }

            if ($row['time_of_day'] !== null) {
                $output->writeln('Times of Day: ' . str_replace('|', ', ', (string) $row['time_of_day']));
            }

            if ($row['last_reminded_at'] !== null) {
                $output->writeln('Last Date Reminded: ' . (string) $row['last_reminded_at']);
            }

            $output->writeln('---------------------------------------');
        }

        return Command::SUCCESS;
    }
}
