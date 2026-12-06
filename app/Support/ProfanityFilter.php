<?php

namespace App\Support;

class ProfanityFilter
{
    /**
     * Common character substitutions used to evade basic word filters.
     *
     * @var array<string, string>
     */
    public const LEET_MAP = [
        '@' => 'a',
        '4' => 'a',
        '0' => 'o',
        '1' => 'i',
        '3' => 'e',
        '$' => 's',
        '5' => 's',
        '7' => 't',
    ];

    /**
     * Return configured lowercase profanity terms.
     *
     * @return list<string>
     */
    public static function terms(): array
    {
        $terms = config('moderation.profanity_terms', []);

        if (! is_array($terms)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (mixed $term): string => mb_strtolower(trim((string) $term)), $terms),
            static fn (string $term): bool => $term !== '',
        ));
    }

    /**
     * Payload exposed cleanly to client-side Alpine checks so rules stay synchronized.
     *
     * @return array{terms: list<string>, leetMap: array<string, string>}
     */
    public static function clientConfig(): array
    {
        return [
            'terms' => self::terms(),
            'leetMap' => self::LEET_MAP,
        ];
    }

    /**
     * Detect whether the given text contains profanity or severe insults using word boundaries.
     */
    public static function containsProfanity(?string $text): bool
    {
        if ($text === null || trim($text) === '') {
            return false;
        }

        $terms = self::terms();

        if ($terms === []) {
            return false;
        }

        $variants = self::normalizedVariants($text);

        foreach ($terms as $term) {
            $pattern = self::buildBoundaryPattern($term);

            foreach ($variants as $variant) {
                if (preg_match($pattern, $variant) === 1) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Produce lowercase normalized variants while keeping word boundaries intact.
     *
     * @return list<string>
     */
    private static function normalizedVariants(string $text): array
    {
        $lower = mb_strtolower($text);

        // Pass 1: standard spelling with elongated letters collapsed (e.g. "anjiiing" -> "anjing").
        $compactRepeats = (string) preg_replace('/([a-z])\1{2,}/u', '$1', $lower);

        // Pass 2: join letter-by-letter separator obfuscation (e.g. "k.o.n.t.o.l" -> "kontol"),
        // then normalize common leetspeak characters and collapse repeats.
        $collapsedObfuscated = (string) preg_replace_callback(
            '/(?<![a-z0-9])([a-z0-9@!$](?:[.\-_*\/\s]+[a-z0-9@!$]){2,})(?![a-z0-9])/iu',
            static fn (array $matches): string => (string) preg_replace('/[.\-_*\/\s]+/u', '', $matches[1]),
            $lower,
        );

        $interiorBang = (string) preg_replace('/(?<=[a-z0-9@403$57])!(?=[a-z0-9@403$57])/iu', 'i', $collapsedObfuscated);
        $leetNormalized = strtr($interiorBang, self::LEET_MAP);
        $compactLeet = (string) preg_replace('/([a-z])\1{2,}/u', '$1', $leetNormalized);

        return array_values(array_unique([$compactRepeats, $compactLeet]));
    }

    /**
     * Build a boundary-aware regex so normal substrings (e.g. "masuk", "kasus") never false-positive.
     */
    private static function buildBoundaryPattern(string $term): string
    {
        if (str_contains($term, ' ')) {
            $escaped = (string) preg_replace('/\s+/u', '\\s+', preg_quote($term, '/'));

            return '/(?<![a-z0-9])'.$escaped.'(?![a-z0-9])/iu';
        }

        $suffixPattern = mb_strlen($term) >= 4 ? '(?:nya|mu|ku)?' : '';

        return '/(?<![a-z0-9])'.preg_quote($term, '/').$suffixPattern.'(?![a-z0-9])/iu';
    }
}
