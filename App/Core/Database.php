<?php

    declare(strict_types=1);

    namespace App\Core;

    use PDO;
    use PDOStatement;
    use PDOException;
    use RuntimeException;

    /**
     * Conexão segura com MariaDB via PDO.
     *
     * SEGURANÇA:
     *  - Prepared Statements REAIS (ATTR_EMULATE_PREPARES = false)
     *  - Modo de erro EXCEPTION (falha ruidosa)
     *  - Charset utf8mb4 forçado na conexão
     *  - Sem exposição de credenciais em erros
     */
    final class Database
    {
        private ?PDO $pdo = null;

        public function __construct(
            private readonly string $host,
            private readonly int    $port,
            private readonly string $database,
            private readonly string $username,
            private readonly string $password,
            private readonly string $charset = 'utf8mb4',
        ) {}

        /**
         * Lazy connection — só conecta quando realmente precisar.
         */
        public function getConnection(): PDO
        {
            if ($this->pdo === null) {
                $dsn = "mysql:host={$this->host};port={$this->port};"
                    . "dbname={$this->database};charset={$this->charset}";

                try {
                    $this->pdo = new PDO($dsn, $this->username, $this->password, [
                        // Prepared Statements nativos (não emulados)
                        PDO::ATTR_EMULATE_PREPARES   => false,
                        // Erros como exceção
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        // Fetch associativo por padrão
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        // Desabilita multi-statements (protege contra injeção por empilhamento)
                        PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
                        // Modo SQL estrito
                        PDO::MYSQL_ATTR_INIT_COMMAND =>
                            "SET NAMES '{$this->charset}' COLLATE '{$this->charset}_unicode_ci',"
                            . " sql_mode='STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,"
                            . "ERROR_FOR_DIVISION_BY_ZERO'",
                    ]);
                } catch (PDOException $e) {
                    // NUNCA exponha credenciais no erro
                    throw new RuntimeException(
                        'Falha na conexão com o banco de dados.',
                        500,
                        $e,
                    );
                }
            }

            return $this->pdo;
        }

        /**
         * Executa query com prepared statement.
         *
         * @param array<string, mixed> $params Parâmetros nomeados
         */
        public function query(string $sql, array $params = []): PDOStatement
        {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        }

        /**
         * SELECT que retorna todas as linhas.
         *
         * @return list<array<string, mixed>>
         */
        public function fetchAll(string $sql, array $params = []): array
        {
            return $this->query($sql, $params)->fetchAll();
        }

        /**
         * SELECT que retorna uma única linha.
         *
         * @return array<string, mixed>|false
         */
        public function fetch(string $sql, array $params = []): array|false
        {
            return $this->query($sql, $params)->fetch();
        }

        /**
         * INSERT/UPDATE/DELETE — retorna linhas afetadas.
         */
        public function execute(string $sql, array $params = []): int
        {
            return $this->query($sql, $params)->rowCount();
        }

        /**
         * Retorna o último ID inserido.
         */
        public function lastInsertId(): string
        {
            return $this->getConnection()->lastInsertId();
        }

        /**
         * Transaction wrapper seguro com rollback automático.
         *
         * @template T
         * @param callable(): T $callback
         * @return T
         */
        public function transaction(callable $callback): mixed
        {
            $pdo = $this->getConnection();
            $pdo->beginTransaction();

            try {
                $result = $callback();
                $pdo->commit();
                return $result;
            } catch (\Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
        }
    }