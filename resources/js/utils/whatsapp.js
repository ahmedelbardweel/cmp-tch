/** Where a press on WhatsApp leads: the link the owner gave, or one made from the number, or nothing */
export const whatsappLink = (landing) => {
    if (landing?.social_whatsapp) return landing.social_whatsapp;
    // wa.me wants 9665…, however the number was written in the settings
    const digits = String(landing?.contact_whatsapp || landing?.contact_phone || '').replace(/\D+/g, '').replace(/^00/, '').replace(/^0?5(?=\d{8}$)/, '9665');
    return digits ? `https://wa.me/${digits}` : '';
};
