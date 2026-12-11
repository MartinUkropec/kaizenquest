import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { Celebration } from '@/types/learning';
import type { FlashToast } from '@/types/ui';

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;
        const celebrations = (flash?.celebrations ?? []) as Celebration[];

        if (data) {
            toast[data.type](data.message);
        }

        // XP, level-ups and badges: shown one after another so none gets lost.
        celebrations.forEach((item, index) => {
            setTimeout(
                () =>
                    toast.success(item.title, {
                        description: item.description,
                    }),
                index * 400,
            );
        });
    });
}
