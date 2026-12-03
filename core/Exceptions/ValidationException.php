<?php
namespace MiniMVC\Core\Exceptions;

use Exception;
use MiniMVC\Core\Validator;

/**
 * Class ValidationException
 * ভ্যালিডেশন ফেইল করলে এই এক্সেপশনটি থ্রো করা হবে।
 */
class ValidationException extends Exception
{
    /** * @var Validator 
     * 🌟 Encapsulation: প্রপার্টি এখন protected, বাইরে থেকে সরাসরি অ্যাক্সেস করা যাবে না।
     */
    protected Validator $validator;

    public function __construct(Validator $validator)
    {
        $this->validator = $validator;
        parent::__construct("The given data was invalid.");
    }

    /**
     * ভ্যালিডেটর অবজেক্ট পাওয়ার জন্য Getter মেথড।
     *
     * @return Validator
     */
    public function getValidator(): Validator
    {
        return $this->validator;
    }

    /**
     * 🌟 একটি স্মার্ট হেল্পার: সরাসরি এররগুলো পাওয়ার জন্য।
     *
     * @return array
     */
    public function errors(): array
    {
        return $this->validator->errors();
    }
}