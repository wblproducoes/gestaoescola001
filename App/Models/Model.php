<?php

    declare(strict_types=1);

    namespace App\Models;

    use App\Core\Database;

    /**
     * Model base — todas as entidades herdam daqui.
     *
     * Cada model define $table e $fillable para proteção
     * contra Mass Assignment.
     */
    abstract class Model
    {
        /** Nome da tabela no banco. */
        protected static string $table;

        /** Colunas que podem ser preenchidas via create/update. */
        protected static array $fillable = [];

        public function __construct(protected readonly Database $db) {}

        /**
         * Busca por ID.
         *
         * @return array<string, mixed>|false
         */
        public function find(int $id): array|false
        {
            $table = static::$table;
            return $this->db->fetch(
                "SELECT * FROM `{$table}` WHERE id = :id LIMIT 1",
                ['id' => $id],
            );
        }

        /**
         * Busca por condições (WHERE coluna = valor).
         *
         * @param array<string, mixed> $conditions
         * @return list<array<string, mixed>>
         */
        public function where(array $conditions): array
        {
            $table   = static::$table;
            $clauses = [];
            $params  = [];

            foreach ($conditions as $column => $value) {
                $this->assertValidColumn($column);
                $clauses[]           = "`{$column}` = :{$column}";
                $params[$column] = $value;
            }

            $where = implode(' AND ', $clauses);

            return $this->db->fetchAll(
                "SELECT * FROM `{$table}` WHERE {$where}",
                $params,
            );
        }

        /**
         * Busca um registro por condições.
         *
         * @return array<string, mixed>|false
         */
        public function findBy(array $conditions): array|false
        {
            $results = $this->where($conditions);
            return $results[0] ?? false;
        }

        /**
         * INSERT seguro (apenas colunas $fillable).
         *
         * @param array<string, mixed> $data
         */
        public function create(array $data): string
        {
            $data  = $this->filterFillable($data);
            $table = static::$table;

            $columns = implode(', ', array_map(fn($c) => "`{$c}`", array_keys($data)));
            $placeholders = implode(', ', array_map(fn($c) => ":{$c}", array_keys($data)));

            $this->db->execute(
                "INSERT INTO `{$table}` ({$columns}) VALUES ({$placeholders})",
                $data,
            );

            return $this->db->lastInsertId();
        }

        /**
         * UPDATE seguro por ID (apenas colunas $fillable).
         *
         * @param array<string, mixed> $data
         */
        public function update(int $id, array $data): int
        {
            $data  = $this->filterFillable($data);
            $table = static::$table;

            $sets = implode(', ', array_map(fn($c) => "`{$c}` = :{$c}", array_keys($data)));
            $data['id'] = $id;

            return $this->db->execute(
                "UPDATE `{$table}` SET {$sets} WHERE id = :id",
                $data,
            );
        }

        /**
         * DELETE por ID.
         */
        public function delete(int $id): int
        {
            $table = static::$table;
            return $this->db->execute(
                "DELETE FROM `{$table}` WHERE id = :id",
                ['id' => $id],
            );
        }

        /**
         * Filtra apenas colunas permitidas (proteção Mass Assignment).
         */
        private function filterFillable(array $data): array
        {
            return array_intersect_key($data, array_flip(static::$fillable));
        }

        /**
         * Valida que o nome da coluna é seguro (previne SQL injection nos nomes).
         */
        private function assertValidColumn(string $column): void
        {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
                throw new \InvalidArgumentException(
                    "Nome de coluna inválido: {$column}"
                );
            }
        }
    }