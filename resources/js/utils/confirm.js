import { shallowRef } from 'vue';

// The site's own confirm window, in place of the browser's:
//   if (await askConfirm('حذف «ورقة عمل»؟ لا يمكن التراجع.', 'delete')) ...
// The question is the title, and what follows it is the small line under it.
export const asked = shallowRef(null);

export const askConfirm = (message, action = 'delete', label = '') =>
    new Promise((resolve) => {
        const at = message.search(/[؟?]/);
        const title = at < 0 ? message : message.slice(0, at + 1);
        asked.value?.answer(false);
        asked.value = {
            title,
            note: at < 0 ? '' : message.slice(at + 1).trim(),
            action,
            label,
            answer: (yes) => {
                asked.value = null;
                resolve(yes);
            },
        };
    });
