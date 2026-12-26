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

namespace App\Framework\Query;

use App\Framework\Exceptions\DatabaseException;

/**
 * Writes all raw events of a player in a time range as CSV.
 */
interface ExportRepositoryInterface
{
    /**
     * The first line has the names of the columns, limit and offset of the query do not matter. Times are ISO 8601 in
     * UTC ("2026-10-03T13:30:00Z"), a Map column is a JSON object, a missing value of a Nullable column is empty.
     *
     * @param resource $file
     * @throws DatabaseException
     */
    public function export(PageQuery $query, $file): void;
}
