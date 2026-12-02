import type { Directive } from 'vue';
import type { Auth } from '@/types/auth';
import type { EnumRegistry } from '@/types/enums';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            enums: EnumRegistry;
            club: { name: string; open_hour: number; close_hour: number };
            sidebarOpen: boolean;
            pwa: { id: 'team' | 'academy' | 'hris'; label: string } | null;
            portals: { academy: string; team: string; isAcademy: boolean };
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface GlobalDirectives {
        vFocus: Directive<HTMLElement, boolean | undefined>;
    }

    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
