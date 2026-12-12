<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ArchiveController extends Controller
{
    public function index(Request $request)
    {
        $search          = trim((string) $request->get('search', ''));
        $usersSoftDelete = Schema::hasColumn('users', 'deleted_at');

        $query = Employee::onlyTrashed()
            ->with(['user' => function ($q) use ($usersSoftDelete) {
                if ($usersSoftDelete) {
                    $q->withTrashed();
                }
            }])
            ->latest('deleted_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search, $usersSoftDelete) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%")
                  ->orWhere('qr_code', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search, $usersSoftDelete) {
                      if ($usersSoftDelete) {
                          $uq->withTrashed();
                      }
                      $uq->where('email', 'like', "%{$search}%");
                  });
            });
        }

        $archivedEmployees = $query->paginate(15)->withQueryString();
        $archivedCount     = Employee::onlyTrashed()->count();

        return view('admin.archives.index', compact(
            'archivedEmployees',
            'archivedCount',
            'search'
        ));
    }

    public function restore($id)
    {
        $employee = Employee::onlyTrashed()->findOrFail($id);

        DB::transaction(function () use ($employee) {
            $employee->restore();

            if (Schema::hasColumn('employees', 'is_active')) {
                $employee->update(['is_active' => true]);
            }
            if (Schema::hasColumn('employees', 'status')) {
                $employee->update(['status' => 'active']);
            }

            if ($employee->user_id) {
                $user = Schema::hasColumn('users', 'deleted_at')
                    ? User::withTrashed()->find($employee->user_id)
                    : User::find($employee->user_id);

                if ($user) {
                    if (method_exists($user, 'restore') && $user->trashed()) {
                        $user->restore();
                    }
                    if (Schema::hasColumn('users', 'is_active')) {
                        $user->update(['is_active' => true]);
                    }
                    if (Schema::hasColumn('users', 'status')) {
                        $user->update(['status' => 'active']);
                    }
                }
            }
        });

        return back()->with('success', "{$employee->full_name} and their portal login account have been restored.");
    }

    public function forceDelete($id)
    {
        $employee        = Employee::onlyTrashed()->findOrFail($id);
        $name            = $employee->full_name;
        $userId          = $employee->user_id;
        $photoPath       = $employee->photo_path;
        $attendanceCount = $employee->attendances()->count();

        if ($attendanceCount > 0) {
            return back()->with('error', "Cannot permanently delete {$name} because they have {$attendanceCount} recorded attendance log(s).");
        }

        DB::transaction(function () use ($employee, $userId) {
            $employee->schedules()->delete();
            $employee->forceDelete();

            if ($userId) {
                $user = Schema::hasColumn('users', 'deleted_at')
                    ? User::withTrashed()->find($userId)
                    : User::find($userId);

                if ($user && strtolower(trim((string) $user->role)) !== 'admin') {
                    method_exists($user, 'forceDelete') ? $user->forceDelete() : $user->delete();
                }
            }
        });

        if ($photoPath && Storage::disk('public')->exists($photoPath)) {
            Storage::disk('public')->delete($photoPath);
        }

        return back()->with('success', "{$name} has been permanently deleted.");
    }
}
