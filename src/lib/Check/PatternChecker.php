<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Check;

/**
 * The patterns of the metas (`<title|name>`) name fields of the content type: one that names none of them can never give a value.
 */
final class PatternChecker
{
    /**
     * @param list<string> $fieldIdentifiers the fields of the content type
     *
     * @return list<string> the tokens of the pattern for which no alternative is a field of the type
     */
    public static function unresolvableTokens(string $pattern, array $fieldIdentifiers): array
    {
        if (0 === preg_match_all('/<([^<>]+)>/', $pattern, $matches)) {
            return [];
        }

        $unresolvable = [];
        foreach ($matches[1] as $token) {
            $alternatives = array_map(trim(...), explode('|', $token));
            if ([] === array_intersect($alternatives, $fieldIdentifiers)) {
                $unresolvable[] = $token;
            }
        }

        return $unresolvable;
    }
}
