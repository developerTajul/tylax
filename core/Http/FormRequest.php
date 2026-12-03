<?php
namespace MiniMVC\Core\Http;

use App\Exceptions\ValidationException;

abstract class FormRequest
{
    protected Request $request;

    // 🌟 দেখুন, কনস্ট্রাক্টর এখন একদম ক্লিন! কোনো সাইড-ইফেক্ট নেই।
    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    abstract public function rules(): array;

    /**
     * 🌟 অবজেক্ট তৈরি হওয়ার পর এই মেথডটি কল করা হবে।
     * ভ্যালিডেশন ফেইল করলে এটি Exception থ্রো করবে।
     */
    public function validateResolved(): void
    {
        $validator = $this->request->validate($this->rules());

        if ($validator->fails()) {
            throw new ValidationException($validator); // exit; এর বদলে Exception!
        }
    }

    public function __call($method, $args)
    {
        return $this->request->$method(...$args);
    }
}