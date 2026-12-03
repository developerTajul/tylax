<?php
namespace MiniMVC\Core\Support;

use ReflectionClass;
use ReflectionNamedType;
use ReflectionUnionType;
use Exception;
use Closure;

/**
 * Class Container
 * * লারাভেল ইন্সপায়ার্ড অ্যাডভান্সড সার্ভিস কন্টেইনার (Service Container)।
 * এটি ডিপেন্ডেন্সি ইনজেকশন, অটো-ওয়্যারিং এবং অবজেক্ট লাইফসাইকেল ম্যানেজ করে।
 *
 * @package MiniMVC\Core
 */
class Container 
{
    /**
     * ডিপেন্ডেন্সি বা ইন্টারফেস বাইন্ডিং স্টোর করার অ্যারে।
     * @var array<string, array{concrete: mixed, singleton: bool}>
     */
    protected array $bindings = [];

    /**
     * তৈরি করা সিঙ্গেলটন (Shared) অবজেক্টগুলো সেভ করার অ্যারে।
     * @var array<string, mixed>
     */
    protected array $instances = [];

    /**
     * 🌟 Circular Dependency ট্র্যাক করার জন্য Build Stack অ্যারে।
     * @var array<string, bool>
     */
    protected array $buildStack = [];

    /**
     * কন্টেইনারে কোনো ডিপেন্ডেন্সি বা ক্লাস রেজিস্টার করা।
     */
    public function bind(string $abstract, mixed $concrete = null, bool $singleton = false): void
    {
        if (is_null($concrete)) {
            $concrete = $abstract;
        }

        $this->bindings[$abstract] = compact('concrete', 'singleton');
    }

    /**
     * শেয়ারড অবজেক্ট বা Singleton হিসেবে রেজিস্টার করা।
     */
    public function singleton(string $abstract, mixed $concrete = null): void
    {
        $this->bind($abstract, $concrete, true);
    }

    /**
     * কন্টেইনার থেকে অবজেক্ট তৈরি করে বা খুঁজে বের করে আনা।
     */
    public function resolve(string $abstract): mixed
    {
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        $concrete = $this->bindings[$abstract]['concrete'] ?? $abstract;

        if (is_string($concrete) && isset($this->instances[$concrete])) {
            return $this->instances[$concrete];
        }

        try {
            $object = $this->build($concrete);
        } catch (Exception $e) {
            throw new Exception("Could not resolve [{$abstract}]: " . $e->getMessage());
        }

        if (isset($this->bindings[$abstract]) && $this->bindings[$abstract]['singleton']) {
            $this->instances[$abstract] = $object;
            
            if (is_string($concrete)) {
                $this->instances[$concrete] = $object;
            }
        }

        return $object;
    }

    /**
     * রিফ্লেকশন এপিআই (Reflection API) ব্যবহার করে আসল ইন্সট্যান্স তৈরি করা।
     */
    protected function build(mixed $concrete): mixed
    {
        if ($concrete instanceof Closure) {
            return $concrete($this);
        }

        // 🌟 ম্যাজিক: Circular Dependency চেক করা
        if (isset($this->buildStack[$concrete])) {
            $stack = implode(' -> ', array_keys($this->buildStack));
            throw new Exception("Circular dependency detected while building [{$concrete}]. Build path: {$stack} -> {$concrete}");
        }

        // ক্লাসটি তৈরি করা শুরু হচ্ছে, তাই একে স্ট্যাকে পুশ করে রাখলাম
        $this->buildStack[$concrete] = true;

        try {
            $reflectionClass = new ReflectionClass($concrete);

            if (!$reflectionClass->isInstantiable()) {
                throw new Exception("Class [{$concrete}] is not instantiable. Check your bindings.");
            }

            $constructor = $reflectionClass->getConstructor();

            if (is_null($constructor)) {
                return new $concrete();
            }

            $parameters = $constructor->getParameters();
            
            $dependencies = array_map(function ($parameter) {
                $type = $parameter->getType();

                if (!$type) {
                    if ($parameter->isDefaultValueAvailable()) {
                        return $parameter->getDefaultValue();
                    }
                    throw new Exception("Unresolvable missing type hint for [{$parameter->name}] in {$parameter->getDeclaringClass()->getName()}.");
                }

                if ($type instanceof ReflectionNamedType) {
                    if ($type->isBuiltin()) {
                        if ($parameter->isDefaultValueAvailable()) {
                            return $parameter->getDefaultValue();
                        }
                        throw new Exception("Unresolvable built-in dependency [{$parameter->name}] in {$parameter->getDeclaringClass()->getName()}.");
                    }
                    
                    return $this->resolve($type->getName());
                }

                if ($type instanceof ReflectionUnionType) {
                    throw new Exception(
                        "Cannot resolve Union Type dependency [{$parameter->name}] in class " . 
                        $parameter->getDeclaringClass()->getName() . ". Please bind it manually."
                    );
                }

                throw new Exception("Unsupported parameter type for [{$parameter->name}] in {$parameter->getDeclaringClass()->getName()}.");

            }, $parameters);

            $instance = $reflectionClass->newInstanceArgs($dependencies);

            if ($instance instanceof \MiniMVC\Core\FormRequest) {
                $instance->validateResolved();
            }

            return $instance;

        } finally {
            // 🌟 অত্যন্ত জরুরি: ক্লাসটি সফলভাবে তৈরি হোক বা এক্সেপশন থ্রো করুক, 
            // কাজ শেষ হওয়ার পর স্ট্যাক থেকে এর নাম মুছে ফেলতে হবে!
            unset($this->buildStack[$concrete]);
        }
    }

    /**
     * নির্দিষ্ট কোনো অবজেক্ট কন্টেইনারের মেমরি থেকে মুছে ফেলা।
     */
    public function forget(string $abstract): void
    {
        $concrete = $this->bindings[$abstract]['concrete'] ?? null;

        unset($this->bindings[$abstract], $this->instances[$abstract]);

        if (is_string($concrete)) {
            unset($this->instances[$concrete]);
        }
    }

    /**
     * পুরো কন্টেইনার পরিষ্কার করা।
     */
    public function flush(): void
    {
        $this->instances = [];
        $this->bindings = [];
        $this->buildStack = [];
    }
}