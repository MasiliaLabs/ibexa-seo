<?php

/**
 * NovaeZSEOBundle AddNovaSEOMetasFieldTypeCommand.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Bundle\IbexaSeo\Command;

use Ibexa\Contracts\Core\Repository\Repository;
use Ibexa\Contracts\Core\Repository\UserService;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Masilia\Contracts\IbexaSeo\Install\ContentTypeFinder;
use Masilia\Contracts\IbexaSeo\Install\FieldInstaller;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Style\SymfonyStyle;

#[\Symfony\Component\Console\Attribute\AsCommand(name: 'nova_ezseo:addnovaseometasfieldtype', description: 'Add the novaseometas FieldType to Content Types', help: <<<'TXT'
The command <info>%command.name%</info> add the FieldType 'novaseometas'.
You can select the Content Type via the <info>identifier</info>, <info>identifiers</info>,
<info>group_identifier</info> option.
    - Identifier will be: <comment>%masilia_ibexa_seo.default.fieldtype_metas_identifier%</comment>
    - Name will be: <comment>Metas</comment>
    - Category will be: <comment>SEO</comment>
TXT)]
class AddNovaSEOMetasFieldTypeCommand extends Command
{
    public function __construct(
        private readonly ConfigResolverInterface $configResolver,
        private readonly Repository $repository,
        private readonly UserService $userService,
        private readonly FieldInstaller $fieldInstaller,
        private readonly ContentTypeFinder $contentTypesHelper
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('identifier', null, InputOption::VALUE_REQUIRED, 'a content type identifier')
            ->addOption(
                'identifiers',
                null,
                InputOption::VALUE_REQUIRED,
                'some content types identifier, separated by a comma'
            )
            ->addOption('group_identifier', null, InputOption::VALUE_REQUIRED, 'a content type group identifier');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $contentTypes = [];

        $groupIdentifier = $input->getOption('group_identifier');
        if (is_string($groupIdentifier) && '' !== $groupIdentifier) {
            $contentTypes = $this->contentTypesHelper->getContentTypesByGroup($groupIdentifier);
        }

        $identifiers = $input->getOption('identifiers');
        if (is_array($identifiers) && [] !== $identifiers) {
            $contentTypes = $this->contentTypesHelper->getContentTypesByIdentifier($identifiers);
        }

        $identifier = $input->getOption('identifier');
        if (is_string($identifier) && '' !== $identifier) {
            $contentTypes = $this->contentTypesHelper->getContentTypesByIdentifier($identifier);
        }

        $output->writeln('<info>Selected Content Type:</info>');
        foreach ($contentTypes as $listed) {
            /* @var ContentType $listed */
            $output->writeln("\t- {$listed->getName($listed->mainLanguageCode)}");
        }
        /** @var QuestionHelper $helper */
        $helper = $this->getHelper('question');
        $question = new ConfirmationQuestion(
            "\n<question>Are you sure you want to add novaseometas all these Content Type?</question>[yes]",
            true
        );

        if (true !== $helper->ask($input, $output, $question)) {
            $io->success('Nothing to do.');

            return \Symfony\Component\Console\Command\Command::SUCCESS;
        }

        if (0 === \count($contentTypes)) {
            $io->success('Nothing to do.');

            return \Symfony\Component\Console\Command\Command::SUCCESS;
        }

        $fieldName = $this->configResolver->getParameter('fieldtype_metas_identifier', 'masilia_ibexa_seo');

        foreach ($contentTypes as $contentType) {
            $io->section("Doing {$contentType->getName()}");
            if ($this->fieldInstaller->fieldExists($fieldName, $contentType)) {
                $io->block('Field exists');
                continue;
            }
            if (!$this->fieldInstaller->addToContentType($fieldName, $contentType)) {
                $io->error(
                    sprintf(
                        'There were errors when adding new field to <info>%s</info> ContentType: <error>%s</error>',
                        $contentType->getName($contentType->mainLanguageCode),
                        $this->fieldInstaller->getErrorMessage()
                    )
                );
                continue;
            }
            $io->block('FieldType added.');
        }

        $io->success('Done.');

        return \Symfony\Component\Console\Command\Command::SUCCESS;
    }

    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        $io = new SymfonyStyle($input, $output);
        $io->comment('Switching to Admin');

        $this->repository->getPermissionResolver()->setCurrentUserReference(
            $this->userService->loadUser(
                $this->configResolver->getParameter('admin_user_id', 'novactive.novaseobundle')
            )
        );
    }
}
