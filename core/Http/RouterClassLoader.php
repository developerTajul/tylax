<?php
namespace MiniMVC\Core\Http;

use Pecee\SimpleRouter\ClassLoader\IClassLoader;
use MiniMVC\Core\Support\Container;
use ReflectionMethod; // এটি ব্যবহার করা হয়েছে মেথড ইনজেকশনের জন্য
use Exception;

/**
 * Class RouterClassLoader
 * * Pecee SimpleRouter এবং আমাদের কাস্টম Container-এর মধ্যে ব্রিজ (Bridge) 
 * হিসেবে কাজ করে। এটি রাউটারকে কন্ট্রোলার লোড করতে সাহায্য করে।
 *
 * @package MiniMVC\Core
 */
class RouterClassLoader implements IClassLoader
{
    /**
     * ডিপেন্ডেন্সি ইনজেকশন কন্টেইনার।
     * * @var Container
     */
    protected Container $container;

    /**
     * RouterClassLoader কনস্ট্রাক্টর।
     *
     * @param Container $container
     */
    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * রাউটার যখনই কোনো কন্ট্রোলার চাইবে, এটি কন্টেইনারের মাধ্যমে রিজলভ করে দেবে।
     *
     * @param string $className কন্ট্রোলারের নাম (যেমন: App\Controllers\UserController)।
     * @return mixed তৈরি করা কন্ট্রোলারের ইন্সট্যান্স বা ডেটা।
     * @throws Exception যদি ক্লাস রিজলভ করা না যায়।
     */
    public function loadClass(string $className): mixed
    {
        return $this->container->resolve($className);
    }

    /**
     * 🌟 আপডেট করা মেথড: মেথড ইনজেকশন (Method Injection) সাপোর্ট করে।
     *
     * @param mixed $class কন্ট্রোলারের অবজেক্ট অথবা ক্লাসের নাম।
     * @param string $method মেথডের নাম।
     * @param array $parameters রাউট থেকে আসা প্যারামিটারসমূহ।
     * @return mixed মেথড থেকে রিটার্ন করা ডেটা।
     */
    public function loadClassMethod($class, string $method, array $parameters): mixed
    {
        // ১. কন্ট্রোলার অবজেক্টটি নিশ্চিত করা
        $instance = is_object($class) ? $class : $this->container->resolve($class);

        // ২. মেথডটি রিফ্লেকশন দিয়ে চেক করা (প্যারামিটার ইনজেকশনের জন্য)
        $reflectionMethod = new ReflectionMethod($instance, $method);
        $dependencies = [];

        foreach ($reflectionMethod->getParameters() as $parameter) {
            $type = $parameter->getType();

            // যদি প্যারামিটারটি কোনো ক্লাসের টাইপ হয় (যেমন: Request $request)
            if ($type && !$type->isBuiltin()) {
                // কন্টেইনার থেকে ঐ ক্লাসটি রিজলভ করে আনা
                $dependencies[] = $this->container->resolve($type->getName());
            } 
            // যদি প্যারামিটারটি রাউট থেকে আসে (যেমন: {id})
            elseif (isset($parameters[$parameter->getName()])) {
                $dependencies[] = $parameters[$parameter->getName()];
            }
            // যদি ডিফল্ট ভ্যালু থাকে
            elseif ($parameter->isDefaultValueAvailable()) {
                $dependencies[] = $parameter->getDefaultValue();
            }
            else {
                // যদি কিছুই না পাওয়া যায়
                $dependencies[] = null;
            }
        }

        // ৩. সব ডিপেন্ডেন্সি সহ মেথডটি কল করা
        return $reflectionMethod->invokeArgs($instance, $dependencies);
    }

    /**
     * রাউটারের ভেতরে সরাসরি ক্লোজার বা ফাংশন কল করা হলে এটি রান করে।
     *
     * @param callable $closure
     * @param array $parameters
     * @return mixed
     */
    public function loadClosure(callable $closure, array $parameters): mixed
    {
        return \call_user_func_array($closure, $parameters);
    }
}