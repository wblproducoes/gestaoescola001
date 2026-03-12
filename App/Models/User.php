<?php

    declare(strict_types=1);

    namespace App\Models;

    /**
     * Model de usuário com hashing seguro de senha.
     */
    final class User extends Model
    {
        protected static string $table = 'users';

        protected static array $fillable = [
            'name',
            'email',
            'password',
            'theme',
        ];

        /**
         * Busca usuário por e-mail.
         *
         * @return array<string, mixed>|false
         */
        public function findByEmail(string $email): array|false
        {
            return $this->findBy(['email' => $email]);
        }

        /**
         * Cria usuário com senha hasheada.
         *
         * @param array<string, mixed> $data Deve conter 'password' em texto plano.
         */
        public function createWithHashedPassword(array $data): string
        {
            if (isset($data['password'])) {
                $data['password'] = password_hash(
                    $data['password'],
                    PASSWORD_ARGON2ID,
                    [
                        'memory_cost' => 65536, // 64 MB
                        'time_cost'   => 4,
                        'threads'     => 2,
                    ],
                );
            }

            return $this->create($data);
        }

        /**
         * Verifica senha informada contra o hash armazenado.
         */
        public function verifyPassword(string $plainPassword, string $hashedPassword): bool
        {
            return password_verify($plainPassword, $hashedPassword);
        }
    }