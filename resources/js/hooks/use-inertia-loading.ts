import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const SHOW_DELAY_MS = 150;

/**
 * Track same-page Inertia visits (filters, pagination, retries) and expose a
 * delayed loading flag so fast responses do not flash a skeleton.
 */
export function useInertiaLoading(): boolean {
    const [isLoading, setIsLoading] = useState(false);
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

    useEffect(() => {
        const clearTimer = () => {
            if (timer.current !== null) {
                clearTimeout(timer.current);
                timer.current = null;
            }
        };

        const stopLoading = () => {
            clearTimer();
            setIsLoading(false);
        };

        const removeStart = router.on('start', (event) => {
            if (event.detail.visit.url.pathname !== window.location.pathname) {
                return;
            }

            clearTimer();
            timer.current = setTimeout(() => {
                timer.current = null;
                setIsLoading(true);
            }, SHOW_DELAY_MS);
        });

        const removeFinish = router.on('finish', stopLoading);
        const removeCancel = router.on('cancel', stopLoading);
        const removeNavigate = router.on('navigate', stopLoading);
        const removeNetworkError = router.on('networkError', stopLoading);

        return () => {
            clearTimer();
            removeStart();
            removeFinish();
            removeCancel();
            removeNavigate();
            removeNetworkError();
        };
    }, []);

    return isLoading;
}
