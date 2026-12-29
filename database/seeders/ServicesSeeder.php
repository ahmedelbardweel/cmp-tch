<?php

namespace Database\Seeders;

use App\Models\ContentType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/** The owner's list of services (database/data/services.php). It adds the missing ones and can be repeated. */
class ServicesSeeder extends Seeder
{
    /** Names the first small example gave to services of the list */
    private const EXAMPLE_NAMES = ['worksheet' => 'أوراق العمل', 'exam' => 'الاختبارات والأسئلة'];

    public function run(): void
    {
        $here = ContentType::get();
        $new = [];
        foreach (self::rows() as $row) {
            $service = self::in($here, $row);
            if (! $service) {
                $new[] = [...$row, 'created_at' => now(), 'updated_at' => now()];
            } elseif (! $service->category) {
                // Added by hand or by the example: it takes its place in the list, and what is free stays as chosen
                $service->fill(['category' => $row['category'], 'sort_order' => $row['sort_order']]);
                if (($service->name_ar) === (self::EXAMPLE_NAMES[$row['slug']] ?? null)) {
                    $service->fill(['name_ar' => $row['name_ar'], 'name_en' => $row['name_en']]);
                }
                $service->save();
            }
        }
        // In one query: the host's database is far from the site
        ContentType::insert($new);
    }

    /** How many services of the list the site does not have */
    public static function missing(): int
    {
        $here = ContentType::get(['id', 'slug', 'name_ar']);

        return self::rows()->reject(fn ($row) => self::in($here, $row))->count();
    }

    private static function in(Collection $services, array $row): ?ContentType
    {
        return $services->firstWhere('slug', $row['slug']) ?? $services->firstWhere('name_ar', $row['name_ar']);
    }

    /** @return Collection<int, array<string, mixed>> */
    private static function rows(): Collection
    {
        return collect(require database_path('data/services.php'))
            ->flatMap(fn (array $services, string $category) => array_map(fn (array $s) => [
                'slug' => $s[1], 'name_ar' => $s[2], 'name_en' => $s[3], 'free_scope' => $s[4], 'category' => $category,
                'free_note_ar' => $s[5] ?? null, 'paid_note_ar' => $s[6] ?? null,
            ], $services))
            ->values()
            ->map(fn (array $row, int $i) => [...$row, 'sort_order' => $i + 1]);
    }
}
