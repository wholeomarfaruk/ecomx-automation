<?php

namespace App\Livewire\LandingPageEngine\ArPremiumLoafer;

use App\Models\LandingPage;
use Livewire\Component;

/**
 * Mandatory root Livewire component for the ar-premium-loafer template.
 * Registered by App\LandingPageEngine\TemplateComponentRegistrar as
 * "landingpage.ar-premium-loafer.root" and mounted by
 * App\Livewire\LandingPageEngine\LandingPageRenderer (and the admin
 * preview). Everything this template needs lives in this folder, so the
 * template can ship on its own branch and be pulled only into the client
 * projects that use it — no shared registry file to edit.
 */
class ArPremiumLoafer extends Component
{
    public int $landingPageId;

    public function mount(int $landingPageId): void
    {
        $this->landingPageId = $landingPageId;
    }

    public function render(): mixed
    {
        $landingPage = LandingPage::findOrFail($this->landingPageId);

        return view('landingpage-template::ar-premium-loafer.template', $landingPage->templateViewData());
    }
}
