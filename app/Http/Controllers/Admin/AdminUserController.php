<?php // app/Http/Controllers/Admin/AdminUserController.php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Matiere;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index()
    {
        $users = User::with('chats:id,id_user')->orderBy('name')->get();

        // Progression de chaque élève : cours validés / cours de sa formation (même calcul que son tableau de bord)
        $matieres = Matiere::with('cours:id,id_matiere')->get();
        $coursTermines = DB::table('avancement_cours')->get(['id_user', 'id_cours'])
            ->groupBy('id_user')
            ->map(fn($lignes) => $lignes->pluck('id_cours')->flip());

        foreach ($users->where('is_tutor', false) as $user) {
            $coursIds = $matieres->filter(fn($m) => $user->aAccesA($m))->pluck('cours')->flatten()->pluck('id');
            $termines = $coursTermines->get($user->id, collect());

            $user->total_cours = $coursIds->count();
            $user->cours_termines = $coursIds->filter(fn($id) => $termines->has($id))->count();
            $user->progression = $user->total_cours > 0
                ? (int) round($user->cours_termines / $user->total_cours * 100)
                : 0;
        }

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => null]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'firstname' => 'required|string|max:60',
            'name' => 'required|string|max:60',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:2',
            'access' => ['required', Rule::in(array_keys(User::ACCES))],
            'is_tutor' => 'boolean',
            'academie' => 'nullable|string|max:60',
        ]);

        User::create([
            'firstname' => $request->firstname,
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'access' => $request->access,
            'is_tutor' => $request->boolean('is_tutor'),
            'academie' => $request->academie,
        ]);

        return redirect()->route('admin.users')->with('success', 'Utilisateur créé.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'firstname' => 'required|string|max:60',
            'name' => 'required|string|max:60',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'access' => ['required', Rule::in(array_keys(User::ACCES))],
            'is_tutor' => 'boolean',
            'academie' => 'nullable|string|max:60',
        ]);

        $user->update([
            'firstname' => $request->firstname,
            'name' => $request->name,
            'email' => $request->email,
            'access' => $request->access,
            'is_tutor' => $request->boolean('is_tutor'),
            'academie' => $request->academie,
        ]);

        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($request->password)]);
        }

        return redirect()->route('admin.users')->with('success', 'Utilisateur mis à jour.');
    }

    public function destroy(User $user)
    {
        $user->delete();
        return redirect()->route('admin.users')->with('success', 'Utilisateur supprimé.');
    }
}