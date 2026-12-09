<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Devuelve la paginación de los diez primeros usuarios por página.
     */
    public function get(): JsonResponse
    {
        $users = User::orderBy('id')->paginate(10);

        return response()->json($users);
    }

    /**
     * Crea un nuevo usuario en la base de datos.
     */
    public function create(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create($validated);

        return response()->json([
            'message' => 'Usuario creado correctamente.',
            'user' => $user,
        ], 201);
    }

    /**
     * Devuelve los datos del usuario verificando email y contraseña.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = $this->authenticateUser($validated['email'], $validated['password']);
        if (! $user) {
            return $this->invalidCredentialsResponse();
        }

        return response()->json([
            'message' => 'Login correcto.',
            'user' => $user,
        ]);
    }

    /**
     * Actualiza el username de un usuario verificando email y contraseña.
     */
    public function updateUsername(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'new_username' => ['required_without:username', 'string', 'max:255'],
            'username' => ['required_without:new_username', 'string', 'max:255'],
        ]);

        $user = $this->authenticateUser($validated['email'], $validated['password']);
        if (! $user) {
            return $this->invalidCredentialsResponse();
        }

        $newUsername = $validated['new_username'] ?? $validated['username'];

        Validator::make(
            ['username' => $newUsername],
            ['username' => [Rule::unique('users', 'username')->ignore($user->id)]]
        )->validate();

        $user->update(['username' => $newUsername]);

        return response()->json([
            'message' => 'Username actualizado correctamente.',
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Actualiza el email de un usuario verificando email y contraseña.
     */
    public function updateEmail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'new_email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $user = $this->authenticateUser($validated['email'], $validated['password']);
        if (! $user) {
            return $this->invalidCredentialsResponse();
        }

        Validator::make(
            ['new_email' => $validated['new_email']],
            ['new_email' => [Rule::unique('users', 'email')->ignore($user->id)]]
        )->validate();

        $user->update(['email' => $validated['new_email']]);

        return response()->json([
            'message' => 'Email actualizado correctamente.',
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Actualiza la contraseña de un usuario verificando email y contraseña.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6'],
        ]);

        $user = $this->authenticateUser($validated['email'], $validated['password']);
        if (! $user) {
            return $this->invalidCredentialsResponse();
        }

        $user->update(['password' => $validated['new_password']]);

        return response()->json([
            'message' => 'Contraseña actualizada correctamente.',
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Elimina un usuario verificando email y contraseña.
     */
    public function delete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = $this->authenticateUser($validated['email'], $validated['password']);
        if (! $user) {
            return $this->invalidCredentialsResponse();
        }

        $user->delete();

        return response()->json([
            'message' => 'Usuario eliminado correctamente.',
        ]);
    }

    private function authenticateUser(string $email, string $password): ?User
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return null;
        }

        return $user;
    }

    private function invalidCredentialsResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Credenciales inválidas.',
        ], 401);
    }
}
