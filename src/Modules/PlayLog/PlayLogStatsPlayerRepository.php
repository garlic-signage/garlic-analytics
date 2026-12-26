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

use App\Framework\Exceptions\DatabaseException;
use App\Framework\Query\PageQuery;

/**
 * How often and how long each player of a group played in a time range, optionally only some contents, summed up
 * from the hourly aggregate play_hourly. A player without a play is not in the result.
 */
readonly class PlayLogStatsPlayerRepository extends PlayHourlyRepository
{
    /**
     * @throws DatabaseException
     */
    public function count(PageQuery $query): int
    {
        $rows = $this->client->select(
            'SELECT count() AS total FROM (SELECT player_id FROM play_hourly WHERE ' . $this->where($query) . ' GROUP BY player_id)',
            $this->parameters($query)
        );

        return $this->toInt($rows[0]['total'] ?? 0);
    }

    /**
     * @return list<array<string,int|string>>
     * @throws DatabaseException
     */
    public function find(PageQuery $query): array
    {
        $rows = $this->client->select(
            'SELECT player_id, sum(plays) AS total_plays, sum(duration_s) AS total_duration_s
             FROM play_hourly WHERE ' . $this->where($query) . '
             GROUP BY player_id
             ORDER BY player_id ' . ($query->descending ? 'DESC' : 'ASC') . '
             LIMIT {limit:UInt32} OFFSET {offset:UInt32}',
            [...$this->parameters($query), 'limit' => $query->limit, 'offset' => $query->offset]
        );

        $items = [];
        foreach ($rows as $row)
        {
            $playerId = $row['player_id'] ?? '';
            $items[]  = [
                'player_id'  => is_string($playerId) ? $playerId : '',
                'plays'      => $this->toInt($row['total_plays'] ?? 0),
                'duration_s' => $this->toInt($row['total_duration_s'] ?? 0),
            ];
        }

        return $items;
    }
}
