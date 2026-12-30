<?php

namespace App\Livewire\Admin\Frontend;

use App\Support\EcomxFashion\ThemeRegistry;
use App\Support\SectionKey;
use App\Support\ThemeLibrary;
use Livewire\Component;

/**
 * Library: the active theme's reusable pieces (see ThemeLibrary), grouped by
 * kind. Sections are the only kind so far; they're placed on the home page.
 */
class Components extends Component
{
    protected const SECTION_PAGE = 'home';

    public string $kind = ThemeLibrary::SECTION;

    public string $newType = '';
    public string $newName = '';

    /** Matches PageSectionManager's resolution of the active theme's registries. */
    protected static function pageSectionRegistry(): string
    {
        $namespace = str_replace(' ', '', ucwords(str_replace('-', ' ', ThemeRegistry::active())));

        return 'App\\Support\\' . $namespace . '\\PageSectionRegistry';
    }

    /** Types that can be created for a kind: type => label. */
    protected function typesFor(string $kind): array
    {
        return match ($kind) {
            ThemeLibrary::SECTION => collect(static::pageSectionRegistry()::library(static::SECTION_PAGE))
                ->mapWithKeys(fn (string $type) => [$type => SectionKey::typeLabel($type)])
                ->all(),
            default => [],
        };
    }

    /** Create an empty item and open its editor. */
    public function create(): void
    {
        $types = $this->typesFor($this->kind);

        $this->validate([
            'newType' => ['required', 'in:' . implode(',', array_keys($types))],
            'newName' => ['nullable', 'string', 'max:60'],
        ], [], ['newType' => 'type', 'newName' => 'name']);

        $id = ThemeLibrary::save($this->kind, $this->newType, trim($this->newName) ?: $types[$this->newType], null);

        $this->redirect(route('admin.frontend.section.edit', ['page' => 'library', 'section' => $id]), navigate: true);
    }

    public function rename(string $id, string $name): void
    {
        if (($name = mb_substr(trim($name), 0, 60)) !== '') {
            ThemeLibrary::update($id, ['name' => $name]);
        }
    }

    /** Place a copy on the home page, switched off until the admin turns it on. */
    public function addToPage(string $id): void
    {
        $item = ThemeLibrary::find($id);
        abort_unless($item !== null && $item['kind'] === ThemeLibrary::SECTION, 404);

        static::pageSectionRegistry()::add(static::SECTION_PAGE, $item['type'], null, $item['name'], $item['config']);

        $this->dispatch('toast', ['type' => 'success', 'message' => 'Added to the end of the home page. Switch it on there when ready.']);
    }

    public function delete(string $id): void
    {
        ThemeLibrary::delete($id);

        $this->dispatch('toast', ['type' => 'success', 'message' => 'Deleted from the library.']);
    }

    public function render()
    {
        return view('livewire.admin.frontend.components', [
            'items' => ThemeLibrary::all($this->kind),
            'types' => $this->typesFor($this->kind),
            'theme' => ThemeRegistry::all()[ThemeRegistry::active()]['name'] ?? ThemeRegistry::active(),
        ])->layout('layouts.admin.admin');
    }
}
