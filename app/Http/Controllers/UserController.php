<?php

namespace App\Http\Controllers;

use App\Models\KartuParkir;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;// penting!

class UserController extends Controller
{

    public function index()
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $user = Auth::user();
    $role = $user->role;

    $kartu = \App\Models\KartuParkir::where("email", $user->email)->first();
    $uid = $kartu ? $kartu->uid : null;

    if ($role == "admin") {
        $users = \App\Models\User::all();
        return view('dashboard', compact('user', 'role', 'users'));
    } else {
        // kirim juga $kartu & $user ke view
        return view('user-dashboard', compact('uid', 'role', 'kartu', 'user'));
    }
}




    public function register(Request $req)
    {
        // Cek email dulu
        if (User::where('email', $req->email)->first()) {
            return response()->json([
                'status' => false,
                'message' => 'Email sudah terdaftar'
            ], 409);
        }

        // Validasi input
        $req->validate([
            'name' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:6'
        ]);

        // Buat user baru
        $user = User::create([
            'name' => $req->name,
            'email' => $req->email,
            'password' => bcrypt($req->password)
        ]);

        return response()->json([
            'status' => true,
            'message' => 'User registered successfully',
            'user' => $user->only(['id', 'name', 'email'])
        ], 201);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id); // Cari user berdasarkan ID, jika tidak ada akan 404

        // Jika ingin mencegah menghapus user tertentu (contoh: admin), bisa tambahkan pengecekan di sini
        // if ($user->role == 'admin') {
        //     return response()->json(['message' => 'Tidak bisa menghapus admin'], 403);
        // }

        $user->delete();

        return redirect()->back()->with('success', 'User berhasil dihapus.');
    }

    public function update(Request $request, $id)
{
    $user = User::find($id);
    if (!$user) {
        return response()->json(['message' => 'User tidak ditemukan'], 404);
    }

    $validated = $request->validate([
        'name' => ['required','string','max:255'],
        'email' => ['required','email','max:255','unique:users,email,'.$user->id],
        'password' => ['nullable','min:6'],
    ]);

    $user->name = $validated['name'];
    $user->email = $validated['email'];

    if (!empty($validated['password'])) {
        $user->password = Hash::make($validated['password']);
    }

    $user->save();

    return response()->json([
        'message' => 'User berhasil diperbarui',
        'data' => $user
    ]);
}
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'User berhasil ditambahkan.',
        ]);
    }
    public function login(Request $req)
    {
        // Validasi input
        $req->validate([
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        // Ambil user berdasarkan email
        $user = User::where('email', $req->email)->first();

        // Cek password
        if (!$user || !\Hash::check($req->password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Email atau password salah'
            ], 401);
        }

        // Simpan ke session
        Auth::login($user);

        // 🔐 Regenerasi session biar aman
        $req->session()->regenerate();

        return response()->json([
            'status' => true,
            'message' => 'Login berhasil',
            'user' => $user->only(['id', 'name', 'email'])
        ]);
    }

    // Tambahkan method ini ke UserController.php Anda
    public function kelolaUser()
    {
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            return redirect()->route('login');
        }

        $users = User::all();
        return view('kelolauser', compact('users'));
    }

    public function logout()
    {
        Auth::logout();

        return redirect('/login')->with('message', 'Berhasil logout');
    }
}
