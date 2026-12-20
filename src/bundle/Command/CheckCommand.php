<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Command;

use Masilia\Contracts\IbexaSeo\Check\Checker;
use Masilia\Contracts\IbexaSeo\Check\Finding;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'masilia:seo:check', description: 'Checks the SEO tables, the stored metas and the patterns of the content types')]
final class CheckCommand extends Command
{
    public function __construct(private readonly Checker $checker)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('fix', null, InputOption::VALUE_NONE, 'Delete the rows of metas whose field does not exist any more');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $failed = false;

        foreach ($this->checker->check((bool) $input->getOption('fix')) as $finding) {
            match ($finding->level) {
                Finding::ERROR => $io->error($finding->message),
                Finding::WARNING => $io->warning($finding->message),
                Finding::FIXED => $io->success($finding->message),
                default => $io->note($finding->message),
            };
            $failed = $failed || \in_array($finding->level, [Finding::ERROR, Finding::WARNING], true);
        }

        return $failed ? Command::FAILURE : Command::SUCCESS;
    }
}
