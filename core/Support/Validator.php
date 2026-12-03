<?php
namespace MiniMVC\Core\Support;

/**
 * Class Validator
 * ইউজারের ইনপুট ডেটা চেক বা ভ্যালিডেট করার জন্য কোর ক্লাস।
 *
 * @package MiniMVC\Core
 */
class Validator
{
    /** @var array ভ্যালিডেশন এররগুলো এখানে জমা হবে */
    protected array $errors = [];

    /** @var array যে ডেটাগুলো ভ্যালিডেট করা হচ্ছে */
    protected array $data = [];

    /**
     * ডেটা ভ্যালিডেট করার মেইন ইঞ্জিন।
     *
     * @param array $data ইউজারের পাঠানো ডেটা (যেমন: $request->all())
     * @param array $rules ভ্যালিডেশন রুলস (যেমন: ['email' => 'required|email'])
     * @return bool
     */
    public function validate(array $data, array $rules): bool
    {
        $this->errors = [];
        $this->data = $data;

        foreach ($rules as $field => $ruleString) {
            // পাইপ (|) দিয়ে রুলসগুলোকে আলাদা করা (যেমন: required|min:3)
            $rulesArray = explode('|', $ruleString);

            foreach ($rulesArray as $rule) {
                $this->applyRule($field, $rule);
            }
        }

        // যদি কোনো এরর না থাকে, তবে true রিটার্ন করবে
        return $this->passes();
    }

    /**
     * নির্দিষ্ট রুল অনুযায়ী ডেটা চেক করা।
     *
     * @param string $field ফিল্ডের নাম (যেমন: email)
     * @param string $rule রুলের নাম (যেমন: required বা min:6)
     */
    protected function applyRule(string $field, string $rule): void
    {
        $value = $this->data[$field] ?? '';

        // ১. Required Check
        if ($rule === 'required' && empty(trim((string)$value))) {
            $this->addError($field, "The {$field} field is required.");
            return; // required ফেইল করলে আর পরের রুলস চেক করার দরকার নেই
        }

        // ভ্যালু ফাঁকা থাকলে অন্য রুলস চেক করার দরকার নেই (যদি required না হয়)
        if (empty($value)) return;

        // ২. Email Format Check
        if ($rule === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, "The {$field} must be a valid email address.");
        }

        // ৩. Minimum Length Check (যেমন: min:6)
        if (str_starts_with($rule, 'min:')) {
            $min = (int) explode(':', $rule)[1];
            if (strlen((string)$value) < $min) {
                $this->addError($field, "The {$field} must be at least {$min} characters.");
            }
        }

        // ৪. Maximum Length Check (যেমন: max:255)
        if (str_starts_with($rule, 'max:')) {
            $max = (int) explode(':', $rule)[1];
            if (strlen((string)$value) > $max) {
                $this->addError($field, "The {$field} must not be greater than {$max} characters.");
            }
        }
    }

    /**
     * এরর অ্যারেতে নতুন এরর মেসেজ যুক্ত করা।
     *
     * @param string $field
     * @param string $message
     */
    protected function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }

    /** @return bool ভ্যালিডেশন ফেইল করেছে কি না */
    public function fails(): bool
    {
        return !empty($this->errors);
    }

    /** @return bool ভ্যালিডেশন পাস করেছে কি না */
    public function passes(): bool
    {
        return empty($this->errors);
    }

    /** @return array সব এরর মেসেজ পাওয়ার জন্য */
    public function errors(): array
    {
        return $this->errors;
    }

    /** * নির্দিষ্ট ফিল্ডের প্রথম এররটি পাওয়ার জন্য (ভিউ ফাইলে দেখানোর জন্য কাজে লাগবে) 
     */
    public function firstError(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }
}