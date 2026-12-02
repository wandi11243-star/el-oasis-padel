import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { PNG } from 'pngjs';

const brand = new URL('../public/images/brand/', import.meta.url);
const logo = PNG.sync.read(readFileSync(new URL('el-oasis-icon.png', brand)));
const apps = {
    team: [
        [11, 37, 64],
        [10, 104, 119],
    ],
    academy: [
        [11, 61, 46],
        [11, 123, 79],
    ],
    hris: [
        [24, 32, 71],
        [67, 80, 153],
    ],
};
const variants = [
    ['icon-192', 192, false],
    ['icon-512', 512, false],
    ['icon-maskable-512', 512, true],
    ['apple-touch-icon-180', 180, true],
];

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
                    Math.min(1, (0.355 - shape) * size + 0.5),
                );
                const highlight = inset * (0.86 - 0.26 * gradient);

                for (let channel = 0; channel < 3; channel++) {
                    const background =
                        dark[channel] * (1 - gradient) +
                        light[channel] * gradient;
                    const texture = glow + outline + (dottedTexture ? 16 : 0);
                    const glass =
                        (background + texture) * (1 - highlight) +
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
