<?php

use App\Models\Bill;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    // Only the upload matters here, not the reading.
    Queue::fake();
});

it('accepts JPG and PNG photos', function (string $fileName) {
    uploadReceiptPhoto(UploadedFile::fake()->image($fileName))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Bill::count())->toBe(1);
})->with(['struk.jpg', 'struk.jpeg', 'struk.png']);

it('turns away anything that is not a photo up to 5 MB', function (UploadedFile $file, string $message) {
    uploadReceiptPhoto($file)->assertSessionHasErrors(['photo' => $message]);

    expect(Bill::count())->toBe(0);
})->with([
    'a PDF' => [
        fn () => UploadedFile::fake()->create('struk.pdf', 100, 'application/pdf'),
        'Foto struk harus berupa JPG atau PNG.',
    ],
    'a GIF' => [
        fn () => UploadedFile::fake()->image('struk.gif'),
        'Foto struk harus berupa JPG atau PNG.',
    ],
    'a photo over 5 MB' => [
        fn () => UploadedFile::fake()->image('struk.jpg')->size(5 * 1024 + 1),
        'Foto struk maksimal 5 MB.',
    ],
]);

it('reads 5 photos an hour from one network', function () {
    foreach (range(1, 5) as $upload) {
        uploadReceiptPhoto()->assertSessionHasNoErrors();
    }

    uploadReceiptPhoto()->assertSessionHasErrors([
        'photo' => 'Batas baca struk tercapai. Coba lagi nanti atau isi manual.',
    ]);

    // Typing the receipt in has no limit, and other networks are not affected.
    startBill();
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2']);
    uploadReceiptPhoto()->assertSessionHasNoErrors();

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
    $this->travel(61)->minutes();
    uploadReceiptPhoto()->assertSessionHasNoErrors();
});

it('reads 20 photos a day from one network', function () {
    foreach (range(1, 4) as $hour) {
        foreach (range(1, 5) as $upload) {
            uploadReceiptPhoto()->assertSessionHasNoErrors();
        }

        $this->travel(61)->minutes();
    }

    uploadReceiptPhoto()->assertSessionHasErrors('photo');

    $this->travel(1)->days();
    uploadReceiptPhoto()->assertSessionHasNoErrors();
});
