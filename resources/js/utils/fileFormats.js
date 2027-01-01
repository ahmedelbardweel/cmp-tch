const NAMES = { PPTX: 'PowerPoint', PPT: 'PowerPoint', DOCX: 'Word', DOC: 'Word', XLSX: 'Excel', XLS: 'Excel' };

/** What people call a file of this type */
export const formatName = (format) => NAMES[String(format || '').toUpperCase()] || format;

/** 245 KB, 1.3 MB */
export const sizeName = (bytes) => {
    const kb = bytes / 1024;
    return kb < 1000 ? `${Math.max(1, Math.round(kb))} KB` : `${(kb / 1024).toFixed(1)} MB`;
};

/** The download buttons of a store order: one for each copy */
export const downloadsOf = (order, sizes = []) => {
    const formats = order.product?.formats || [];
    const address = `/store/orders/${order.download_token}/download`;
    if (formats.length < 2) return [{ href: address, name: '', size: sizes[0] }];
    const same = formatName(formats[0]) === formatName(formats[1]);
    return formats.map((format, i) => ({ size: sizes[i], href: i ? `${address}?copy=2` : address, name: same ? `${formatName(format)} ${i + 1}` : formatName(format) }));
};
