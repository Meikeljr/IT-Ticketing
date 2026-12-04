import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import type { FlashToast } from '@/types/ui';

export function useFlashToast(): void {
    useEffect(() => {
        const offFlash = router.on('flash', (event) => {
            const flash = (event as CustomEvent).detail?.flash;
            const data = flash?.toast as FlashToast | undefined;

            if (!data) {
                return;
            }

            toast[data.type](data.message);
        });

        const offHttpException = router.on('httpException', (event) => {
            const status = event.detail.response.status;

            if (status === 419) {
                toast.error('Sesi Anda kedaluwarsa. Muat ulang halaman.');

                return;
            }

            if (status >= 500) {
                toast.error('Terjadi kesalahan pada server. Coba lagi.');
            }
        });

        const offNetworkError = router.on('networkError', () => {
            toast.error('Koneksi ke server gagal. Periksa jaringan Anda.');
        });

        return () => {
            offFlash();
            offHttpException();
            offNetworkError();
        };
    }, []);
}
