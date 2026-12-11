import { Fragment } from 'react';
import { cn } from '@/lib/utils';

const FURIGANA = /\{([^{}|]+)\|([^{}|]+)\}/gu;
const JAPANESE = /([　-〿぀-ヿㇰ-ㇿ㐀-䶿一-鿿！-｠･-ﾟ]+)/u;

/**
 * Renders question text that mixes Indonesian and Japanese.
 *
 * - `{漢字|かんじ}` becomes <ruby> with the reading on top (furigana).
 * - Japanese runs get `lang="ja"` so the browser picks a Japanese font
 *   (CLAUDE.md); Indonesian text keeps the normal font.
 * - Line breaks in the source are kept.
 */
export function JapaneseText({
    text,
    className,
    hideFurigana = false,
}: {
    text: string;
    className?: string;
    hideFurigana?: boolean;
}) {
    const parts: React.ReactNode[] = [];
    let last = 0;
    let key = 0;

    for (const match of text.matchAll(FURIGANA)) {
        const index = match.index ?? 0;
        parts.push(...plain(text.slice(last, index), () => key++));
        parts.push(
            <ruby key={`r${key++}`} lang="ja">
                {match[1]}
                {!hideFurigana && <rt className="text-[0.55em]">{match[2]}</rt>}
            </ruby>,
        );
        last = index + match[0].length;
    }

    parts.push(...plain(text.slice(last), () => key++));

    return (
        <span className={cn('whitespace-pre-line', className)}>{parts}</span>
    );
}

function plain(text: string, nextKey: () => number): React.ReactNode[] {
    if (text === '') {
        return [];
    }

    return text.split(JAPANESE).map((part, index) =>
        index % 2 === 1 ? (
            <span key={`j${nextKey()}`} lang="ja">
                {part}
            </span>
        ) : (
            <Fragment key={`t${nextKey()}`}>{part}</Fragment>
        ),
    );
}

/** Plain text without furigana markup, e.g. for titles and search results. */
export function stripFurigana(text: string): string {
    return text.replace(FURIGANA, '$1');
}
