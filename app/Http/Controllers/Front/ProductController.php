<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Front\Concerns\GuardsPlanLimits;
use App\Http\Requests\Front\ServiceRequest;
use App\Models\Service;
use App\Services\Front\ServiceService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use GuardsPlanLimits;

    public function __construct(private ServiceService $serviceService)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        return view('front.users.products', [
            'products' => $this->serviceService->listForUser($user, 'product'),
            'stats' => $this->serviceService->statsForUser($user),
            'planQuota' => $this->planQuota($user, 'services'),
        ]);
    }

    public function create(Request $request)
    {
        if ($denied = $this->denyIfPlanLimitClosed($request->user(), 'services')) {
            return $denied;
        }

        return view('front.users.product-add');
    }

    public function store(ServiceRequest $request)
    {
        if ($denied = $this->denyIfPlanLimitClosed($request->user(), 'services')) {
            return $denied;
        }

        $data = $request->validated();
        $data['type'] = 'product';

        $this->serviceService->store($request->user(), $data);

        return redirect()
            ->route('front.users.products')
            ->with('success', 'Product added successfully.');
    }

    public function edit(Request $request, Service $service)
    {
        abort_unless($this->serviceService->belongsToUser($service, $request->user()), 404);
        abort_unless($service->type === 'product', 404);

        return view('front.users.product-edit', ['product' => $service]);
    }

    public function update(ServiceRequest $request, Service $service)
    {
        abort_unless($this->serviceService->belongsToUser($service, $request->user()), 404);
        abort_unless($service->type === 'product', 404);

        $validated = $request->validated();
        $validated['type'] = 'product';

        if (! $this->serviceService->hasChanges($service, $validated, $request->file('product_image'))) {
            return redirect()
                ->route('front.users.products.edit', $service)
                ->with('info', 'No changes to save.');
        }

        $this->serviceService->update($request->user(), $service, $validated);

        return redirect()
            ->route('front.users.products')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Request $request, Service $service)
    {
        abort_unless($this->serviceService->belongsToUser($service, $request->user()), 404);
        abort_unless($service->type === 'product', 404);

        $this->serviceService->delete($request->user(), $service);

        return redirect()
            ->route('front.users.products')
            ->with('success', 'Product removed successfully.');
    }
}
