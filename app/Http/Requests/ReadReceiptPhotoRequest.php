<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rules\File;

/**
 * The home page form with a receipt photo: the same title and name
 * as a manual bill, plus the photo.
 */
class ReadReceiptPhotoRequest extends StoreBillRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'photo' => ['required', File::types(['jpg', 'jpeg', 'png'])->max(5 * 1024)],
        ];
    }

    public function photo(): UploadedFile
    {
        $photo = $this->file('photo');

        // The rules above make sure it is a single uploaded file.
        assert($photo instanceof UploadedFile);

        return $photo;
    }
}
