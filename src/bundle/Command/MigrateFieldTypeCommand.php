<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Command;

use Masilia\Contracts\IbexaSeo\Install\FieldTypeMover;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'masilia:seo:migrate-field-type', description: 'Moves the SEO metas from the field type novaseometas to masilia_seo_metas (dry run unless --force)')]
final class MigrateFieldTypeCommand extends Command
{
    public function __construct(private readonly FieldTypeMover $mover)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('force', null, InputOption::VALUE_NONE, 'Write the change (without it the command only counts what it would change)')
            ->addOption('reverse', null, InputOption::VALUE_NONE, 'Go back: every field of the type masilia_seo_metas goes to novaseometas, including those that always had it');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $reverse = (bool) $input->getOption('reverse');
        $from = $reverse ? FieldTypeMover::NEW_IDENTIFIER : FieldTypeMover::OLD_IDENTIFIER;
        $to = $reverse ? FieldTypeMover::OLD_IDENTIFIER : FieldTypeMover::NEW_IDENTIFIER;

        $pending = $this->mover->pending($from, $to);
        if (0 === $pending->total()) {
            $io->success(sprintf('No field definition and no value uses "%s": nothing to move.', $from));

            return Command::SUCCESS;
        }
        $io->table(['', sprintf('"%s" to "%s"', $from, $to)], [['Field definitions of the content types', $pending->definitions], ['Values of the contents', $pending->fields]]);

        if (true !== $input->getOption('force')) {
            $io->note('Dry run: nothing was written. Back up the database, then run the command again with --force.');

            return Command::SUCCESS;
        }

        $moved = $this->mover->move($from, $to);
        $io->success(sprintf('Moved %d field definition(s) and %d value(s) to "%s".', $moved->definitions, $moved->fields, $to));
        $io->warning('Clear the caches, the content types are cached: php bin/console cache:clear, then cache:pool:clear on the pool of the persistence cache (CACHE_POOL, cache.redis in the IMAL project) and on cache.app.');

        return Command::SUCCESS;
    }
}
