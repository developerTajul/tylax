<?php

namespace App\Requests;

use MiniMVC\Core\Http\FormRequest;

/**
 * Class UserRegistrationRequest
 * ইউজার রেজিস্ট্রেশনের ভ্যালিডেশন রুলস এখানে থাকবে।
 */
class UserRegistrationRequest extends FormRequest
{
    /**
     * এই ফর্মের জন্য ভ্যালিডেশন রুলস।
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'name'     => 'required|min:3',
            'email'    => 'required|email',
            'password' => 'required|min:6'
        ];
    }
}