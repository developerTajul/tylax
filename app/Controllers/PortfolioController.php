<?php 
namespace App\Controllers; 

use MiniMVC\Core\Http\Controller;
use App\Models\Portfolio;

class PortfolioController extends Controller{
    public function index(){
        $ports = new Portfolio();
        $portfolios = $ports->get();

        $singlePortfolio = $ports->find(1);



        return view('portfolios.index', compact('portfolios', 'singlePortfolio'));
    }


    public function create(){
        return view('portfolios.create');
    }


    // public function store(){
    //     $data = [
    //         'title' => $_POST['title'],
    //         'context' => $_POST['context']
    //     ];

    //     try{

    //         $portfolios = new Portfolio();
    //         $portofolioId = $portfolios->create($data);

    //         if( $portofolioId ) {
    //             header('Location: ' . url('minimvc/portfolios'));
    //             exit;
    //         } else {
    //             echo "Failed to create portfolio.";
    //         }

    //     }catch(\Exception $e){
    //         echo "Error: " . $e->getMessage();
    //         return;
    //     }
    // }


    public function store() {
        try {
            // ১. অবজেক্ট তৈরি
            $port = new Portfolio();
            
            // ২. লারাভেলের মতো প্রপার্টি সেট করা
            $port->title = $_POST['title'];
            $port->context = $_POST['context'];

            // ৩. ম্যাজিক save() মেথড কল করা
            if ($port->save()) {
                // লারাভেল স্টাইলে রিডাইরেক্ট
                header('Location: ' . url('minimvc/portfolios'));
                exit;
            } else {
                echo "Failed to save portfolio.";
            }

        } catch(\Exception $e) {
            echo "Error: " . $e->getMessage();
            return;
        }
    }


    public function show(int $id){
        $ports = new Portfolio();
        $singlePortfolio = $ports->find($id);
        return view('portfolios.single', compact('singlePortfolio'));
    }


}