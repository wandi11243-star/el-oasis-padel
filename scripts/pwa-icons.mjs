import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { PNG } from 'pngjs';

const brand = new URL('../public/images/brand/', import.meta.url);
const logo = PNG.sync.read(readFileSync(new URL('el-oasis-icon.png', brand)));
const apps = {
    team: [
        [7, 40, 34],
        [21, 126, 79],
    ],
    academy: [
        [10, 33, 82],
        [35, 110, 195],
    ],
    hris: [
        [37, 17, 68],
        [112, 66, 169],
    ],
};
const variants = [
    ['icon-192', 192, false],
    ['icon-512', 512, false],
    ['icon-maskable-512', 512, true],
    ['apple-touch-icon-180', 180, true],
];

const circuits = [
    [0.06, 0.32, 0.17, 0.32],
    [0.17, 0.32, 0.26, 0.23],
    [0.26, 0.23, 0.37, 0.23],
    [0.12, 0.2, 0.2, 0.2],
    [0.2, 0.2, 0.29, 0.11],
    [0.29, 0.11, 0.47, 0.11],
    [0.56, 0.89, 0.7, 0.89],
    [0.7, 0.89, 0.8, 0.79],
    [0.8, 0.79, 0.94, 0.79],
    [0.73, 0.93, 0.82, 0.84],
    [0.82, 0.84, 0.91, 0.84],
    [0.73, 0.12, 0.84, 0.12],
    [0.84, 0.12, 0.93, 0.21],
];
const terminals = [
    [0.37, 0.23],
    [0.47, 0.11],
    [0.56, 0.89],
    [0.91, 0.84],
    [0.73, 0.12],
];
const racketHoles = [
    [0, -0.05],
    [-0.037, -0.016],
    [0, -0.016],
    [0.037, -0.016],
    [-0.037, 0.02],
    [0, 0.02],
    [0.037, 0.02],
];
const clamp = (value) => Math.max(0, Math.min(1, value));

function segmentDistance(x, y, [left, top, right, bottom]) {
    const dx = right - left;
    const dy = bottom - top;
    const position = clamp(
        ((x - left) * dx + (y - top) * dy) / (dx * dx + dy * dy),
    );
    return Math.hypot(x - left - position * dx, y - top - position * dy);
}

function accent(app, x, y, size) {
    const stroke = (distance, width) => clamp((width - distance) * size + 0.5);
    if (app === 'team') {
        const traces = Math.min(
            ...circuits.map((line) => segmentDistance(x, y, line)),
        );
        const nodes = Math.min(
            ...terminals.map(([cx, cy]) =>
                Math.abs(Math.hypot(x - cx, y - cy) - 0.012),
            ),
        );
        return Math.max(46 * stroke(traces, 0.004), 68 * stroke(nodes, 0.004));
    }

    if (app === 'academy') {
        const dx = x - 0.805;
        const dy = y - 0.69;
        const u = (dx - dy) * Math.SQRT1_2;
        const v = (dx + dy) * Math.SQRT1_2;
        const head = Math.hypot(u / 0.094, v / 0.117);
        const holes = Math.min(
            ...racketHoles.map(([hx, hy]) => Math.hypot(u - hx, v - hy)),
        );
        const handle = segmentDistance(u, v, [0, 0.111, 0, 0.217]);
        const bx = x - 0.2;
        const by = y - 0.21;
        const ball = Math.hypot(bx, by);
        const seam = Math.abs(Math.hypot(bx + 0.05, by - 0.03) - 0.062);
        return Math.max(
            48 * stroke(Math.abs(head - 1) * 0.094, 0.005),
            39 * stroke(holes, 0.007),
            45 * stroke(handle, 0.011),
            52 * stroke(Math.abs(ball - 0.057), 0.004),
            42 * stroke(seam, 0.004) * stroke(ball, 0.056),
        );
    }

    const edgeX = Math.abs(x - 0.5);
    const edgeY = Math.abs(y - 0.5);
    const bracket = segmentDistance(edgeX, edgeY, [0.325, 0.25, 0.325, 0.325]);
    const cap = segmentDistance(edgeX, edgeY, [0.25, 0.325, 0.325, 0.325]);
    const scanLine = stroke(Math.abs(y - 0.87), 0.002) * stroke(edgeX, 0.2);
    return Math.max(43 * stroke(Math.min(bracket, cap), 0.004), 31 * scanLine);
}

function logoPixel(x, y, channel) {
    if (x < 0 || y < 0 || x >= 1 || y >= 1) return 0;
    const column = x * (logo.width - 1);
    const row = y * (logo.height - 1);
    const left = Math.floor(column);
    const top = Math.floor(row);
    const dx = column - left;
    const dy = row - top;
    const index = (top * logo.width + left) * 4 + channel;
    const nextRow = index + logo.width * 4;
    return (
        ((logo.data[index] * (1 - dx) + logo.data[index + 4] * dx) * (1 - dy) +
            (logo.data[nextRow] * (1 - dx) + logo.data[nextRow + 4] * dx) *
                dy) /
        255
    );
}

for (const [app, [dark, light]] of Object.entries(apps)) {
    const directory = new URL(app + '/', brand);
    mkdirSync(directory, { recursive: true });

    for (const [name, size, fullBleed] of variants) {
        const png = new PNG({ width: size, height: size });
        const logoSize = 0.54;
        for (let row = 0; row < size; row++) {
            for (let column = 0; column < size; column++) {
                const x = (column + 0.5) / size;
                const y = (row + 0.5) / size;
                const shape =
                    (Math.abs(x - 0.5) ** 4 + Math.abs(y - 0.5) ** 4) ** 0.25;
                const offset = (row * size + column) * 4;
                const gradient = (x + y) / 2;
                const glow =
                    24 * Math.exp(-12 * ((x - 0.28) ** 2 + (y - 0.17) ** 2));
                const outline = Math.abs(shape - 0.464) < 0.002 ? 15 : 0;
                const dottedTexture =
                    Math.hypot((x % 0.055) - 0.0275, (y % 0.055) - 0.0275) <
                    0.0025;
                const logoX = (x - 0.5) / logoSize + 0.5;
                const logoY = (y - 0.5) / logoSize + 0.5;
                const alpha = logoPixel(logoX, logoY, 3);
                const inset = Math.max(
                    0,
                    Math.min(1, (0.32 - shape) * size + 0.5),
                );
                const highlight = inset * (0.93 - 0.2 * gradient);

                const backgroundAccent = accent(app, x, y, size);
                for (let channel = 0; channel < 3; channel++) {
                    const background =
                        dark[channel] * (1 - gradient) +
                        light[channel] * gradient;
                    const texture = glow + outline + (dottedTexture ? 16 : 0);
                    const glass =
                        (background + texture + backgroundAccent) *
                            (1 - highlight) +
                        235 * highlight;
                    const logoColor = 255 * logoPixel(logoX, logoY, channel);
                    png.data[offset + channel] = Math.round(
                        glass * (1 - alpha) + logoColor * alpha,
                    );
                }
                png.data[offset + 3] = fullBleed
                    ? 255
                    : Math.round(
                          255 *
                              Math.max(
                                  0,
                                  Math.min(1, (0.5 - shape) * size + 0.5),
                              ),
                      );
            }
        }
        writeFileSync(new URL(name + '.png', directory), PNG.sync.write(png));
    }
}
