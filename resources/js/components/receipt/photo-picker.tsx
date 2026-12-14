import { Camera } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { shrinkPhoto } from '@/lib/shrink-photo';
import { cn } from '@/lib/utils';

type PhotoPickerProps = {
    photo: File | null;
    onChange: (photo: File) => void;
    error?: string;
};

/**
 * The big "Foto / pilih struk" box. On a phone it offers the camera or
 * the gallery. The photo is shrunk before it is handed back.
 */
export function PhotoPicker({ photo, onChange, error }: PhotoPickerProps) {
    const [preview, setPreview] = useState<string | null>(null);
    const [preparing, setPreparing] = useState(false);

    // Show the chosen photo, and free its memory once it is replaced.
    useEffect(() => {
        if (photo === null) {
            return;
        }

        const url = URL.createObjectURL(photo);
        setPreview(url);

        return () => URL.revokeObjectURL(url);
    }, [photo]);

    async function choose(file: File | undefined) {
        if (file === undefined) {
            return;
        }

        setPreparing(true);
        onChange(await shrinkPhoto(file));
        setPreparing(false);
    }

    return (
        <div className="grid gap-2">
            <label
                htmlFor="photo"
                className={cn(
                    'flex min-h-48 cursor-pointer flex-col items-center justify-center gap-2 overflow-hidden rounded-lg border-2 border-dashed bg-card p-4 text-center',
                    error ? 'border-destructive' : 'border-primary/40',
                )}
            >
                {preview ? (
                    <>
                        <img
                            src={preview}
                            alt="Foto struk yang dipilih"
                            className="max-h-64 rounded-md object-contain"
                        />
                        <span className="text-sm font-medium text-primary">
                            Ganti foto
                        </span>
                    </>
                ) : (
                    <>
                        <Camera className="size-8 text-primary" />
                        <span className="font-semibold">
                            {preparing
                                ? 'Menyiapkan foto…'
                                : 'Foto / pilih struk'}
                        </span>
                        <span className="text-sm text-muted-foreground">
                            JPG atau PNG
                        </span>
                    </>
                )}
            </label>
            <input
                id="photo"
                type="file"
                accept="image/jpeg,image/png"
                className="sr-only"
                onChange={(event) => choose(event.target.files?.[0])}
            />
            <InputError message={error} />
        </div>
    );
}
