<?php

namespace App\Mcp\OAuth;

use DateTimeImmutable;
use Laravel\Passport\Bridge\AccessToken;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use League\OAuth2\Server\CryptKeyInterface;

final class FinancialAccessToken extends AccessToken
{
    private CryptKeyInterface $signingKey;

    public function setPrivateKey(CryptKeyInterface $privateKey): void
    {
        $this->signingKey = $privateKey;
    }

    public function toString(): string
    {
        $now = new DateTimeImmutable;
        $jwt = Configuration::forAsymmetricSigner(
            new Sha256,
            InMemory::plainText($this->signingKey->getKeyContents(), $this->signingKey->getPassPhrase() ?? ''),
            InMemory::plainText('unused'),
        );

        return $jwt->builder()
            ->issuedBy(FinancialOAuth::issuer())
            // Passport reads the OAuth client ID from the first audience.
            ->permittedFor($this->getClient()->getIdentifier(), FinancialOAuth::resource())
            ->identifiedBy($this->getIdentifier())
            ->issuedAt($now)
            ->canOnlyBeUsedAfter($now)
            ->expiresAt($this->getExpiryDateTime())
            ->relatedTo($this->getUserIdentifier() ?? $this->getClient()->getIdentifier())
            ->withClaim('scopes', $this->getScopes())
            ->getToken($jwt->signer(), $jwt->signingKey())
            ->toString();
    }
}
