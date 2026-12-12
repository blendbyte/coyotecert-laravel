<?php

declare(strict_types=1);

namespace CoyoteCert\Laravel\Commands;

use CoyoteCert\Laravel\CoyoteCertManager;
use CoyoteCert\Storage\StoredCertificate;
use Illuminate\Console\Command;
use Throwable;

final class StatusCertCommand extends Command
{
    protected $signature = 'cert:status {identity : The primary name the certificate is stored under}';

    protected $description = 'Show the status of a stored TLS certificate';

    public function handle(CoyoteCertManager $manager): int
    {
        $identity = strtolower(trim((string) $this->input->getArgument('identity')));

        try {
            $cert = $manager->storage()->getCertificate($identity, $manager->resolveKeyType());
        } catch (Throwable $e) {
            $this->error("Failed to read the certificate for [{$identity}]: " . $e->getMessage());

            return Command::FAILURE;
        }

        if ($cert === null) {
            $this->error("No certificate found for [{$identity}].");

            return Command::FAILURE;
        }

        $this->table(
            ['Field', 'Value'],
            [
                ['Identity',       $identity],
                ['Identifiers',    implode(', ', $cert->domains)],
                ['Provider',       $cert->providerSlug ?? '-'],
                ['Key Type',       $cert->keyType->value],
                ['Issued At',      $cert->issuedAt->format('Y-m-d H:i:s')],
                ['Expires At',     $cert->expiresAt->format('Y-m-d H:i:s')],
                ['Days Remaining', (string) $cert->daysUntilExpiry()],
                ['Expired',        $cert->isExpired() ? 'Yes' : 'No'],
            ],
        );

        $this->warnDistrustedChain($cert, $identity);

        return Command::SUCCESS;
    }

    /** One warning line per certificate whose chain browsers stop trusting before it expires. */
    private function warnDistrustedChain(StoredCertificate $cert, string $identity): void
    {
        if ($cert->hasDistrustedChain()) {
            $this->warn(sprintf(
                '%s: a CA in the chain has a P-256 key, which browsers stop trusting on %s. cert:renew replaces it.',
                $identity,
                (new \DateTimeImmutable(StoredCertificate::P256_CA_DISTRUST))->format('M j, Y'),
            ));
        }
    }
}
