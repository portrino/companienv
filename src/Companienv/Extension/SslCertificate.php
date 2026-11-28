<?php

namespace Companienv\Extension;

use Companienv\Companion;
use Companienv\DotEnv\Block;
use Companienv\DotEnv\Variable;
use Companienv\Extension;
use Symfony\Component\Process\Process;

class SslCertificate implements Extension
{
    /**
     * @var array<string, mixed>
     */
    private array $populatedVariables = [];

    /**
     * {@inheritdoc}
     */
    public function getVariableValue(Companion $companion, Block $block, Variable $variable): ?string
    {
        if (null === ($attribute = $block->getAttribute('ssl-certificate', $variable))) {
            return null;
        }

        if (isset($this->populatedVariables[$variable->getName()])) {
            return $this->populatedVariables[$variable->getName()];
        }

        if (!$companion->askConfirmation(
            sprintf(
                'Variables %s represents an SSL certificate. Do you want to automatically generate them? (y) ',
                implode(
                    ' and ',
                    array_map(
                        static fn(string $variable) => '<comment>' . $variable . '</comment>',
                        $attribute->getVariableNames()
                    )
                )
            )
        )) {
            // Ensure we don't ask anymore for this variable pair
            foreach ($attribute->getVariableNames() as $variableName) {
                $this->populatedVariables[$variableName] = null;
            }

            return null;
        }

        $privateKeyVariableName = $attribute->getVariableNames()[0];
        $certificateVariableName = $attribute->getVariableNames()[1];
        $domainVariableName = $attribute->getVariableNames()[2];
        $currentDomainName = (string)($companion->getDefinedVariablesHash()[$domainVariableName] ?? '');
        $defaultDomainName = $currentDomainName !== '' ? $currentDomainName : (string)$block->getVariable($domainVariableName)?->getValue();
        $domainName = $companion->ask(
            'Enter the domain name for which to generate the self-signed SSL certificate: ' . ($defaultDomainName !== '' ? '(' . $defaultDomainName . ') ' : ''),
            $defaultDomainName
        );
        $privateKeyPath = (string)$block->getVariable($privateKeyVariableName)?->getValue();
        $certificateKeyPath = (string)$block->getVariable($certificateVariableName)?->getValue();

        $fileSystem = $companion->getFileSystem();

        try {
            $companion->spin('Generating the SSL certificate...', static function () use ($fileSystem, $privateKeyPath, $certificateKeyPath, $domainName): void {
                (new Process([
                    'openssl', 'req', '-x509', '-nodes', '-days', '3650', '-newkey', 'rsa:2048', '-keyout', $fileSystem->realpath($privateKeyPath), '-out', $fileSystem->realpath($certificateKeyPath), '-subj', '/C=SS/ST=SS/L=SelfSignedCity/O=SelfSignedOrg/CN=' . $domainName,
                ]))->mustRun();
            });
        } catch (\Symfony\Component\Process\Exception\RuntimeException $e) {
            throw new \RuntimeException('Could not have generated the SSL certificate: ' . $e->getMessage(), $e->getCode(), $e);
        }

        $this->populatedVariables[$privateKeyVariableName] = $privateKeyPath;
        $this->populatedVariables[$certificateVariableName] = $certificateKeyPath;
        $this->populatedVariables[$domainVariableName] = $domainName;

        return $this->populatedVariables[$variable->getName()];
    }

    /**
     * {@inheritdoc}
     */
    public function isVariableRequiringValue(Companion $companion, Block $block, Variable $variable, ?string $currentValue = null): int
    {
        if (null === ($attribute = $block->getAttribute('ssl-certificate', $variable))) {
            return Extension::ABSTAIN;
        }

        $fileSystem = $companion->getFileSystem();

        return (
            !$fileSystem->exists((string)$block->getVariable($privateKeyVariableName = $attribute->getVariableNames()[0])?->getValue())
            || !$fileSystem->exists((string)$block->getVariable($attribute->getVariableNames()[1])?->getValue())
        ) ? Extension::VARIABLE_REQUIRED
            : Extension::ABSTAIN;
    }
}
