const WIDTH = 1280;
const SMALL_ENOUGH = 300 * 1024;

/** A phone photo is several megabytes; a card needs a fraction of that. Returns the file unchanged if it cannot be read. */
export async function shrinkImage(file) {
    try {
        const image = await createImageBitmap(file);
        if (image.width <= WIDTH && file.size <= SMALL_ENOUGH) return file;

        const scale = Math.min(1, WIDTH / image.width);
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.width * scale);
        canvas.height = Math.round(image.height * scale);
        const pen = canvas.getContext('2d');
        pen.fillStyle = '#fff';
        pen.fillRect(0, 0, canvas.width, canvas.height);
        pen.drawImage(image, 0, 0, canvas.width, canvas.height);

        const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.82));
        return blob && blob.size < file.size ? new File([blob], 'cover.jpg', { type: 'image/jpeg' }) : file;
    } catch {
        return file;
    }
}
