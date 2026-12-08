<?php

namespace App\Http\Controllers;

use App\Http\Requests\BrandRequest;
use App\Models\Brand;
use App\Services\BrandService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandController extends Controller
{
    public function __construct(private BrandService $brands) {}

    public function index(): View
    {
        return view('brands.index', ['brands' => Brand::withCount(['posts', 'socialAccounts'])->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('brands.form', ['brand' => new Brand(['is_active' => true])]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $this->brands->save(new Brand, $request->validated(), $request->file('logo'));

        return redirect()->route('brands.index')->with('status', 'Brand created.');
    }

    public function edit(Brand $brand): View
    {
        return view('brands.form', ['brand' => $brand->load('guideline')]);
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $this->brands->save($brand, $request->validated(), $request->file('logo'));

        return redirect()->route('brands.index')->with('status', 'Brand saved.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        Gate::authorize('delete', $brand);
        $this->brands->delete($brand);

        return redirect()->route('brands.index')->with('status', 'Brand deleted.');
    }

    public function logo(Brand $brand): StreamedResponse
    {
        abort_unless($brand->logo_path && Storage::disk('local')->exists($brand->logo_path), 404);

        return Storage::disk('local')->response($brand->logo_path);
    }
}
