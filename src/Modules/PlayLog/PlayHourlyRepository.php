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

namespace App\Modules\PlayLog;

use App\Framework\Database\ClickHouseClientInterface;
use App\Framework\Query\PageQuery;
use App\Framework\Query\PlayerCondition;
use App\Framework\Query\QueryRepositoryInterface;

/**
 * Base of the repositories that read the hourly aggregate play_hourly of one player or of a group of players:
 * the condition of the players, the range and the optional contents (ContentFilterValidator), and its parameters. The aggregate is a SummingMergeTree,
 * so the queries of the subclasses use sum() and GROUP BY.
 *
 * An hour counts for the range if it starts at from or later and before to. A play belongs to the hour it
 * started in, a play over a full hour is not split.
 */
abstract readonly class PlayHourlyRepository implements QueryRepositoryInterface
{
    private const string RANGE = "hour >= toDateTime({from:UInt32}, 'UTC')
        AND hour < toDateTime({to:UInt32}, 'UTC')";

    public function __construct(protected ClickHouseClientInterface $client) {}

    /**
     * The condition of the players, the range and the contents of the client. Only placeholders, the values
     * are in parameters().
     */
    protected function where(PageQuery $query): string
    {
        $sql = PlayerCondition::sql($query) . ' AND ' . self::RANGE . (isset($query->filters['content_id']) ? ' AND content_id = {content_id:String}' : '')
            . (isset($query->filters['content_suffix']) ? ' AND endsWith(content_id, {content_suffix:String})' : '');

        $prefixes = $this->prefixes($query);
        if ($prefixes === [])
            return $sql;

        return $sql . ' AND (' . implode(' OR ', array_map(static fn(int $index): string => 'startsWith(content_id, {prefix_' . $index . ':String})', array_keys($prefixes))) . ')';
    }

    /**
     * @return array<string,int|string>
     */
    protected function parameters(PageQuery $query): array
    {
        $parameters = [
            ...PlayerCondition::parameters($query),
            'from' => $query->from->getTimestamp(),
            'to'   => $query->to->getTimestamp(),
        ];

        foreach (['content_id', 'content_suffix'] as $name)
        {
            $value = $query->filters[$name] ?? null;
            if (is_string($value))
                $parameters[$name] = $value;
        }

        foreach ($this->prefixes($query) as $index => $prefix)
            $parameters['prefix_' . $index] = $prefix;

        return $parameters;
    }

    /**
     * @return list<string>
     */
    private function prefixes(PageQuery $query): array
    {
        $prefixes = $query->filters['content_prefixes'] ?? [];

        return is_array($prefixes) ? $prefixes : [];
    }

    /**
     * ClickHouse sends UInt64 as a string in JSON.
     */
    protected function toInt(mixed $value): int
    {
        return is_int($value) || is_string($value) ? (int) $value : 0;
    }
}
