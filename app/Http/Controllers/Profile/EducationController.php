<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\StoreEducationRequest;
use App\Http\Requests\Profile\UpdateEducationRequest;
use App\Models\Education;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class EducationController extends Controller
{
    public function index(): View
    {
        $educations = Education::where('user_id', Auth::id())
            ->orderByDesc('graduated_year')
            ->get();

        return view('profile.educations', [
            'educations' => $educations,
            'limits' => ['max_educations' => (int) config('plans.max_educations')],
        ]);
    }

    public function store(StoreEducationRequest $request): RedirectResponse
    {
        $limit = (int) config('plans.max_educations');

        if (Education::where('user_id', Auth::id())->count() >= $limit) {
            return back()->with('error', 'Has alcanzado el límite máximo de educaciones.');
        }

        $validated = $request->validated();
        $validated['user_id'] = Auth::id();
        $validated['current'] = $request->boolean('current');

        if ($validated['current']) {
            $validated['graduated_year'] = null;
        }

        Education::create($validated);

        return back()->with('success', 'Educación agregada correctamente.');
    }

    public function update(UpdateEducationRequest $request, Education $education): RedirectResponse
    {
        $this->authorize('update', $education);

        $validated = $request->validated();
        $validated['current'] = $request->boolean('current');

        if ($validated['current']) {
            $validated['graduated_year'] = null;
        }

        $education->update($validated);

        return back()->with('success', 'Educación actualizada correctamente.');
    }

    public function destroy(Education $education): RedirectResponse
    {
        $this->authorize('delete', $education);

        $education->delete();

        return back()->with('success', 'Educación eliminada correctamente.');
    }
}
