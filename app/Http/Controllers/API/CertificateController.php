<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\CourseCertificate;
use App\Services\Certificates\CertificateService;
use Illuminate\Http\Request;

/** Profile → My Certificates */
class CertificateController extends Controller
{
    /** GET /certificates */
    public function index(Request $request, CertificateService $service)
    {
        $certificates = CourseCertificate::with('course:id,feature_image')
            ->where('user_id', $request->user()->id)
            ->latest('issued_at')->latest('id')
            ->paginate(min(max((int) $request->query('per_page', 20), 1), 50));

        return response()->json([
            'status'     => true,
            'data'       => $certificates->getCollection()->map(fn ($c) => $service->ensurePdf($c)->toApiArray())->values(),
            'pagination' => [
                'current_page' => $certificates->currentPage(),
                'last_page'    => $certificates->lastPage(),
                'per_page'     => $certificates->perPage(),
                'total'        => $certificates->total(),
            ],
        ]);
    }

    /** GET /certificates/{id}: PDF file gum ho to dobara ban jati hai */
    public function show(Request $request, int $id, CertificateService $service)
    {
        $certificate = CourseCertificate::with('course:id,feature_image')
            ->where('user_id', $request->user()->id)->findOrFail($id);

        return response()->json(['status' => true, 'data' => $service->ensurePdf($certificate)->toApiArray()]);
    }
}
