// How a teacher arranges the services: { order, hidden, starred }, lists of ids. The same for every subject.

/** The services in the teacher's own order. The ones not placed yet keep the site's order, after the others. */
export const inOrder = (types, layout) => {
    const place = new Map((layout?.order || []).map((id, i) => [id, i]));
    return [...types].sort((a, b) => (place.get(a.id) ?? Infinity) - (place.get(b.id) ?? Infinity) || types.indexOf(a) - types.indexOf(b));
};

/** What the subject page shows: starred services first, without the hidden ones. */
export const arranged = (types, layout) => {
    if (!layout) return types;
    const rest = inOrder(types, layout).filter((type) => !layout.hidden.includes(type.id));
    const starred = (type) => layout.starred.includes(type.id);
    return [...rest.filter(starred), ...rest.filter((type) => !starred(type))];
};

/** A new order of some services inside the order of all of them. */
export const placeInto = (all, layout, ids) => {
    const next = [...ids];
    return inOrder(all, layout).map((type) => (ids.includes(type.id) ? next.shift() : type.id));
};
