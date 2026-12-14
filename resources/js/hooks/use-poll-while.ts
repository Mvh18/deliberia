import { usePoll } from '@inertiajs/react';
import { useEffect } from 'react';

/**
 * Recarga las props indicadas cada 3 s mientras `active` sea verdadero
 * (por ejemplo, mientras haya metadatos pendientes) y se detiene después.
 */
export function usePollWhile(active: boolean, only: string[]): void {
    const { start, stop } = usePoll(3000, { only }, { autoStart: false });

    useEffect(() => {
        if (active) {
            start();
        } else {
            stop();
        }
    }, [active, start, stop]);
}
