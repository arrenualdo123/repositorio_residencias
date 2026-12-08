<?php

namespace App\Http\Controllers;

use App\Models\ResidenceExpedient;
use Illuminate\Http\Request;

class StudentExpedientController extends Controller
{
    private function ensureApprovedInstitutional(Request $request): void
    {
        abort_unless($request->user()->role === 'institutional', 403);
        abort_unless($request->user()->isApproved(), 403, 'Tu cuenta está pendiente de validación por un administrador. Cuando sea aprobada podrás crear tu expediente y subir documentos.');
    }

    public function index(Request $request)
    {
        $this->ensureApprovedInstitutional($request);

        return response()->json([
            'expedients' => $request->user()->residenceExpedients()
                ->with('documents')
                ->latest()
                ->get()
                ->map(fn (ResidenceExpedient $expedient) => $this->serialize($expedient))
                ->values(),
            'legacy_documents' => $request->user()->documents()
                ->whereNull('expedient_id')
                ->latest()
                ->get()
                ->map(fn ($document) => [
                    'id' => $document->id,
                    'identifier' => $document->identifier,
                    'title' => $document->title,
                    'detail' => 'Subido el '.$document->created_at->format('d/m/Y').' · '.strtoupper(pathinfo($document->original_name, PATHINFO_EXTENSION)).' · '.number_format($document->size / 1024).' KB',
                    'status' => $document->status,
                    'feedback' => $document->feedback,
                    'file_url' => '/api/student/documents/'.$document->id.'/file',
                ])
                ->values(),
            'career_code' => $request->user()->career_code,
            'career' => config('residence.careers.'.$request->user()->career_code),
            'careers' => config('residence.careers'),
            'periods' => config('residence.periods'),
        ]);
    }

    public function storeCareer(Request $request)
    {
        $this->ensureApprovedInstitutional($request);

        if ($request->user()->career_code) {
            abort(409, 'La carrera ya está configurada en el perfil.');
        }

        $fields = $request->validate([
            'career_code' => ['required', 'string', 'in:'.implode(',', array_keys(config('residence.careers')))],
        ]);

        $request->user()->forceFill(['career_code' => $fields['career_code']])->save();

        return response()->json([
            'career_code' => $request->user()->career_code,
            'career' => config('residence.careers.'.$request->user()->career_code),
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureApprovedInstitutional($request);

        if (!$request->user()->career_code) {
            abort(422, 'Configura la carrera de tu perfil antes de crear el expediente.');
        }

        $fields = $request->validate([
            'period_name' => ['required', 'string', 'in:'.implode(',', config('residence.periods'))],
            'year' => ['required', 'integer', 'min:2020', 'max:'.(now()->year + 1)],
        ]);

        $expedient = ResidenceExpedient::firstOrCreate([
            'user_id' => $request->user()->id,
            'career_code' => $request->user()->career_code,
            'period' => $fields['period_name'].' '.$fields['year'],
        ]);

        return response()->json([
            'expedient' => $this->serialize($expedient->load('documents')),
        ], 201);
    }

    private function serialize(ResidenceExpedient $expedient): array
    {
        $documents = $expedient->documents->keyBy('requirement_code');
        $requirements = collect(config('residence.requirements'))
            ->map(function (array $requirement, string $code) use ($documents) {
                $document = $documents->get($code);

                return [
                    'code' => $code,
                    'title' => $requirement['title'],
                    'extensions' => $requirement['extensions'],
                    'document' => $document ? [
                        'id' => $document->id,
                        'identifier' => $document->identifier,
                        'detail' => 'Subido el '.$document->created_at->format('d/m/Y').' · '.strtoupper(pathinfo($document->original_name, PATHINFO_EXTENSION)).' · '.number_format($document->size / 1024).' KB',
                        'status' => $document->status,
                        'feedback' => $document->feedback,
                        'file_url' => '/api/student/documents/'.$document->id.'/file',
                    ] : null,
                ];
            })
            ->values();

        return [
            'id' => $expedient->id,
            'career_code' => $expedient->career_code,
            'career' => config('residence.careers.'.$expedient->career_code),
            'period' => $expedient->period,
            'requirements' => $requirements,
            'completed' => $requirements->whereNotNull('document')->count(),
            'total' => $requirements->count(),
        ];
    }
}
