<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

it('offers public installation instructions and the host-specific manifest', function (string $host, string $id, string $name): void {
    $url = 'https://'.$host.'/install';

    $this->get($url)
        ->assertOk()
        ->assertSee('href="/'.$id.'.webmanifest"', false)
        ->assertSee('href="/images/brand/'.$id.'/apple-touch-icon-180.png"', false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Install')
            ->where('pwa.id', $id)
            ->where('appLabel', $name));

    $manifest = json_decode((string) file_get_contents(public_path($id.'.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
    expect($manifest['id'])->toBe('/'.$id)
        ->and($manifest['name'])->toBe($name)
        ->and($manifest['start_url'])->toBe('/')
        ->and($manifest['scope'])->toBe('/')
        ->and($manifest['display'])->toBe('standalone')
        ->and(array_column($manifest['icons'], 'purpose'))->toContain('maskable');

    foreach ($manifest['icons'] as $icon) {
        [$width, $height] = getimagesize(public_path(ltrim($icon['src'], '/')));
        expect($width.'x'.$height)->toBe($icon['sizes']);
    }
})->with([
    ['team.eloasispadel.com', 'team', 'El Oasis Team'],
    ['academy.eloasispadel.com', 'academy', 'El Oasis Academy'],
    ['hris.eloasispadel.com', 'hris', 'El Oasis Absensi'],
]);

it('does not expose the installation guide on the public website', function (): void {
    $this->get('https://eloasispadel.com/install')->assertNotFound();
    $this->get('https://www.eloasispadel.com/install')->assertNotFound();
});
