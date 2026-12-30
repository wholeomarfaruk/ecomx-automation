<?php

namespace App\Livewire\Admin\ThemeEngine;

use App\Support\EcomxFashion\ThemeRegistry;
use App\Support\SectionKey;
use App\Support\ThemeLibrary;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Theme-agnostic: PageRegistry/PageSeoRegistry/PageSectionRegistry/
 * PageSettingsRegistry live one-per-theme under App\Support\{ThemeNamespace}\*,
 * so this resolves the active theme's classes by name (via
 * ThemeRegistry::active()) rather than hardcoding a single theme's import.
 */
class PageSectionManager extends Component
{
    /** Pages where sections can be added, duplicated and removed. */
    protected const EXTENDABLE = ['home'];

    #[Locked]
    public string $page = 'home';
    public string $activeTab = 'sections';

    public string $metaTitle = '';
    public string $metaDescription = '';
    public string $ogImage = '';

    /** Studly-cased theme namespace, e.g. 'ecomx-anyniche' -> 'EcomxAnyniche'. */
    protected static function themeNamespace(): string
    {
        return str_replace(' ', '', ucwords(str_replace('-', ' ', ThemeRegistry::active())));
    }

    protected static function pageRegistry(): string
    {
        return 'App\\Support\\' . static::themeNamespace() . '\\PageRegistry';
    }

    protected static function pageSeoRegistry(): string
    {
        return 'App\\Support\\' . static::themeNamespace() . '\\PageSeoRegistry';
    }

    protected static function pageSectionRegistry(): string
    {
        return 'App\\Support\\' . static::themeNamespace() . '\\PageSectionRegistry';
    }

    protected static function pageSectionConfigRegistry(): string
    {
        return 'App\\Support\\' . static::themeNamespace() . '\\PageSectionConfigRegistry';
    }

    protected static function pageSettingsRegistry(): string
    {
        return 'App\\Support\\' . static::themeNamespace() . '\\PageSettingsRegistry';
    }

    public function mount(string $page = 'home'): void
    {
        $this->page = $page;

        $seo = static::pageSeoRegistry()::forPage($this->page);
        $this->metaTitle = $seo['meta_title'];
        $this->metaDescription = $seo['meta_description'];
        $this->ogImage = $seo['og_image'];
    }

    public function setActiveTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function saveSeo(): void
    {
        static::pageSeoRegistry()::save($this->page, [
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
            'og_image' => $this->ogImage,
        ]);

        $this->dispatch('toast', [
            'type' => 'success',
            'message' => 'SEO settings saved.',
        ]);
    }

    public function togglePublished(bool $value): void
    {
        static::pageSettingsRegistry()::setPublished($this->page, $value);

        $this->dispatch('toast', [
            'type' => 'success',
            'message' => 'Page is now ' . ($value ? 'published' : 'draft') . '.',
        ]);
    }

    public function toggleActive(string $key, bool $value): void
    {
        static::pageSectionRegistry()::setActive($this->page, $key, $value);

        $this->dispatch('toast', [
            'type' => 'success',
            'message' => SectionKey::label($key) . ' is now ' . ($value ? 'active' : 'inactive') . '.',
        ]);
    }

    /** @param string[] $orderedKeys */
    public function reorder(array $orderedKeys): void
    {
        static::pageSectionRegistry()::reorder($this->page, $orderedKeys);

        $this->dispatch('toast', [
            'type' => 'success',
            'message' => 'Section order updated.',
        ]);
    }

    protected function canExtend(): bool
    {
        return in_array($this->page, static::EXTENDABLE, true);
    }

    /** Add a new, empty section of a library type and open its editor. */
    public function addSection(string $type): void
    {
        $registry = static::pageSectionRegistry();
        abort_unless($this->canExtend() && in_array($type, $registry::library($this->page), true), 404);

        $key = $registry::add($this->page, $type);

        $this->redirect(route('admin.frontend.section.edit', ['page' => $this->page, 'section' => $key]), navigate: true);
    }

    public function duplicateSection(string $key): void
    {
        $registry = static::pageSectionRegistry();
        abort_unless($this->canExtend() && $registry::has($this->page, $key), 404);

        $registry::duplicate($this->page, $key);

        $this->dispatch('toast', [
            'type' => 'success',
            'message' => 'Section duplicated. Edit it, then switch it on.',
        ]);
    }

    /** Keep a copy of a section in the library, to place again later. */
    public function saveToLibrary(string $key): void
    {
        $this->keep($key);

        $this->dispatch('toast', ['type' => 'success', 'message' => 'Saved to the section library.']);
    }

    /** Take a section off the page; it stays available in the library. */
    public function removeSection(string $key): void
    {
        if (SectionKey::isCopy($key)) {
            $this->keep($key);
        }

        $registry = static::pageSectionRegistry();
        abort_unless($this->canExtend() && $registry::has($this->page, $key), 404);
        $registry::remove($this->page, $key);

        $this->dispatch('toast', ['type' => 'success', 'message' => 'Section removed. You can add it back from the library.']);
    }

    protected function keep(string $key): void
    {
        $section = collect(static::pageSectionRegistry()::forPage($this->page))->firstWhere('key', $key);
        abort_unless($this->canExtend() && $section !== null, 404);

        ThemeLibrary::save(
            ThemeLibrary::SECTION,
            SectionKey::type($key),
            ($section['name'] ?? '') ?: SectionKey::label($key),
            static::pageSectionConfigRegistry()::find($this->page, $key),
        );
    }

    /** Put a removed original section back on the page. */
    public function restoreSection(string $key): void
    {
        abort_unless($this->canExtend(), 404);
        static::pageSectionRegistry()::restore($this->page, $key);

        $this->dispatch('toast', ['type' => 'success', 'message' => 'Section added at the end. Switch it on when ready.']);
    }

    /** Place a saved library section on the page, content included. */
    public function addFromLibrary(string $id): void
    {
        $registry = static::pageSectionRegistry();
        $item = ThemeLibrary::find($id);
        abort_unless($this->canExtend() && $item !== null && $item['kind'] === ThemeLibrary::SECTION && in_array($item['type'], static::pageRegistry()::sectionKeysForPage($this->page), true), 404);

        $registry::add($this->page, $item['type'], null, $item['name'], $item['config']);

        $this->dispatch('toast', ['type' => 'success', 'message' => 'Section added at the end. Switch it on when ready.']);
    }

    public function deleteFromLibrary(string $id): void
    {
        abort_unless($this->canExtend(), 404);
        ThemeLibrary::delete($id);

        $this->dispatch('toast', ['type' => 'success', 'message' => 'Deleted from the library.']);
    }

    public function renameSection(string $key, string $name): void
    {
        abort_unless($this->canExtend(), 404);

        static::pageSectionRegistry()::rename($this->page, $key, mb_substr(trim($name), 0, 60));
    }

    public function render()
    {
        $sections = static::pageSectionRegistry()::forPage($this->page);

        // An extendable page can really be empty: every section removed.
        if (empty($sections) && ! $this->canExtend()) {
            $configuredKeys = static::pageRegistry()::sectionKeysForPage($this->page);

            $sections = array_map(fn (int $order, string $key) => [
                'key' => $key,
                'active' => true,
                'order' => $order,
            ], array_keys($configuredKeys), $configuredKeys);
        }

        return view('livewire.admin.theme-engine.page-section-manager', [
            'sections' => $sections,
            'canExtend' => $this->canExtend(),
            'library' => $this->canExtend() ? static::pageSectionRegistry()::library($this->page) : [],
            'removed' => $this->canExtend() ? static::pageSectionRegistry()::removed($this->page) : [],
            'savedSections' => $this->canExtend() ? ThemeLibrary::all(ThemeLibrary::SECTION) : [],
            'published' => static::pageSettingsRegistry()::isPublished($this->page),
        ]);
    }
}
