<?php

namespace App\Http\Controllers;

use App\Models\{User,Outil};
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    private $queryName = "users";
    
    public function register(Request $request)
    {
        $fields = $request->validate([
            'email'    => 'required|string|email|unique:users,email',
            'name'     => 'required|string',
            'password' => 'required|string|confirmed',
            'role_id'  => 'required|integer',
            'actif'    => 'sometimes|boolean',
        ]);
        $user = User::create([
            'name'     => $fields['name'],
            'email'    => $fields['email'],
            'password' => bcrypt($fields['password']),
            'role_id'  => $fields['role_id'],
            'actif'    => $fields['actif'] ?? true,
        ]);


        $token = $user->createToken('myapptoken')->plainTextToken;

        $response = [
            'user'  => $user,
            'token' => $token,
        ];

        return response($response, 201);
    }

    public function update(Request $request, $id)
    {
        try {
            // Validation
            $fields = $request->validate([
                'name' => 'sometimes|string',
                'email' => 'sometimes|email|unique:users,email,' . $id,
                'telephone' => 'sometimes|nullable|string',
                'password' => 'sometimes|string|confirmed|min:6',
                'role_id' => 'sometimes|required|integer',
            ]);
            $user = User::findOrFail($id);
            if (isset($fields['name'])) $user->name = $fields['name'];
            if (isset($fields['email'])) $user->email = $fields['email'];
            if (isset($fields['telephone'])) $user->telephone = $fields['telephone'];
            if (isset($fields['role_id'])) $user->role_id = $fields['role_id'];
            if (isset($fields['password']))  $fields['password'] = bcrypt($fields['password']);
            $user->update($fields);

            return response()->json([
                'message' => 'Utilisateur mis à jour avec succès',
                'user' => $user
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la mise à jour',
                'error' => $e->getMessage()
            ], 500);
        }
    }

     public function login(Request $request ) 
     {
        $fields = $request->validate([
            'email' => 'required|string',
            'password' => 'required|string'
        ]);
        $user = User::with('role')->where('email',$fields['email'])->first();
        //Check email
            if (!$user || !Hash::check($fields['password'],$user->password)) {
                return response([
                    'message' => 'Mot de passe Incorrect'
                ],401);
            }
            if ($user->actif == false) {
                return response([
                    'message' => 'Contacter l Admin pour activer votre compte !'
                ],401);
            }
        $token = $user->createToken('myapptoken')->plainTextToken;

        $response = [
            'user' => $user,
            'token' => $token
        ];

        return response($response,201);
    }

    public function logout(Request $request)
    {
        auth()->user()->tokens()->delete();
        return [
            'message' => 'Deconnecte'
        ];
    }
}
