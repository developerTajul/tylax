<?php 
namespace MiniMVC\Core\Http;

class Controller
{
    /**
     * পিওর MVC আর্কিটেকচার অনুযায়ী JSON রেসপন্স (No exit, No echo)
     */
    protected function jsonResponse($data, $statusCode = 200) 
    {
        // ফ্রেমওয়ার্কের নিজস্ব রেসপন্স অবজেক্ট ব্যবহার করা হচ্ছে
        // এটি ডাটা প্রসেস করে রাউটারের হাতে দিয়ে দেবে, রাউটার নিজে হেডার সেট করে আউটপুট দেবে
        response()->httpCode($statusCode);
        return response()->json($data); 
    }

    /**
     * পিওর রিডাইরেক্ট (No exit)
     */
    protected function redirect($url) 
    {
        $fullUrl = filter_var($url, FILTER_VALIDATE_URL) ? $url : home_url($url);
        
        // হেডার ম্যানুয়ালি সেট না করে রেসপন্স অবজেক্টের মাধ্যমে পাঠানো হচ্ছে
        return response()->redirect($fullUrl);
    }

    /**
     * লারাভেলের return back(); এর মতো আগের পেজে ফেরত পাঠানোর ফাংশন (No exit)
     */
    protected function back()
    {
        $previousUrl = $_SERVER['HTTP_REFERER'] ?? home_url();
        
        // পিওর রেসপন্স অবজেক্ট ব্যবহার করে রিডাইরেক্ট
        return response()->redirect($previousUrl);
    }





}