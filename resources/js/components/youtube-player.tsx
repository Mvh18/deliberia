import {
    forwardRef,
    useEffect,
    useImperativeHandle,
    useRef,
    useState,
} from 'react';

/** Subconjunto de la IFrame Player API oficial de YouTube que usa la aplicación. */
type YTPlayer = {
    seekTo(seconds: number, allowSeekAhead: boolean): void;
    playVideo(): void;
    getCurrentTime(): number;
    destroy(): void;
};

type YTNamespace = {
    Player: new (
        element: HTMLElement,
        options: {
            host: string;
            videoId: string;
            playerVars: Record<string, number>;
            events: { onReady: () => void };
        },
    ) => YTPlayer;
};

declare global {
    interface Window {
        YT?: YTNamespace;
        onYouTubeIframeAPIReady?: () => void;
    }
}

let apiPromise: Promise<YTNamespace> | null = null;

/** Carga el script oficial una sola vez y comparte la promesa entre componentes. */
function loadYouTubeApi(): Promise<YTNamespace> {
    if (window.YT?.Player) {
        return Promise.resolve(window.YT);
    }

    apiPromise ??= new Promise<YTNamespace>((resolve, reject) => {
        const previous = window.onYouTubeIframeAPIReady;

        window.onYouTubeIframeAPIReady = () => {
            previous?.();
            resolve(window.YT as YTNamespace);
        };

        const script = document.createElement('script');
        script.src = 'https://www.youtube.com/iframe_api';
        script.async = true;
        script.onerror = () => {
            apiPromise = null;
            reject(new Error('No se pudo cargar el reproductor de YouTube.'));
        };
        document.head.appendChild(script);
    });

    return apiPromise;
}

export type YouTubePlayerHandle = {
    /** Salta al segundo indicado y reproduce desde ahí. */
    seekAndPlay(seconds: number): void;
    /** Segundo actual del video, o null si el reproductor aún no está listo. */
    getCurrentTime(): number | null;
};

/**
 * Reproductor embebido oficial de YouTube (host sin cookies de seguimiento).
 * No descarga ni procesa el video: solo usa la API oficial del iframe.
 */
export const YouTubePlayer = forwardRef<
    YouTubePlayerHandle,
    { videoId: string; title: string }
>(function YouTubePlayer({ videoId, title }, ref) {
    const container = useRef<HTMLDivElement>(null);
    const player = useRef<YTPlayer | null>(null);
    const [failed, setFailed] = useState(false);

    useImperativeHandle(ref, () => ({
        seekAndPlay(seconds) {
            player.current?.seekTo(seconds, true);
            player.current?.playVideo();
        },
        getCurrentTime() {
            return player.current
                ? Math.floor(player.current.getCurrentTime())
                : null;
        },
    }));

    useEffect(() => {
        let cancelled = false;
        // La API sustituye este nodo por el iframe: se crea uno propio para poder limpiar.
        const mount = document.createElement('div');
        container.current?.appendChild(mount);

        loadYouTubeApi()
            .then((YT) => {
                if (cancelled) {
                    return;
                }

                player.current = new YT.Player(mount, {
                    host: 'https://www.youtube-nocookie.com',
                    videoId,
                    playerVars: { rel: 0, playsinline: 1 },
                    events: { onReady: () => undefined },
                });
            })
            .catch(() => setFailed(true));

        return () => {
            cancelled = true;
            player.current?.destroy();
            player.current = null;
            mount.remove();
        };
    }, [videoId]);

    if (failed) {
        return (
            <p className="text-sm text-muted-foreground">
                No se pudo cargar el reproductor.{' '}
                <a
                    href={`https://www.youtube.com/watch?v=${videoId}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="underline underline-offset-4"
                >
                    Ver «{title}» en YouTube
                </a>
            </p>
        );
    }

    return (
        <div
            ref={container}
            title={title}
            className="aspect-video w-full max-w-2xl overflow-hidden rounded-xl bg-muted [&_iframe]:size-full"
        />
    );
});
