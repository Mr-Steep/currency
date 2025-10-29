<?php

namespace App\Command;

use App\Service\CurrencyRateSynchronizer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

#[AsCommand(
    name: 'app:currency:rates:update',
    description: 'Fetch and store the latest currency exchange rates.',
)]
final class CurrencyRatesUpdateCommand extends Command
{
    public function __construct(
        private readonly CurrencyRateSynchronizer $synchronizer,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $count = $this->synchronizer->sync();
        } catch (Throwable $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf('Currency rates updated successfully (%d records).', $count));

        return Command::SUCCESS;
    }
}

