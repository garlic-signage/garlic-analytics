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

use App\Framework\Query\FilterParameters;
use App\Framework\Query\FilterValidatorInterface;
use App\Framework\Validation\FieldValidator;

/**
 * The optional conditions on the content of all queries of the hourly aggregate: content_id (exact) and
 * content_prefixes (the content_id starts with one of them) and content_suffix (it ends with it). PlayHourlyRepository builds the SQL from them.
 */
readonly class ContentFilterValidator implements FilterValidatorInterface
{
    private const int MAX_LENGTH_ID = 128;
    private const int MAX_PREFIXES  = 1000;

    public function __construct(private FieldValidator $fields) {}

    /**
     * @param array<array-key,mixed> $params
     * @param array<string,string>   $errors
     * @return array<string,string|list<string>> only what the client sent
     */
    public function validate(array $params, array &$errors): array
    {
        $filters   = [];
        $contentId = FilterParameters::optionalString($this->fields, $params, 'content_id', self::MAX_LENGTH_ID, $errors);
        if ($contentId !== null)
            $filters['content_id'] = $contentId;

        $suffix = FilterParameters::optionalString($this->fields, $params, 'content_suffix', self::MAX_LENGTH_ID, $errors);
        if ($suffix !== null)
            $filters['content_suffix'] = $suffix;

        if (!array_key_exists('content_prefixes', $params))
            return $filters;

        $value = $params['content_prefixes'];
        if (!is_array($value) || !array_is_list($value) || $value === [] || count($value) > self::MAX_PREFIXES)
        {
            $errors['content_prefixes'] = 'must be a list of 1 up to ' . self::MAX_PREFIXES . ' strings';
            return $filters;
        }

        $prefixes = [];
        foreach ($value as $index => $prefix)
        {
            $error = $this->fields->string($prefix, self::MAX_LENGTH_ID);
            if ($error !== null)
                $errors['content_prefixes.' . $index] = $error;
            elseif (is_string($prefix))
                $prefixes[] = $prefix;
        }
        $filters['content_prefixes'] = $prefixes;

        return $filters;
    }
}
