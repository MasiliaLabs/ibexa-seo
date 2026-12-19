<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Command;

use InvalidArgumentException;
use Masilia\Contracts\IbexaSeo\Settings\SettingsFile;
use Masilia\Contracts\IbexaSeo\Settings\SiteSettings;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Reads what {@see ExportSettingsCommand} wrote. Everything is checked before anything is written: one invalid value and nothing changes.
 *
 * @internal
 */
#[AsCommand(name: 'masilia:seo:import', description: 'Sets the SEO settings of a site from a file written by masilia:seo:export')]
final class ImportSettingsCommand extends Command
{
    public function __construct(private readonly SiteRegistry $sites, private readonly SiteSettings $settings)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::REQUIRED, 'The JSON file')
            ->addOption('site', null, InputOption::VALUE_REQUIRED, 'Site to import into (default: the site named in the file)')
            ->addOption('merge', null, InputOption::VALUE_NONE, 'Keep the settings the file does not mention (by default they are forgotten: the site ends up as the file says)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Check the file and say what would change, write nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $path = (string) $input->getArgument('file');
        $json = is_readable($path) ? file_get_contents($path) : false;
        if (false === $json) {
            $io->error(sprintf('Cannot read "%s".', $path));

            return Command::FAILURE;
        }

        try {
            $file = SettingsFile::decode($json);
            $identifier = \is_string($input->getOption('site')) && '' !== $input->getOption('site') ? $input->getOption('site') : $file['site'];
            if (!$this->sites->find($identifier) instanceof Site) {
                throw new InvalidArgumentException(sprintf('There is no site "%s" in the registry (use --site to import into another).', $identifier));
            }

            $values = $file['settings'];
            if (true !== $input->getOption('merge')) {
                // What the file does not say is forgotten: null stands for "forget this key".
                foreach (array_keys($this->settings->forSite($identifier)) as $key) {
                    $values[$key] ??= null;
                }
            }
            $this->settings->validate($values);
        } catch (InvalidArgumentException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $set = array_keys(array_filter($values, static fn (mixed $value): bool => null !== $value));
        $forgotten = array_keys(array_filter($values, static fn (mixed $value): bool => null === $value));
        $io->writeln(sprintf('Site "%s": %d set (%s), %d forgotten (%s).', $identifier, \count($set), implode(', ', $set), \count($forgotten), implode(', ', $forgotten)));
        if (true === $input->getOption('dry-run')) {
            $io->note('Dry run: nothing was written.');

            return Command::SUCCESS;
        }

        $this->settings->save($identifier, $values);
        $io->success('SEO settings imported.');

        return Command::SUCCESS;
    }
}
