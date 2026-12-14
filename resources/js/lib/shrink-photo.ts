/** Long enough for receipt text to stay sharp. */
const LONGEST_SIDE = 1600;
const JPEG_QUALITY = 0.85;

/**
 * Makes a phone photo quick to upload: at most 1600px on its longest
 * side, saved as JPEG. A 6 MB photo usually ends up well under 1 MB.
 * When the browser cannot do this, the original file is sent instead.
 */
export async function shrinkPhoto(photo: File): Promise<File> {
    try {
        const image = await createImageBitmap(photo, {
            imageOrientation: 'from-image',
        });
        const scale = Math.min(
            1,
            LONGEST_SIDE / Math.max(image.width, image.height),
        );

        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.width * scale);
        canvas.height = Math.round(image.height * scale);
        canvas
            .getContext('2d')
            ?.drawImage(image, 0, 0, canvas.width, canvas.height);
        image.close();

        const jpeg = await new Promise<Blob | null>((resolve) =>
            canvas.toBlob(resolve, 'image/jpeg', JPEG_QUALITY),
        );

        return jpeg === null
            ? photo
            : new File([jpeg], 'struk.jpg', { type: 'image/jpeg' });
    } catch {
        return photo;
    }
}
