<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Services and prices — admin only.
 * Changing a price does NOT change old treatments, because each
 * tooth record keeps its own copy of the price.
 */
class ServiceController extends Controller
{
    public function index(): View
    {
        return view('admin.services.index', ['services' => Service::orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.services.create', ['service' => new Service(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Service::create($request->validate($this->rules()));

        return redirect()->route('admin.services.index')->with('success', 'Service added.');
    }

    public function edit(Service $service): View
    {
        return view('admin.services.edit', compact('service'));
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $service->update($request->validate($this->rules($service)));

        return redirect()->route('admin.services.index')->with('success', 'Service updated.');
    }

    private function rules(?Service $service = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('services')->ignore($service)],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'is_active' => ['boolean'],
        ];
    }
}
