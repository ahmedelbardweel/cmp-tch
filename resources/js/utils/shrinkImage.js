const WIDTH = 1280;
const SQUARE = 400;
const SMALL_ENOUGH = 300 * 1024;

const draw = async (image, [x, y, w, h], width, height, name) => {
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(width);
    canvas.height = Math.round(height);
    const pen = canvas.getContext('2d');
    pen.fillStyle = '#fff';
    pen.fillRect(0, 0, canvas.width, canvas.height);
    pen.drawImage(image, x, y, w, h, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.82));

    return blob && new File([blob], name, { type: 'image/jpeg' });
};

/** A phone photo is several megabytes; a card needs a fraction of that. Returns the file unchanged if it cannot be read. */
export async function shrinkImage(file) {
    try {
        const image = await createImageBitmap(file);
        if (image.width <= WIDTH && file.size <= SMALL_ENOUGH) return file;

        const scale = Math.min(1, WIDTH / image.width);
        const small = await draw(image, [0, 0, image.width, image.height], image.width * scale, image.height * scale, 'cover.jpg');
        return small && small.size < file.size ? small : file;
    } catch {
        return file;
    }
}

/** The middle of a photo as a small square, for a person's picture. Null if the file is not a readable image. */
export async function squareImage(file) {
    try {
        const image = await createImageBitmap(file);
        const side = Math.min(image.width, image.height);
        const size = Math.min(SQUARE, side);
        return await draw(image, [(image.width - side) / 2, (image.height - side) / 2, side, side], size, size, 'photo.jpg');
    } catch {
        return null;
    }
}
