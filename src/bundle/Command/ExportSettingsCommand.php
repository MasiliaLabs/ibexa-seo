<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Command;

use Masilia\Contracts\IbexaSeo\Settings\SettingsFile;
use Masilia\Contracts\IbexaSeo\Settings\SiteSettings;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * What an editor set for a site in one environment, as a file that {@see ImportSettingsCommand} reads in another.
 *
 * @internal
 */
#[AsCommand(name: 'masilia:seo:export', description: 'Writes the SEO settings of a site to a JSON file (or to the output)')]
final class ExportSettingsCommand extends Command
{
    public function __construct(private readonly SiteRegistry $sites, private readonly SiteSettings $settings)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('site', InputArgument::REQUIRED, 'Identifier of the site')
            ->addArgument('file', InputArgument::OPTIONAL, 'File to write; the output when omitted');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $identifier = (string) $input->getArgument('site');
        if (!$this->sites->find($identifier) instanceof \Masilia\Contracts\IbexaSites\Site) {
            $io->error(sprintf('There is no site "%s" in the registry.', $identifier));

            return Command::FAILURE;
        }

        $json = SettingsFile::encode($identifier, $this->settings->forSite($identifier));
        $file = $input->getArgument('file');
        if (!\is_string($file) || '' === $file) {
            $output->writeln($json);

            return Command::SUCCESS;
        }
        if (false === file_put_contents($file, $json."\n")) {
            $io->error(sprintf('Cannot write "%s".', $file));

            return Command::FAILURE;
        }
        $io->success(sprintf('SEO settings of "%s" written to %s.', $identifier, $file));

        return Command::SUCCESS;
    }
}
