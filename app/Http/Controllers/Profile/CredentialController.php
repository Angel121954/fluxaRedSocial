<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Exceptions\ContentModerationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\StoreCredentialRequest;
use App\Http\Requests\Profile\UpdateCredentialRequest;
use App\Models\Credential;
use App\Services\CredentialService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class CredentialController extends Controller
{
    public function __construct(
        protected CredentialService $credentialService,
    ) {}

    public function index(): View
    {
        $credentials = Credential::where('user_id', Auth::id())
            ->orderByDesc('issued_at')
            ->get();

        return view('profile.credentials', [
            'credentials' => $credentials,
            'limits' => ['max_credentials' => (int) config('plans.max_credentials')],
        ]);
    }

    public function store(StoreCredentialRequest $request): RedirectResponse
    {
        $limit = (int) config('plans.max_credentials');

        if (Credential::where('user_id', Auth::id())->count() >= $limit) {
            return back()
                ->withInput()
                ->withErrors(['title' => 'Has alcanzado el límite de '.$limit.' certificaciones.']);
        }

        $validated = $request->validated();
        unset($validated['image']);

        try {
            $this->credentialService->create(
                $validated,
                (int) Auth::id(),
                $request->file('image'),
            );
        } catch (ContentModerationException $e) {
            return back()
                ->withInput()
                ->withErrors(['image' => $e->getMessage()]);
        }

        return redirect()->route('credentials.index')
            ->with('success', 'Certificación agregada correctamente.');
    }

    public function update(UpdateCredentialRequest $request, Credential $credential): RedirectResponse
    {
        $this->authorize('update', $credential);

        $validated = $request->validated();
        unset($validated['image'], $validated['remove_image']);

        try {
            $this->credentialService->update(
                $credential,
                $validated,
                $request->file('image'),
                $request->boolean('remove_image'),
            );
        } catch (ContentModerationException $e) {
            return back()
                ->withInput()
                ->withErrors(['image' => $e->getMessage()]);
        }

        return redirect()->route('credentials.index')
            ->with('success', 'Certificación actualizada correctamente.');
    }

    public function destroy(Credential $credential): RedirectResponse
    {
        $this->authorize('delete', $credential);

        $this->credentialService->delete($credential);

        return redirect()->route('credentials.index')
            ->with('success', 'Certificación eliminada correctamente.');
    }
}
