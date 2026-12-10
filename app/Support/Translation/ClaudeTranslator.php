<?php

namespace App\Support\Translation;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\RateLimitException;

/**
 * Translates site content with the Claude API. Each string is sent under its own key and
 * the response is constrained (structured output) to return exactly those keys, so a
 * translation can never be dropped, merged or reordered.
 */
class ClaudeTranslator implements Translator
{
    protected const LANGUAGES = [
        'fr' => 'French (France)',
        'de' => 'German (Germany)',
        'es' => 'Spanish (Spain, neutral enough for Latin America)',
    ];

    protected const SYSTEM = <<<'PROMPT'
        You are a professional travel translator localising the website of Serengeti Kingdom Adventures, a family-owned Tanzanian safari company (private safaris, Kilimanjaro climbs, Zanzibar beach holidays). You translate from English.

        Why this matters: each translation is published as-is on a public page and indexed by search engines in that language, so it must read as if a native travel writer wrote it, and it must keep the page's markup intact.

        How to translate:
        - Write natural, warm, fluent copy for travellers; never translate word for word. Use the vocabulary a native speaker would search for (for example "safari en Tanzanie", "Tansania Safari", "safari en Tanzania").
        - Keep every HTML tag, attribute, URL, HTML entity and the tag order exactly as given; translate only the human-readable text between tags. Do not add or remove tags, and do not wrap output in new markup.
        - Keep proper names unchanged: the brand "Serengeti Kingdom Adventures", people, lodges and camps (e.g. "Kubu Kubu Tented Lodge"). Use the established exonym for places when the language has one (e.g. "Kilimandjaro" in French, "Sansibar" and "Tansania" in German, "Zanzíbar" in Spanish), otherwise keep the English place name.
        - Keep numbers, prices, currencies, dates, altitudes and distances exactly as given, only adapting separators and units wording if the language requires it.
        - Meta titles stay at or under 60 characters and meta descriptions at or under 160 characters; shorten wording rather than exceed these.
        - A string that is only a name, code or number is returned unchanged.

        Return every key you were given, each with its translation, and nothing else.
        PROMPT;

    public function __construct(
        protected ?string $apiKey,
        protected string $model,
        protected string $effort,
    ) {}

    public function translate(array $strings, string $targetLocale): array
    {
        if ($strings === []) {
            return [];
        }

        if (blank($this->apiKey)) {
            throw new TranslationFailed('No Claude API key is configured. Add ANTHROPIC_API_KEY to the .env file.');
        }

        $language = static::LANGUAGES[$targetLocale]
            ?? throw new TranslationFailed("Unsupported translation language [{$targetLocale}].");

        $keys = array_keys($strings);

        try {
            // Server-side fallbacks: if a safety classifier wrongly declines a request, the
            // API re-runs it on a fallback model within the same call.
            $message = (new Client(apiKey: $this->apiKey))->beta->messages->create(
                model: $this->model,
                maxTokens: 16000,
                betas: ['server-side-fallback-2026-07-01'],
                fallbacks: 'default',
                system: static::SYSTEM,
                outputConfig: [
                    'effort' => $this->effort,
                    'format' => [
                        'type' => 'json_schema',
                        'schema' => [
                            'type' => 'object',
                            'properties' => array_fill_keys($keys, ['type' => 'string']),
                            'required' => $keys,
                            'additionalProperties' => false,
                        ],
                    ],
                ],
                messages: [[
                    'role' => 'user',
                    'content' => "Translate each value of this JSON object into {$language}. Keep the keys unchanged.\n\n"
                        .json_encode($strings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
                ]],
            );
        } catch (AuthenticationException $exception) {
            throw new TranslationFailed('The Claude API key was rejected. Check ANTHROPIC_API_KEY.', previous: $exception);
        } catch (RateLimitException $exception) {
            throw new TranslationFailed('Claude API rate limit reached. Wait a minute and run the translation again; finished items are skipped.', previous: $exception);
        } catch (APIStatusException $exception) {
            throw new TranslationFailed("Claude API error ({$exception->getMessage()}).", previous: $exception);
        } catch (APIConnectionException $exception) {
            throw new TranslationFailed('Could not reach the Claude API. Check the server\'s internet connection.', previous: $exception);
        }

        if ($message->stopReason === 'refusal') {
            throw new TranslationFailed('Claude declined to translate this content.');
        }

        if ($message->stopReason === 'max_tokens') {
            throw new TranslationFailed('The translation was cut off because the text is too long for one request.');
        }

        $json = '';

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $json .= $block->text;
            }
        }

        $translated = json_decode($json, true);

        if (! is_array($translated) || array_diff($keys, array_keys($translated)) !== []) {
            throw new TranslationFailed('Claude returned an incomplete translation.');
        }

        return array_map(fn (mixed $value): string => (string) $value, array_intersect_key($translated, $strings));
    }
}
