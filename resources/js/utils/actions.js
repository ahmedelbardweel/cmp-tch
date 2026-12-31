import {
    ArrowDown, ArrowLeft, ArrowUp, Ban, Check, CircleCheck, Copy, CreditCard, Download, ExternalLink, Eye, EyeOff, Gift, KeyRound, ListChecks,
    LogOut, Pencil, Play, Plus, Power, RefreshCw, RotateCcw, Search, Send, ShoppingBag, Smartphone, Trash2, Undo2, Upload, X,
} from 'lucide-vue-next';

// One look for each kind of action on the whole site: its colour and its icon. Used by AppButton and the confirm window.
export const ACTIONS = {
    add: { variant: 'accent', icon: Plus },
    subscribe: { variant: 'accent', icon: CreditCard },
    download: { variant: 'accent', icon: Download },

    save: { variant: 'primary', icon: Check },
    send: { variant: 'primary', icon: Send },
    search: { variant: 'primary', icon: Search },
    start: { variant: 'primary', icon: Play },
    open: { variant: 'primary', icon: ListChecks },

    publish: { variant: 'success', icon: CircleCheck },
    show: { variant: 'success', icon: Eye },
    enable: { variant: 'success', icon: Power },
    refund: { variant: 'danger', icon: Undo2 },
    block: { variant: 'danger', icon: Ban },
    delete: { variant: 'danger', icon: Trash2 },

    edit: { variant: 'secondary', icon: Pencil },
    devices: { variant: 'secondary', icon: Smartphone },
    view: { variant: 'secondary', icon: Eye },
    preview: { variant: 'secondary', icon: ExternalLink },
    hide: { variant: 'secondary', icon: EyeOff },
    disable: { variant: 'secondary', icon: Power },
    cancel: { variant: 'secondary', icon: X },
    back: { variant: 'secondary', icon: Undo2 },
    reset: { variant: 'secondary', icon: RotateCcw },
    refresh: { variant: 'secondary', icon: RefreshCw },
    copy: { variant: 'secondary', icon: Copy },
    upload: { variant: 'secondary', icon: Upload },
    free: { variant: 'secondary', icon: Gift },
    lock: { variant: 'secondary', icon: KeyRound },
    logout: { variant: 'secondary', icon: LogOut },
    up: { variant: 'secondary', icon: ArrowUp },
    down: { variant: 'secondary', icon: ArrowDown },
    shop: { variant: 'primary', icon: ShoppingBag },
    next: { variant: 'primary', icon: ArrowLeft },
};

// The action of a form's main button, from the word it starts with
export const actionOf = (label) => {
    if (/^(إضافة|أضف|Add)/.test(label)) return 'add';
    if (/^(إرسال|Send)/.test(label)) return 'send';
    if (/^(تفعيل|نشر|Activate|Publish)/.test(label)) return 'publish';
    return 'save';
};
