<?php
    declare(strict_types=1);

    namespace App\Core;

    use Closure;
    use InvalidArgumentException;
    use RuntimeException;

    final class Container{

        /**
         * @var array<string, Closure>
         */
        private array $factories = [];

        /**
         * @var array<string, object>
         */
        private array $instances = [];

        /**
         * Registra uma factory como singleton
         *
         * @param string $id
         * @param Closure $factory
         * @return void
         */
        public function singleton(string $id, Closure $factory): void{
            $this->factories[$id] = $factory;
        }

        /**
         * Resolve uma dependência.
         *
         * @param string $id
         * @return object
         */
        public function get(string $id): object{
            
            // Retorna instância já criada
            if (isset($this->instances[$id])){
                return $this->instances[$id];
            }

            if (!isset($this->factories[$id])){
                throw new RuntimeException("Dependência não registradas: {$id}");
            }
            $this->instances[$id] = ($this->factories[$id])();

            return $this->instances[$id];
        }

        /**
         * Verifica se uma dependência está registrada
         *
         * @param string $id
         * @return boolean
         */
        public function has(string $id): bool{
            return isset($this->factories[$id]) || isset($this->instances[$id]);
        }

    }