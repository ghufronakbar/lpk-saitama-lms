import { AlertTriangle, Loader2, Volume2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

export type QuestionAudio =
    | { source: 'tts'; script: string }
    | { source: 'berkas'; url: string };

type VoiceState = 'checking' | 'ok' | 'missing' | 'unsupported';

/**
 * The script as it should be read aloud: speaker labels ("男：", "女：")
 * help the teacher reading the key but are not spoken; furigana markup
 * {漢字|かんじ} is read by its reading.
 */
export function speakable(script: string): string {
    return script
        .replace(/^[^：:\n]{1,8}[：:]\s*/gm, '')
        .replace(/\{([^{}|]+)\|([^{}|]+)\}/g, '$2')
        .replace(/\n+/g, '。 ');
}

/**
 * Whether this device can read Japanese aloud (K-013: TTS uses the
 * browser's own ja-JP voice; without one the teacher plays it from a laptop).
 */
export function useJapaneseVoice(): {
    state: VoiceState;
    voice: SpeechSynthesisVoice | null;
} {
    const [voice, setVoice] = useState<SpeechSynthesisVoice | null>(null);
    const [state, setState] = useState<VoiceState>(() =>
        typeof window !== 'undefined' && 'speechSynthesis' in window
            ? 'checking'
            : 'unsupported',
    );

    useEffect(() => {
        if (!('speechSynthesis' in window)) {
            return;
        }

        const pick = () => {
            const voices = window.speechSynthesis.getVoices();

            if (voices.length === 0) {
                return false;
            }

            const japanese =
                voices.find((v) => v.lang === 'ja-JP' && v.localService) ??
                voices.find((v) => v.lang.replace('_', '-').startsWith('ja'));

            setVoice(japanese ?? null);
            setState(japanese ? 'ok' : 'missing');

            return true;
        };

        if (pick()) {
            return;
        }

        window.speechSynthesis.addEventListener('voiceschanged', pick);
        // Some browsers never fire the event when there are no voices.
        const timeout = window.setTimeout(() => {
            if (!pick()) {
                setState('missing');
            }
        }, 2500);

        return () => {
            window.speechSynthesis.removeEventListener('voiceschanged', pick);
            window.clearTimeout(timeout);
        };
    }, []);

    return { state, voice };
}

/**
 * One play button for a listening question.
 *
 * `limit` 0 = unlimited (teachers, bank preview). With a limit, `onPlay`
 * asks the server first; the server counts plays, so reloading the page
 * does not give extra plays.
 */
export function ListeningAudio({
    audio,
    limit = 0,
    plays = 0,
    onPlay,
    className,
}: {
    audio: QuestionAudio;
    limit?: number;
    plays?: number;
    onPlay?: () => Promise<boolean>;
    className?: string;
}) {
    const { state, voice } = useJapaneseVoice();
    const [used, setUsed] = useState(plays);
    const [playing, setPlaying] = useState(false);
    const [asking, setAsking] = useState(false);
    const element = useRef<HTMLAudioElement | null>(null);

    useEffect(() => setUsed(plays), [plays]);

    useEffect(
        () => () => {
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
        },
        [],
    );

    const left = limit > 0 ? Math.max(0, limit - used) : null;
    const needsVoice = audio.source === 'tts';
    const blocked =
        (needsVoice && (state === 'missing' || state === 'unsupported')) ||
        left === 0 ||
        playing ||
        asking;

    const play = async () => {
        if (blocked) {
            return;
        }

        if (onPlay) {
            setAsking(true);
            const allowed = await onPlay().finally(() => setAsking(false));

            if (!allowed) {
                setUsed(limit);

                return;
            }
        }

        setUsed((count) => count + 1);
        setPlaying(true);

        if (audio.source === 'tts') {
            const utterance = new SpeechSynthesisUtterance(
                speakable(audio.script),
            );
            utterance.lang = 'ja-JP';
            utterance.voice = voice;
            utterance.rate = 0.9;
            utterance.onend = () => setPlaying(false);
            utterance.onerror = () => setPlaying(false);
            window.speechSynthesis.cancel();
            window.speechSynthesis.speak(utterance);

            return;
        }

        const player = element.current;

        if (player) {
            player.currentTime = 0;
            player.onended = () => setPlaying(false);
            player.onerror = () => setPlaying(false);
            await player.play().catch(() => setPlaying(false));
        }
    };

    return (
        <div className={cn('flex flex-wrap items-center gap-2', className)}>
            {audio.source === 'berkas' && (
                <audio ref={element} src={audio.url} preload="auto" />
            )}
            <Button
                type="button"
                variant={playing ? 'secondary' : 'outline'}
                onClick={play}
                disabled={blocked}
            >
                {playing || asking ? (
                    <Loader2 className="animate-spin" aria-hidden />
                ) : (
                    <Volume2 aria-hidden />
                )}
                {playing ? 'Sedang diputar…' : 'Putar audio'}
            </Button>
            {left !== null && (
                <span className="text-xs text-muted-foreground">
                    {left > 0
                        ? `Sisa ${left}× putar`
                        : 'Batas putar sudah habis'}
                </span>
            )}
            {needsVoice && (state === 'missing' || state === 'unsupported') && (
                <span className="flex items-center gap-1 text-xs text-amber-700 dark:text-amber-400">
                    <AlertTriangle className="size-3.5" aria-hidden />
                    Perangkat ini tidak punya suara Jepang. Minta guru
                    memutarnya.
                </span>
            )}
        </div>
    );
}
