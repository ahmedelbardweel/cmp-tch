import { computed, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

// Shared by the pages, so the folder is still open when coming back from a service
const openId = ref('');

/**
 * The folders a person puts the services in: [{ id, name, types: [ids] }]. They are the same in every subject,
 * nobody else sees them, and a service is in one folder at most. Null until the database can keep them.
 */
export const useServiceFolders = (source) => {
    const folders = ref(source());
    const busy = ref(false);
    const error = ref('');

    // Shown at once, then saved. One save at a time: two together could arrive in the other order and lose the newer one.
    // What changes meanwhile waits, and goes as one list.
    let waiting = null;
    watch(source, (value) => { if (!busy.value) folders.value = value; });
    const send = () => {
        const { list, done } = waiting;
        waiting = null;
        busy.value = true;
        error.value = '';
        router.put('/service-folders', { folders: list }, {
            only: ['serviceFolders'],
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => done.forEach((run) => run()),
            onError: (errors) => {
                waiting = null;
                folders.value = source();
                error.value = Object.values(errors)[0];
            },
            onFinish: () => {
                busy.value = false;
                if (waiting) send();
            },
        });
    };
    const save = (list, done) => {
        folders.value = list;
        waiting = { list, done: [...(waiting?.done || []), ...(done ? [done] : [])] };
        if (!busy.value) send();
    };
    const without = (id) => folders.value.map((f) => ({ ...f, types: f.types.filter((x) => x !== id) }));
    const current = computed(() => folders.value?.find((f) => f.id === openId.value) || null);

    return reactive({
        folders,
        busy,
        error,
        current,
        // The service being dragged, the one whose folder is being chosen, and the folder being named
        dragged: null,
        moving: null,
        naming: null,
        toggle: (id) => { openId.value = openId.value === id ? '' : id; },
        folderOf: (type) => folders.value?.find((f) => f.types.includes(type.id)) || null,
        /** The services to show: those of the open folder, or all of them. */
        inside: (types) => (current.value ? types.filter((type) => current.value.types.includes(type.id)) : types),
        /** Into a folder, or out of every folder when there is no id. */
        move: (type, id, done) => save(without(type.id).map((f) => (f.id === id ? { ...f, types: [...f.types, type.id] } : f)), done),
        add: (name, type, done) => save([...(type ? without(type.id) : folders.value), { id: Date.now().toString(36) + Math.random().toString(36).slice(2, 6), name, types: type ? [type.id] : [] }], done),
        rename: (id, name, done) => save(folders.value.map((f) => (f.id === id ? { ...f, name } : f)), done),
        remove: (id) => save(folders.value.filter((f) => f.id !== id)),
    });
};
