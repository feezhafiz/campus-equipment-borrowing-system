<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\BorrowingRecord;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = $this->filter($request, 'q');
        $role = $this->filter($request, 'role');
        $role = in_array($role, User::ROLES, true) ? $role : null;

        return view('users.index', [
            'users' => User::query()
                ->withCount(['borrowingRecords as loans_count' => fn ($query) => $query->where('status', 'Collected')])
                ->when($role, fn ($query) => $query->where('role', $role))
                ->when($search, fn ($query) => $query->where(fn ($group) => $group
                    ->where('matric_staff_no', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")))
                ->orderBy('matric_staff_no')
                ->paginate(config('borrowing.per_page'))->withQueryString(),
            'search' => $search,
            'role' => $role,
        ]);
    }

    public function create()
    {
        return view('users.form', ['account' => new User(['role' => 'Student'])]);
    }

    public function store(UserRequest $request)
    {
        $password = $this->temporaryPassword();
        $account = User::create([...$request->validated(), 'password_hash' => Hash::make($password), 'must_change_password' => true]);

        return $this->showPassword($account, $password, "Account {$account->matric_staff_no} created.");
    }

    public function edit(User $user)
    {
        return view('users.form', ['account' => $user, 'deletable' => $this->deletable($user)]);
    }

    public function update(UserRequest $request, User $user)
    {
        $user->update($request->validated());

        return redirect()->route('users.index')->with('status', "Account {$user->matric_staff_no} updated.");
    }

    public function resetPassword(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 409, 'Use Change password to change your own password.');
        $password = $this->temporaryPassword();
        $user->update(['password_hash' => Hash::make($password), 'must_change_password' => true]);

        return $this->showPassword($user, $password, "Password for {$user->matric_staff_no} has been reset.");
    }

    public function destroy(User $user)
    {
        abort_unless($this->deletable($user), 409, 'This account has borrowing history, so it can only be deactivated.');
        $user->notifications()->delete();
        $user->delete();

        return redirect()->route('users.index')->with('status', "Account {$user->matric_staff_no} deleted.");
    }

    /** Akaun dengan sejarah pinjaman disimpan supaya rekod lama kekal lengkap. */
    private function deletable(User $user): bool
    {
        return ! $user->is(request()->user())
            && ! BorrowingRecord::where('user_id', $user->user_id)
                ->orWhere('processed_by', $user->user_id)
                ->orWhere('cancelled_by', $user->user_id)->exists();
    }

    private function temporaryPassword(): string
    {
        return Str::password(12, symbols: false);
    }

    /** Password sementara dipaparkan sekali sahaja; database hanya menyimpan hash. */
    private function showPassword(User $account, string $password, string $message)
    {
        return redirect()->route('users.index')->with('status', $message)
            ->with('temporary', ['account' => $account->matric_staff_no, 'password' => $password]);
    }
}
