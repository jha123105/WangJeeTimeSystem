<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    private array $backupTables = [
        'users',
        'employees',
        'schedules',
        'attendances',
        'settings',
    ];

    public function index(Request $request)
    {
        $currentUser = Auth::user();

        $settings = [
            'company_name'          => $this->getSetting('company_name', 'Wangjee Agribiotech'),
            'grace_period_minutes'  => (int) $this->getSetting('grace_period_minutes', 15),
            'scan_cooldown_seconds' => (int) $this->getSetting('scan_cooldown_seconds', 60), 'timezone'              =>$this->getSetting('timezone', config('app.timezone', 'Asia/Manila')),
        ];

        $hasRoleCol = Schema::hasColumn('users', 'role');

        $adminsQuery = User::query()->orderBy('id');
        if ($hasRoleCol) {$adminsQuery->where('role', 'admin');
        }
        $admins     =$adminsQuery->get();
        $adminCount =$admins->count();

        $archivedAdminsQuery = User::onlyTrashed()->orderByDesc('deleted_at');
        if ($hasRoleCol) {$archivedAdminsQuery->where('role', 'admin');
        }
        $archivedAdmins =$archivedAdminsQuery->get();

        $backups   =$this->listSavedBackups();
        $activeTab = session('active_tab',$request->get('tab', 'general'));

        return view('admin.settings.index', compact(
            'currentUser',
            'settings',
            'admins',
            'adminCount',
            'archivedAdmins',
            'backups',
            'activeTab'
        ));
    }

    public function updateGeneral(Request $request)
    {
        $validated =$request->validate([
            'company_name'          => 'required|string|max:120',
            'grace_period_minutes'  => 'required|integer|min:0|max:120',
            'scan_cooldown_seconds' => 'required|integer|min:5|max:600',
            'timezone'              => 'required|string|max:64',
        ]);

        if (class_exists(Setting::class) && Schema::hasTable('settings')) {
            Setting::setValue('company_name', trim($validated['company_name']));
            Setting::setValue('grace_period_minutes', (int) $validated['grace_period_minutes']);
            Setting::setValue('scan_cooldown_seconds', (int) $validated['scan_cooldown_seconds']);
            Setting::setValue('timezone', $validated['timezone']);
        }

        return back()
            ->with('active_tab', 'general')
            ->with('success', 'System rules and company settings updated successfully.');
    }

    public function storeAdmin(Request $request)
    {
        $validated =$request->validate([
            'name'     => 'required|string|max:120',
            'email'    => 'required|email|max:150',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $email    = strtolower(trim($validated['email']));
        $existing = User::withTrashed()->where('email',$email)->first();

        if ($existing && !$existing->trashed()) {
            return back()
                ->with('active_tab', 'admins')
                ->with('error', 'That email address is already registered to an active account.');
        }

        $payload = [
            'name'     => trim($validated['name']),
            'email'    => $email,
            'password' => Hash::make($validated['password']),
        ];

        if (Schema::hasColumn('users', 'role')) {
            $payload['role'] = 'admin';
        }

        if ($existing) {
            $existing->fill($payload);
            $existing->restore();$existing->save();
            $admin =$existing;
        } else {
            $admin = User::create($payload);
        }

        return back()
            ->with('active_tab', 'admins')
            ->with('success', "{$admin->name} has been added as Admin (Owner/Manager).");
    }

    public function archiveAdmin(Request $request, int$id)
    {
        $request->validate([
            'current_password' => 'required|string',
        ]);

        $currentUser = Auth::user();

        if (!Hash::check($request->input('current_password'),$currentUser->password)) {
            return back()
                ->with('active_tab', 'admins')
                ->with('error', 'Incorrect password. Admin account was not archived.');
        }

        if ($currentUser->id ===$id) {
            return back()
                ->with('active_tab', 'admins')
                ->with('error', 'You cannot archive your own currently logged-in account.');
        }

        if ($this->countAdmins() <= 1) {
            return back()
                ->with('active_tab', 'admins')
                ->with('error', 'Cannot archive the last remaining Admin (Owner/Manager) account.');
        }

        $query = User::query();
        if (Schema::hasColumn('users', 'role')) {
            $query->where('role', 'admin');
        }

        $target = $query->findOrFail($id);
        $name   =$target->name;

        $target->delete();

        return back()
            ->with('active_tab', 'admins')
            ->with('success', "Admin account for {$name} has been archived and portal access revoked.");
    }

    public function restoreAdmin(int $id)
    {
        $query = User::onlyTrashed();
        if (Schema::hasColumn('users', 'role')) {
            $query->where('role', 'admin');
        }

        $target =$query->findOrFail($id);$target->restore();

        return back()
            ->with('active_tab', 'admins')
            ->with('success', "Admin account for {$target->name} has been restored.");
    }

    public function forceDeleteAdmin(int $id)
    {
        $currentUser = Auth::user();

        if ($currentUser->id ===$id) {
            return back()
                ->with('active_tab', 'admins')
                ->with('error', 'You cannot delete your own account.');
        }

        $query = User::onlyTrashed();
        if (Schema::hasColumn('users', 'role')) {
            $query->where('role', 'admin');
        }

        $target = $query->findOrFail($id);
        $name   =$target->name;

        $target->forceDelete();

        return back()
            ->with('active_tab', 'admins')
            ->with('success', "Archived admin account for {$name} has been permanently deleted.");
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name'         => 'required|string|max:120',
            'email'        => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'photo'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'remove_photo' => 'nullable|boolean',
        ]);

        $updates = [
            'name'  => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
        ];

        if (Schema::hasColumn('users', 'photo_path')) {
            if ($request->boolean('remove_photo') && !empty($user->photo_path)) {
                Storage::disk('public')->delete($user->photo_path);
                $updates['photo_path'] = null;
            }

            if ($request->hasFile('photo')) {
                if (!empty($user->photo_path)) {
                    Storage::disk('public')->delete($user->photo_path);
                }
                $updates['photo_path'] = $request->file('photo')->store('avatars/admins', 'public');
            }
        }

        $user->update($updates);

        return back()
            ->with('active_tab', 'profile')
            ->with('success', 'Your profile details have been updated.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $validated =$request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:6|confirmed',
        ]);

        if (!Hash::check($validated['current_password'],$user->password)) {
            return back()
                ->with('active_tab', 'profile')
                ->with('error', 'Your current password is incorrect.');
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()
            ->with('active_tab', 'profile')
            ->with('success', 'Your password has been changed successfully.');
    }

    public function createBackup(Request $request)
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        $tablesData = [];$counts     = [];

        foreach ($this->backupTables as$table) {
            if (Schema::hasTable($table)) {$rows = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();$tablesData[$table] =$rows;
                $counts[$table]     = count($rows);
            }
        }

        $payload = [
            'app'        => 'WangjeeTime',
            'version'    => '1.0',
            'created_at' => Carbon::now()->toIso8601String(),
            'created_by' => Auth::user()->name ?? 'Admin (Owner/Manager)',
            'counts'     => $counts,
            'tables'     => $tablesData,
        ];

        $filename = 'wangjeetime-backup-' . Carbon::now()->format('Y-m-d-His') . '.json';
        $fullPath = $dir . DIRECTORY_SEPARATOR . $filename;

        File::put($fullPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        if ($request->boolean('download_now')) {
            return response()->download($fullPath,$filename, [
                'Content-Type' => 'application/json',
            ]);
        }

        return back()
            ->with('active_tab', 'backup')
            ->with('success', "Backup snapshot created ({$filename}).");
    }

    public function downloadBackup(string $filename)
    {
        $path = $this->resolveBackupPath($filename);
        if (!$path) {
            return back()
                ->with('active_tab', 'backup')
                ->with('error', 'Backup file not found.');
        }

        return response()->download($path, basename($path), [
            'Content-Type' => 'application/json',
        ]);
    }

    public function restoreBackup(Request $request)
    {
        $request->validate([
            'backup_file' => 'required|file|max:20480',
        ]);

        $rawContent = File::get($request->file('backup_file')->getRealPath());

        return $this->performRestoreFromJson($rawContent);
    }

    public function restoreSavedBackup(string $filename)
    {
        $path = $this->resolveBackupPath($filename);
        if (!$path) {
            return back()
                ->with('active_tab', 'backup')
                ->with('error', 'Selected backup file could not be found.');
        }

        return $this->performRestoreFromJson(File::get($path));
    }

    public function deleteBackup(string $filename)
    {
        $path = $this->resolveBackupPath($filename);
        if ($path && File::exists($path)) {
            File::delete($path);
        }

        return back()
            ->with('active_tab', 'backup')
            ->with('success', 'Backup file deleted.');
    }

    private function performRestoreFromJson(string $rawContent)
    {
        $decoded = json_decode($rawContent, true);

        if (
            !is_array($decoded) ||
            ($decoded['app'] ?? '') !== 'WangjeeTime' ||
            empty($decoded['tables']) ||
            !is_array($decoded['tables'])
        ) {
            return back()
                ->with('active_tab', 'backup')
                ->with('error', 'Invalid backup file. Please upload a valid WangjeeTime JSON backup.');
        }

        $currentUserSnapshot = (array) DB::table('users')->where('id', Auth::id())->first();

        try {
            Schema::disableForeignKeyConstraints();

            DB::transaction(function () use ($decoded,$currentUserSnapshot) {
                foreach ($this->backupTables as$table) {
                    if (!Schema::hasTable($table) || !isset($decoded['tables'][$table]) || !is_array($decoded['tables'][$table])) {
                        continue;
                    }

                    $validColumns = array_flip(Schema::getColumnListing($table));
                    DB::table($table)->delete();

                    $rowsToInsert = [];
                    foreach ($decoded['tables'][$table] as$row) {
                        if (!is_array($row)) { continue; }$filtered = array_intersect_key($row,$validColumns);
                        if (!empty($filtered)) {
                            $rowsToInsert[] =$filtered;
                        }
                    }

                    foreach (array_chunk($rowsToInsert, 200) as$chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }

                // Ensure the currently logged-in Admin (Owner/Manager) stays intact
                if (!empty($currentUserSnapshot) && Schema::hasTable('users')) {
                    $exists = DB::table('users')->where('id',$currentUserSnapshot['id'])->exists();
                    if (!$exists) {$validUserCols = array_flip(Schema::getColumnListing('users'));
                        DB::table('users')->insert(array_intersect_key($currentUserSnapshot,$validUserCols));
                    }
                }
            });
        } catch (\Throwable $e) {
            return back()
                ->with('active_tab', 'backup')
                ->with('error', 'Restore failed: ' . $e->getMessage());
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return back()
            ->with('active_tab', 'backup')
            ->with('success', 'Database restored successfully from backup.');
    }

    private function listSavedBackups(): array
    {
        $dir = storage_path('app/backups');
        if (!File::isDirectory($dir)) {
            return [];
        }

        $files = collect(File::files($dir))
            ->filter(fn ($file) => str_ends_with($file->getFilename(), '.json'))
            ->sortByDesc(fn ($file) =>$file->getMTime())
            ->values();

        return $files->map(function ($file) {
            $meta = json_decode(File::get($file->getPathname()), true) ?: [];
            return [
                'filename'   => $file->getFilename(),
                'size_kb'    => round($file->getSize() / 1024, 1), 'created_at' => Carbon::createFromTimestamp($file->getMTime())->format('M d, Y h:i A'),
                'created_by' => $meta['created_by'] ?? 'System',
                'counts'     => $meta['counts'] ?? [],
            ];
        })->all();
    }

    private function resolveBackupPath(string $filename): ?string
    {
        $safeName = basename($filename);
        if (!preg_match('/^wangjeetime-backup-[a-zA-Z0-9_-]+\.json$/',$safeName)) {
            return null;
        }

        $path = storage_path('app/backups' . DIRECTORY_SEPARATOR . $safeName);
        return File::exists($path) ?$path : null;
    }

    private function countAdmins(): int
    {
        $query = User::query();
        if (Schema::hasColumn('users', 'role')) {
            $query->where('role', 'admin');
        }

        return $query->count();
    }

    private function getSetting(string $key, mixed$default = null): mixed
    {
        if (class_exists(Setting::class) && Schema::hasTable('settings')) {
            return Setting::getValue($key,$default);
        }

        return $default;
    }
}