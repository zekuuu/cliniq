<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use App\Modules\ClinicVisits\Services\ExcuseLetterService;
use App\Modules\ClinicVisits\Services\VisitService;
use App\Modules\EmergencyResponse\Services\IncidentService;
use App\Modules\StudentRecords\Services\StudentService;
use App\Modules\UserManagement\Models\User;
use App\Shared\AuditLog\AuditAction;
use App\Shared\AuditLog\AuditTarget;
use App\Shared\Support\Lrn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final readonly class DeveloperViewAsController
{
    public function __construct(private DeveloperInstallation $installation, private DeveloperAudit $audit) {}

    public function start(Request $request): JsonResponse
    {
        Validator::make($request->only('userId'), ['userId' => ['required', 'integer', 'min:1']])->validate();
        $user = User::query()->whereNull('deactivated_at')->whereIn('role', ['staff', 'admin'])->findOrFail($request->integer('userId'));
        $this->audit->record('view-as', 'started', AuditAction::View, AuditTarget::User, (string) $user->id);
        abort_unless($this->store()->setViewAs($this->token($request), $user->id, now()->getTimestamp()), 401);

        return $this->state($request);
    }

    public function state(Request $request): JsonResponse
    {
        $view = $this->store()->viewAs($this->token($request), now()->getTimestamp());

        return response()->json(['viewAs' => $view]);
    }

    public function end(Request $request): JsonResponse
    {
        $this->audit->record('view-as', 'ended', AuditAction::View);
        abort_unless($this->store()->setViewAs($this->token($request), null, now()->getTimestamp()), 401);

        return response()->json(['viewAs' => null]);
    }

    public function read(
        Request $request,
        StudentService $students,
        VisitService $visits,
        IncidentService $incidents,
        ExcuseLetterService $letters,
        string $resource,
        ?int $id = null,
    ): JsonResponse {
        $view = $this->store()->viewAs($this->token($request), now()->getTimestamp());
        abort_if($view === null, 403, 'Start View as again to read clinic records.');
        $account = User::query()->whereNull('deactivated_at')->findOrFail($view['userId']);
        $admin = $account->role === 'admin';
        $target = match ($resource) {
            'students', 'student-letters' => AuditTarget::Student,
            'visits' => AuditTarget::Visit,
            'incidents' => AuditTarget::Incident,
            'letters' => AuditTarget::ExcuseLetter,
            default => abort(404),
        };
        abort_if($admin && ! in_array($resource, ['students', 'incidents'], true), 403);
        $this->audit->record('view-as-'.$resource, 'opened', AuditAction::View, $target, $id === null ? null : (string) $id);
        $this->store()->check($this->token($request), now()->getTimestamp(), touch: true);
        $result = match ($resource) {
            'students' => $id === null ? $students->list('', '', false, '', 100) : $students->show($id),
            'visits' => $id === null ? $visits->shapeRows(array_values($visits->listQuery(null, null, false)->limit(100)->get()->all())) : $visits->find($id),
            'incidents' => $id === null ? $incidents->list(null, null, $admin, limit: 100) : $incidents->find($id, $admin),
            'letters' => $id === null ? $letters->pending() : $letters->byId($id),
            'student-letters' => $id === null ? abort(404) : $letters->forStudent($id),
        };

        return response()->json(['data' => self::masked($result)]);
    }

    private function store(): DeveloperSessionStore
    {
        return $this->installation->sessions($this->installation->identity());
    }

    private function token(Request $request): string
    {
        $token = $request->cookie(DeveloperAuthenticationController::COOKIE);
        abort_unless(is_string($token), 401);

        return $token;
    }

    private static function masked(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        foreach ($value as $key => $item) {
            $value[$key] = $key === 'lrn' && is_string($item) && Lrn::isLrn($item) ? Lrn::mask($item) : self::masked($item);
        }

        return $value;
    }
}
