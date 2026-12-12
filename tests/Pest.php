<?php

namespace {
    use CoyoteCert\Enums\KeyType;
    use CoyoteCert\Storage\StoredCertificate;
    use Tests\TestCase;

    // Only the classes the tests mock. Stripping readonly from PHPUnit's own classes breaks
    // PHPUnit 13, whose readonly parent classes load before this file runs.
    \DG\BypassFinals::allowPaths([dirname(__DIR__) . '/src/*', '*/vendor/blendbyte/coyotecert/*']);
    \DG\BypassFinals::enable();

    pest()->extend(TestCase::class)->in('Unit', 'Feature');

    afterEach(fn() => \Mockery::close());

    /** @param list<string> $domains */
    function fakeCertificate(array $domains = ['example.com'], string $expiresAt = '+90 days', string $issuedAt = 'now', string $caBundle = '---ca---'): StoredCertificate
    {
        return new StoredCertificate(
            certificate: '---cert---',
            privateKey: '---key---',
            fullchain: '---fullchain---',
            caBundle: $caBundle,
            issuedAt: new DateTimeImmutable($issuedAt),
            expiresAt: new DateTimeImmutable($expiresAt),
            domains: $domains,
            keyType: KeyType::EC_P256,
            providerSlug: 'letsencrypt',
        );
    }

    /** A self-signed CA certificate (PEM) with an EC key on $curve, such as prime256v1 or secp384r1. */
    function caCertificate(string $curve): string
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => $curve]);
        openssl_x509_export(openssl_csr_sign(openssl_csr_new(['commonName' => 'Test CA'], $key), null, $key, 3650), $pem);

        return $pem;
    }
}
