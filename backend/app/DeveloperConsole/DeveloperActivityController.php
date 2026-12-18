<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\UserManagement\Controllers\AuthController;
use App\Modules\UserManagement\Services\AuthenticatorService;
use App\Shared\Http\ApiError;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use SplQueue;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class DeveloperActivityController
{
    private const GRANT = 'cliniq.developer_activity_access';

    public function __construct(
        private DeveloperActivityReaders $readers,
        private DeveloperInstallation $installation,
        private AuthenticatorService $authenticator,
    ) {}

    public function authorize(Request $request): Response
    {
        $this->verifyReader($request);
        $request->session()->put(self::GRANT, now()->addMinutes(5)->getTimestamp());

        return response()->noContent();
    }

    public function index(Request $request): JsonResponse
    {
        abort_unless($this->readers->allows(AuthController::user($request)), 404);
        $grant = $request->session()->get(self::GRANT);
        if (! is_int($grant) || $grant <= now()->getTimestamp()) {
            throw new ApiError(403, 'developer_activity_proof_required', 'Enter a fresh authenticator code to open Developer activity.');
        }
        $this->validateFilters($request);
        Validator::make($request->only('before'), ['before' => ['nullable', 'integer', 'min:1']])->validate();

        $before = $request->filled('before') ? $request->integer('before') : null;
        $rows = new SplQueue;
        $more = false;
        foreach ($this->installation->activity()->entries() as $index => $entry) {
            $id = $index + 1;
            if (($before !== null && $id >= $before) || ! $this->matches($request, $entry)) {
                continue;
            }
            $rows->enqueue(['id' => $id] + $entry);
            if ($rows->count() > 100) {
                $rows->dequeue();
                $more = true;
            }
        }
        $data = array_reverse(iterator_to_array($rows, false));
        $oldest = $more ? $rows->bottom() : null;

        return response()->json(['data' => ['rows' => $data, 'before' => is_array($oldest) ? ($oldest['id'] ?? null) : null]]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->verifyReader($request);
        $this->validateFilters($request);
        $entries = $this->installation->activity()->entries();
        // Verify the journal before sending the CSV download headers.
        $entries->rewind();

        return response()->streamDownload(function () use ($entries, $request): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                throw new \RuntimeException('Could not open the activity export stream.');
            }
            try {
                fputcsv($output, ['Time', 'Action', 'Outcome', 'Target type', 'Target ID'], escape: '');
                foreach ($entries as $entry) {
                    if ($this->matches($request, $entry)) {
                        fputcsv($output, [$entry['time'], $entry['action'], $entry['outcome'], $entry['targetType'], $entry['targetId']], escape: '');
                    }
                }
            } finally {
                fclose($output);
            }
        }, 'cliniq-developer-activity.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    private function verifyReader(Request $request): void
    {
        $reader = AuthController::user($request);
        abort_unless($this->readers->allows($reader) && $this->installation->ready(), 404);
        Validator::make($request->only('code'), ['code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/']])->validate();
        if (! $this->authenticator->proveFreshCode($reader, $request->string('code')->value())) {
            throw new ApiError(403, 'developer_activity_proof_required', 'Enter a fresh authenticator code.');
        }
    }

    private function validateFilters(Request $request): void
    {
        Validator::make($request->only(['action', 'outcome', 'from', 'to']), [
            'action' => ['nullable', 'regex:/\A[a-z][a-z0-9-]{0,63}\z/'],
            'outcome' => ['nullable', 'regex:/\A[a-z][a-z0-9-]{0,63}\z/'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ])->validate();
    }

    /** @param array{time: string, action: string, outcome: string} $entry */
    private function matches(Request $request, array $entry): bool
    {
        $date = substr($entry['time'], 0, 10);

        return (! $request->filled('action') || $request->input('action') === $entry['action'])
            && (! $request->filled('outcome') || $request->input('outcome') === $entry['outcome'])
            && (! $request->filled('from') || $request->string('from')->value() <= $date)
            && (! $request->filled('to') || $request->string('to')->value() >= $date);
    }
}
