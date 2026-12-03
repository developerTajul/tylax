<?php 
namespace App\Controllers;

use MiniMVC\Core\Http\Controller;
use MiniMVC\Core\Http\Request;
use App\Requests\UserRegistrationRequest;
use App\Models\User;

class AuthController extends Controller {

    public function register() {
        return view('auth.register');
    }

    public function store(UserRegistrationRequest $request) {
        $data = $request->all();
        echo "<pre>";
        print_r( $data );
        echo "</pre>";
    }

}
