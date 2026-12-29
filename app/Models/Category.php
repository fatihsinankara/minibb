<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['parent_id', 'name', 'slug', 'description', 'position', 'is_staff_only'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Top categories with children, for the category picker. Children the user may not post in are removed;
     * a staff-only parent stays (as a heading) only while it still has an allowed child.
     *
     * @return Collection<int, Category>
     */
    public static function tree(User $user): Collection
    {
        $staff = $user->isStaff();

        return self::whereNull('parent_id')
            ->orderBy('position')
            ->with(['children' => fn ($query) => $query->when(! $staff, fn ($query) => $query->where('is_staff_only', false))])
            ->get()
            ->filter(fn (self $category) => $staff || ! $category->is_staff_only || $category->children->isNotEmpty())
            ->values();
    }

    /** @return BelongsTo<Category, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Category, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    /** @return HasMany<Discussion, $this> */
    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class);
    }

    /** @return HasOne<Discussion, $this> */
    public function latestDiscussion(): HasOne
    {
        return $this->hasOne(Discussion::class)->latestOfMany('last_activity_at');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_staff_only' => 'boolean'];
    }
}
