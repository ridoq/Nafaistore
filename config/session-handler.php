<?php
/**
 * NAFA iSTORE — PostgreSQL Session Handler (Stateless Serverless Compatibility)
 * Menyimpan session PHP & token CSRF ke PostgreSQL pada environment cloud/production
 * agar konsisten di seluruh instance container serverless (Vercel Fluid Compute).
 */

if (!class_exists('PgSessionHandler')) {
    class PgSessionHandler implements SessionHandlerInterface
    {
        private PDO $pdo;
        private int $ttlSeconds;
        private bool $tableEnsured = false;

        public function __construct(PDO $pdo, int $ttlSeconds = 7200)
        {
            $this->pdo = $pdo;
            $this->ttlSeconds = max(300, $ttlSeconds);
        }

        private function ensureTable(): void
        {
            if ($this->tableEnsured) {
                return;
            }
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS php_sessions (
                    id VARCHAR(128) PRIMARY KEY,
                    data TEXT NOT NULL,
                    expires_at TIMESTAMPTZ NOT NULL
                )
            ");
            $this->pdo->exec("
                CREATE INDEX IF NOT EXISTS idx_php_sessions_expires_at ON php_sessions (expires_at)
            ");
            $this->tableEnsured = true;
        }

        private function isUndefinedTable(PDOException $e): bool
        {
            return (string)$e->getCode() === '42P01' || str_contains($e->getMessage(), '42P01');
        }

        public function open(string $path, string $name): bool
        {
            return true;
        }

        public function close(): bool
        {
            return true;
        }

        public function read(string $id): string|false
        {
            $sql = "SELECT data FROM php_sessions WHERE id = :id AND expires_at > NOW() LIMIT 1";
            try {
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([':id' => $id]);
                $val = $stmt->fetchColumn();
                return is_string($val) ? $val : '';
            } catch (PDOException $e) {
                if ($this->isUndefinedTable($e)) {
                    try {
                        $this->ensureTable();
                        $stmt = $this->pdo->prepare($sql);
                        $stmt->execute([':id' => $id]);
                        $val = $stmt->fetchColumn();
                        return is_string($val) ? $val : '';
                    } catch (\Throwable $e2) {
                        return '';
                    }
                }
                return '';
            }
        }

        public function write(string $id, string $data): bool
        {
            $sql = "
                INSERT INTO php_sessions (id, data, expires_at)
                VALUES (:id, :data, NOW() + (:ttl || ' seconds')::INTERVAL)
                ON CONFLICT (id) DO UPDATE SET
                    data = EXCLUDED.data,
                    expires_at = EXCLUDED.expires_at
            ";
            $params = [':id' => $id, ':data' => $data, ':ttl' => (string)$this->ttlSeconds];
            try {
                $stmt = $this->pdo->prepare($sql);
                return $stmt->execute($params);
            } catch (PDOException $e) {
                if ($this->isUndefinedTable($e)) {
                    try {
                        $this->ensureTable();
                        $stmt = $this->pdo->prepare($sql);
                        return $stmt->execute($params);
                    } catch (\Throwable $e2) {
                        return false;
                    }
                }
                return false;
            }
        }

        public function destroy(string $id): bool
        {
            try {
                $stmt = $this->pdo->prepare("DELETE FROM php_sessions WHERE id = :id");
                return $stmt->execute([':id' => $id]);
            } catch (\Throwable $e) {
                return true;
            }
        }

        public function gc(int $max_lifetime): int|false
        {
            try {
                $stmt = $this->pdo->prepare("DELETE FROM php_sessions WHERE expires_at <= NOW()");
                $stmt->execute();
                return $stmt->rowCount();
            } catch (\Throwable $e) {
                return 0;
            }
        }
    }
}
