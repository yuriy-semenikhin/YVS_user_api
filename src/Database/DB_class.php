<?php
declare(strict_types=1);

final class DB_class
{
    private mysqli $connection;

    public function __construct(array $connection_settings)
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli(...$connection_settings);
        $this->connection->set_charset('utf8mb4');
    }

    /** Bind values separately from the fixed procedure name. Drain all results for connection reuse. */
    public function call_stored_procedure(string $procedure_name, mixed ...$parameters): array
    {
        if (!preg_match('/^[a-z_]+$/D', $procedure_name)) {
            throw new LogicException();
        }
        $placeholders = implode(',', array_fill(0, count($parameters), '?'));
        $statement = $this->connection->prepare("CALL $procedure_name($placeholders)");
        $statement->execute($parameters);
        $result = $statement->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        while ($statement->more_results() && $statement->next_result()) {
            $statement->get_result();
        }
        $statement->close();
        return $rows;
    }

    /** Read a single-row contract. An empty array indicates no match. */
    public function fetch_procedure_row(string $procedure_name, mixed ...$parameters): array
    {
        return $this->call_stored_procedure($procedure_name, ...$parameters)[0] ?? [];
    }
}
