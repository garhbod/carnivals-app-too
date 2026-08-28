<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('media-library.disk_name'));
});

function fakeImageUpload(string $name = 'avatar.jpg'): UploadedFile
{
    $tmp = tempnam(sys_get_temp_dir(), 'avatar_test_');
    // Create a real 1x1 JPEG using GD
    $img = imagecreatetruecolor(1, 1);
    imagejpeg($img, $tmp, 90);
    imagedestroy($img);

    return new UploadedFile($tmp, $name, 'image/jpeg', null, true);
}

test('user can upload an avatar', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('profile.avatar.update'), [
        'avatar' => fakeImageUpload(),
    ]);

    $response->assertRedirect(route('profile.edit'));

    expect($user->fresh()->getFirstMedia('avatar'))->not->toBeNull();
    expect($user->fresh()->avatar)->not->toBeNull();
});

test('uploading a new avatar replaces the old one', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('profile.avatar.update'), [
        'avatar' => fakeImageUpload('first.jpg'),
    ]);

    $this->actingAs($user)->post(route('profile.avatar.update'), [
        'avatar' => fakeImageUpload('second.jpg'),
    ]);

    expect($user->fresh()->getMedia('avatar'))->toHaveCount(1);
    expect($user->fresh()->getFirstMedia('avatar')->file_name)->toBe('second.jpg');
});

test('avatar must be an image', function () {
    $user = User::factory()->create();

    $tmp = tempnam(sys_get_temp_dir(), 'avatar_test_');
    file_put_contents($tmp, '%PDF-1.4 fake content');

    $response = $this->actingAs($user)->post(route('profile.avatar.update'), [
        'avatar' => new UploadedFile($tmp, 'document.pdf', 'application/pdf', null, true),
    ]);

    $response->assertSessionHasErrors('avatar');
    expect($user->fresh()->getMedia('avatar'))->toHaveCount(0);
});

test('avatar must be under 2048 KB', function () {
    $user = User::factory()->create();

    $tmp = tempnam(sys_get_temp_dir(), 'avatar_test_');
    file_put_contents($tmp, str_repeat('x', 3 * 1024 * 1024)); // 3MB

    $response = $this->actingAs($user)->post(route('profile.avatar.update'), [
        'avatar' => new UploadedFile($tmp, 'large.jpg', 'image/jpeg', null, true),
    ]);

    $response->assertSessionHasErrors('avatar');
});

test('user can remove their avatar', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('profile.avatar.update'), [
        'avatar' => fakeImageUpload(),
    ]);

    expect($user->fresh()->getMedia('avatar'))->toHaveCount(1);

    $response = $this->actingAs($user)->delete(route('profile.avatar.destroy'));

    $response->assertRedirect(route('profile.edit'));
    expect($user->fresh()->getMedia('avatar'))->toHaveCount(0);
    expect($user->fresh()->avatar)->toBeNull();
});

test('avatar url is available on serialized user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('profile.avatar.update'), [
        'avatar' => fakeImageUpload(),
    ]);

    $serialized = $user->fresh()->toArray();
    expect($serialized['avatar'])->not->toBeNull();
});

test('avatar must be provided', function () {
    $response = $this->actingAs(User::factory()->create())
        ->post(route('profile.avatar.update'));

    $response->assertSessionHasErrors('avatar');
});
