<?php
namespace MiniMVC\Core\Http;

use MiniMVC\Core\Support\Validator;

/**
 * Class Request
 * * আধুনিক এবং পারফরম্যান্স অপ্টিমাইজড রিকোয়েস্ট হ্যান্ডলার।
 * ইউজারের পাঠানো সব ডেটা (GET, POST, JSON, Headers) এই ক্লাসের মাধ্যমে হ্যান্ডেল করা হয়।
 *
 * @package MiniMVC\Core
 */
class Request 
{
    /** @var array|null পার্স করা ডেটা ক্যাশ করে রাখার জন্য */
    private ?array $parsedData = null;
    
    /** @var array GET রিকোয়েস্টের ডেটা */
    protected array $get = [];

    /** @var array POST রিকোয়েস্টের ডেটা */
    protected array $post = [];

    /** @var array SERVER গ্লোবাল ভ্যারিয়েবল */
    protected array $server = [];

    /** @var array আপলোড করা ফাইলের ডেটা */
    protected array $files = [];

    /** @var array কুকি ডেটা */
    protected array $cookies = [];

    /** @var string Raw JSON বা বডি ডেটা */
    protected string $rawBody = '';

    /**
     * অ্যাপ্লিকেশন ইঞ্জিন থেকে গ্লোবাল ডেটা ইনজেক্ট করা।
     *
     * @param array $get
     * @param array $post
     * @param array $server
     * @param array $files
     * @param array $cookies
     * @return void
     */
    public function inject(array $get, array $post, array $server, array $files, array $cookies): void
    {
        $this->get = $get;
        $this->post = $post;
        $this->server = $server;
        $this->files = $files;
        $this->cookies = $cookies;
    }

    /**
     * JSON বা API ডেটা পার্স করার জন্য Raw Body সেট করা।
     *
     * @param string $rawBody
     * @return void
     */
    public function setRawBody(string $rawBody): void
    {
        $this->rawBody = $rawBody;
    }

    /**
     * রিকোয়েস্টের সমস্ত ডেটা (GET, POST, JSON) একসাথে অ্যারে হিসেবে পাওয়া।
     *
     * @return array
     */
    public function all(): array
    {
        if ($this->parsedData !== null) {
            return $this->parsedData;
        }

        $data = [...$this->get, ...$this->post];
        $contentType = $this->server["CONTENT_TYPE"] ?? $this->server["HTTP_CONTENT_TYPE"] ?? '';
        
        if (stripos($contentType, 'application/json') !== false) {
            $jsonData = json_decode($this->rawBody, true);     
            if (is_array($jsonData)) {
                $data = array_merge($data, $jsonData);
            }
        }

        $this->parsedData = $data;
        return $this->parsedData;
    }

    /**
     * নির্দিষ্ট কোনো একটি ইনপুট বের করা।
     *
     * @param string $key ইনপুটের নাম
     * @param mixed $default ভ্যালু না থাকলে ডিফল্ট কী হবে
     * @return mixed
     */
    public function input(string $key, mixed $default = null): mixed
    {
        $data = $this->all();
        return $data[$key] ?? $default;
    }

    /**
     * শুধু নির্দিষ্ট কিছু ডেটা ফিল্টার করে নেওয়া।
     *
     * @param array $keys
     * @return array
     */
    public function only(array $keys): array
    {
        return array_intersect_key($this->all(), array_flip($keys));
    }

    /**
     * নির্দিষ্ট ডেটা বাদ দিয়ে বাকি সব ডেটা নেওয়া।
     *
     * @param array $keys
     * @return array
     */
    public function except(array $keys): array
    {
        return array_diff_key($this->all(), array_flip($keys));
    }

    /**
     * রিকোয়েস্টে নির্দিষ্ট কোনো ফাইল আপলোড হয়েছে কি না চেক করা।
     *
     * @param string $key
     * @return bool
     */
    public function hasFile(string $key): bool
    {
        return isset($this->files[$key]) && $this->files[$key]['error'] === UPLOAD_ERR_OK;
    }

    /**
     * আপলোড করা ফাইলের ইনফরমেশন রিসিভ করা।
     *
     * @param string $key
     * @return array|null
     */
    public function file(string $key): ?array
    {
        return $this->hasFile($key) ? $this->files[$key] : null;
    }

    /**
     * বর্তমান রিকোয়েস্ট মেথড (GET, POST, PUT ইত্যাদি) জানা।
     *
     * @return string
     */
    public function method(): string
    {
        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * টেস্টিংয়ের জন্য ডামি ডেটা ইনজেক্ট করা।
     *
     * @param array $dummyData
     * @return void
     */
    public function merge(array $dummyData): void
    {
        $this->parsedData = array_merge($this->all(), $dummyData);
    }

    /*
    |--------------------------------------------------------------------------
    | Type Casting (টাইপ কাস্টিং)
    |--------------------------------------------------------------------------
    */

    /**
     * ইনপুটকে Integer হিসেবে রিটার্ন করা।
     *
     * @param string $key
     * @param int $default
     * @return int
     */
    public function int(string $key, int $default = 0): int
    {
        return (int) $this->input($key, $default);
    }

    /**
     * ইনপুটকে Float হিসেবে রিটার্ন করা।
     *
     * @param string $key
     * @param float $default
     * @return float
     */
    public function float(string $key, float $default = 0.0): float
    {
        return (float) $this->input($key, $default);
    }

    /**
     * ইনপুটকে Boolean হিসেবে রিটার্ন করা।
     *
     * @param string $key
     * @param bool $default
     * @return bool
     */
    public function bool(string $key, bool $default = false): bool
    {
        return filter_var($this->input($key, $default), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * ইনপুটকে String (trim করা) হিসেবে রিটার্ন করা।
     *
     * @param string $key
     * @param string $default
     * @return string
     */
    public function string(string $key, string $default = ''): string
    {
        return trim((string) $this->input($key, $default));
    }

    /*
    |--------------------------------------------------------------------------
    | Header Handling (হেডার হ্যান্ডেলিং)
    |--------------------------------------------------------------------------
    */

    /**
     * রিকোয়েস্ট থেকে নির্দিষ্ট হেডার বের করা। (Fixed Version)
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function header(string $key, mixed $default = null): mixed
    {
        $upperKey = strtoupper(str_replace('-', '_', $key));
        
        if (isset($this->server[$upperKey])) {
            return $this->server[$upperKey];
        }
        
        $normalizedKey = 'HTTP_' . $upperKey;
        return $this->server[$normalizedKey] ?? $default;
    }

    /**
     * API রিকোয়েস্ট থেকে Bearer Token বের করা।
     *
     * @return string|null
     */
    public function bearerToken(): ?string
    {
        $header = $this->header('Authorization', '');
        
        if (str_starts_with($header, 'Bearer ')) {
            return substr($header, 7);
        }
        
        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Method Helpers (মেথড হেল্পার)
    |--------------------------------------------------------------------------
    */

    /**
     * রিকোয়েস্ট মেথড চেক করা।
     *
     * @param string $method
     * @return bool
     */
    public function isMethod(string $method): bool
    {
        return $this->method() === strtoupper($method);
    }

    /** @return bool এটি GET রিকোয়েস্ট কি না */
    public function isGet(): bool { return $this->isMethod('GET'); }

    /** @return bool এটি POST রিকোয়েস্ট কি না */
    public function isPost(): bool { return $this->isMethod('POST'); }

    /** @return bool এটি PUT রিকোয়েস্ট কি না */
    public function isPut(): bool { return $this->isMethod('PUT'); }

    /** @return bool এটি DELETE রিকোয়েস্ট কি না */
    public function isDelete(): bool { return $this->isMethod('DELETE'); }

    /**
     * এটি AJAX রিকোয়েস্ট কি না চেক করা।
     * @return bool
     */
    public function isAjax(): bool
    {
        return strtolower($this->header('X-Requested-With', '')) === 'xmlhttprequest';
    }

    /**
     * রিকোয়েস্টটি JSON ফরম্যাটে এসেছে কি না চেক করা।
     * @return bool
     */
    public function isJson(): bool
    {
        $contentType = $this->server["CONTENT_TYPE"] ?? $this->server["HTTP_CONTENT_TYPE"] ?? '';
        return stripos($contentType, 'application/json') !== false;
    }


    /**
     * লারাভেল স্টাইলে সরাসরি রিকোয়েস্ট থেকে ডেটা ভ্যালিডেট করার ম্যাজিক মেথড।
     *
     * @param array $rules ভ্যালিডেশন রুলস
     * @return Validator
     */
    public function validate(array $rules): Validator
    {
        $validator = new Validator();
        $validator->validate($this->all(), $rules);
        
        return $validator;
    }


    /**
     * রিকোয়েস্টটি JSON রেসপন্স আশা করছে কি না তা Accept হেডার থেকে চেক করা।
     * * @return bool
     */
    public function expectsJson(): bool
    {
        return str_contains(strtolower($this->header('Accept', '')), 'application/json');
    }

    /**
     * রিকোয়েস্টটি API বা AJAX থেকে এসেছে কি না, তার একটি স্মার্ট শর্টকাট।
     * * @return bool
     */
    public function wantsJson(): bool
    {
        return $this->isAjax() || $this->expectsJson();
    }
}