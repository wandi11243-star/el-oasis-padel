import {
    BarController,
    ArcElement,
    DoughnutController,
    BarElement,
    CategoryScale,
    Chart,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';
import { formatRupiahShort } from '@/lib/format';

/**
 * Registrasi Chart.js sekali (tree-shaken) + palet prototype (docs/06 §Tema).
 */
Chart.register(
    ArcElement,
    DoughnutController,
    BarController,
    BarElement,
    LineController,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Filler,
    Legend,
    Tooltip,
);

Chart.defaults.font.family = "'Plus Jakarta Sans', 'Segoe UI', sans-serif";
Chart.defaults.color = '#6b8390';

export const CHART_COLORS = [
    '#2ECC71',
    '#17A2B8',
    '#1B6FD8',
    '#9B59B6',
    '#F39C12',
    '#E74C3C',
    '#1ABC9C',
    '#34495E',
    '#E67E22',
    '#7F8C8D',
    '#27AE60',
    '#2980B9',
] as const;

export const rupiahTick = (v: string | number): string =>
    formatRupiahShort(Number(v));
