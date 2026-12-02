type Device = 'ios-safari' | 'ios-other' | 'android' | 'desktop';

type InstallPrompt = Event & {
    prompt(): Promise<{ outcome: 'accepted' | 'dismissed' }>;
};

export function detectInstallDevice(
    userAgent: string,
    platform: string,
    maxTouchPoints: number,
): Device {
    const ios =
        /iPad|iPhone|iPod/i.test(userAgent) ||
        (platform === 'MacIntel' && maxTouchPoints > 1);

    if (ios) {
        const safari =
            /Version\/[\d.]+.*Safari/i.test(userAgent) &&
            !/CriOS|FxiOS|EdgiOS|OPiOS|GSA|DuckDuckGo|YaBrowser|FBAN|FBAV|Instagram/i.test(
                userAgent,
            );
        return safari ? 'ios-safari' : 'ios-other';
    }

    return /Android/i.test(userAgent) ? 'android' : 'desktop';
}

export function isStandalone(): boolean {
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        (navigator as Navigator & { standalone?: boolean }).standalone === true
    );
}

let pendingPrompt: InstallPrompt | undefined;

export function takeInstallPrompt(): InstallPrompt | undefined {
    const prompt = pendingPrompt;
    pendingPrompt = undefined;
    return prompt;
}

export function getInstallPrompt(): InstallPrompt | undefined {
    return pendingPrompt;
}

export function initializePwa(): void {
    if (!document.querySelector('link[rel="manifest"]')) return;

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        pendingPrompt = event as InstallPrompt;
    });

    window.addEventListener('appinstalled', () => {
        pendingPrompt = undefined;
    });

    if (window.isSecureContext && 'serviceWorker' in navigator) {
        void navigator.serviceWorker
            .register('/sw.js')
            .catch((error: unknown) => {
                console.warn('El Oasis service worker:', error);
            });
    }
}
