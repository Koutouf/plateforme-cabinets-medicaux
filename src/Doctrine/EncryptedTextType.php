<?php

namespace App\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

class EncryptedTextType extends Type
{
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getClobTypeDeclarationSQL($column);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): mixed
    {
        if (null === $value || '' === $value) {
            return $value;
        }

        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return 'enc:'.base64_encode($nonce.sodium_crypto_secretbox($value, $nonce, $this->key()));
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): mixed
    {
        // les anciennes valeurs non chiffrées restent lisibles
        if (null === $value || !str_starts_with($value, 'enc:')) {
            return $value;
        }

        $data = base64_decode(substr($value, 4));
        $nonce = substr($data, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $texte = sodium_crypto_secretbox_open(substr($data, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, $this->key());

        if (false === $texte) {
            throw new \RuntimeException('Déchiffrement impossible : clé ou donnée invalide.');
        }

        return $texte;
    }

    private function key(): string
    {
        return sodium_hex2bin($_ENV['APP_ENCRYPTION_KEY'] ?? throw new \RuntimeException('APP_ENCRYPTION_KEY absente.'));
    }
}