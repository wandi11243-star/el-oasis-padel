<script setup lang="ts">
import { COLORS, COURT_SLOTS, PLAN, SERVICE_LINE } from './floor-plan';
import type { CourtSlot } from './floor-plan';

/**
 * Top-view drawing of the club. The surroundings are faded so the three courts
 * stand out; it is decoration only, state lives in the buttons on top.
 */
const cars = [150, 245, 405, 560, 715, 870, 1030, 1190, 1350];
const bays = Array.from({ length: 17 }, (_, i) => 80 + i * 92);
const loungeTables = [
    // Between courts 1 and 2.
    ...[200, 345, 490, 635].map((x) => ({ x, y: 505 })),
    // Both sides of the walkway.
    ...[230, 360, 640].flatMap((y) => [
        { x: 800, y },
        { x: 1010, y },
    ]),
];
const planters = [170, 330, 500, 575, 760];
const palms = [
    { x: 34, y: 220, r: 30 },
    { x: 36, y: 430, r: 26 },
    { x: 32, y: 660, r: 32 },
    { x: 1550, y: 200, r: 28 },
    { x: 1552, y: 470, r: 32 },
    { x: 1548, y: 720, r: 26 },
    { x: 905, y: 205, r: 24 },
    { x: 905, y: 815, r: 28 },
];
const shrubs = [
    ...Array.from({ length: 24 }, (_, i) => ({ x: 70 + i * 40, y: 884 })),
    ...Array.from({ length: 14 }, (_, i) => ({ x: 1580, y: 150 + i * 53 })),
];
const leaves = [0, 45, 90, 135, 180, 225, 270, 315];

function serviceLines(slot: CourtSlot): number[][] {
    const { x, y, width, height } = slot;
    const cx = x + width / 2;
    const cy = y + height / 2;

    if (slot.axis === 'horizontal') {
        const reach = (width / 2) * SERVICE_LINE;

        return [
            [cx - reach, y, cx - reach, y + height],
            [cx + reach, y, cx + reach, y + height],
            [cx - reach, cy, cx + reach, cy],
        ];
    }

    const reach = (height / 2) * SERVICE_LINE;

    return [
        [x, cy - reach, x + width, cy - reach],
        [x, cy + reach, x + width, cy + reach],
        [cx, cy - reach, cx, cy + reach],
    ];
}

function net(slot: CourtSlot): number[] {
    const { x, y, width, height } = slot;

    return slot.axis === 'horizontal'
        ? [x + width / 2, y - 8, x + width / 2, y + height + 8]
        : [x - 8, y + height / 2, x + width + 8, y + height / 2];
}
</script>

<template>
    <svg
        :viewBox="`0 0 ${PLAN.width} ${PLAN.height}`"
        class="block h-auto w-full"
        aria-hidden="true"
        focusable="false"
        data-test="floor-art"
    >
        <rect :width="PLAN.width" :height="PLAN.height" :fill="COLORS.ground" />

        <g opacity="0.38" data-test="floor-surroundings">
            <!-- Parking, with cars seen from above -->
            <rect
                x="70"
                y="8"
                width="1520"
                height="108"
                :fill="COLORS.parking"
            />
            <line
                v-for="x in bays"
                :key="`bay-${x}`"
                :x1="x"
                y1="14"
                :x2="x"
                y2="110"
                :stroke="COLORS.parkingLine"
                stroke-width="4"
            />
            <g v-for="(x, i) in cars" :key="`car-${x}`">
                <rect
                    :x="x"
                    y="20"
                    width="54"
                    height="88"
                    rx="18"
                    :fill="COLORS.car[i % COLORS.car.length]"
                    stroke="#475569"
                    stroke-width="3"
                />
                <rect
                    :x="x + 7"
                    y="38"
                    width="40"
                    height="20"
                    rx="6"
                    fill="#64748b"
                />
                <rect
                    :x="x + 8"
                    y="76"
                    width="38"
                    height="14"
                    rx="5"
                    fill="#64748b"
                />
            </g>
            <rect
                x="8"
                y="12"
                width="54"
                height="100"
                rx="8"
                :fill="COLORS.building"
                :stroke="COLORS.wall"
                stroke-width="4"
            />
            <text
                transform="translate(43 62) rotate(-90)"
                text-anchor="middle"
                font-size="20"
                font-weight="700"
                :fill="COLORS.label"
            >
                SATPAM
            </text>

            <!-- Gardens around the edges -->
            <rect x="0" y="122" width="72" height="778" :fill="COLORS.garden" />
            <rect
                x="0"
                y="866"
                width="1600"
                height="34"
                :fill="COLORS.garden"
            />
            <rect
                x="1520"
                y="122"
                width="80"
                height="778"
                :fill="COLORS.garden"
            />
            <circle
                v-for="(shrub, i) in shrubs"
                :key="`shrub-${i}`"
                :cx="shrub.x"
                :cy="shrub.y"
                :r="i % 3 === 0 ? 15 : 11"
                :fill="i % 2 ? COLORS.leaf : COLORS.leafLight"
            />

            <!-- Walkway between the courts -->
            <rect
                x="858"
                y="130"
                width="94"
                height="730"
                :fill="COLORS.paving"
                :stroke="COLORS.wall"
                stroke-width="3"
            />
            <line
                v-for="i in 18"
                :key="`step-${i}`"
                x1="858"
                :y1="130 + i * 38"
                x2="952"
                :y2="130 + i * 38"
                :stroke="COLORS.wall"
                stroke-width="2"
            />
            <g v-for="y in planters" :key="`planter-${y}`">
                <rect
                    x="872"
                    :y="y"
                    width="66"
                    height="40"
                    rx="8"
                    :fill="COLORS.planter"
                />
                <circle
                    v-for="n in 3"
                    :key="n"
                    :cx="871 + n * 17"
                    :cy="y + 20"
                    r="13"
                    :fill="n % 2 ? COLORS.leaf : COLORS.leafLight"
                />
            </g>

            <!-- Lounge tables with two chairs -->
            <g
                v-for="(table, i) in loungeTables"
                :key="`table-${i}`"
                :transform="`translate(${table.x} ${table.y})`"
            >
                <rect
                    x="-30"
                    y="-24"
                    width="14"
                    height="48"
                    rx="6"
                    :fill="COLORS.chair"
                />
                <rect
                    x="16"
                    y="-24"
                    width="14"
                    height="48"
                    rx="6"
                    :fill="COLORS.chair"
                />
                <rect
                    x="-12"
                    y="-21"
                    width="24"
                    height="42"
                    rx="5"
                    :fill="COLORS.wood"
                    :stroke="COLORS.woodDark"
                    stroke-width="3"
                />
            </g>

            <!-- Benches below court 3 -->
            <g v-for="x in [1160, 1360]" :key="`bench-${x}`">
                <rect
                    :x="x"
                    y="728"
                    width="34"
                    height="26"
                    rx="7"
                    :fill="COLORS.chair"
                />
                <circle :cx="x + 55" cy="741" r="14" :fill="COLORS.wood" />
                <rect
                    :x="x + 76"
                    y="728"
                    width="34"
                    height="26"
                    rx="7"
                    :fill="COLORS.chair"
                />
            </g>

            <!-- Toilets and lockers -->
            <g :stroke="COLORS.wall" stroke-width="5">
                <rect
                    x="1000"
                    y="766"
                    width="260"
                    height="96"
                    :fill="COLORS.building"
                />
                <rect
                    x="1260"
                    y="766"
                    width="250"
                    height="96"
                    :fill="COLORS.building"
                />
            </g>
            <g
                font-size="24"
                font-weight="800"
                text-anchor="middle"
                :fill="COLORS.label"
            >
                <text x="1130" y="822">TOILET WANITA</text>
                <text x="1385" y="822">TOILET PRIA</text>
            </g>

            <!-- Palms seen from above -->
            <g
                v-for="(palm, i) in palms"
                :key="`palm-${i}`"
                :transform="`translate(${palm.x} ${palm.y})`"
            >
                <ellipse
                    v-for="angle in leaves"
                    :key="angle"
                    :cx="palm.r * 0.75"
                    cy="0"
                    :rx="palm.r"
                    :ry="palm.r * 0.28"
                    :fill="angle % 90 === 0 ? COLORS.leaf : COLORS.leafLight"
                    :transform="`rotate(${angle})`"
                />
                <circle :r="palm.r * 0.28" :fill="COLORS.woodDark" />
            </g>
        </g>

        <!-- The courts, at full strength -->
        <g v-for="(slot, i) in COURT_SLOTS" :key="`court-${i}`">
            <rect
                :x="slot.x - 12"
                :y="slot.y - 12"
                :width="slot.width + 24"
                :height="slot.height + 24"
                rx="8"
                :fill="COLORS.turfDark"
                :stroke="COLORS.glass"
                stroke-width="7"
            />
            <rect
                :x="slot.x"
                :y="slot.y"
                :width="slot.width"
                :height="slot.height"
                :fill="COLORS.turf"
                :stroke="COLORS.line"
                stroke-width="4"
            />
            <line
                v-for="(line, n) in serviceLines(slot)"
                :key="n"
                :x1="line[0]"
                :y1="line[1]"
                :x2="line[2]"
                :y2="line[3]"
                :stroke="COLORS.line"
                stroke-width="4"
            />
            <line
                :x1="net(slot)[0]"
                :y1="net(slot)[1]"
                :x2="net(slot)[2]"
                :y2="net(slot)[3]"
                :stroke="COLORS.net"
                stroke-width="7"
                stroke-dasharray="9 5"
            />
            <circle
                :cx="net(slot)[0]"
                :cy="net(slot)[1]"
                r="9"
                :fill="COLORS.net"
            />
            <circle
                :cx="net(slot)[2]"
                :cy="net(slot)[3]"
                r="9"
                :fill="COLORS.net"
            />
        </g>
    </svg>
</template>
