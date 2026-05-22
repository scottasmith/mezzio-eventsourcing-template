<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Patchlevel\EventSourcing\Cryptography\DoctrineCipherKeyStore;
use Patchlevel\Hydrator\Cryptography\Cipher\Cipher;
use Patchlevel\Hydrator\Cryptography\Cipher\CipherKeyFactory;
use Patchlevel\Hydrator\Cryptography\Cipher\OpensslCipher;
use Patchlevel\Hydrator\Cryptography\Cipher\OpensslCipherKeyFactory;
use Patchlevel\Hydrator\Cryptography\PayloadCryptographer;
use Patchlevel\Hydrator\Cryptography\PersonalDataPayloadCryptographer;
use Patchlevel\Hydrator\Cryptography\Store\CipherKeyStore;
use Psr\Container\ContainerInterface;
use Ssmiff\MezzioEventSourcing\ExistingDoctrineConnection;

use function in_array;

class CryptographyAbstractFactory implements AbstractFactoryInterface
{
    public function canCreate(ContainerInterface $container, string $requestedName): bool
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        return ($config['cryptography']['enabled'] ?? false)
            && in_array(
                $requestedName,
                [CipherKeyFactory::class, CipherKeyStore::class, Cipher::class, PayloadCryptographer::class],
            );
    }

    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null,
    ): CipherKeyFactory|CipherKeyStore|Cipher|PayloadCryptographer {
        $config = $container->get('config')['event-sourcing'] ?? [];

        /** @var ExistingDoctrineConnection $existingDoctrineConnection */
        $existingDoctrineConnection = $container->get(ExistingDoctrineConnection::class);

        $cipherKeyFactory = new OpensslCipherKeyFactory($config['cryptography']['algorithm']);
        $cipherKeyStore = new DoctrineCipherKeyStore(
            $existingDoctrineConnection->getConnection(),
            'eventstore_cipher_keys',
        );

        $cipher = new OpensslCipher();

        return match ($requestedName) {
            CipherKeyFactory::class => $cipherKeyFactory,
            CipherKeyStore::class => $cipherKeyStore,
            Cipher::class => $cipher,
            PayloadCryptographer::class => new PersonalDataPayloadCryptographer(
                $cipherKeyStore,
                $cipherKeyFactory,
                $cipher,
                $config['cryptography']['use_encrypted_field_name'] ?? true,
                $config['cryptography']['fallback_to_field_name'] ?? false,
            ),
        };
    }
}
