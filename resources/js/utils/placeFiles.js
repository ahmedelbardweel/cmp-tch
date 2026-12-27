/**
 * Puts each file under its lesson, its unit, or the subject itself,
 * so a file saved without a lesson still shows.
 */
export function placeFiles(curriculum, files) {
    const byLesson = {};
    const byUnit = {};
    const general = [];
    const lessons = new Set();
    const units = new Set();

    for (const unit of curriculum?.units || []) {
        units.add(unit.id);
        for (const lesson of unit.lessons || []) lessons.add(lesson.id);
    }

    for (const file of files || []) {
        if (lessons.has(file.curriculum_lesson_id)) (byLesson[file.curriculum_lesson_id] ||= []).push(file);
        else if (units.has(file.curriculum_unit_id)) (byUnit[file.curriculum_unit_id] ||= []).push(file);
        else general.push(file);
    }

    return { byLesson, byUnit, general };
}
