<?php

declare(strict_types=1);

namespace DouglasGreen\TaskMaster\Command;

use Closure;
use DouglasGreen\TaskMaster\Persistence\RecurringTaskRepository;
use DouglasGreen\TaskMaster\Persistence\TaskGroupRepository;
use DouglasGreen\TaskMaster\Persistence\TaskRepository;
use DouglasGreen\TaskMaster\TaskProcessor;
use PDO;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'process', description: 'Process recurring tasks and insert into task list')]
final class ProcessCommand extends Command
{
    /**
     * @param Closure(): PDO $pdoFactory
     */
    public function __construct(private readonly Closure $pdoFactory)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $pdo = ($this->pdoFactory)();

        $taskProcessor = new TaskProcessor(
            new RecurringTaskRepository($pdo),
            new TaskRepository($pdo),
            new TaskGroupRepository($pdo),
        );
        $taskProcessor->processTasks();

        return Command::SUCCESS;
    }
}
