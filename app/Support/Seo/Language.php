<?php

namespace App\Support\Seo;

/**
 * The language rules the readability and keyphrase checks need, for each site language:
 * the reading-ease formula and syllable counting, the sentence-length limit, transition
 * words, function words and passive voice. The formulas and limits are the ones Yoast SEO
 * uses for these languages (Flesch for English, Kandel & Moles for French, Amstad for
 * German, Fernández Huerta for Spanish).
 */
class Language
{
    public function __construct(public readonly string $code) {}

    public static function for(string $locale): self
    {
        return new self(in_array($locale, ['en', 'fr', 'de', 'es'], true) ? $locale : 'en');
    }

    /**
     * Words a sentence may have before it counts as long.
     */
    public function sentenceLengthLimit(): int
    {
        return $this->code === 'es' ? 25 : 20;
    }

    /**
     * Reading ease (0–100, higher is easier) from average sentence length (words per
     * sentence) and average syllables per word.
     */
    public function readingEase(float $wordsPerSentence, float $syllablesPerWord): float
    {
        $score = match ($this->code) {
            'fr' => 207 - 1.015 * $wordsPerSentence - 73.6 * $syllablesPerWord,
            'de' => 180 - $wordsPerSentence - 58.5 * $syllablesPerWord,
            'es' => 206.84 - 0.60 * ($syllablesPerWord * 100) - 1.02 * (100 / max($wordsPerSentence, 1)),
            default => 206.835 - 1.015 * $wordsPerSentence - 84.6 * $syllablesPerWord,
        };

        return max(0, min(100, $score));
    }

    public function syllables(string $word): int
    {
        $word = mb_strtolower($word);

        return max(1, match ($this->code) {
            'es' => $this->spanishSyllables($word),
            'fr' => $this->frenchSyllables($word),
            'de' => preg_match_all('/[aeiouyäöü]+/u', $word),
            default => $this->englishSyllables($word),
        });
    }

    /**
     * Whether a (lower-case) sentence opens or links its thought with a transition word.
     */
    public function hasTransitionWord(string $sentence, array $words): bool
    {
        $padded = ' '.$sentence.' ';

        foreach ($this->transitionPhrases() as $phrase) {
            if (str_contains($padded, ' '.$phrase.' ')) {
                return true;
            }
        }

        return (bool) array_intersect($words, $this->transitionWords());
    }

    /**
     * Whether a sentence is in the passive voice.
     *
     * @param  array<int, string>  $words  the sentence's words, lower case
     */
    public function isPassive(array $words): bool
    {
        return match ($this->code) {
            'de' => $this->germanPassive($words),
            'fr' => $this->romancePassive($words, self::FRENCH_ETRE, fn (string $word) => $this->isFrenchParticiple($word)),
            'es' => $this->romancePassive($words, self::SPANISH_SER, fn (string $word) => $this->isSpanishParticiple($word)),
            default => $this->englishPassive($words),
        };
    }

    /**
     * Small words that carry no topic of their own ("the", "in", "de"…), ignored when
     * looking for the words of a keyphrase.
     *
     * @return array<int, string>
     */
    public function functionWords(): array
    {
        return match ($this->code) {
            'fr' => ['le', 'la', 'les', 'l', 'un', 'une', 'des', 'du', 'de', 'd', 'au', 'aux', 'et', 'ou', 'en', 'a', 'à', 'pour', 'par', 'sur', 'dans', 'avec', 'que', 'qui', 'ce', 'ces', 'son', 'sa', 'ses', 'votre', 'vos', 'notre', 'nos', 'est'],
            'de' => ['der', 'die', 'das', 'den', 'dem', 'des', 'ein', 'eine', 'einen', 'einem', 'einer', 'und', 'oder', 'in', 'im', 'am', 'an', 'auf', 'für', 'mit', 'von', 'vom', 'zu', 'zum', 'zur', 'bei', 'nach', 'aus', 'ist', 'ihr', 'ihre', 'unser', 'unsere'],
            'es' => ['el', 'la', 'los', 'las', 'un', 'una', 'unos', 'unas', 'de', 'del', 'al', 'y', 'o', 'en', 'a', 'para', 'por', 'con', 'que', 'su', 'sus', 'es', 'se', 'lo'],
            default => ['the', 'a', 'an', 'and', 'or', 'of', 'in', 'on', 'at', 'to', 'for', 'with', 'by', 'from', 'is', 'are', 'your', 'our', 'my', 'its', 'as', 'into'],
        };
    }

    /**
     * @return array<int, string>
     */
    protected function transitionWords(): array
    {
        return match ($this->code) {
            'fr' => ['ainsi', 'alors', 'aussi', 'cependant', 'certes', 'donc', 'enfin', 'ensuite', 'également', 'néanmoins', 'notamment', 'pourtant', 'puis', 'toutefois', 'car', 'mais', 'finalement', 'effectivement', 'évidemment', 'sinon', 'quand', 'lorsque', 'puisque', 'malgré', 'outre', 'surtout', 'bref', 'depuis', 'avant', 'après', 'pendant', 'tandis', 'd\'abord', 'd\'ailleurs', 'premièrement', 'deuxièmement', 'auparavant', 'désormais', 'dorénavant', 'parallèlement', 'inversement', 'autrement', 'précisément', 'naturellement', 'heureusement', 'malheureusement', 'simultanément', 'comme'],
            'de' => ['aber', 'allerdings', 'also', 'anschließend', 'auch', 'außerdem', 'bevor', 'beispielsweise', 'dagegen', 'daher', 'damit', 'danach', 'dann', 'darum', 'denn', 'deshalb', 'deswegen', 'doch', 'ebenfalls', 'ebenso', 'endlich', 'entweder', 'erstens', 'folglich', 'ferner', 'gleichzeitig', 'jedoch', 'schließlich', 'sodass', 'sobald', 'sofern', 'sogar', 'sondern', 'später', 'stattdessen', 'trotzdem', 'weil', 'wenn', 'während', 'zudem', 'zuerst', 'zuletzt', 'zunächst', 'zweitens', 'nachdem', 'obwohl', 'insbesondere', 'vorher', 'dennoch', 'nämlich', 'somit', 'letztlich', 'übrigens', 'falls', 'hingegen', 'demnach', 'infolgedessen', 'ebenso', 'außerdem', 'vorab', 'abschließend'],
            'es' => ['además', 'aunque', 'así', 'asimismo', 'entonces', 'finalmente', 'igualmente', 'luego', 'mientras', 'porque', 'pues', 'primero', 'segundo', 'también', 'pero', 'sino', 'incluso', 'todavía', 'después', 'antes', 'cuando', 'aun', 'consecuentemente', 'efectivamente', 'evidentemente', 'posteriormente', 'previamente', 'simultáneamente', 'generalmente', 'particularmente', 'especialmente', 'concretamente', 'obviamente', 'ciertamente', 'tampoco', 'finalmente', 'primeramente', 'seguidamente', 'igualmente', 'contrariamente', 'como'],
            default => ['accordingly', 'additionally', 'afterward', 'afterwards', 'also', 'although', 'altogether', 'another', 'basically', 'because', 'before', 'besides', 'but', 'certainly', 'chiefly', 'comparatively', 'concurrently', 'consequently', 'contrarily', 'conversely', 'correspondingly', 'despite', 'during', 'earlier', 'emphatically', 'equally', 'especially', 'eventually', 'evidently', 'explicitly', 'finally', 'firstly', 'following', 'formerly', 'forthwith', 'fourthly', 'further', 'furthermore', 'generally', 'hence', 'henceforth', 'however', 'identically', 'indeed', 'initially', 'instead', 'lastly', 'later', 'lest', 'likewise', 'markedly', 'meanwhile', 'moreover', 'nevertheless', 'nonetheless', 'nor', 'notwithstanding', 'obviously', 'occasionally', 'otherwise', 'overall', 'particularly', 'presently', 'previously', 'rather', 'regardless', 'secondly', 'shortly', 'significantly', 'similarly', 'simultaneously', 'since', 'so', 'soon', 'specifically', 'still', 'straightaway', 'subsequently', 'surely', 'surprisingly', 'than', 'then', 'thereafter', 'therefore', 'thereupon', 'thirdly', 'though', 'thus', 'till', 'undeniably', 'undoubtedly', 'unless', 'unlike', 'unquestionably', 'until', 'when', 'whenever', 'whereas', 'while'],
        };
    }

    /**
     * @return array<int, string>
     */
    protected function transitionPhrases(): array
    {
        return match ($this->code) {
            'fr' => ['en effet', 'par exemple', 'en outre', 'de plus', 'en revanche', 'par contre', 'au contraire', 'en fait', 'en somme', 'en résumé', 'en conclusion', 'c\'est-à-dire', 'de même', 'ainsi que', 'bien que', 'alors que', 'afin de', 'afin que', 'grâce à', 'à cause de', 'en raison de', 'pour cette raison', 'd\'une part', 'd\'autre part', 'tout d\'abord', 'en premier lieu', 'en général', 'en particulier', 'par ailleurs', 'de ce fait', 'par conséquent', 'en bref', 'dès que', 'au lieu de', 'malgré tout', 'avant tout', 'après tout', 'en même temps', 'parce que'],
            'de' => ['zum beispiel', 'im gegenteil', 'auf der anderen seite', 'mit anderen worten', 'im allgemeinen', 'vor allem', 'nicht nur', 'sondern auch', 'aus diesem grund', 'im gegensatz dazu', 'darüber hinaus', 'zum schluss', 'am ende', 'im folgenden', 'kurz gesagt', 'zusammenfassend', 'in der tat', 'so dass', 'als ob', 'im übrigen', 'auf diese weise', 'vor allem', 'zum einen', 'zum anderen', 'mit anderen worten'],
            'es' => ['sin embargo', 'por ejemplo', 'por lo tanto', 'por eso', 'por consiguiente', 'es decir', 'en cambio', 'a pesar de', 'en primer lugar', 'en segundo lugar', 'por último', 'en resumen', 'en conclusión', 'por otro lado', 'por una parte', 'por otra parte', 'de hecho', 'en realidad', 'al contrario', 'no obstante', 'a continuación', 'ya que', 'puesto que', 'dado que', 'así que', 'de modo que', 'de manera que', 'con el fin de', 'para que', 'a fin de', 'en particular', 'en general', 'sobre todo', 'además de', 'al mismo tiempo', 'antes de', 'después de', 'en efecto', 'o sea', 'así como'],
            default => ['above all', 'after all', 'after that', 'as a result', 'as long as', 'as soon as', 'as well as', 'at first', 'at last', 'at the same time', 'because of', 'by the way', 'even though', 'even so', 'for example', 'for instance', 'for this reason', 'in addition', 'in conclusion', 'in contrast', 'in fact', 'in other words', 'in particular', 'in short', 'in summary', 'in the end', 'in general', 'in order to', 'in the meantime', 'in the same way', 'of course', 'on the other hand', 'on the contrary', 'so that', 'such as', 'that is', 'to begin with', 'to sum up', 'with this in mind', 'first of all', 'not only', 'rather than', 'as well'],
        };
    }

    protected function englishSyllables(string $word): int
    {
        $word = preg_replace('/[^a-z]/', '', $word);

        if (strlen($word) <= 3) {
            return 1;
        }

        // Silent endings: "-es" and "-ed" (except after t/d, as in "wanted"), and a final "e"
        // that is not part of "-le" after a consonant ("little") or a double "ee".
        $word = preg_replace('/(?<=[^aeiouy])es$|(?<=[^aeioudt])ed$/', '', $word);
        $word = preg_replace('/(?<![^aeiouy]l)(?<!e)e$/', '', $word);
        $word = preg_replace('/^y/', '', $word);

        $count = preg_match_all('/[aeiouy]+/', $word);

        // A vowel pair said as two syllables: "radio", "Tanzania", "video".
        $count += preg_match_all('/[^cst]i[ao]|eo|ua/', $word);

        return $count;
    }

    protected function spanishSyllables(string $word): int
    {
        // Every vowel group is a syllable; inside a group, each strong vowel (a, e, o, or an
        // accented i/u) starts a new one (hiatus), while weak vowels join it (diphthong).
        $count = 0;
        preg_match_all('/[aeiouáéíóúü]+/u', $word, $groups);

        foreach ($groups[0] as $group) {
            $strong = preg_match_all('/[aeoáéíóú]/u', $group);
            $count += max(1, $strong);
        }

        return $count;
    }

    protected function frenchSyllables(string $word): int
    {
        $count = preg_match_all('/[aeiouyàâäéèêëîïôöûùüÿœæ]+/u', $word);

        // A mute final "e" / "es" is not pronounced ("table", "safaris" excepted).
        if ($count > 1 && preg_match('/[^aeiouy]es?$/u', $word)) {
            $count--;
        }

        return $count;
    }

    /**
     * @param  array<int, string>  $words
     */
    protected function englishPassive(array $words): bool
    {
        $auxiliaries = ['am', 'is', 'are', 'was', 'were', 'be', 'been', 'being', 'get', 'gets', 'got', 'gotten', 'getting'];

        foreach ($words as $index => $word) {
            if (! in_array($word, $auxiliaries, true)) {
                continue;
            }

            // Allow one adverb or "not" between the auxiliary and the participle.
            foreach ([1, 2] as $offset) {
                $next = $words[$index + $offset] ?? null;

                if ($next === null) {
                    break;
                }

                if ($this->isEnglishParticiple($next)) {
                    return true;
                }

                if ($next !== 'not' && ! str_ends_with($next, 'ly')) {
                    break;
                }
            }
        }

        return false;
    }

    protected function isEnglishParticiple(string $word): bool
    {
        if (in_array($word, self::ENGLISH_IRREGULAR_PARTICIPLES, true)) {
            return true;
        }

        return strlen($word) > 4
            && str_ends_with($word, 'ed')
            && ! str_ends_with($word, 'eed')
            && ! in_array($word, ['hundred', 'sacred', 'naked', 'wicked', 'rugged', 'ragged', 'kindred', 'wretched', 'beloved', 'crooked', 'aged'], true);
    }

    /**
     * @param  array<int, string>  $words
     */
    protected function germanPassive(array $words): bool
    {
        $auxiliaries = ['wird', 'werden', 'wurde', 'wurden', 'worden', 'werde', 'wirst', 'würde', 'würden'];

        if (! array_intersect($words, $auxiliaries)) {
            return false;
        }

        if (in_array('worden', $words, true)) {
            return true;
        }

        foreach ($words as $word) {
            if (mb_strlen($word) >= 6 && (preg_match('/^ge\p{L}+(t|en)$/u', $word) || preg_match('/\p{L}{3,}iert$/u', $word))) {
                return true;
            }
        }

        return false;
    }

    /**
     * French and Spanish: a form of "être" / "ser" followed (within two words) by a past
     * participle.
     *
     * @param  array<int, string>  $words
     * @param  array<int, string>  $auxiliaries
     */
    protected function romancePassive(array $words, array $auxiliaries, callable $isParticiple): bool
    {
        foreach ($words as $index => $word) {
            if (! in_array($word, $auxiliaries, true)) {
                continue;
            }

            foreach ([1, 2] as $offset) {
                if (isset($words[$index + $offset]) && $isParticiple($words[$index + $offset])) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function isFrenchParticiple(string $word): bool
    {
        // Verbs of movement and change take "être" in the past tense, which is not passive.
        if (in_array($word, self::FRENCH_ETRE_VERBS, true)) {
            return false;
        }

        return mb_strlen($word) > 3 && (bool) preg_match('/(é|ée|és|ées|is|ise|ises|it|ite|its|ites|u|ue|us|ues|ert|erte|erts|ertes)$/u', $word)
            && ! in_array($word, ['plus', 'tous', 'nous', 'vous', 'sous', 'tout', 'tenu', 'cette', 'petit', 'petite', 'gratuit', 'gratuite', 'paradis', 'depuis', 'puis', 'aussi', 'ainsi', 'parmi', 'midi', 'alors', 'souvent'], true);
    }

    protected function isSpanishParticiple(string $word): bool
    {
        return (bool) preg_match('/(ado|ada|ados|adas|ido|ida|idos|idas)$/u', $word) && mb_strlen($word) > 4
            || in_array($word, ['hecho', 'hecha', 'hechos', 'hechas', 'dicho', 'dicha', 'escrito', 'escrita', 'visto', 'vista', 'puesto', 'puesta', 'abierto', 'abierta', 'cubierto', 'cubierta', 'vuelto', 'roto', 'rota', 'muerto', 'resuelto', 'descubierto', 'descubierta', 'construido', 'construida'], true);
    }

    protected const FRENCH_ETRE = ['est', 'sont', 'était', 'étaient', 'été', 'sera', 'seront', 'serait', 'seraient', 'fut', 'furent', 'soit', 'soient', 'être', 'étant'];

    protected const FRENCH_ETRE_VERBS = ['allé', 'allée', 'allés', 'allées', 'venu', 'venue', 'venus', 'venues', 'arrivé', 'arrivée', 'arrivés', 'arrivées', 'parti', 'partie', 'partis', 'parties', 'né', 'née', 'nés', 'nées', 'mort', 'morte', 'resté', 'restée', 'restés', 'devenu', 'devenue', 'devenus', 'entré', 'entrée', 'sorti', 'sortie', 'monté', 'montée', 'descendu', 'descendue', 'tombé', 'tombée', 'retourné', 'rentré', 'passé', 'revenu', 'revenue', 'situé', 'située', 'situés', 'situées'];

    protected const SPANISH_SER = ['es', 'son', 'fue', 'fueron', 'era', 'eran', 'será', 'serán', 'sería', 'serían', 'sido', 'ser', 'siendo', 'sea', 'sean'];

    protected const ENGLISH_IRREGULAR_PARTICIPLES = [
        'arisen', 'awoken', 'beaten', 'become', 'begun', 'bent', 'bitten', 'blown', 'broken', 'brought', 'built', 'burnt', 'bought',
        'caught', 'chosen', 'dealt', 'done', 'drawn', 'driven', 'eaten', 'fallen', 'fed', 'felt', 'fought', 'found', 'flown',
        'forbidden', 'forgotten', 'forgiven', 'frozen', 'given', 'grown', 'hung', 'heard', 'hidden', 'held', 'hurt', 'kept',
        'known', 'laid', 'led', 'left', 'lent', 'lit', 'lost', 'made', 'meant', 'met', 'paid', 'ridden', 'risen', 'sought',
        'sold', 'sent', 'shaken', 'shown', 'shut', 'sung', 'sunk', 'spoken', 'spent', 'spun', 'spread', 'stolen', 'stuck',
        'struck', 'sworn', 'swept', 'taken', 'taught', 'torn', 'told', 'thought', 'thrown', 'understood', 'woken', 'worn',
        'woven', 'won', 'written', 'withdrawn', 'overtaken', 'undertaken', 'overseen', 'rebuilt', 'run', 'seen', 'set', 'put',
    ];
}
