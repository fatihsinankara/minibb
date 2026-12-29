<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdPlacement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdRequest;
use App\Models\Ad;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class AdController extends Controller
{
    public function index(): View
    {
        return view('admin.ads.index', ['ads' => Ad::orderBy('placement')->orderBy('position')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.ads.create', [
            'ad' => new Ad(['position' => 0, 'is_active' => true]),
            'placements' => AdPlacement::cases(),
        ]);
    }

    public function store(AdRequest $request): RedirectResponse
    {
        $this->save(new Ad, $request);

        return redirect()->route('admin.ads.index')->with('status', __('admin.ad_created'));
    }

    public function edit(Ad $ad): View
    {
        return view('admin.ads.edit', ['ad' => $ad, 'placements' => AdPlacement::cases()]);
    }

    public function update(AdRequest $request, Ad $ad): RedirectResponse
    {
        $this->save($ad, $request);

        return redirect()->route('admin.ads.index')->with('status', __('admin.ad_updated'));
    }

    public function destroy(Ad $ad): RedirectResponse
    {
        $ad->delete();
        Storage::disk('public')->delete($ad->image_path);

        return redirect()->route('admin.ads.index')->with('status', __('admin.ad_deleted'));
    }

    private function save(Ad $ad, AdRequest $request): void
    {
        $previous = $ad->exists ? $ad->image_path : null;

        $ad->fill(Arr::except($request->validated(), 'image'));

        if ($request->hasFile('image')) {
            $ad->image_path = $request->file('image')->store('ads', 'public');
        }

        $ad->save();

        if ($previous !== null && $previous !== $ad->image_path) {
            Storage::disk('public')->delete($previous);
        }
    }
}
