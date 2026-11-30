<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConsultationSpecialization;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SpecializationController extends Controller
{
    public function index(Request $request)
    {
        $specializations = ConsultationSpecialization::withCount('consultants')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.specializations.index', compact('specializations'));
    }

    public function create()
    {
        return view('admin.specializations.create');
    }

    public function store(Request $request)
    {
        ConsultationSpecialization::create($this->validated($request));

        return redirect()->route('admin.specializations.index')->with('success', 'Specialization created successfully.');
    }

    public function edit(ConsultationSpecialization $specialization)
    {
        return view('admin.specializations.edit', compact('specialization'));
    }

    public function update(Request $request, ConsultationSpecialization $specialization)
    {
        $specialization->update($this->validated($request, $specialization));

        return redirect()->route('admin.specializations.index')->with('success', 'Specialization updated successfully.');
    }

    public function destroy(ConsultationSpecialization $specialization)
    {
        $specialization->delete();

        return back()->with('success', 'Specialization deleted successfully.');
    }

    private function validated(Request $request, ?ConsultationSpecialization $specialization = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name', ''))]);

        $data = $request->validate([
            'name'       => 'required|string|max:60',
            'slug'       => ['required', 'alpha_dash', 'max:70', Rule::unique('consultation_specializations', 'slug')->ignore($specialization?->id)],
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['status'] = $request->boolean('status');

        return $data;
    }
}
