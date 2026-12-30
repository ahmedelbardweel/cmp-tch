const NAMES = { PPTX: 'PowerPoint', PPT: 'PowerPoint', DOCX: 'Word', DOC: 'Word', XLSX: 'Excel', XLS: 'Excel' };

/** What people call a file of this type */
export const formatName = (format) => NAMES[String(format || '').toUpperCase()] || format;

/** The download buttons of a store order: one for each copy */
export const downloadsOf = (order) => {
    const formats = order.product?.formats || [];
    const address = `/store/orders/${order.download_token}/download`;
    if (formats.length < 2) return [{ href: address, name: '' }];
    const same = formatName(formats[0]) === formatName(formats[1]);
    return formats.map((format, i) => ({ href: i ? `${address}?copy=2` : address, name: same ? `${formatName(format)} ${i + 1}` : formatName(format) }));
};
