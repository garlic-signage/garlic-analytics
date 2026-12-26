<?php
/*
 GarlicSignage: Open Source Digital Signage Stack

 Copyright (C) 2026 Nikolaos Sagiadinos <garlic@saghiadinos.de>
 This file is part of the GarlicSignage source code

 This program is free software: you can redistribute it and/or modify
 it under the terms of the GNU Affero General Public License, version 3,
 as published by the Free Software Foundation.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 GNU Affero General Public License for more details.

 You should have received a copy of the GNU Affero General Public License
 along with this program.  If not, see <http://www.gnu.org/licenses/>.
*/
declare(strict_types=1);


namespace App\Framework\Database;

use App\Framework\Exceptions\DatabaseException;
use ClickHouseDB\Client;
use ClickHouseDB\Exception\ClickHouseException;
use ClickHouseDB\Transport\StreamRead;
use Throwable;

readonly class ClickHouseClient implements ClickHouseClientInterface
{
    /** seconds */
    private const int EXPORT_TIMEOUT = 300;

    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    public function execute(string $sql): void
    {
        $this->client->write($sql);
    }

    public function ensureDatabase(): void
    {
        try
        {
            $this->client->write('SELECT 1');
            return;
        }
        catch (ClickHouseException $e)
        {
            $message = $this->firstLine($e);
            if (!str_contains($message, 'UNKNOWN_DATABASE'))
                throw new DatabaseException('ClickHouse is not usable: ' . $message, 0, $e);
        }

        $this->createDatabase();
    }

    /**
     * Every request names the database, so the statement is sent in the context of "default".
     *
     * @throws DatabaseException
     */
    private function createDatabase(): void
    {
        $configured = $this->client->settings()->getDatabase();
        $database   = is_string($configured) ? $configured : '';
        if (preg_match('/^[A-Za-z0-9_]+$/', $database) !== 1)
            throw new DatabaseException('The database name "' . $database . '" is not valid, use letters, digits and underscore.');

        try
        {
            $this->client->database('default');
            $this->client->write('CREATE DATABASE IF NOT EXISTS `' . $database . '`');
        }
        catch (ClickHouseException $e)
        {
            throw new DatabaseException('Database "' . $database . '" does not exist and can not be created: ' . $this->firstLine($e), 0, $e);
        }
        finally
        {
            $this->client->database($database);
        }
    }

    private function firstLine(Throwable $e): string
    {
        $line = strtok($e->getMessage(), "\n");

        return $line === false ? 'unknown error' : $line;
    }

    public function insert(string $table, array $rows, array $columns, ?string $deduplicationToken = null): void
    {
        if ($rows === [])
            return;

        $lines = [];
        foreach ($rows as $row)
            $lines[] = json_encode($this->toObject($columns, $row), JSON_THROW_ON_ERROR);

        $sql = 'INSERT INTO `' . $table . "` FORMAT JSONEachRow\n" . implode("\n", $lines);

        // the second setting makes the token count for materialized views too (needs a window on their target table)
        $settings = $deduplicationToken === null ? [] : [
            'insert_deduplication_token'                         => $deduplicationToken,
            'deduplicate_blocks_in_dependent_materialized_views' => 1,
        ];

        try
        {
            $this->client->write($sql, [], true, $settings);
        }
        catch (ClickHouseException $e)
        {
            throw new DatabaseException('Insert into ' . $table . ' failed: ' . $e->getMessage(), 0, $e);
        }
    }

    public function select(string $sql, array $parameters = []): array
    {
        try
        {
            /** @var list<array<string,mixed>> $rows */
            $rows = array_values($this->client->select($sql, $parameters)->rows());
        }
        catch (ClickHouseException $e)
        {
            throw new DatabaseException('Query failed: ' . $this->firstLine($e), 0, $e);
        }

        return $rows;
    }

    public function export(string $sql, array $parameters, $file): void
    {
        $timeout = $this->client->getTimeout();
        $this->client->setTimeout(self::EXPORT_TIMEOUT);
        try
        {
            // ClickHouse answers when it has all rows: an error on the way is an error and not the end of the file
            $this->client->readWithParams(new StreamRead($file), $sql, $parameters, ['wait_end_of_query' => 1]);
        }
        catch (ClickHouseException $e)
        {
            throw new DatabaseException('Export failed: ' . $this->firstLine($e), 0, $e);
        }
        finally
        {
            $this->client->setTimeout($timeout);
        }
    }

    /**
     * One row as an object with the column names as keys. An array value is a Map, which JSON needs as an
     * object also when it is empty or has keys like 0, 1, 2.
     *
     * @param list<string>                                $columns
     * @param list<int|string|array<string,string>|null> $row
     * @return array<string,int|string|object|null>
     */
    private function toObject(array $columns, array $row): array
    {
        $object = [];
        foreach (array_combine($columns, $row) as $column => $value)
            $object[$column] = is_array($value) ? (object) $value : $value;

        return $object;
    }
}
