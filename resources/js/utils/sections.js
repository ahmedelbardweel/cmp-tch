/** The files of a service: the ones on their own, then each named section, in the order they were added. */
export const sectionsOf = (files) => {
    const named = new Map();
    [...files].sort((a, b) => a.id - b.id).forEach((file) => {
        if (file.section) named.set(file.section, [...(named.get(file.section) || []), file]);
    });
    return { loose: files.filter((file) => !file.section), named: [...named].map(([name, rows]) => ({ name, files: rows })) };
};
